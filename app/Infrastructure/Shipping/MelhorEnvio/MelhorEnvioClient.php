<?php

declare(strict_types=1);

namespace App\Infrastructure\Shipping\MelhorEnvio;

use App\Domain\Shipping\Data\ApiMoney;
use App\Domain\Shipping\Enums\ShippingFailureReason;
use App\Domain\Shipping\Exceptions\ShippingProviderFailed;
use App\Domain\Shipping\Models\ShippingIntegration;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use JsonException;
use Throwable;

final class MelhorEnvioClient
{
    public function integration(): ShippingIntegration
    {
        return ShippingIntegration::forProvider('melhor_envio');
    }

    public function baseUrl(?ShippingIntegration $integration = null): string
    {
        return $this->baseUrlForEnvironment(($integration ?? $this->integration())->environment);
    }

    public function walletUrl(?string $environment = null): string
    {
        return $this->baseUrlForEnvironment($environment ?? $this->integration()->environment).'/painel/melhor-carteira';
    }

    private function baseUrlForEnvironment(?string $environment): string
    {
        return $environment === 'production' ? 'https://melhorenvio.com.br' : 'https://sandbox.melhorenvio.com.br';
    }

    public function callbackUrl(): string
    {
        return trim((string) config('shipping.melhor_envio.callback_url')) ?: route('admin.shipping.melhor-envio.callback');
    }

    public function authorizeUrl(ShippingIntegration $integration, string $redirectUri, string $state): string
    {
        $id = trim((string) ($integration->credentials['client_id'] ?? ''));
        if ($id === '') {
            throw new ShippingProviderFailed('Informe o Client ID do Melhor Envio antes de conectar.');
        }

        return $this->baseUrl($integration).'/oauth/authorize?'.http_build_query([
            'client_id' => $id, 'redirect_uri' => $redirectUri, 'response_type' => 'code', 'state' => $state,
            'scope' => implode(' ', config('shipping.melhor_envio.scopes', [])),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeAuthorizationCode(ShippingIntegration $integration, string $code, string $redirectUri): array
    {
        return $this->tokenRequest($integration, ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $redirectUri]);
    }

    public function get(string $path, array $query = []): array
    {
        return $this->json($this->send('get', $path, $query), endpoint: $path);
    }

    public function post(string $path, array $payload): array
    {
        $data = $this->json($this->send('post', $path, $payload), uncertain: true, endpoint: $path);
        if ($path !== '/api/v2/me/shipment/calculate') {
            $failed = filled($data['error'] ?? null) || filled($data['errors'] ?? null) || ($data['success'] ?? true) === false;
            foreach ($data as $row) {
                if (is_array($row) && (($row['status'] ?? true) === false || filled($row['error'] ?? null))) {
                    $failed = true;
                }
            }
            if ($failed) {
                $message = $this->responseMessage($data);
                $reason = $this->classifyFailureReason(200, $message);
                $isBalance = $reason === ShippingFailureReason::InsufficientBalance;
                $balances = $isBalance ? $this->extractBalanceDetails($message) : [];
                Log::warning('Shipping request not confirmed', array_filter([
                    'provider' => 'melhor_envio',
                    'endpoint' => $path,
                    'failure_reason' => $reason->value,
                    'uncertain' => ! $isBalance,
                    'provider_message' => $message,
                    'available_balance_cents' => $balances['available'] ?? null,
                    'required_cents' => $balances['required'] ?? null,
                ], static fn (mixed $value): bool => $value !== null && $value !== ''));
                throw new ShippingProviderFailed(
                    message: $isBalance
                        ? $this->friendlyFailureMessage(200, $message, $reason)
                        : ($message ? 'O Melhor Envio não confirmou a operação: '.$message : 'O Melhor Envio não confirmou a operação. Concilie o envio antes de continuar.'),
                    uncertain: ! $isBalance,
                    reason: $isBalance ? $reason : ShippingFailureReason::ProviderRejected,
                    availableBalanceCents: $balances['available'] ?? null,
                    requiredCents: $balances['required'] ?? null,
                    providerMessage: $message,
                );
            }
        }

        return $data;
    }

    public function download(string $path): Response
    {
        return $this->send('get', $path);
    }

    private function send(string $method, string $path, array $payload = [], bool $retried = false): Response
    {
        $integration = $this->integration();
        if (! $integration->access_token) {
            throw new ShippingProviderFailed('Conecte a conta do Melhor Envio antes de utilizar a integração.');
        }
        if (! $retried && $integration->token_expires_at?->isPast() && $integration->refresh_token) {
            $this->refreshToken($integration);
            $integration->refresh();
        }
        try {
            $request = $this->request($integration)->withToken((string) $integration->access_token);
            $response = $method === 'get' ? $request->get($this->baseUrl($integration).$path, $payload)
                : $request->withBody(ApiMoney::json($payload), 'application/json')->post($this->baseUrl($integration).$path);
        } catch (Throwable $exception) {
            Log::warning('Shipping request unavailable', [
                'provider' => 'melhor_envio',
                'endpoint' => $path,
                'failure_reason' => ShippingFailureReason::ProviderUnavailable->value,
                'exception_type' => $exception::class,
                'uncertain' => $method === 'post',
            ]);
            throw new ShippingProviderFailed(
                'O Melhor Envio está temporariamente indisponível. Verifique a conexão e tente novamente.',
                uncertain: $method === 'post',
                reason: ShippingFailureReason::ProviderUnavailable,
            );
        }
        if ($response->status() === 401 && ! $retried && $integration->refresh_token) {
            $this->refreshToken($integration);

            return $this->send($method, $path, $payload, true);
        }
        if (! $response->successful()) {
            $providerMessage = $this->responseMessage($response->json());
            $status = $response->status();
            $reason = $this->classifyFailureReason($status, $providerMessage);
            $isBalance = $reason === ShippingFailureReason::InsufficientBalance;
            $balances = $isBalance ? $this->extractBalanceDetails($providerMessage) : [];
            $uncertain = $method === 'post' && $response->serverError() && ! $isBalance;
            $requestId = $response->header('X-Request-Id');
            $requestId = is_string($requestId) && trim($requestId) !== '' ? trim($requestId) : null;
            Log::warning('Shipping request rejected', array_filter([
                'provider' => 'melhor_envio',
                'endpoint' => $path,
                'status' => $status,
                'request_id' => $requestId,
                'failure_reason' => $reason->value,
                'uncertain' => $uncertain,
                'provider_message' => $providerMessage,
                'available_balance_cents' => $balances['available'] ?? null,
                'required_cents' => $balances['required'] ?? null,
            ], static fn (mixed $value): bool => $value !== null && $value !== ''));

            throw new ShippingProviderFailed(
                message: $this->friendlyFailureMessage($status, $providerMessage, $reason),
                uncertain: $uncertain,
                reason: $reason,
                httpStatus: $status,
                requestId: $requestId,
                availableBalanceCents: $balances['available'] ?? null,
                requiredCents: $balances['required'] ?? null,
                providerMessage: $providerMessage,
            );
        }

        return $response;
    }

    private function json(Response $response, bool $uncertain = false, ?string $endpoint = null): array
    {
        try {
            $data = $this->decodeJsonPreservingDecimals($response->body());
        } catch (JsonException) {
            $data = null;
        }
        if (! is_array($data)) {
            Log::warning('Shipping response invalid', array_filter([
                'provider' => 'melhor_envio',
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'failure_reason' => ShippingFailureReason::InvalidResponse->value,
                'uncertain' => $uncertain,
            ], static fn (mixed $value): bool => $value !== null && $value !== ''));
            throw new ShippingProviderFailed(
                'O Melhor Envio retornou uma resposta inválida.',
                uncertain: $uncertain,
                reason: ShippingFailureReason::InvalidResponse,
                httpStatus: $response->status(),
            );
        }

        return $data;
    }

    private function decodeJsonPreservingDecimals(string $body): mixed
    {
        if (trim($body) === '') {
            return null;
        }

        $normalized = '';
        $length = strlen($body);
        $inString = false;
        $escaped = false;
        for ($i = 0; $i < $length; $i++) {
            $char = $body[$i];
            if ($inString) {
                $normalized .= $char;
                if ($escaped) {
                    $escaped = false;
                } elseif ($char === '\\') {
                    $escaped = true;
                } elseif ($char === '"') {
                    $inString = false;
                }
                continue;
            }
            if ($char === '"') {
                $inString = true;
                $normalized .= $char;
                continue;
            }
            if ($char === '-' || ($char >= '0' && $char <= '9')) {
                $start = $i;
                if ($body[$i] === '-') {
                    $i++;
                }
                while ($i < $length && ctype_digit($body[$i])) {
                    $i++;
                }
                if ($i < $length && $body[$i] === '.') {
                    $i++;
                    while ($i < $length && ctype_digit($body[$i])) {
                        $i++;
                    }
                }
                if ($i < $length && ($body[$i] === 'e' || $body[$i] === 'E')) {
                    $exponentPosition = $i;
                    $i++;
                    if ($i < $length && ($body[$i] === '+' || $body[$i] === '-')) {
                        $i++;
                    }
                    $digitsStart = $i;
                    while ($i < $length && ctype_digit($body[$i])) {
                        $i++;
                    }
                    if ($i === $digitsStart) {
                        $i = $exponentPosition;
                    }
                }
                $token = substr($body, $start, $i - $start);
                $normalized .= str_contains($token, '.') || str_contains($token, 'e') || str_contains($token, 'E')
                    ? '"'.$token.'"'
                    : $token;
                $i--;
                continue;
            }
            $normalized .= $char;
        }

        return json_decode($normalized, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
    }

    private function request(ShippingIntegration $integration): PendingRequest
    {
        $config = $integration->configuration ?? [];
        $name = trim((string) ($config['application_name'] ?? (config('app.name', 'Saba Equipamentos').' E-commerce'))) ?: 'SABA E-commerce';
        $email = trim((string) ($config['technical_email'] ?? config('mail.from.address'))) ?: 'suporte@saba.local';

        return Http::acceptJson()->withHeaders(['User-Agent' => $name.' ('.$email.')'])->connectTimeout(5)->timeout(15);
    }

    private function tokenRequest(ShippingIntegration $integration, array $payload): array
    {
        try {
            $response = $this->request($integration)->asForm()->post($this->baseUrl($integration).'/oauth/token', array_merge($payload, [
                'client_id' => $integration->credentials['client_id'] ?? null,
                'client_secret' => $integration->credentials['client_secret'] ?? null,
            ]));
        } catch (Throwable) {
            throw new ShippingProviderFailed('Não foi possível obter a autorização do Melhor Envio. Tente novamente.');
        }
        if (! $response->successful()) {
            Log::warning('Shipping OAuth rejected', ['provider' => 'melhor_envio', 'endpoint' => '/oauth/token', 'status' => $response->status()]);
            throw new ShippingProviderFailed('Não foi possível autorizar o Melhor Envio. Confira ambiente, Client ID, Secret e callback.');
        }

        return $this->json($response, endpoint: '/oauth/token');
    }

    private function refreshToken(ShippingIntegration $integration): void
    {
        $oldToken = $integration->access_token;
        Cache::lock('shipping-token:'.$integration->id, 30)->block(5, function () use ($integration, $oldToken): void {
            $integration->refresh();
            if ($integration->access_token !== $oldToken) {
                return;
            }
            $tokens = $this->tokenRequest($integration, ['grant_type' => 'refresh_token', 'refresh_token' => $integration->refresh_token]);
            $this->storeTokens($integration, $tokens);
        });
    }

    public function storeTokens(ShippingIntegration $integration, array $tokens): void
    {
        if (! is_string($tokens['access_token'] ?? null) || trim($tokens['access_token']) === '') {
            throw new ShippingProviderFailed('O Melhor Envio não retornou uma autorização válida.');
        }
        $integration->forceFill([
            'access_token' => $tokens['access_token'], 'refresh_token' => $tokens['refresh_token'] ?? $integration->refresh_token,
            'token_expires_at' => now()->addSeconds(max(60, (int) ($tokens['expires_in'] ?? 2592000))),
            'connected_at' => $integration->connected_at ?? now(), 'last_tested_at' => now(),
        ])->save();
        Cache::forever('shipping-configuration-revision', (string) Str::uuid());
    }

    private function classifyFailureReason(int $status, ?string $providerMessage): ShippingFailureReason
    {
        if ($this->isInsufficientBalance($status, $providerMessage)) {
            return ShippingFailureReason::InsufficientBalance;
        }
        if ($status === 401) {
            return ShippingFailureReason::Authentication;
        }
        if ($status === 403) {
            return ShippingFailureReason::Forbidden;
        }
        if ($status === 422) {
            return ShippingFailureReason::InvalidData;
        }
        if ($status >= 500) {
            return ShippingFailureReason::ProviderUnavailable;
        }
        if ($status >= 400) {
            return ShippingFailureReason::ProviderRejected;
        }

        return ShippingFailureReason::Unknown;
    }

    private function isInsufficientBalance(int $status, ?string $providerMessage): bool
    {
        if ($status === 402) {
            return true;
        }

        $normalized = mb_strtolower((string) $providerMessage);
        if ($normalized === '') {
            return false;
        }

        $mentionsBalance = str_contains($normalized, 'saldo') || str_contains($normalized, 'balance') || str_contains($normalized, 'carteira');
        $mentionsShortage = str_contains($normalized, 'insuficiente') || str_contains($normalized, 'insufficient') || str_contains($normalized, 'not enough') || str_contains($normalized, 'sem saldo');

        return $mentionsBalance && $mentionsShortage;
    }

    private function extractBalanceDetails(?string $providerMessage): array
    {
        $message = (string) $providerMessage;
        $available = null;
        $required = null;

        if ($message !== '') {
            if (preg_match('/saldo(?:\s+dispon[ií]vel)?\s*(?:de|:)?\s*R\$\s*(\d[\d.,]*\d|\d)/iu', $message, $match)) {
                $available = $this->providerMoneyCents($match[1]);
            }
            if (preg_match('/valor\s*(?:de|:)?\s*R\$\s*(\d[\d.,]*\d|\d)/iu', $message, $match)) {
                $required = $this->providerMoneyCents($match[1]);
            }
            if ($available === null && $required === null
                && preg_match_all('/R\$\s*(\d[\d.,]*\d|\d)/u', $message, $matches) === 2) {
                $available = $this->providerMoneyCents($matches[1][0]);
                $required = $this->providerMoneyCents($matches[1][1]);
            }
        }

        return ['available' => $available, 'required' => $required];
    }

    private function providerMoneyCents(string $raw): ?int
    {
        $value = trim($raw);
        if ($value === '') {
            return null;
        }
        if (str_contains($value, ',')) {
            $value = str_replace(',', '.', str_replace('.', '', $value));
        } elseif (substr_count($value, '.') > 1 || preg_match('/\.\d{3}$/D', $value)) {
            $value = str_replace('.', '', $value);
        }

        try {
            return ApiMoney::cents($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function friendlyFailureMessage(int $status, ?string $providerMessage, ?ShippingFailureReason $reason = null): string
    {
        $reason ??= $this->classifyFailureReason($status, $providerMessage);
        if ($reason === ShippingFailureReason::InsufficientBalance) {
            return 'Não há saldo suficiente na carteira do Melhor Envio para comprar esta etiqueta.'.($providerMessage ? ' Detalhe: '.$providerMessage : '');
        }
        if ($status === 401) {
            return 'A autorização do Melhor Envio expirou ou foi recusada. Reconecte a conta e tente novamente.';
        }
        if ($status === 403) {
            return 'O aplicativo do Melhor Envio não possui permissão para esta operação. Revise os escopos e reconecte a conta.';
        }

        if ($status === 422) {
            $normalized = mb_strtolower((string) $providerMessage);
            if (str_contains($normalized, 'e-crt-0001') || (str_contains($normalized, 'valor segurado') && str_contains($normalized, 'não comerciais'))) {
                return 'Este envio não comercial ultrapassa o limite de valor segurado aceito pelo Melhor Envio para declaração de conteúdo. Para continuar com esta entrega, utilize uma Nota Fiscal (NF-e).'.($providerMessage ? ' Detalhe: '.$providerMessage : '');
            }
            if (str_contains($normalized, 'nota fiscal') || str_contains($normalized, 'invoice') || str_contains($normalized, 'nfe') || str_contains($normalized, 'nf-e')) {
                return 'O Melhor Envio recusou a NF-e. Use uma chave real de NF-e modelo 55; no Sandbox as chaves também são validadas.'.($providerMessage ? ' Detalhe: '.$providerMessage : '');
            }
            if (str_contains($normalized, 'agenc') || str_contains($normalized, 'unidade')) {
                return 'O Melhor Envio recusou a unidade de postagem selecionada. Atualize as unidades da transportadora e tente novamente.'.($providerMessage ? ' Detalhe: '.$providerMessage : '');
            }
            if (str_contains($normalized, 'dce') || str_contains($normalized, 'declara')) {
                return 'O Melhor Envio recusou os dados da declaração de conteúdo/DC-e. Confira os itens declarados e os dados fiscais do remetente.'.($providerMessage ? ' Detalhe: '.$providerMessage : '');
            }
            if (str_contains($normalized, 'product') || str_contains($normalized, 'produto') || str_contains($normalized, 'unitary_value')) {
                return 'O Melhor Envio recusou algum item da declaração do envio. Confira produtos, quantidades e valores.'.($providerMessage ? ' Detalhe: '.$providerMessage : '');
            }
            if (str_contains($normalized, 'inscri') || str_contains($normalized, 'state_register')) {
                return 'O Melhor Envio recusou a Inscrição Estadual do remetente. Revise os dados fiscais em Configurações da loja e o tipo de documento escolhido para o envio.'.($providerMessage ? ' Detalhe: '.$providerMessage : '');
            }
            if (str_contains($normalized, 'cep') || str_contains($normalized, 'postal')) {
                return 'O Melhor Envio recusou algum dado de endereço ou CEP do envio.'.($providerMessage ? ' Detalhe: '.$providerMessage : '');
            }

            return $providerMessage
                ? 'O Melhor Envio recusou os dados do envio: '.$providerMessage
                : 'O Melhor Envio recusou os dados do envio. Revise documento fiscal, remetente, destinatário, produtos, volumes e serviço.';
        }

        if ($responseMessage = $providerMessage) {
            return 'Não foi possível concluir a operação no Melhor Envio: '.$responseMessage;
        }

        return 'Não foi possível concluir a operação no Melhor Envio. Verifique a conexão e os dados do envio.';
    }

    private function responseMessage(mixed $payload): ?string
    {
        if (! is_array($payload)) {
            return null;
        }

        $messages = [];
        $collect = function (mixed $value, ?string $key = null, bool $errorContext = false) use (&$collect, &$messages): void {
            if (count($messages) >= 4) {
                return;
            }

            $normalizedKey = mb_strtolower((string) $key);
            $errorContext = $errorContext || in_array($normalizedKey, ['errors', 'error', 'message', 'detail', 'description', 'error_description'], true)
                || str_contains($normalizedKey, 'error') || str_contains($normalizedKey, 'message');

            if (is_string($value)) {
                if (! $errorContext) {
                    return;
                }
                $clean = trim(preg_replace('/\s+/', ' ', $value) ?? $value);
                if ($clean !== '' && ! in_array($clean, $messages, true)) {
                    $messages[] = mb_substr($clean, 0, 350);
                }

                return;
            }
            if (! is_array($value)) {
                return;
            }
            foreach ($value as $childKey => $child) {
                if (is_string($childKey)) {
                    $childKeyLower = mb_strtolower($childKey);
                    if (str_contains($childKeyLower, 'token') || str_contains($childKeyLower, 'secret') || str_contains($childKeyLower, 'authorization')) {
                        continue;
                    }
                }
                $collect($child, is_string($childKey) ? $childKey : $key, $errorContext);
            }
        };
        $collect($payload);

        return $messages === [] ? null : implode(' · ', array_unique($messages));
    }
}
