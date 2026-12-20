<?php

declare(strict_types=1);

namespace App\Support\Analytics;

use App\Support\BrazilianMoney;

final class AnalyticsFormat
{
    public static function number(int|float|null $value): string
    {
        return number_format((float) ($value ?? 0), 0, ',', '.');
    }

    public static function decimal(int|float|null $value, int $decimals = 1): string
    {
        return number_format((float) ($value ?? 0), $decimals, ',', '.');
    }

    public static function percent(int|float|null $value, int $decimals = 1): string
    {
        return $value === null ? '—' : number_format((float) $value, $decimals, ',', '.').'%';
    }

    public static function money(?int $cents): string
    {
        return BrazilianMoney::display($cents ?? 0);
    }

    public static function duration(int|float|null $milliseconds): string
    {
        $seconds = (int) round(((float) ($milliseconds ?? 0)) / 1000);
        if ($seconds < 60) {
            return $seconds.'s';
        }
        $minutes = intdiv($seconds, 60);
        $remaining = $seconds % 60;
        if ($minutes < 60) {
            return $minutes.'min '.$remaining.'s';
        }

        return intdiv($minutes, 60).'h '.($minutes % 60).'min';
    }

    /** @return array{label: string, class: string, icon: string} */
    public static function trend(int|float|null $value, bool $higherIsBetter = true): array
    {
        if ($value === null || ! is_finite((float) $value)) {
            return ['label' => 'Sem base', 'class' => 'text-zinc-400', 'icon' => '—'];
        }

        $value = (float) $value;
        if (abs($value) < 0.05) {
            return ['label' => '0%', 'class' => 'text-zinc-500', 'icon' => '→'];
        }

        $positive = $value > 0;
        $good = $positive === $higherIsBetter;

        return [
            'label' => ($positive ? '+' : '').number_format($value, 1, ',', '.').'%',
            'class' => $good ? 'text-emerald-600' : 'text-red-600',
            'icon' => $positive ? '↑' : '↓',
        ];
    }

    public static function variation(int|float|null $current, int|float|null $previous): ?float
    {
        $previous = (float) ($previous ?? 0);
        if ($previous <= 0) {
            return null;
        }

        return $current === null ? null : (($current - $previous) / $previous) * 100;
    }

    public static function compareCells(string $left, string $right): int
    {
        $key = static function (string $value): int|string {
            if (preg_match('/\A(?:R\$\s*)?(\d[\d.]*)(?:,(\d{1,2}))?%?\z/u', $value, $parts)) {
                // Keep displayed monetary values in exact cents, never floats.
                return (int) str_replace('.', '', $parts[1]).str_pad($parts[2] ?? '', 2, '0');
            }
            if (preg_match('/\A(\d{2})\/(\d{2})\/(\d{4})(.*)\z/', $value, $parts)) {
                return $parts[3].$parts[2].$parts[1].$parts[4];
            }
            if (preg_match('/\A(?:(\d+)h ?)?(?:(\d+)min ?)?(?:(\d+)s)?\z/', $value, $parts) && $value !== '') {
                return 3600 * (int) ($parts[1] ?? 0) + 60 * (int) ($parts[2] ?? 0) + (int) ($parts[3] ?? 0);
            }

            return $value;
        };

        return strnatcasecmp((string) $key($left), (string) $key($right));
    }

    public static function eventLabel(string $event): string
    {
        return match ($event) {
            'page_view' => 'Visualização de página',
            'page_engagement' => 'Engajamento',
            'view_item' => 'Visualização de produto',
            'select_item' => 'Seleção de produto',
            'view_item_list' => 'Lista de produtos',
            'select_variant' => 'Seleção de variação',
            'view_cart' => 'Visualização do carrinho',
            'begin_checkout' => 'Início do checkout',
            'checkout_started' => 'Checkout iniciado',
            'add_to_cart' => 'Adição ao carrinho',
            'remove_from_cart' => 'Remoção do carrinho',
            'update_cart_quantity' => 'Alteração de quantidade',
            'cart_cleared' => 'Carrinho esvaziado',
            'view_banner' => 'Visualização de banner',
            'banner_click' => 'Clique em banner',
            'whatsapp_click' => 'Clique no WhatsApp',
            'search' => 'Busca',
            'search_no_results' => 'Busca sem resultado',
            'shipping_quote' => 'Cotação de frete',
            'shipping_unavailable' => 'Frete indisponível',
            'shipping_quote_requested' => 'Frete sob consulta',
            'add_shipping_info' => 'Informação de entrega',
            'coupon_applied' => 'Cupom aplicado',
            'coupon_rejected' => 'Cupom recusado',
            'coupon_removed' => 'Cupom removido',
            'customer_logged_in' => 'Login de cliente',
            'customer_logged_out' => 'Logout de cliente',
            'customer_registered' => 'Cadastro de cliente',
            'order_created' => 'Pedido criado',
            'payment_started' => 'Pagamento iniciado',
            'shipping_quote_accepted' => 'Frete aceito',
            'purchase' => 'Compra aprovada',
            'order_cancelled' => 'Pedido cancelado',
            'payment_failed' => 'Pagamento recusado',
            'refund' => 'Estorno',
            default => $event,
        };
    }

    public static function sourceLabel(string $source): string
    {
        return match ($source) {
            'direct_unknown' => 'Direto / desconhecido',
            'organic_search' => 'Busca orgânica',
            'paid_search' => 'Busca paga',
            'paid_campaign' => 'Campanha paga',
            'social' => 'Redes sociais',
            'email' => 'E-mail',
            'messaging' => 'Mensagens',
            'referral' => 'Referência',
            'other' => 'Outros',
            default => $source,
        };
    }
}
