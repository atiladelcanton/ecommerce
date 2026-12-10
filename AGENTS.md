# Saba Equipamentos — Agent Instructions

This file is the primary instruction set for Codex and other coding agents working in this repository.

## 1. Visão geral

### Objetivo do sistema

Saba Equipamentos é a marca atual, mas a aplicação deve permanecer um e-commerce simples para produtos físicos genéricos: equipment, supplies, apparel and other retail items. Keep the user experience simple and commercial. Do not turn the application into an ERP, marketplace, CRM or multi-store platform.

### Stack tecnológica e versões

| Camada | Tecnologia | Versão / evidência |
|---|---|---|
| PHP | `^8.3` (runtime no Sail PHP 8.4; `config.platform.php = 8.3.36`) | `composer.json`, `docs/compatibility.md` |
| Laravel | `^13.17` | `composer.json` |
| Livewire | `^4.4.2` | `composer.json` |
| Filament | `^5.0` | `composer.json` |
| Tailwind CSS | `^4.1` (via `@tailwindcss/vite`) | `package.json` |
| Vite | `^7.0` | `package.json` |
| Axios / Concurrently / laravel-vite-plugin | — | `package.json` |
| PHPUnit | `^12.5.12` | `composer.json` |
| Laravel Sail | `^1.41` | `composer.json` |
| Laravel Pint | `^1.27` | `composer.json` |
| Laravel Pail | `^1.2.5` | `composer.json` |
| Mockery / FakerPHP / Collision | — | `composer.json` |
| Laravel Tinker | `^3.0` | `composer.json` |
| MySQL | `8.4` | `compose.yaml` |
| Redis | `7-alpine` | `compose.yaml` |
| PHP no container | `8.4` (runtime Sail `8.4`) | `compose.yaml` |

Documentação correlata: `docs/compatibility.md` (incluindo a nota de que Laravel 13 exige Tinker 3.x).

- Timezone de aplicação: `America/Sao_Paulo` (`config/app.php`).
- Locale padrão: `pt_BR` (`config/app.php`, `.env.example`).
- Não introduzir React, Vue, Inertia, Elasticsearch, OpenSearch, Kafka ou microservice sem aprovação explícita.

### Arquitetura e estrutura de diretórios

Use pragmatic DDD, not ceremonial DDD.

Top-level business contexts:

- Catalog
- Customer
- Cart
- Order
- Payment
- Shipping
- Settings

Implemented additions de contexto: AI, Blog, Coupon, Finance, Influencer, Access e Address.

Business logic must not live in:

- Controllers
- Route closures
- Filament Resources / Pages
- Livewire Components
- Blade views

Use Actions for application use cases. Use domain objects/enums/value objects only when they remove ambiguity or enforce a real invariant. Use Contracts for infrastructure that can vary, especially payment and shipping providers.

Expected structure:

```text
app/
  Actions/
    Catalog/
    Customer/
    Cart/
    Order/
    Payment/
    Shipping/
  Domain/
    Catalog/
    Customer/
    Cart/
    Order/
    Payment/
    Shipping/
    Settings/
  Infrastructure/
    Payments/
    Shipping/
  Livewire/
  Filament/
```

Do not create repositories around every Eloquent model. Eloquent may be used directly inside Actions where there is no meaningful abstraction benefit.

UI layers orchestrate and validate input, then delegate to Actions.

Outras convenções observadas no repositório:

- `app/Domain/**` concentra enums, value objects, DTOs, exceptions e models de negócio.
- `app/Actions/**` concentra use cases (ex.: `CreateInitialOrderAction`, `PayOrderAction`, `HandleApprovedPaymentAction`, `QuoteShippingAction`, `ProcessShippingWebhookAction`).
- `app/Infrastructure/**` concentra adapters (pagamentos, shipping, address, AI, cart, catalog HTTP).
- `app/Support/**` concentra helpers transversais (money, data brasileira, descriptions, checkout coupon, storefront, deployment).
- `app/Filament/**` UI administrativa; `app/Livewire/**` UI reativa (Store e Admin); `app/Http/Controllers/**` delivery HTTP.

## 2. Módulos e regras de negócio

### Responsabilidades por contexto

- **Catalog**: categories, products, images, banners, variants, offers, pricing, inventory availability.
- **Customer**: identity, credentials and addresses (`customer` guard independent from admin `web`/`admin`).
- **Cart**: guest/session cart and cart items (`SessionCart`, `CartItem`, Actions/Cart).
- **Order**: creation, immutable line snapshots, status history, fulfillment state.
- **Payment**: gateway abstraction, attempts, external events, webhook processing, finance income.
- **Shipping**: provider-agnostic quotes, shipments, labels, tracking, webhooks, assisted shipping.
- **Settings**: single store configuration (`StoreSetting::MAIN_ID = 1`).

Contextos adicionais implementados: **AI**, **Blog**, **Coupon**, **Finance**, **Influencer**, **Access** e **Address**.

### Catálogo

- Categorias: name, slug, description (optional), sort order, active. Categories do **not** have an image (optional featured image was later added via migration `2026_10_07_000001_add_image_path_to_categories_table.php`; see `docs/database.md`).
- Produto: name, slug, sku, category, short/full description, images (ordered, primary first), optional YouTube URL, availability enum (`immediate`, `on_demand`, `unavailable`), cost price, selling price, promotional price (nullable), optional stock, weight/height/width/length, active, featured, WhatsApp quote enabled.
- Money: integer cents. Catalog uses column names without `_cents` suffix (`cost_price`, `price`, `promotional_price`); orders use `_cents` (`subtotal_cents`, `shipping_cents`, `discount_cents`, `total_cents`).
- `ProductPricing`: selling price must be > 0; promotional price must be > 0 and strictly lower than selling price; `finalPrice()` returns promotional when present; discount percentage is whole, rounded down.
- Promotional price appears only when valid and lower than regular price; historical orders snapshot prices at purchase time and never recompute from current product price.
- Variants: combinations with canonical `combination_key` (unique per product), nullable variant price/promotional price and package weight/dimensions; null price inherits parent; null promotion inherits only when parent promotion is inherited; null stock shares general stock; weight + dimensions must be filled together to replace general packaging.

### Customer, Cart e Order

- Guest users can create and modify a cart before registration/login; authentication is required only when necessary to finalize/account for the order.
- Cart lines store only `product_id`, nullable `product_variant_id` and `quantity`; session key `store.cart.items`; identical pairs accumulate, distinct colors stay separate; quantity integer 1..999; decrement at 1 disabled; remove is explicit; clear requires UI confirmation.
- Products with any registered variant require a selected active color belonging to that product; inactive or unavailable products cannot be added; made-to-order products can.
- Checkout: guest checkout does not require account; customer name/email/phone/CPF-or-CNPJ and complete delivery address are stored as order snapshots; document accepts 11/14 digits without checksum; UF must be a Brazilian state code; guest details do not create customer account.
- Order creation (`CreateInitialOrderAction`): cache lock `checkout:{token}` with 30s block/5s wait; unique checkout token + session hash; lock catalog rows before reading prices; validate stock; quote shipping; apply server-side coupon; write order/items/address/status history/inventory reservation in one transaction; clear cart/token only after commit; replay of old successful token returns its order without clearing a newer cart.
- Order numbers: prefix from `config('storefront.order_prefix', 'SABA')` + `-` + `str_pad(id, 6, '0', STR_PAD_LEFT)` (e.g. `SABA-000001`).

### Payment

- Use a `PaymentGateway` contract; bindings resolved by `AppServiceProvider` from `config/payments.php` and `PaymentGatewayRegistry`.
- Implemented slice binds `Domain/Payment/Contracts/PaymentGateway` to `Infrastructure/Payments/FakePaymentGateway`. Real gateways/webhooks and finance side effects are future slices.
- `PayOrderAction`: creates PENDING payment with `external_id = 'initiating-'.Str::uuid()`, holds inventory, reserves coupon, calls gateway **outside** SQL transaction. Validation rejection → release hold; uncertain outcome (timeout/5xx/rate limit/inconclusive) → `needs_review`, no automatic retry of POST Asaas.
- `HandleApprovedPaymentAction`: consumes inventory and coupon, approves payment, transitions order PENDING → PAID; all in one DB transaction; idempotent.
- Webhooks: browser return URLs are informational; webhook is authoritative for paid status. Asaas webhook (`POST /webhooks/payments/asaas`): header `asaas-access-token` compared with `hash_equals`, events `CHECKOUT_CREATED/PAID/CANCELED/EXPIRED`, minimal payload, `PaymentEvent` unique by `(gateway, environment, event_key)`, 409 on conflict, dispatches `ProcessAsaasWebhook` job when not processed.
- `ProcessAsaasWebhook` → `ProcessAsaasCheckoutEventAction`: verifies `checkout.id`, environment, `externalReference`, `items` and exact total in cents; `CHECKOUT_PAID` approves and consumes reservation once; expired/canceled release reservation only when authentically confirmed.

### Shipping

- Use `ShippingProvider` contract; capabilities split into `ShippingProvider`, `ShipmentProvider`, `ShipmentLabelProvider`, `ShipmentTrackingProvider`, `ShippingCapabilitiesProvider`.
- `ShippingProviderRegistry` resolves enabled providers from `shipping_integrations`; no automatic fake fallback; tests opt into demo fixture.
- Quote caching: key includes origin, destination, providers, configuration revision, items; 10 min TTL; partial failures not cached; invalid weight/dimensions prevent automatic whole-cart quote.
- No available option → “Frete sob consulta”, store contact, block finalize/payment, keep cart; provider failure does not hide pickup.
- Assisted shipping: `awaiting_quote` → `quoted` → `confirmed` (`ShippingPricingStatus`); published quotes in `order_shipping_quotes` revisions; signed links `/pedido/{number}/entrega/{revision}`; GET does not accept proposal; revalidates signature/revision/expiry/owner; does not renew 24h reservation; confirmation revalidates stock.
- Order only advances to PAID after freight defined (or pickup); standard delivery requires carrier + tracking before `shipped`.

### Finance

- Cash-flow ledger is intentionally small (inflow/expense); not an accounting package.
- Approved payment creates at most one automatic income entry keyed by `payment_id`; automatic entries cannot be edited/deleted from admin; manual entries must be positive integer cents and explicitly income/expense.

### Coupon

- Approved increment (2026-10-27): admin CRUD + checkout application. Server-side checkout coupon state; transaction-safe usage accounting; integer cents.
- `QuoteCouponAction` validates against current backend-computed items/prices; on order creation `ManageCouponUsageAction::reserve()` records reserved usage + claim by CPF/CNPJ; claim unique in DB; same code cannot be reused for same CPF/CNPJ even with another e-mail.
- Discount applies only to eligible items, not freight; coupon zeroing subtotal is rejected (hosted gateway requires positive items); rejection/terminal cancellation releases claims; confirmed consumptions remain historical.

### AI, Blog, Influencer, Access, Settings, Address

- AI: `AiContentProvider`, `AiProviderRegistry`, Groq adapter (base `https://api.groq.com/openai/v1`, `/models`, `/responses` com Structured Outputs `strict: true`, models `openai/gpt-oss-120b` default e `openai/gpt-oss-20b`); API key encrypted; usage logs; prompt proíbe inventar dados técnicos; IA nunca altera preço/custo/promoção/estoque/SKU/dimensões/variações.
- Blog: flags `blog_enabled` and `blog_show_on_home` (default false) em `store_settings`; `blog_posts` + `blog_terms`; status `draft`/`published`; future `published_at` agenda sem cron; sanitizer; home mostra 3 posts publicados mais recentes quando habilitado.
- Influencer: guard `influencer`; painel privado `/influencers`; relatórios escopados pela conta autenticada; comissão em centavos, taxa em bps; base = subtotal após desconto excluindo frete; pagamento aprovado cria previsão; repasse manual e auditável.
- Access: permissões admin via `AdminPermissions` (catalog, content, sales, finance, influencers, settings, access); grupos `administrador` (imutável, pleno) e `operacional` (somente operacional, sem settings/access).
- Settings: single row `store_settings` (`MAIN_ID = 1`); store name required; primeiro save cria registro; campos opcionais podem ser limpos para null; whitespace trimado, UF uppercased, phone/WhatsApp preservam formatação e código do país; CEP aceita 8 dígitos com hífen opcional; sem lookup externo neste slice.
- Address: contract `PostalCodeLookup` + DTO `AddressData`; `LookupPostalCodeAction` normaliza/valida CEP de 8 dígitos, cacheia found/not-found por 24h por provider, falhas não cacheiam; `ViaCepPostalCodeLookup` usa Laravel HTTP Client (HTTPS, timeout 4s, connect 3s); `config/address.php` default `viacep`; BrasilAPI não implementado.

## 3. Jobs e filas

| Job | Fila | Gatilho de execução | Responsabilidade |
|---|---|---|---|
| `App\Jobs\ProcessAsaasWebhook` | `default` (`QUEUE_CONNECTION=database` em runtime; `sync` em testes) | `App\Http\Controllers\Payment\AsaasWebhookController` ao persistir `PaymentEvent` com `processed_at` nulo | Executa `ProcessAsaasCheckoutEventAction` para o `PaymentEvent`; valida `checkout.id`, ambiente, `externalReference`, `items` e total exato em centavos; `CHECKOUT_PAID` aprova e consome reserva uma única vez; expira/cancela liberam reserva apenas com confirmação |
| `App\Jobs\ProcessMercadoPagoWebhook` | `default` | `App\Http\Controllers\Payment\MercadoPagoWebhookController` ao persistir `PaymentEvent` com `processed_at` nulo | Localiza `Payment` por `gateway`/`environment`/`external_id` e executa `ReconcileHostedPaymentAction`; idempotência via `processed_at` |
| `App\Jobs\Shipping\CheckShipmentStatusJob` | `default` (database), `ShouldBeUnique` | `App\Actions\Shipping\DispatchShipmentMonitoringAction` | Somente leitura via provider (`GET /api/v2/me/orders/{id}`); nunca cria carrinho/compra frete/gera etiqueta; unique por shipment (`shipping-status:{id}`, `uniqueFor` 240s), `tries = 2`, timeout 90 |

Detalhes relevantes:

- `ProcessAsaasWebhook`: `tries = 8`, backoff `[10, 30, 60, 120, 300, 600, 900]`.
- `ProcessMercadoPagoWebhook`: `tries = 6`, backoff `[30, 60, 120, 300, 600]`.
- `CheckShipmentStatusJob`: única execução por shipment; falhas mantêm candidato ativo para próxima checagem.

## 4. Commands e agendamentos

### Agendados (registrados em `routes/console.php`)

| Command | Comando de execução | Frequência/Horário | Finalidade | Local do agendamento |
|---|---|---|---|---|
| `saba:expire-stock-reservations` | `php artisan saba:expire-stock-reservations` | A cada minuto (`Schedule::command(...)->everyMinute()->withoutOverlapping()`) | Libera reservas de estoque vencidas (`expires_at <= now`, sem `payment_hold`) | `routes/console.php` (Laravel Scheduler) |
| `saba:expire-coupon-reservations` | `php artisan saba:expire-coupon-reservations` | A cada 5 minutos (`->everyFiveMinutes()->withoutOverlapping()`) | Libera reservas de cupons abandonadas sem cobrança pendente (24h) | `routes/console.php` (Laravel Scheduler) |

### Manuais

| Command | Comando de execução | Finalidade | Local |
|---|---|---|---|
| `saba:about` | `php artisan saba:about` | Exibe identificação do projeto | `routes/console.php` |
| `saba:grant-admin {email}` | `php artisan saba:grant-admin {email}` | Atribui grupo `administrador` a conta existente (somente terminal) | `routes/console.php` |
| `saba:catalog:crawl` | `php artisan saba:catalog:crawl {url} [--category=] [--map=] [--max-pages=] [--max-products=] [--delay-ms=] [--product-pattern=] [--no-import] [--dry-run] [--no-images]` | Coleta páginas públicas, gera CSVs e importa produtos/fotos/opções | `app/Console/Commands/CrawlCatalogCommand.php` |
| `saba:catalog:import` | `php artisan saba:catalog:import {file} [--images=] [--options=] [--dry-run] [--no-images] [--update-text]` | Importa CSV de produtos, vínculos e imagens; opções ficam em staging | `app/Console/Commands/ImportCatalogCommand.php` |
| `saba:catalog:urls` | `php artisan saba:catalog:urls {urls?} [--preset=] [--file=] [--category=] [--dry-run] [--no-images] [--refresh-text] [--publish-preview] [--demo-price-cents=]` | Importa URLs diretas de produtos como rascunhos, cria categorias e baixa imagens | `app/Console/Commands/ImportCatalogUrlsCommand.php` |
| `project:clone` | `php artisan project:clone {destination} [--dry-run] [--no-backup] [--skip-cache-clear]` | Atualiza outra instalação sem copiar `.env`, storage, vendor ou caches | `app/Console/Commands/CloneProjectCommand.php` + `app/Support/Deployment/ProjectCloner.php` |
| `loja:diagnosticar` | `php artisan loja:diagnosticar` | Diagnóstico de instalação pública/storage/banco/grupos (somente leitura) | `app/Console/Commands/DiagnoseStoreInstallationCommand.php` |

### Observações sobre agendamento

- Em desenvolvimento: `./vendor/bin/sail artisan schedule:work` e `./vendor/bin/sail artisan queue:work --queue=default --tries=3 --timeout=90`.
- Em produção: cron Laravel para `php artisan schedule:run` a cada minuto; `queue:work` sob supervisor; **não usar `QUEUE_CONNECTION=sync` em produção** para módulos com jobs.
- Agendamento (produção): crontab padrão do Laravel para o scheduler — `* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1` (ajustar o caminho para o diretório do projeto).
- Documentação operacional menciona os comandos `saba:monitor-shipments` (a cada minuto) e `saba:sync-order-alerts` (a cada 15 minutos); **elas não foram encontradas como classes registradas no código atual** (ver Pendências).

## 5. Integrações externas

| Integração | Finalidade | Componentes envolvidos | Fluxo de comunicação |
|---|---|---|---|
| **Asaas Checkout** | Pagamento hospedado ativo (PIX/credit card) para novas compras; checkout público | `AsaasWebhookController`, `ProcessAsaasWebhook`, `ProcessAsaasCheckoutEventAction`, `PayOrderAction`, `AsaasGateway`, `PaymentGatewayRegistry`, `Payment`, `PaymentEvent`, `PaymentIntegration`, `ManageOrderInventoryAction`, `ManageCouponUsageAction`, `HandleApprovedPaymentAction`, `TransitionOrderStatusAction`, `CancelAsaasCheckoutAction`, `Reconcile*Action` | Webhook `POST /webhooks/payments/asaas` com header `asaas-access-token` (`hash_equals`); eventos `CHECKOUT_CREATED/PAID/CANCELED/EXPIRED`; `PaymentEvent` único por `(gateway, environment, event_key)`; job enfileirado; `CHECKOUT_PAID` aprova e consome reserva; expira/cancela liberam |
| **Mercado Pago** | Pagamento histórico; adapter/webhook/conciliação para pagamentos antigos; **não selecionável no checkout público** | `MercadoPagoWebhookController`, `ProcessMercadoPagoWebhook`, `ReconcileHostedPaymentAction`, `MercadoPagoGateway`, `VerifyMercadoPagoWebhook`, registry (`mercado_pago` → histórico) | Webhook + conciliação; override somente em testing |
| **Melhor Envio** | Frete: OAuth, cotação, compra, etiqueta, impressão, tracking, webhooks | `MelhorEnvioOAuthController`, `MelhorEnvioWebhookController`, `MelhorEnvioShippingProvider`, `MelhorEnvioClient`, `QuoteShippingAction`, `GenerateShipmentLabelAction`, `PrintShipmentLabelAction`, `CancelShipmentAction`, `RefreshShipmentTrackingAction`, `DispatchShipmentMonitoringAction`, `CheckShipmentStatusJob`, `ReconcileShipmentAction`, `ProjectOrderShippingStatusAction`, `ProcessShippingWebhookAction`, `NotifyOrderMilestoneAction`, models `Shipping*` | OAuth SABA→ME; scopes; callback; tokens criptografados; refresh com lock; `X-ME-Signature` HMAC-SHA256/base64; webhooks com evento/key única |
| **Via CEP** | Lookup de CEP para endereço | `LookupPostalCodeAction`, `ViaCepPostalCodeLookup`, `PostalCodeLookup`, `AddressData`, `PostalCodeLookupFailed` | Laravel HTTP Client, `GET https://viacep.com.br/ws`, timeout 4s/3s, cache 24h por provider, falhas não cacheiam |
| **Groq** | IA de conteúdo (produtos/blog) | `AiContentProvider`, `AiProviderRegistry`, `GroqContentProvider`, `AiSetting`, `AiUsageLog`, `Generate*ContentAction`, Livewire AI assistants | Laravel HTTP Client, base `https://api.groq.com/openai/v1`, `/models`, `/responses` com Structured Outputs `strict: true`, GPT-OSS |

## 6. Diretrizes de desenvolvimento

### Padrões e convenções existentes

- Novas classes de aplicação: `declare(strict_types=1);`, classes `final` (exceto extensão intencional), parâmetros/propriedades/retornos tipados, enums sobre strings mágicas, DTOs para payloads de API externa.
- Transações de banco para operações que modificam múltiplos registros financeiramente relevantes.
- Dinheiro: nunca float; persistir integer cents (ex.: R$ 12.999,90 = `1299990`). Catalog usa `cost_price`/`price`/`promotional_price`; orders usam `*_cents`.
- Valores históricos de pedidos devem ser snapshotados no momento da compra; nunca recalcular pedidos antigos a partir do preço atual do Product.
- Webhooks devem ser idempotentes; external IDs usados para deduplicar eventos devem ser unique constraints.
- Não logar segredos, tokens, senhas, dados de cartão ou credenciais.
- Não expor cost price no storefront ou public API.
- Preferir Actions para use cases; contratos para infraestrutura que pode variar.

### Cuidados em futuras manutenções

- Nunca colocar regra de negócio em controllers, route closures, Filament, Livewire ou Blade; usar Actions.
- Webhook é autoritativo para estado de pagamento; return URLs de navegador são informativas.
- Não repetir POST de checkout após timeout/5xx/resposta incerta; manter `needs_review`.
- Não liberar estoque por vencimento local; apenas com evento terminal autorizado.
- Frete: não comprar etiqueta no cron; ações financeiras incertas exigem resolução pela Action existente.

### Pontos críticos e dependências relevantes

- Checkout lock: `Cache::lock('checkout:'.$token, 30)->block(5, ...)`.
- Locks de pedidos: `Order::query()->lockForUpdate()`.
- Locks de estoque: `ManageOrderInventoryAction` (reserve/consume/cancel/hold/release/expire).
- Locks de frete/pagamento: `PayOrderAction`, `HandleApprovedPaymentAction`, `TransitionOrderStatusAction`.
- Scheduler: apenas `saba:expire-stock-reservations` (1 min) e `saba:expire-coupon-reservations` (5 min) registrados no código; monitoramento de envio requer integração futura.

### Testes

- Toda regra de negócio significativa exige teste automatizado.
- Mínimo: preço promocional válido/inválido; totais e mudanças de quantidade de carrinho; snapshot de preço de pedido; transições de estado; idempotência de webhook; eventos duplicados; falhas de cotação/estorno de frete; geração de entrada financeira a partir de pagamento aprovado.
- Antes de considerar a tarefa concluída:

```bash
./vendor/bin/sail test
./vendor/bin/sail pint --test
```

- Se a tarefa alterar frontend assets, também:

```bash
./vendor/bin/sail npm run build
```

### Banco e migrations

- Ler `docs/database.md` antes de criar tabelas.
- Não criar business tables fora do documented naming plan sem atualizar o documento no mesmo change.
- Criar indexes para padrões de acesso storefront/admin.

### Escopo

- Antes de adicionar dependência ou abstração, perguntar: um requisito atual aprovado precisa?
- Não adicionar proativamente: wishlist, reviews, loyalty points, affiliates, product comparison, coupons (já aprovado), multi-warehouse, marketplace sellers, fiscal/NF-e engine, full accounting/ERP.

### Sequência de trabalho

- Seguir `docs/roadmap.md`. Implementar uma vertical slice por vez; não gerar todo o e-commerce numa tarefa.
- Sequência normal: ler AGENTS.md e docs relevantes; inspecionar implementação; implementar apenas a slice solicitada; adicionar/atualizar testes; rodar testes e formatter; resumir arquivos alterados e decisões arquiteturais.

## 7. Pendências de conhecimento

- **Não confirmado no código atual**: comandos agendados `saba:monitor-shipments` e `saba:sync-order-alerts` citados em `docs/monitoramento-envios-notificacoes.md` e no passo a passo de instalação, mas sem classes registradas em `app/Console/Commands/` nem `Schedule::` além de `routes/console.php` (`saba:expire-stock-reservations` e `saba:expire-coupon-reservations`). Requer verificação antes de assumir execução.
- **Homologação de pagamento real pendente**: `docs/payments.md` (estado 21/10/2026) indica que código implementado, **homologação de pagamento real pendente**; `INSTALACAO-ASAAS.md` referenciada mas não presente no repositório.
- **Gateways não implementados**: Efí (planejado); SuperFrete e Correios (planejados); nenhum deles com adapter no código atual.
- **Mercado Pago**: mantém adapter, webhook e conciliação para pagamentos históricos, mas não pode ser selecionado pelo checkout público.
- **Configurações externas não disponíveis no repositório**: credenciais Asaas/Melhor Envio, token Groq, `APP_KEY`, dados de loja em `store_settings`/`payment_integrations`; nunca documentar segredos/tokens.
- **Fila**: runtime usa `database` (ou `redis` via Sail); testes usam `sync` + cache array + sqlite memory.

## Admin UI

The Filament administrative interface follows the SABA design system.

### Layout
- Administrative pages should use the maximum practical content width.
- Index tables must use the full available content area.
- Avoid narrow centered containers on desktop.
- Prefer responsive grids for forms.

### Branding
- SABA red is the primary accent.
- White cards on very light gray backgrounds.
- Graphite/black text.
- Red must not dominate large surfaces.

### Tables
- Full width.
- Subtle borders.
- Compact, readable rows.
- Light table headers.
- Filters/search aligned efficiently.

### Visual consistency
New Filament Resources must follow the same layout and visual conventions. Do not introduce independent visual styles per module.

### Forms / fieldsets — mandatory permanent convention

- Every administrative form must group its fields semantically inside Filament Sections or Fieldsets styled as cards. Even small forms need at least one card; never place fields directly on the page background.
- Use contained components, with white background, a subtle 1px light-gray border, 8–12px radius, comfortable internal padding and consistent vertical spacing. Avoid heavy shadows; inherit the shared admin theme instead of styling each Resource independently.
- Category uses one Section titled “Informações da categoria”, containing name, slug, description, sort order and active status.
- Product uses six Sections: Informações, Mídia, Comercial, Disponibilidade, Transporte and Publicação.
- Inside cards, use responsive grids: one column on mobile and two, three or four on desktop when appropriate. Long descriptions, editors and image uploads span the full row.
- Final form actions may stay outside the cards, immediately below the last card.
- Apply this convention to all existing and future administrative Resources and action forms, including Categories, Products, Banners, Customers, Orders, Settings, Finance and Users. Do not introduce ungrouped fields on the page background.

### Monetary fields — mandatory shared convention

- All admin money inputs must use `App\Filament\Forms\Components\BrazilianMoneyInput`, initially Product cost_price, price and promotional_price. Show an `R$` prefix, dot thousands separator and comma decimal separator with two places.
- Digit entry is in cents: `1` → `R$ 0,01`, `100` → `R$ 1,00`, `129990` → `R$ 1.299,90`. Empty optional values remain null. Use numeric mobile keyboards and reject invalid input.
- The shared field formats integer cents on hydration and parses the mask on dehydration through `BrazilianMoney`. Do not repeat conversion in Resources, Pages or per-module helpers. Actions receive integer cents, never formatted strings or floats.
- Use `BrazilianMoney::display()` for administrative monetary listings. Preserve precision with strings and integer cents; do not use float, parseFloat or floating-point formatting for money.
- Product cost must be >= 0; selling price is required and > 0; optional promotional price must be > 0 and strictly lower than selling price. These rules belong in the existing Catalog validation/domain layer and must return friendly Portuguese field errors.
- Reuse this same input and formatter for future order, cash-flow, shipping, discount and payment amounts; do not implement different monetary masks per module.

## Approved increment — coupons (2026-10-27)

The previously excluded coupon feature is now explicitly approved and implemented. See `docs/coupons.md`. Keep monetary calculations in integer cents, usage accounting transaction-safe, and checkout coupon state on the server. This approval does not authorize a broader promotions or affiliate platform.

## Documentação para operadores (obrigatório)

Toda criação, alteração ou correção de módulo administrativo que mude o uso da loja pelo operador deve ser acompanhada, **na mesma entrega**, pela atualização do módulo Ajuda em português simples e com passo a passo. Não é suficiente informar a alteração apenas na resposta ao desenvolvedor.

- Leia primeiro o formulário/ações efetivamente implementados e documente apenas comportamentos confirmados no código.
- Atualize `resources/help/<topico>.md` (ou crie um novo artigo e registre-o em `config/admin_help.php`).
- Inclua instruções de acesso, campos, exemplos de diferentes segmentos quando pertinente, salvar/publicar, erros comuns e avisos importantes.
- Execute `php scripts/sync-help-articles.php` para sincronizar `app/Filament/Support/BundledHelpArticles.php`. O painel **lê primeiro o texto incorporado nesse PHP**, portanto editar só o Markdown não atualiza o artigo visível.
- Execute a verificação `php scripts/sync-help-articles.php --check` e, quando possível, testes da Ajuda.
- Inclua o artigo atualizado **nos ZIPs incremental e completo** e mencione a mudança na entrega.
- Mudanças estritamente internas, sem efeito sobre a operação dos usuários, não exigem alteração de tutorial.

## Influenciadores (atualização de 2026-11-01)

- Painel privado /influencers com guard 'influencer', identidade visual independente e relatórios escopados pela conta autenticada.
- O cupom permanece a fonte de atribuição; não duplicar pedido, cupom, checkout ou webhook.
- Guardar comissão em centavos e taxa em pontos-base (bps). Base = subtotal dos produtos após desconto, excluindo frete.
- Pagamento confirmado cria previsão, sem aprovar nem transferir Pix automaticamente; o repasse é manual e auditável.
- Atualizar resources/help/influenciadores.md e a cópia BundledHelpArticles ao mudar regras visíveis.

## Deploy entre instalações independentes

- Para atualizar o mesmo código em diferentes lojas, use `php artisan project:clone <destino>` em vez de `cp -R` da instalação inteira.
- O comando deve preservar `.env`, storage/ uploads, sessões, caches do destino, dependências locais, banco e `public/storage` relativo; nunca copie segredos ou apague dados.
- Execute `--dry-run` antes de alterações sensíveis e mantenha backup do código e banco. `migrate --force` e Composer só depois de revisão técnica no destino.
- A Ajuda ao operador e o manual `CLONAR-LOJAS-LEIA-ME.md` devem acompanhar mudanças na instalação ou no comando.
