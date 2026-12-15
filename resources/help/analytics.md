## Comece pelo objetivo

No painel, abra **Analytics** para medir a jornada consentida na loja. Pelo menu **Ajuda e tutoriais → Analytics**, escolha um guia. Em qualquer tela do Analytics, o botão **Ajuda desta tela** abre o artigo correspondente. Os guias não concedem permissões: relatórios e diagnóstico exigem acesso de leitura; Configurações exige permissão de gerenciamento.

- Para entender volume e comportamento: [Visão geral](?topico=analytics-visao-geral), [Tempo real](?topico=analytics-tempo-real), [Público](?topico=analytics-publico), [Aquisição](?topico=analytics-aquisicao), [Localização](?topico=analytics-localizacao) e [Tecnologia](?topico=analytics-tecnologia).
- Para melhorar a vitrine e vender: [Navegação](?topico=analytics-navegacao), [Pesquisas](?topico=analytics-pesquisas), [Produtos](?topico=analytics-produtos), [Eventos](?topico=analytics-eventos), [Conversão](?topico=analytics-conversao) e [Retenção](?topico=analytics-retencao).
- Para verificar a operação: [Configurações](?topico=analytics-configuracoes) e [Diagnóstico](?topico=analytics-diagnostico).

## Período e comparação

As datas incluem o primeiro e o último dia, no fuso da loja (horário de Brasília, configuração padrão). **Hoje** conta desde a meia-noite até o que já foi consolidado. **Ontem** seleciona o dia anterior. **Últimos 7, 15, 30 ou 90 dias** incluem hoje; por exemplo, no dia 15, os últimos 7 dias começam no dia 9. **Mês atual** vai do dia 1 até hoje; **Mês anterior** usa todo o mês civil anterior. No **Personalizado**, escolha início e fim; datas futuras não são incluídas e o recorte tem limite de 730 dias, sem garantia de que todo esse histórico ainda exista.

**Comparar com período anterior** usa os mesmos filtros e o intervalo imediatamente anterior com o mesmo número de dias. Por exemplo: de 9 a 15, compare com 2 a 8. Não é necessariamente o mês anterior. A caixa de comparação mostra visitantes, sessões e ocorrências; alguns cartões mostram também a variação percentual. Sem base comparável, aparece um traço (`—`) ou não há variação. Atenção: hoje pode estar incompleto, enquanto o dia anterior já terminou.

## Filtros e combinações

As telas consolidadas compartilham os filtros abaixo. O início é **Últimos 30 dias**. Clique em **Aplicar filtros** e use **Limpar filtros** para voltar ao padrão. Opções de dimensões vêm dos valores já observados; as de produto/categoria vêm do catálogo. Listas e rankings têm limites: nem todo valor histórico precisa aparecer como opção. Tempo real, Configurações e Diagnóstico não usam esses recortes.

| Filtro | O que muda e como usar |
|---|---|
| Origem (canal) | Classificação da sessão: direto/desconhecido, busca orgânica, busca paga, campanha paga, redes sociais, e-mail, referência ou outros, conforme dados disponíveis. Ex.: escolha **Redes sociais** para comparar esse tráfego. Não há um seletor separado para domínio de referência. |
| Mídia | Valor UTM de mídia, como `cpc` ou `email`. Não é sinônimo de canal. Combine com **Campanha** para analisar somente a mídia usada na promoção. |
| Campanha | Nome UTM recebido no acesso, como `volta-as-aulas`. Combine com **Origem** ou **Mídia**. Links sem o parâmetro não entram nesse recorte; não há filtro separado para `utm_source` (disponível no relatório Aquisição). |
| País, Estado e Cidade | Localização conhecida da sessão. País usa código (ex.: BR), estado usa o código registrado e cidade o nome registrado. Combine país/estado para evitar confundir cidades homônimas. Só traz sessões com os valores escolhidos. Esses filtros não usam endereço de entrega. |
| Dispositivo | Tipo reconhecido, como computador, celular e tablet. Combine **Celular** com campanha para saber se ela atrai público móvel. A classificação pode ser desconhecida. |
| Navegador | Família identificada (ex.: Chrome). Combine com dispositivo para investigar um problema de navegação; o sistema operacional aparece em Tecnologia, mas não é um filtro separado. |
| Produto | Restringe eventos com esse produto associado e vendas com o item correspondente. Use em Produtos e Conversão. Não transforma uma busca genérica, uma visita à home ou uma cotação sem ID em evento desse produto. |
| Categoria | Restringe eventos com essa categoria e itens vendidos de produtos associados. Combine com Produto somente quando fizer sentido. A categoria comercial consultada pode mudar após uma reorganização do catálogo. |
| Evento | Escolhe um tipo, como Visualização de página ou Busca sem resultado. Afeta a população de sessões e as ocorrências; uma tabela de outro tipo pode ficar vazia. Em Pesquisas, selecionar **Busca sem resultado** restringe inclusive o denominador: 100% nesse recorte não é a taxa geral. |

Os filtros combinados são cumulativos. Origem, tecnologia e geografia usam a sessão original; vendas e eventos podem ocorrer depois do início da sessão. Os totais de visitas e de eventos podem, por isso, usar datas diferentes. Exemplos: **Celular + Campanha** em Aquisição, **BR + SP** em Localização, **Produto + Últimos 30 dias** em Produtos. Limpe filtros de evento/produto/categoria quando quiser medir toda a jornada, não só ocorrências marcadas. Clique no título de uma coluna para ordenar as linhas retornadas, novamente para inverter, e use a paginação no final da tabela. A ordenação não inclui itens fora do ranking consultado.

## Glossário com exemplos

| Indicador | Significado e exemplo ilustrativo |
|---|---|
| Visitante único | Identidade consentida, contada uma vez no recorte. Uma identidade que acessou na segunda e na terça continua sendo uma, não duas. Não equivale a pessoa física: dois navegadores podem gerar duas identidades. |
| Visitante novo / recorrente | Novo: primeira visita observada no intervalo. Recorrente: já aparece antes no histórico disponível. O expurgo pode ocultar visitas antigas. |
| Sessão / visualização | Sessão é uma visita agrupada pela inatividade configurada. Visualização é uma página vista. Uma identidade pode fazer 2 sessões e abrir 5 páginas; os três totais seriam 1, 2 e 5. |
| Visitante ativo recentemente | Identidade com atividade registrada nos últimos cinco minutos. Não prova que a pessoa ainda está olhando a tela. |
| Engajamento | Sessão engajada: ao menos duas páginas, 10 segundos ativos observados ou compra elegível no recorte. Taxa = sessões engajadas ÷ sessões. 30 de 50 = 60%. |
| Tempo médio de engajamento | Soma do tempo ativo medido ÷ sessões, e não o tempo total com a aba aberta. 120 segundos em 6 sessões = 20 segundos por sessão. |
| Taxa de rejeição / páginas por sessão | Rejeição = sessões não engajadas ÷ sessões. Se 30 de 50 engajaram, rejeição é 40%. 100 páginas em 50 sessões = 2 páginas por sessão. |
| Origem / canal / referrer | Canal é a classificação da origem, como redes sociais. Referrer é o domínio de referência quando detectado, não o endereço completo da página. Direto/desconhecido não significa necessariamente URL digitada. |
| Campanha UTM | Etiquetas no link divulgado. `utm_campaign` identifica a campanha, `utm_medium` a mídia e `utm_source` a plataforma/origem declarada. Ex.: `inverno`, `cpc`, `google`. |
| Impressão / clique / CTR | Impressão de banner é exibição observada; clique é a interação registrada. CTR = cliques ÷ impressões × 100 (10 ÷ 200 = 5%). O relatório mostra ocorrências, **não** um CTR pronto nem necessariamente por banner. Não divida cliques de WhatsApp por impressões de banner. |
| Conversão / taxa | Sessões ou visitantes do recorte que compraram ÷ suas respectivas bases. 4 sessões convertidas de 80 = 5%, mesmo se uma fez dois pedidos. Em Produtos a base são pares produto/sessão com visualização, e a compra deve ocorrer depois. |
| Pedido criado / pagamento aprovado | Pedido criado indica registro da intenção, inclusive aguardando frete/pagamento. Só aprovação elegível em produção conta como compra atribuída. |
| Receita atribuída / ticket médio | Total comercial dos pedidos aprovados atribuídos no recorte, antes de estornos; ticket = receita ÷ pedidos. R$ 500 em 5 pedidos = R$ 100. O Financeiro tem outra finalidade e inclui operações sem atribuição. |
| Valor dos itens / receita líquida | Com o recorte de produto ou categoria, soma-se o valor histórico dos itens, sem frete e antes de desconto do pedido: 2 itens de R$ 100 = R$ 200, ainda que o cliente tenha usado cupom de R$ 20. Não é receita líquida ou margem. |
| Abandono de carrinho / checkout | Estimativa entre sessões com adição/início já fora da janela de espera: sem pedido posterior observado ÷ base madura. 8 sem pedido entre 20 = 40%. Não rastreia cada carrinho; pedido criado e pendente não é abandono automaticamente. |
| Coorte / retenção D1, D7 e D30 | Coorte é o grupo da semana da primeira visita observada. Retenção é retorno no dia exato após essa visita. Em uma base madura de 50 visitantes, 5 voltaram no sétimo dia: D7 = 10%. Não é retorno acumulado até o dia 7. |
| Recompra | Clientes cadastrados com dois ou mais pedidos atribuídos ÷ cadastrados com algum pedido atribuído no período. 3 de 15 = 20%. Não mede retorno para navegar, não inclui convidados. |

## Zero, desconhecido e atualização

**0** significa que não se observou nenhuma ocorrência no recorte, não que ela seja impossível. **Desconhecido** indica que um atributo (por exemplo, cidade) não foi identificado. **`—`** indica base ou informação indisponível, como D30 numa coorte recente. Fatos são atualizados normalmente a cada 15 minutos; Tempo real consulta os cinco minutos recentes e atualiza a tela a cada 30 segundos quando visível. Diferenças entre eles são esperadas. Revise consentimento, filtros e [Diagnóstico](?topico=analytics-diagnostico) antes de concluir que a loja não teve visitas.
