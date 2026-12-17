## Como a loja recebe pagamentos

A integração operacional configurável do projeto é o **Asaas**, com **checkout hospedado** e pagamento por **Pix** e/ou **cartão de crédito**, conforme opções ativadas e disponibilidade da conta. O comprador é encaminhado ao fluxo do gateway. O SABA acompanha o resultado por **webhooks validados**, e não apenas pelo retorno da página do navegador.

## Configurar no administrativo

1. Abra **[Configurações → Meios de Pagamento](/admin/payment-methods)**.
2. Escolha **Sandbox** para testes ou **Produção** para vendas reais. As contas e chaves são independentes.
3. Informe **API Key** correspondente ao ambiente.
4. Informe **Token de autenticação dos Webhooks**, com pelo menos 32 caracteres, **idêntico** ao cadastrado no webhook no Asaas.
5. Ajuste **Validade do checkout** (entre 10 e 1440 minutos) e **Parcelamento máximo** (1 a 21, sujeito às regras comerciais do Asaas).
6. Escolha habilitar **Pix**, **Cartão de crédito** ou ambos.
7. Salve e clique **Testar conexão salva**.
8. Configure no Asaas a URL exibida pelo SABA e os eventos listados no quadro do formulário.
9. Só então marque **Ativar Asaas no checkout**, salve e faça um teste ponta a ponta.

## Ambientes e disponibilidade no checkout

- **Produção usa somente a integração Produção.** A configuração Sandbox fica para testes em ambiente de desenvolvimento/homologação e não é utilizada em vendas reais, mesmo que esteja ativa.
- Para aceitar compras, o Asaas precisa estar **Ativo**, com **API Key** preenchida, **Token de autenticação dos Webhooks** com pelo menos 32 caracteres e pelo menos um meio marcado (**Pix** ou **Cartão de crédito**).
- Se faltar algum desses itens, o checkout mostra **Pagamento indisponível** e impede a finalização sem criar pedido, reservar estoque ou reservar cupom. Corrija a configuração em **Meios de Pagamento**, salve e teste novamente.
- O checkout exibe somente os meios marcados na configuração. O pagamento é concluído no ambiente seguro do Asaas; voltar ao site não aprova a compra.
- O pagamento simulado aparece apenas em desenvolvimento/testes. A loja em produção nunca oferece cobrança de teste.

Se o checkout continuar indisponível, confira se o Asaas está ativo, qual ambiente está configurado, se a API Key está preenchida, se o token tem pelo menos 32 caracteres e se há Pix ou cartão marcado.

## Eventos Asaas esperados pelo sistema

O quadro do administrativo informa a URL exata do webhook, além dos eventos **CHECKOUT_CREATED**, **CHECKOUT_PAID**, **CHECKOUT_CANCELED**, **CHECKOUT_EXPIRED**, **PAYMENT_CONFIRMED**, **PAYMENT_RECEIVED**, **PAYMENT_OVERDUE** e **PAYMENT_REFUNDED** (**PAYMENT_CREATED** é opcional). Configure **todos os eventos indicados** e o mesmo token nos dois sistemas.

- O token do webhook é diferente da API Key e deve ter pelo menos 32 caracteres.
- Se a mesma conta Asaas também atende outra loja ou sistema, cadastre um webhook separado para esta loja, com a URL e o token do SABA. Eventos de checkouts de outra aplicação são ignorados sem alterar nem gravar dados desta loja.
- O SABA confere o pagamento tanto pelos eventos de checkout quanto pelos eventos de cobrança. Um pagamento confirmado é aplicado uma única vez mesmo que cheguem notificações repetidas.
- Um **estorno/chargeback** notificado pelo Asaas não devolve estoque automaticamente: o pagamento e o pedido ficam sinalizados para conferência manual.
- Além dos webhooks, o sistema consulta periodicamente pagamentos pendentes no Asaas (somente leitura, a cada 10 minutos) e oferece o comando `php artisan saba:payments:reconcile {número-do-pedido} [--dry-run]`. Nenhuma dessas conferências cria nova cobrança.

## Frete sob consulta: quando a cobrança começa?

Ao solicitar uma cotação, o cliente **não paga ainda**, e o total não está pronto. O administrador publica o frete, o cliente revisa os valores e clica **Aceitar frete e ir para pagamento**. Só nesse momento o sistema pode preparar o checkout hospedado do Asaas.

O sistema registra uma tentativa de pagamento e reutiliza a mesma tentativa enquanto ela estiver pendente. Não gera uma segunda cobrança por cliques repetidos. O Asaas deve informar o resultado oficial por webhook; voltar do navegador ou clicar em “pagar” não aprova a venda.

**Webhook e fila:** o Asaas envia eventos para a URL pública da loja, mas os eventos são processados pela fila Laravel. Quando `QUEUE_CONNECTION=database`, é necessário manter **`php artisan queue:work`** em execução (por exemplo, via Supervisor) e o agendador **`php artisan schedule:run`** a cada minuto. Se o worker parar, a cobrança pode aparecer como paga no Asaas, mas ainda pendente na loja. Não é necessário Redis.

**Checkout com resultado incerto:** uma falha de rede pode acontecer depois de o Asaas ter recebido o pedido de criação. Nessa situação o sistema mantém a cobrança em revisão e **não repete o POST automaticamente**. O administrador deve conferir a cobrança no painel Asaas e resolver a pendência antes de oferecer nova tentativa. Isso evita cobrança duplicada.

Para ambiente local/Sandbox, configure uma URL HTTPS de teste acessível externamente. O webhook e o retorno do Asaas não funcionam plenamente em `http://localhost` sem túnel HTTPS.

## Cliente retomando o pagamento

Na área **Minha conta**, em **Meus pedidos** e no acompanhamento, o cliente pode clicar **Pagar pedido** quando o pedido estiver aberto e sem bloqueio de frete ou revisão financeira.

- Se a cobrança ainda estiver válida, o sistema reaproveita o mesmo checkout do Asaas, sem criar outra cobrança.
- Se a cobrança anterior venceu, o sistema primeiro consulta o Asaas. Se o pagamento já tiver sido confirmado, ele aplica a confirmação ao pedido sem criar outra cobrança. Se não houver pagamento confirmado, tenta cancelar a cobrança antiga e só depois gera uma nova cobrança para o mesmo pedido, mantendo o valor registrado na compra.
- Se a consulta ou o cancelamento da cobrança antiga não for confirmado, o sistema **não** cria outra cobrança e sinaliza o pagamento para revisão. Confira a cobrança no painel Asaas (ou use **Conferir no Asaas**) antes de orientar o cliente.
- Pedido em análise de pré-venda, aguardando cotação de frete ou com outra revisão financeira não mostra o botão de pagar.

## Como verificar o pagamento de um pedido

1. Abra **[Pedidos](/admin/orders)** e encontre a compra.
2. Veja o status operacional e o **status do pagamento**, que são conceitos separados.
3. Consulte o histórico do pedido e dados de pagamentos.
4. Se o comprador afirma que pagou, mas o pedido ainda consta recebido, confira a transação na conta Asaas, a entrega/validação do webhook e, em **Meios de Pagamento → Últimas cobranças Asaas**, use **Conferir no Asaas** na cobrança pendente. Essa ação apenas consulta o provedor e aplica a confirmação, se existir; não cria nova cobrança.
5. Não altere manualmente o status para Pago sem confirmação autoritativa do gateway.
6. Se a confirmação existir no Asaas mas não aparecer na lista administrativa, verifique se o worker da fila (`php artisan queue:work`) e o agendador (`php artisan schedule:run`) estão rodando.

## Cancelamento e revisão

Em **Meios de Pagamento → Últimas cobranças Asaas** aparecem cobranças e sinalizações como **Requer revisão**. Para cobranças pendentes elegíveis com checkout identificado existem as ações **Conferir no Asaas** (consulta o status atual sem criar cobrança) e **Solicitar cancelamento** (pede o cancelamento remoto ao Asaas).

> **Solicitar cancelamento não significa cancelar instantaneamente nem liberar estoque/cupom.** O sistema aguarda confirmação definitiva do Asaas. **Cancelar um pedido não é automaticamente reembolso**. O estorno/reembolso, quando aplicável, deve ser tratado como procedimento financeiro próprio e confirmado no Asaas.

### Pré-venda paga em revisão

1. Em **Vendas → Pedidos**, abra o pedido e confira o aviso **Pré-venda em revisão financeira**. O recebimento do pagamento não autoriza a preparação, emissão de etiqueta, envio ou retirada enquanto a revisão estiver aberta.
2. Com a permissão **Configurações — Meios de pagamento (Asaas)**, use **Tentar recuperar capacidade** enquanto o pedido estiver em **Pedido recebido**. Nenhuma nova cobrança será feita. Se não houver unidades suficientes, o pedido continua em revisão.
3. Se a venda não puder ser atendida, use **Cancelar pedido**. A capacidade de uma pré-venda paga permanece retida até a conclusão da tratativa financeira. Confira também se há etiqueta ativa; o cancelamento comercial não cancela a etiqueta.
4. Após concluir a tratativa fora da loja, volte ao pedido cancelado, use **Registrar resolução financeira externa** e preencha **Referência externa** (por exemplo, o número do comprovante) e **Motivo**. Use a mesma permissão de pagamentos do passo 2. Não inclua dados de cartão, credenciais ou tokens. O registro libera a capacidade somente se não houve expedição e não há outra cobrança aprovada, pendente ou em revisão.

**Registrar a resolução não pede, executa nem confirma um estorno no Asaas.** Confira o resultado diretamente no meio de pagamento antes de comunicá-lo ao cliente.

## O que ainda não é equivalente a pagamento real?

- **Mercado Pago** aparece como desativado para novas compras, com registros/código anteriores preservados.
- **Efí** não está implementado nesta versão.
- Não confunda checkout simulado ou testes Sandbox com cobrança efetiva de produção.

## Teste mínimo antes de ativar cobranças reais

Valide pagamento aprovado, pagamento cancelado, expiração de checkout, duplicidade de notificação, recuperação após erro e bloqueio de pedidos sem pagamento. Não salve credenciais em notas públicas nem as envie por mensagens sem proteção.
