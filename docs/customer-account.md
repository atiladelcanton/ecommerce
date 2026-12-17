# Área do cliente

A loja possui um guard separado `customer`, independente dos usuários administrativos do Filament.

## Fluxo

- O cliente pode comprar como visitante.
- Ao criar uma conta na mesma sessão e com o mesmo e-mail do checkout, pedidos visitantes daquela sessão são vinculados à conta.
- Pedidos feitos enquanto autenticado recebem `customer_id` automaticamente.
- A área `/minha-conta` mostra histórico e acompanhamento dos pedidos do cliente autenticado.
- A tela de acompanhamento usa Livewire com atualização periódica e nunca consulta pedidos de outro cliente.

## Status de pedido

`pending`, `confirmed`, `processing`, `shipped`, `delivered`, `cancelled`.

A tela de acompanhamento exibe timeline, pagamento, endereço, itens e rastreio quando disponível.

## Retomada de pagamento

- Minha conta, Meus pedidos, acompanhamento, confirmação e situação do pagamento usam `DescribeOrderPaymentAction` para decidir se o botão **Pagar pedido** aparece.
- O botão só aparece para pedido aberto, com frete/total definidos e sem revisão financeira bloqueante, cotação pendente ou pedido em análise de pré-venda.
- `ResumeOrderPaymentAction` reutiliza o checkout Asaas pendente quando a URL ainda é válida no ambiente/integração atuais. Para cobrança vencida, cancela primeiro a sessão remota e só então cria outra tentativa; se o cancelamento falhar, a loja precisa conferir no Asaas.
- O acesso ao POST `/pedido/{number}/pagamento/tentar-novamente` exige conta proprietária, hash de sessão do checkout ou token de retorno; pedidos de terceiros retornam 404.
