# Handoff: NOKTAR, lançamento comercial

## Estado do trabalho em 14/12/2026

- Repositório `saba-ecommerce-starter`. O HEAD de referência era `10aab44`. O diff preexistente de DEV-08C/D (privacidade, cookies e assets) foi preservado. DEV-08A/B já estavam no código. Não foi encontrado handoff anterior.
- **DEV-04 implementada/testada, não homologada:** cadastro anônimo em produto Em breve, deduplicação, consentimento, Filament, CSV, cancelamento e job manual. Não ativa compra. Operação e retenção proposta em [commercial-launch.md](docs/commercial-launch.md).
- **DEV-06:** escopo do lançamento implementado para entrega e cotação, aguardando configuração e homologação. Retirada com produção positiva fica no backlog futuro. A desativação de retirada para a NOKTAR é configuração administrativa, não regra de domínio.
- **DEV-05:** implementada e testada, sem homologação comercial. Capacidade de pré-venda independente do estoque, proteção de pagamentos tardios, resolução financeira auditável e snapshots. Ver [regras e procedimentos](docs/commercial-launch.md#dev-05-pré-venda).
- **DEV-02B:** zoom até 2× e visualizador acessível compartilhados pelos cinco templates. Testado com fotos sintéticas no Chromium e toque emulado. Validar em aparelhos físicos e com o catálogo real. Publicar os assets do Vite junto com a Blade; não requer migration ou configuração por loja.

## Código e migrations

- DEV-04: `RegisterLaunchInterestAction`, `QueueLaunchNoticesAction`, `ExportLaunchInterestsAction`, `LaunchInterest`, `SendLaunchNotice`, `LaunchInterestController`, `LaunchInterestResource`/`ListLaunchInterests`, `AdminPermissions`, `routes/web.php`, componentes `launch-interest` e `cancel-launch-interest`. Migration `2026_12_13_000003_create_launch_interests.php`.
- DEV-06: `ProductPreparation`, validação de catálogo e configurações, `GetProductPurchaseDataAction`, `PublicProducts`, `ValidateCartProduct`, `GetCartAction`, `CheckoutPreparationReview`, `CreateInitialOrderAction`, `CheckoutPage`, `QuoteShippingAction`, `ProductMetadata`, modelos `Product`, `StoreSetting`, `Order` e `OrderItem`, duas telas administrativas e views compartilhadas. Migration `2026_12_13_000004_add_preparation_days.php`.
- DEV-05: `PreorderAvailability`, `ManageOrderInventoryAction`, checkout/cotação, regras e verificações Asaas, `ResolvePreorderPaymentAction`, bloqueios nas transições e ações de etiquetas, filtros Filament, views compartilhadas e SEO. Migration `2026_12_14_000001_add_preorder_to_catalog_and_orders.php`. Ajuda de produtos, pedidos e pagamentos sincronizada no painel e nos ZIPs existentes.
- `resources/help/produtos.md` e fallback `BundledHelpArticles.php` sincronizados e incluídos nos dois ZIPs existentes. Os ZIPs históricos não foram reconstruídos como pacotes de deploy desta entrega.

## Evidências e próximos passos

- PHPUnit com SQLite em memória, e-mail array, fila sync/fake e HTTP simulado: 48 testes direcionados, 771 asserções. Abrangem os cinco templates, cadastro/deduplicação, falhas e reprocessamento, preparação, revisão do checkout, cotação e snapshots. A DEV-04 também passou no MySQL 8.4.9 (1 teste, 16 asserções), com schema local exclusivo para testes e dois processos competindo por cadastro e tentativa de envio. O schema descartável foi removido.
- DEV-05 validada em MySQL 8.4.11: dois pedidos de variantes diferentes disputaram a última unidade com snapshots `REPEATABLE READ`; uma única reserva, estoque físico intacto (1 teste, 20 asserções). SQLite cobre checkout, cotações, apresentação, pagamentos tardios, revisão e estorno externo registrado. O conflito de descoberta global foi corrigido renomeando somente o helper privado de `BlogModuleTest`.
- Na comparação controlada com `HEAD` (`10aab44`), os mesmos 16 testes apresentaram erro e as 26 falhas restantes já constavam na base. Os resultados com configuração local também variam conforme o template inicial. Não há homologação de produção; o baseline continua vermelho.
- Build Vite isolado em `/tmp/opencode`, sem substituir assets preexistentes. Não houve homologação visual/comercial, mensagens reais, cobranças, publicação ou alteração de dados de produção.
- Antes de disponibilizar: configurar prazos reais, janela, previsão, capacidade, desligar retirada na NOKTAR e conferir permissões da equipe financeira. Validar fila, remetente e políticas; homologar desktop/mobile, cotação, frete e Asaas sandbox. Preservar CFG-02, CFG-03A/B e QA-01A/B.
