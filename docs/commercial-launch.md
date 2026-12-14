# Lançamento comercial

## DEV-04: aviso de lançamento

Ligado ao produto ativo **Em breve**, sem variante, login ou compra. POST web com CSRF e seis tentativas por minuto por visitante (IP para anônimos). A confirmação não distingue duplicados; o registro original e seu eventual cancelamento são preservados. `launch-v1` identifica o texto da manifestação. Alterações futuras de finalidade exigem uma nova versão e avaliação do responsável.

O painel usa a permissão administrativa específica `launch_interests` (incluída no acesso pleno, não no Operacional). A lista oferece busca, filtros e contagem dos resultados. O CSV usa os filtros da lista, neutraliza fórmulas e deve ser tratado como arquivo com dados pessoais. Antes da primeira notificação, configure `APP_URL` público HTTPS, remetente/transporte e worker da fila `default`. Revise política e contato. Não use a fila síncrona em produção.

O disparo manual percorre lotes de até cem IDs. O job verifica disponibilidade, faz uma atualização atômica da tentativa e verifica cancelamento antes de chamar o transporte. O cancelamento é por link assinado com confirmação POST (ou pelo atendimento, após verificação de identidade, antes do envio). Uma mensagem já entregue ao transporte não pode ser revogada. `sent_at` indica aceitação pelo transporte, não entrega final. Uma falha observada admite novo disparo manual. Em timeout, o provedor pode já ter aceitado; consulte-o antes de repetir. Se o worker cair após assumir a tentativa, o estado fica em processamento e não é reenviado automaticamente. Não há garantia exatamente-uma-vez fora do banco.

Proposta de retenção, sujeita à aprovação: excluir pendentes após 12 meses ou encerramento definitivo do lançamento, o que ocorrer primeiro; eliminar enviados e cancelados até 90 dias após envio/cancelamento. Tratar falhas/processamentos inconclusivos no mesmo ciclo e incluir exportações e backups na decisão. Nesta versão não há expurgo automático nem rotina administrativa de exclusão em lote. Não habilitar a captação sem aprovar e operacionalizar o descarte.

## DEV-06: produção e expedição

O padrão da loja e o valor opcional do produto aceitam de 0 a 365 dias úteis; produto sobrescreve o padrão, sem prazo por variante. Sob encomenda sem prazo positivo permanece visível, mas não é comprável. Não se inventam valores para o legado. Em remessa única, aplica-se `max` para itens em paralelo quando todos têm valor conhecido, não soma. Sem um item configurado, o consolidado permanece nulo e os prazos conhecidos continuam visíveis por item. O checkout compara os valores apresentados com os revalidados no servidor antes de reservar ou cobrar. Para cotação assistida, o snapshot de preparação nasce na solicitação; a aceitação posterior confirma o frete, não recalcula preparação. Não muda reservas, cupons, estados ou prazos históricos de transporte.

Não há calendário de expedição/feriados. A retirada e o significado de `local_pickup.ready_days` foram preservados. Carrinhos com preparação positiva ou pré-venda não oferecem retirada; evoluir esse comportamento fica fora do escopo. Na NOKTAR, desative a retirada em **Configurações → Meios de Entrega**; a aplicação não desativa o recurso de outras operações.

## DEV-05: pré-venda

Configure a modalidade em **Catálogo → Produtos → Disponibilidade**. Início e fim são opcionais, no fuso da aplicação; fim é exclusivo e a expedição estimada por data é obrigatória. Informe limite positivo ou marque capacidade ilimitada explicitamente. O pool `preorder` nas reservas é compartilhado pelas variantes, independente do estoque físico. Escritas bloqueiam o produto antes da leitura atual da capacidade no MySQL. Editar a janela e o limite não reinicia o consumo; o limite não pode ficar abaixo do comprometido.

A reserva inicial dura 24 horas; publicar cotação não altera seu vencimento. Uma cotação ainda válida pode ser aceita depois do encerramento somente com capacidade originalmente reservada e ainda válida. Enquanto a janela estiver aberta, a capacidade expirada pode ser revalidada; após o fim, não se gera nova cobrança sem reserva. Uma cobrança Asaas ativa mantém o hold até resolução terminal do provedor, mesmo após o prazo local.

Um pagamento tardio autenticado pode recuperar capacidade para o pedido existente (mesmo com vendas encerradas), desde que a data contratada ainda seja válida, a oferta mantenha as condições necessárias e haja saldo. Sem saldo, a aprovação financeira é registrada e a operação permanece bloqueada: o cliente vê que o pagamento foi identificado e está em análise. Em **Vendas → Pedidos**, um usuário com permissão de Meios de pagamento pode tentar comprometer a capacidade novamente. Para cancelados pagos não expedidos, a capacidade só é devolvida após registrar a tratativa financeira externa com referência, motivo e responsável. O registro não executa nem simula reembolso no Asaas. Havendo cobranças concorrentes, o sistema bloqueia a resolução simples para conferência financeira.

Cada item guarda modalidade e a data contratada. A remessa única respeita a maior data da pré-venda e a preparação dos demais itens em paralelo. O prazo de preparação já embutido na pré-venda não é somado novamente, nem confundido com transporte. A notificação manual de lançamento pode usar uma pré-venda elegível, sem envio automático.
