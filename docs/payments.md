# Meios de Pagamento — Asaas Checkout

Estado do repositório em 21/10/2026. Código implementado, **homologação de pagamento real pendente**. Leia `INSTALACAO-ASAAS.md` antes de implantar.

## Providers

- O `PaymentGatewayRegistry::active()` seleciona somente integrações `asaas` ativas no ambiente correspondente: aplicação em `production` usa a integração `production`; demais ambientes usam `sandbox`. `mercado_pago` mantém adapter, webhook e conciliação para **pagamentos históricos**, mas não pode ser selecionado pelo checkout público. A migration incremental desativa os registros antigos de Mercado Pago.
- Asaas só é considerado configurado para novas compras quando há API Key, webhook secret com pelo menos 32 caracteres e pelo menos um meio habilitado (`Pix` ou `Cartão de crédito`). Integração ativa porém incompleta não faz fallback para fake.
- `ResolvePaymentAvailabilityAction` centraliza a disponibilidade usada pelo resumo do checkout, pelo bloqueio de criação de pedido/reservas e pela resposta da UI. Quando indisponível, o checkout não cria pedido, não reserva estoque nem cupom; fluxos de frete sob consulta continuam preservados.
- Em ambientes local/testing/development, `FakePaymentGateway` permanece disponível apenas quando `PAYMENT_GATEWAY=fake` e não há Asaas ativo. Produção nunca permite fake, inclusive na aprovação de pagamento demo. Nunca há fallback fake em produção.
- `AsaasGateway` usa Laravel HTTP Client, `access_token`, `User-Agent`, URL sandbox/produção independente e `POST /v3/checkouts`. Exibe somente a URL oficial `https://asaas.com/checkoutSession/show?id=...`.
- Quando houver `customerData`, o `PayOrderAction` repassa o snapshot de `order_addresses` ao adapter Asaas. Os campos `address`, `addressNumber`, `postalCode` e `province` são preenchidos com logradouro, número, CEP normalizado e bairro; complemento é opcional. `city` exige código IBGE e não deve receber o nome da cidade armazenado no pedido. Erros de validação HTTP 400 registram somente códigos e campos, sem dados pessoais.
- `billingTypes`: PIX/CREDIT_CARD. `chargeTypes`: DETACHED e opcional INSTALLMENT. `minutesToExpire`: de 10 até 1440 minutos. Totais do domínio são centavos inteiros, convertidos com representação decimal exata para o JSON numérico do Asaas; não se utiliza float em cálculos financeiros.
- Credenciais criptografadas em `payment_integrations` por provider/ambiente. Configuração via `Filament/Pages/PaymentMethods` e `UpdateAsaasIntegrationAction`.

## Segurança e reservas

DEV-06 grava preparação antes da cobrança. Na DEV-05, pagamento tardio tenta recuperar capacidade de forma transacional; se não puder, `needs_review` e o bloqueio no pedido separam recebimento financeiro de autorização operacional. Veja o [procedimento de resolução](commercial-launch.md#dev-05-pré-venda).

1. `PayOrderAction` cria um `Payment` PENDING com uma operação local, segura a reserva `payment_hold=true`, grava a intenção e chama o provider **fora de transação SQL**.
2. Timeout, HTTP 5xx, rate limit ou resposta inconclusiva deixam a cobrança e o estoque pendentes; NÃO é feito retry automático do POST Asaas, pois não há garantia oficial documentada de idempotência nessa criação. Caso remoto confirmado pelo webhook pode recuperar a intenção local.
3. Uma rejeição de validação definitivamente sem checkout libera reserva; nenhum segredo ou payload de cliente é exibido na loja ou registrado em log.
4. Webhook `POST /webhooks/payments/asaas` verifica o segredo via header `asaas-access-token` e `hash_equals`, armazena evento único com payload mínimo e enfileira processamento.
5. `ProcessAsaasCheckoutEventAction` verifica `checkout.id`, ambiente, `externalReference` quando presente, `items` e total exato em centavos; `CHECKOUT_PAID` aprova pagamento e consome a reserva uma só vez. Eventos duplicados ou atrasados não repetem a baixa nem regridem aprovado.
6. `CHECKOUT_EXPIRED` / `CHECKOUT_CANCELED` libera a reserva apenas quando autenticamente confirmado. Prazo local decorrido **não** libera estoque. O scheduler assinala a necessidade de revisão de cobranças sem evento terminal.
7. Operador pode solicitar cancelamento remoto da sessão com `CancelAsaasCheckoutAction`, sem liberar estoque até o webhook. Reembolsos e chargebacks são etapas ainda não integradas.
8. A área do cliente reutiliza a mesma sessão pendente enquanto a URL Asaas for válida. `DescribeOrderPaymentAction` centraliza a elegibilidade e `ResumeOrderPaymentAction` usa lock `payment-resume:{order_id}` para impedir cliques simultâneos. Cobrança vencida localmente só é substituída depois de `POST /checkouts/{id}/cancel` retornar 2xx; nesse caso o pagamento antigo vira `cancelled`, libera estoque/cupom e `PayOrderAction` cria a nova tentativa com o preço histórico. Falha ou resultado incerto no cancelamento mantém a cobrança antiga, marca `needs_review` e **não** cria nova cobrança.
9. Revisão local recuperável é somente o timeout do scheduler (`Payment::ASYNC_TIMEOUT_REVIEW_REASON`) em pagamento pendente com `external_id` remoto e `expires_at` vencido. Evento terminal `CHECKOUT_CANCELED`/`CHECKOUT_EXPIRED` limpa essa marca; outras revisões bloqueiam a retomada até atendimento da loja.

## Testes

`tests/Feature/Payment/CheckoutPaymentAvailabilityTest.php` cobre disponibilidade do checkout, isolamento produção/sandbox, bloqueio de fake em produção, configuração incompleta, meios habilitados e ausência de pedido/reserva quando indisponível. `tests/Feature/Payment/AsaasCheckoutTest.php` cobre seleção do provider, criação com valor exato, reserva após 24h, assinatura, idempotência da aprovação, expiração e divergência de valor. Testes antigos de MP mantêm um **override somente em testing** para exercitar o adapter histórico, sem disponibilizá-lo ao comprador.

**Não executar `migrate:fresh` na loja existente.** Consulte `INSTALACAO-ASAAS.md` para implantação e configurações.
