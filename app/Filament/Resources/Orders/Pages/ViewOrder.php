<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Pages;

use App\Actions\Order\TransitionOrderStatusAction;
use App\Actions\Payment\ResolvePreorderPaymentAction;
use App\Actions\Shipping\CancelShipmentAction;
use App\Actions\Shipping\GenerateShipmentLabelAction;
use App\Actions\Shipping\GetOrderShippingQuoteLinkAction;
use App\Actions\Shipping\PrepareReplacementShipmentAction;
use App\Actions\Shipping\PublishOrderShippingQuoteAction;
use App\Actions\Shipping\RefreshShipmentTrackingAction;
use App\Actions\Shipping\SendOrderShippingQuoteEmailAction;
use App\Actions\Shipping\VerifyShipmentAction;
use App\Domain\Access\AdminPermissions;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Shipping\Enums\ShipmentDocumentType;
use App\Domain\Shipping\Enums\ShipmentStatus;
use App\Domain\Shipping\Enums\ShippingPricingStatus;
use App\Domain\Shipping\Exceptions\ShippingProviderFailed;
use App\Domain\Shipping\Models\Shipment;
use App\Domain\Shipping\Models\ShippingAgency;
use App\Domain\Shipping\OrderShipping;
use App\Filament\Forms\Components\BrazilianMoneyInput;
use App\Filament\Pages\StoreSettings;
use App\Filament\Resources\Orders\OrderResource;
use App\Infrastructure\Shipping\MelhorEnvio\MelhorEnvioClient;
use App\Support\BrazilianMoney;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected string $view = 'filament.resources.orders.pages.view-order';

    public bool $blockingOperationModalOpen = false;

    public string $blockingOperationTitle = '';

    public string $blockingOperationMessage = '';

    public ?string $blockingOperationPrimaryAction = null;

    public ?string $blockingOperationPrimaryLabel = null;

    public ?string $blockingOperationPrimaryUrl = null;

    public bool $blockingOperationPrimaryOpenInNewTab = false;

    public bool $blockingOperationRetryAvailable = false;

    public bool $forceInvoiceDocumentOnNextLabelModal = false;

    protected function getHeaderActions(): array
    {
        $order = $this->record;
        $status = $order->status;
        $mode = OrderShipping::mode($order);
        $actions = [];
        $isPreorder = $order->hasPreorder();
        $canFulfill = ! $isPreorder || $status !== OrderStatus::CANCELLED;
        if ($isPreorder && $canFulfill) {
            try {
                $order->assertFulfillablePreorder();
            } catch (ValidationException) {
                $canFulfill = false;
            }
        }
        if ($isPreorder && $order->payment_status === PaymentStatus::APPROVED
            && AdminPermissions::check(AdminPermissions::SETTINGS_PAYMENTS)) {
            if ($status === OrderStatus::PENDING && $order->preorder_review_payment_id !== null) {
                $actions[] = Action::make('retryPreorderCapacity')->label('Tentar recuperar capacidade')->color('warning')
                    ->authorize(fn (): bool => AdminPermissions::check(AdminPermissions::SETTINGS_PAYMENTS))
                    ->requiresConfirmation()
                    ->modalDescription('A confirmação só avança se todas as unidades puderem ser alocadas. Nenhuma nova cobrança será criada.')
                    ->action(fn () => $this->perform(fn () => app(ResolvePreorderPaymentAction::class)->retryCapacity($order), 'Capacidade recuperada'));
            }
            if ($status === OrderStatus::CANCELLED && $order->preorder_financial_resolved_at === null) {
                $actions[] = Action::make('recordPreorderFinancialResolution')->label('Registrar resolução financeira externa')->color('warning')
                    ->authorize(fn (): bool => AdminPermissions::check(AdminPermissions::SETTINGS_PAYMENTS))
                    ->requiresConfirmation()
                    ->modalDescription('Use apenas após concluir a tratativa externa. O registro libera a capacidade da pré-venda; não solicita nem confirma um estorno no Asaas.')
                    ->schema([Section::make('Comprovação')->schema([
                        TextInput::make('reference')->label('Referência externa')->required()->maxLength(255),
                        Textarea::make('reason')->label('Motivo')->required()->maxLength(1000)
                            ->helperText('Não informe dados de cartão, credenciais ou tokens.'),
                    ])])
                    ->action(fn (array $data) => $this->perform(
                        fn () => app(ResolvePreorderPaymentAction::class)->recordExternalResolution($order, $data['reference'], $data['reason']),
                        'Resolução financeira externa registrada',
                    ));
            }
        }
        $currentShipments = OrderShipping::currentShipments($order);
        $hasPendingShippingVerification = $currentShipments->contains(fn ($shipment) => filled($shipment->operation_phase));
        $waitingForLabelGeneration = $currentShipments->contains(fn ($shipment) => $shipment->status === ShipmentStatus::PURCHASED && filled(($shipment->metadata ?? [])['generation_requested_at'] ?? null));
        if ($status === OrderStatus::RECEIVED && $order->shipping_pricing_status !== null && $order->payment_status !== PaymentStatus::APPROVED) {
            $actions[] = Action::make('quoteShipping')->label('Informar cotação de entrega')->modalHeading('Cotação de entrega')
                ->fillForm(fn () => $order->latestShippingQuote?->toArray() ?? ['service_name' => 'Entrega combinada', 'expires_at' => now()->addDays(7)])
                ->schema([Section::make('Frete negociado')->columns(2)->schema([
                    TextInput::make('carrier_name')->label('Transportadora')->required()->maxLength(255),
                    TextInput::make('service_name')->label('Serviço / descrição')->required()->maxLength(255),
                    BrazilianMoneyInput::make('price_cents')->label('Valor do frete')->required(),
                    TextInput::make('estimated_days')->label('Prazo estimado (dias úteis)')->integer()->minValue(0)->maxValue(365),
                    DateTimePicker::make('expires_at')->label('Válida até')->required()->seconds(false),
                    Textarea::make('instructions')->label('Instruções')->maxLength(2000)->columnSpanFull(),
                ])])->action(fn (array $data) => $this->perform(fn () => app(PublishOrderShippingQuoteAction::class)->execute($order, $data, (int) auth()->id()), 'Cotação publicada'));
        }
        if ($order->latestShippingQuote && $order->latestShippingQuote->expires_at->isFuture() && ! $order->latestShippingQuote->superseded_at && $status === OrderStatus::RECEIVED) {
            $actions[] = Action::make('reviewShippingQuote')->label('Abrir link do cliente')->url(app(GetOrderShippingQuoteLinkAction::class)->execute($order->latestShippingQuote))->openUrlInNewTab();
            if ($order->shipping_pricing_status === ShippingPricingStatus::QUOTED) {
                $actions[] = Action::make('sendShippingQuoteEmail')->label('Enviar cotação por e-mail')
                    ->icon('heroicon-o-envelope')->requiresConfirmation()
                    ->modalDescription('Enviar o link privado para '.$order->customer_email.'? Configure um servidor SMTP real para o envio chegar ao cliente.')
                    ->action(fn () => $this->perform(fn () => app(SendOrderShippingQuoteEmailAction::class)->execute($order, (int) auth()->id()), 'Envio solicitado ao serviço de e-mail'));
            }
        }
        if ($canFulfill && $status === OrderStatus::PAID) {
            $actions[] = $this->statusAction('processing', 'Iniciar preparação', OrderStatus::PROCESSING);
        }
        if ($canFulfill && $status === OrderStatus::PROCESSING && $mode === 'pickup') {
            $actions[] = $this->statusAction('pickup', 'Pronto para retirada', OrderStatus::READY_FOR_PICKUP);
        }
        if ($canFulfill && $status === OrderStatus::PROCESSING && $mode === 'automatic' && ! $hasPendingShippingVerification && ! $waitingForLabelGeneration) {
            $snapshot = OrderShipping::snapshot($order);
            $actions[] = Action::make('generateLabel')->label('Gerar etiqueta')->modalHeading('Preparar envio')->schema([
                Section::make('Entrega contratada')->schema([
                    Text::make(($snapshot['carrier_name'] ?? '').' · '.($snapshot['name'] ?? $order->shipping_name)),
                    Text::make('Volumes: '.count($snapshot['packages'] ?? $snapshot['metadata']['packages'] ?? []).' · Valor pago pelo cliente: '.BrazilianMoney::display($order->shipping_cents)),
                    Text::make('Os dados do remetente são obtidos nas configurações da loja.'),
                ]),
                Section::make('Documento do envio')->description('Escolha o documento fiscal desta postagem. A opção é salva no pedido e não poderá ser trocada depois que o frete for criado no provedor.')->schema([
                    Select::make('shipping_document_type')->label('Tipo de documento')->required()->live()
                        ->options([
                            ShipmentDocumentType::INVOICE->value => ShipmentDocumentType::INVOICE->label(),
                            ShipmentDocumentType::CONTENT_DECLARATION->value => ShipmentDocumentType::CONTENT_DECLARATION->label(),
                        ])
                        ->default(fn (): string => $this->forceInvoiceDocumentOnNextLabelModal
                            ? ShipmentDocumentType::INVOICE->value
                            : ($order->shipping_document_type?->value ?? ShipmentDocumentType::INVOICE->value)),
                    Text::make('A declaração de conteúdo é destinada a envios que possam legalmente ser realizados sem Nota Fiscal. Os itens, quantidades e valores serão preenchidos automaticamente a partir deste pedido.')
                        ->color('warning')
                        ->visible(fn (Get $get): bool => $get('shipping_document_type') === ShipmentDocumentType::CONTENT_DECLARATION->value),
                    Text::make('Itens que serão declarados: '.$order->items->map(function ($item): string {
                        $variant = filled($item->variant_value) ? ' · '.$item->variant_value : '';

                        return $item->product_name.$variant.' × '.$item->quantity;
                    })->implode(' | '))
                        ->visible(fn (Get $get): bool => $get('shipping_document_type') === ShipmentDocumentType::CONTENT_DECLARATION->value),
                    TextInput::make('invoice_key')->label('Chave da NF-e')->rules(['regex:/^\d{44}$/D'])->length(44)->inputMode('numeric')->default($order->invoice_key)
                        ->required(fn (Get $get): bool => $get('shipping_document_type') === ShipmentDocumentType::INVOICE->value)
                        ->visible(fn (Get $get): bool => $get('shipping_document_type') === ShipmentDocumentType::INVOICE->value)
                        ->helperText(($snapshot['environment'] ?? null) === 'sandbox'
                            ? 'Use uma chave real de NF-e modelo 55. Para testar sem NF-e, selecione Declaração de conteúdo quando o envio puder usar essa modalidade.'
                            : 'Informe a chave de acesso real da NF-e modelo 55 deste pedido.')
                        ->validationMessages(['regex' => 'Informe uma chave de NF-e com 44 dígitos.']),
                    Section::make('Já possui uma DC-e emitida externamente?')->description('Opcional. Deixe fechado e vazio para o fluxo normal de declaração de conteúdo.')
                        ->collapsible()->collapsed()
                        ->visible(fn (Get $get): bool => $get('shipping_document_type') === ShipmentDocumentType::CONTENT_DECLARATION->value)
                        ->schema([
                            TextInput::make('dce_key')->label('Chave da DC-e')->nullable()->rules(['regex:/^\d{44}$/D'])->length(44)->inputMode('numeric')->default($order->dce_key)
                                ->helperText('Preencha somente se a DC-e já tiver sido emitida fora desta integração.'),
                        ]),
                    Select::make('agency_id')->label('Unidade preferida de postagem')->placeholder('Nenhuma')->searchable()
                        ->visible((bool) ($snapshot['metadata']['supports_agency'] ?? $snapshot['metadata']['agency_required'] ?? false))
                        ->required((bool) ($snapshot['metadata']['agency_required'] ?? false))
                        ->helperText(($snapshot['metadata']['agency_required'] ?? false)
                            ? 'Obrigatória para este serviço.'
                            : 'Opcional. A unidade fica registrada para a operação; a API só recebe o ID quando o serviço exigir.')
                        ->default($snapshot['metadata']['agency_id'] ?? null)
                        ->options(fn () => ShippingAgency::query()->where('shipping_integration_id', $snapshot['integration_id'] ?? null)->where('environment', $snapshot['environment'] ?? null)->whereHas('carriers', fn ($query) => $query->where('external_id', $snapshot['carrier_external_id'] ?? null)->where('shipping_integration_id', $snapshot['integration_id'] ?? null)->where('environment', $snapshot['environment'] ?? null))->where('is_active', true)->pluck('name', 'id')),
                ]),
            ])->action(function (array $data) use ($order): void {
                $documentType = ShipmentDocumentType::tryFrom((string) ($data['shipping_document_type'] ?? '')) ?? ShipmentDocumentType::INVOICE;
                $this->perform(
                    fn () => app(GenerateShipmentLabelAction::class)->execute(
                        $order,
                        $documentType->isInvoice() ? ($data['invoice_key'] ?? null) : null,
                        $documentType->isContentDeclaration() ? ($data['dce_key'] ?? null) : null,
                        auth()->id(),
                        isset($data['agency_id']) ? (int) $data['agency_id'] : null,
                        $documentType,
                    ),
                    'Envio preparado',
                );
            });
            $actions[] = Action::make('storeSettings')->label('Configurações da loja')->color('gray')->url(StoreSettings::getUrl());
        }
        if ($canFulfill && in_array($status, [OrderStatus::PROCESSING, OrderStatus::READY_TO_SHIP], true) && $mode === 'manual') {
            $actions[] = Action::make('ship')->label('Marcar enviado')->schema([Section::make('Envio manual')->schema([
                TextInput::make('carrier')->label('Transportadora')->required()->maxLength(120)->default($order->carrier),
                TextInput::make('tracking_code')->label('Código de rastreio (opcional)')->maxLength(180),
                TextInput::make('tracking_url')->label('Link de rastreio')->url()->maxLength(2048),
            ])])->action(fn (array $data) => $this->perform(fn () => app(TransitionOrderStatusAction::class)->execute($order, OrderStatus::SHIPPED, auth()->id(), carrier: $data['carrier'], trackingCode: $data['tracking_code'] ?? null, trackingUrl: $data['tracking_url'] ?? null), 'Pedido enviado'));
        }
        foreach ($currentShipments as $index => $shipment) {
            $volumeLabel = $currentShipments->count() > 1 ? ' · Volume '.($index + 1).' de '.$currentShipments->count() : '';

            if ($canFulfill && $shipment->generated_at && $shipment->status !== ShipmentStatus::CANCELLED) {
                $actions[] = Action::make('open_label_'.$shipment->id)
                    ->label('Abrir / imprimir etiqueta'.$volumeLabel)
                    ->icon('heroicon-o-printer')
                    ->url(route('admin.shipping.labels.open', ['shipment' => $shipment]))
                    ->openUrlInNewTab();

                // O endpoint de arquivo direto possui limitações no Sandbox,
                // principalmente para serviços dos Correios. Em homologação o fluxo
                // principal é abrir/imprimir; downloads diretos ficam disponíveis em produção.
                if ($shipment->environment === 'production') {
                    $actions[] = ActionGroup::make(array_map(
                        fn ($format) => Action::make('download_'.$shipment->id.'_'.$format)
                            ->label(strtoupper($format))
                            ->url(route('admin.shipping.labels.download', ['shipment' => $shipment, 'format' => $format])),
                        ['pdf', 'zpl', 'jpeg'],
                    ))
                        ->label('Baixar arquivo'.$volumeLabel)
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('gray')
                        ->button();
                }
            }
            if ($shipment->external_id && $shipment->status !== ShipmentStatus::CANCELLED) {
                $waitingThisLabel = $shipment->status === ShipmentStatus::PURCHASED
                    && filled(($shipment->metadata ?? [])['generation_requested_at'] ?? null);
                $actions[] = Action::make('tracking_'.$shipment->id)
                    ->label(($waitingThisLabel ? 'Atualizar status da etiqueta' : 'Atualizar rastreamento').$volumeLabel)
                    ->color($waitingThisLabel ? 'warning' : 'gray')
                    ->action(fn () => $this->perform(
                        fn () => app(RefreshShipmentTrackingAction::class)->execute($shipment),
                        $waitingThisLabel ? 'Status da etiqueta atualizado' : 'Rastreamento atualizado',
                    ));
                $actions[] = Action::make('cancel_'.$shipment->id)->label('Cancelar etiqueta'.$volumeLabel)->color('danger')->requiresConfirmation()
                    ->schema([Section::make('Cancelar etiqueta')->description('Isso cancela somente o envio logístico. O pedido de venda continuará existindo.')->schema([Textarea::make('reason')->label('Motivo')->required()->maxLength(500)])])
                    ->action(fn (array $data) => $this->perform(fn () => app(CancelShipmentAction::class)->execute($shipment, $data['reason'], auth()->id()), 'Etiqueta cancelada; o pedido foi preservado'));
            }
            if ($shipment->operation_phase) {
                $actions[] = Action::make('verify_'.$shipment->id)->label('Verificar envio'.$volumeLabel)->color('warning')->requiresConfirmation()
                    ->modalHeading('Verificar o envio')
                    ->modalDescription('O sistema consultará o Melhor Envio para confirmar o que aconteceu na última tentativa. Se localizar a operação com segurança, continuará o preparo sem criar outra etiqueta ou repetir uma compra já confirmada.')
                    ->modalSubmitActionLabel('Verificar agora')
                    ->action(fn () => $this->perform(
                        fn () => app(VerifyShipmentAction::class)->execute($shipment, auth()->id()),
                        'Envio verificado',
                        'Ainda não foi possível confirmar o envio',
                    ));
            }
            if ($canFulfill && $shipment->status === ShipmentStatus::CANCELLED && in_array($status, [OrderStatus::PROCESSING, OrderStatus::READY_TO_SHIP], true)) {
                $actions[] = Action::make('replace_'.$shipment->id)->label('Preparar novo envio'.$volumeLabel)->requiresConfirmation()->modalDescription('A substituição poderá gerar uma nova compra de frete ao continuar a preparação.')
                    ->action(fn () => $this->perform(fn () => app(PrepareReplacementShipmentAction::class)->execute($shipment, auth()->id()), 'Nova tentativa preparada'));
            }
        }

        if ($canFulfill && in_array($status, [OrderStatus::SHIPPED, OrderStatus::READY_FOR_PICKUP], true) && $mode !== 'automatic') {
            $actions[] = $this->statusAction('delivered', 'Marcar entregue', OrderStatus::DELIVERED);
        }
        if ($canFulfill && $mode === 'automatic' && in_array($status, [OrderStatus::READY_TO_SHIP, OrderStatus::SHIPPED], true)) {
            $target = $status === OrderStatus::SHIPPED ? OrderStatus::DELIVERED : OrderStatus::SHIPPED;
            $actions[] = Action::make('shippingContingency')->label('Contingência: '.$target->label())->color('warning')->requiresConfirmation()
                ->schema([Section::make('Intervenção administrativa')->schema([Textarea::make('reason')->label('Justificativa')->required()->minLength(10)->maxLength(1000)])])
                ->action(fn (array $data) => $this->perform(fn () => app(TransitionOrderStatusAction::class)->execute($order, $target, auth()->id(), $data['reason'], carrier: $order->carrier ?: $order->shipping_quote_snapshot['carrier_name'] ?? null, contingency: true), 'Contingência registrada'));
        }
        if ($status->canBeCancelled()) {
            $hasActiveShipment = $order->shipments()->whereNull('cancelled_at')->exists();
            $cancelDescription = 'O pedido será marcado como cancelado. O motivo é opcional.';
            if ($order->payment_status === PaymentStatus::APPROVED) {
                $cancelDescription .= ' O cancelamento não realiza estorno automático do pagamento.';
                if ($isPreorder) {
                    $cancelDescription .= ' A capacidade permanece retida até o registro da resolução financeira externa.';
                }
            }
            if ($hasActiveShipment) {
                $cancelDescription .= ' Existe um envio logístico vinculado; cancelar o pedido não cancela automaticamente a etiqueta ou a postagem.';
            }

            $actions[] = Action::make('cancelOrder')
                ->label('Cancelar pedido')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Cancelar pedido')
                ->modalDescription($cancelDescription)
                ->modalSubmitActionLabel('Cancelar pedido')
                ->schema([
                    Section::make('Cancelamento')->schema([
                        Textarea::make('reason')
                            ->label('Motivo do cancelamento')
                            ->helperText('Opcional. Esta informação é interna e não será exibida ao cliente.')
                            ->maxLength(1000),
                    ]),
                ])
                ->action(fn (array $data) => $this->perform(
                    fn () => app(TransitionOrderStatusAction::class)->execute(
                        $order,
                        OrderStatus::CANCELLED,
                        auth()->id(),
                        cancellationReason: filled($data['reason'] ?? null) ? trim((string) $data['reason']) : null,
                    ),
                    'Pedido cancelado',
                ));
        }

        return $actions;
    }

    private function statusAction(string $name, string $label, OrderStatus $to): Action
    {
        return Action::make($name)->label($label)->action(fn () => $this->perform(fn () => app(TransitionOrderStatusAction::class)->execute($this->record, $to, auth()->id()), 'Pedido atualizado'));
    }

    public function dismissBlockingOperationModal(): void
    {
        $this->blockingOperationModalOpen = false;
        $this->blockingOperationTitle = '';
        $this->blockingOperationMessage = '';
        $this->blockingOperationPrimaryAction = null;
        $this->blockingOperationPrimaryLabel = null;
        $this->blockingOperationPrimaryUrl = null;
        $this->blockingOperationPrimaryOpenInNewTab = false;
        $this->blockingOperationRetryAvailable = false;
    }

    public function continueBlockingOperation(): void
    {
        $action = $this->blockingOperationPrimaryAction;

        $this->dismissBlockingOperationModal();

        if ($action === 'generate_invoice') {
            $this->forceInvoiceDocumentOnNextLabelModal = true;
            $this->mountAction('generateLabel');
        }
    }

    public function retryBlockingOperation(): void
    {
        abort_unless(AdminPermissions::check(AdminPermissions::SALES_ORDERS), 403);
        if (! $this->blockingOperationRetryAvailable) {
            return;
        }

        $this->dismissBlockingOperationModal();
        $this->record = $this->record->refresh();
        if ($this->record->status === OrderStatus::PROCESSING && OrderShipping::mode($this->record) === 'automatic') {
            $this->forceInvoiceDocumentOnNextLabelModal = false;
            $this->mountAction('generateLabel');
        }
    }

    private function showBlockingValidation(ValidationException $exception, string $fallbackTitle): void
    {
        $errors = $exception->errors();
        $field = array_key_first($errors);
        $message = (string) collect($errors)->flatten()->first();

        $this->blockingOperationTitle = $fallbackTitle;
        $this->blockingOperationMessage = $message !== '' ? $message : 'Revise os dados desta operação antes de continuar.';
        $this->blockingOperationPrimaryAction = null;
        $this->blockingOperationPrimaryLabel = null;
        $this->blockingOperationPrimaryUrl = null;
        $this->blockingOperationPrimaryOpenInNewTab = false;
        $this->blockingOperationRetryAvailable = false;

        if (
            str_contains($this->blockingOperationMessage, 'R$ 1.000,00')
            && str_contains(mb_strtolower($this->blockingOperationMessage), 'declaração de conteúdo')
        ) {
            $this->blockingOperationTitle = 'Não é possível gerar esta etiqueta com declaração de conteúdo';
            $this->blockingOperationMessage .= "\n\nO pedido e o pagamento não foram alterados.";
            $this->blockingOperationPrimaryAction = 'generate_invoice';
            $this->blockingOperationPrimaryLabel = 'Gerar com NF-e';
        } elseif (str_contains($this->blockingOperationMessage, 'Complete os dados da loja')) {
            $this->blockingOperationTitle = 'Complete os dados da loja';
            $this->blockingOperationPrimaryLabel = 'Ir para configurações da loja';
            $this->blockingOperationPrimaryUrl = StoreSettings::getUrl();
        } elseif (str_contains($this->blockingOperationMessage, 'Verificar envio')) {
            $this->blockingOperationTitle = 'Não foi possível confirmar a última operação';
        }

        $this->blockingOperationModalOpen = true;
    }

    private function showBlockingFailure(string $title): void
    {
        $this->blockingOperationTitle = $title;
        $this->blockingOperationMessage = 'Tente novamente em alguns instantes. Se o problema continuar, consulte o suporte técnico.';
        $this->blockingOperationPrimaryAction = null;
        $this->blockingOperationPrimaryLabel = null;
        $this->blockingOperationPrimaryUrl = null;
        $this->blockingOperationPrimaryOpenInNewTab = false;
        $this->blockingOperationRetryAvailable = false;
        $this->blockingOperationModalOpen = true;
    }

    private function showInsufficientBalanceModal(ShippingProviderFailed $exception): void
    {
        $order = $this->record->fresh()->load(['items', 'address']);
        $shipments = OrderShipping::currentShipments($order);
        $inCart = $shipments->contains(fn (Shipment $shipment): bool => $shipment->status === ShipmentStatus::CART_CREATED);

        $message = $inCart
            ? 'O envio está no carrinho do Melhor Envio, mas a compra da etiqueta não foi concluída porque o saldo da carteira é insuficiente.'
            : 'A compra da etiqueta não foi concluída porque o saldo da carteira do Melhor Envio é insuficiente.';

        $amounts = [];
        if ($exception->availableBalanceCents !== null) {
            $amounts[] = 'Saldo disponível: '.BrazilianMoney::display($exception->availableBalanceCents);
        }
        if ($exception->requiredCents !== null) {
            $amounts[] = 'Valor da etiqueta: '.BrazilianMoney::display($exception->requiredCents);
        }
        if ($exception->missingBalanceCents() !== null) {
            $amounts[] = 'Valor faltante: '.BrazilianMoney::display($exception->missingBalanceCents());
        }
        if ($amounts !== []) {
            $message .= "\n\n".implode("\n", $amounts);
        }
        $message .= "\n\nAdicione saldo à carteira do Melhor Envio e tente gerar a etiqueta novamente. O pedido, o pagamento do cliente e o frete contratado não foram alterados.";

        $environment = (string) (OrderShipping::snapshot($order)['environment'] ?? $order->shipping_environment ?? 'sandbox');
        $hasPendingVerification = $shipments->contains(fn (Shipment $shipment): bool => filled($shipment->operation_phase));
        $waitingForLabel = $shipments->contains(fn (Shipment $shipment): bool => $shipment->status === ShipmentStatus::PURCHASED
            && filled(($shipment->metadata ?? [])['generation_requested_at'] ?? null));

        $this->blockingOperationTitle = 'Saldo insuficiente no Melhor Envio';
        $this->blockingOperationMessage = $message;
        $this->blockingOperationPrimaryAction = null;
        $this->blockingOperationPrimaryLabel = 'Adicionar saldo no Melhor Envio';
        $this->blockingOperationPrimaryUrl = app(MelhorEnvioClient::class)->walletUrl($environment);
        $this->blockingOperationPrimaryOpenInNewTab = true;
        $this->blockingOperationRetryAvailable = $order->status === OrderStatus::PROCESSING
            && $order->payment_status === PaymentStatus::APPROVED
            && OrderShipping::mode($order) === 'automatic'
            && ! $hasPendingVerification
            && ! $waitingForLabel;
        $this->blockingOperationModalOpen = true;
    }

    private function perform(callable $operation, string $message, string $errorTitle = 'Não foi possível concluir a operação'): void
    {
        abort_unless(AdminPermissions::check(AdminPermissions::SALES_ORDERS), 403);
        try {
            $operation();
            $this->record = $this->record->refresh();
            $this->forceInvoiceDocumentOnNextLabelModal = false;
            Notification::make()->success()->title($message)->send();
        } catch (ShippingProviderFailed $exception) {
            if ($exception->isInsufficientBalance()) {
                $this->showInsufficientBalanceModal($exception);
            } else {
                $this->showBlockingValidation(ValidationException::withMessages(['shipping' => $exception->getMessage()]), $errorTitle);
            }
        } catch (ValidationException $exception) {
            $this->showBlockingValidation($exception, $errorTitle);
        } catch (\Throwable $exception) {
            Log::warning('Order shipping operation failed', ['order_id' => $this->record->id, 'exception_type' => $exception::class]);
            $this->showBlockingFailure($errorTitle);
        }
    }
}
