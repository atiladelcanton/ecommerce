## Entender a origem geográfica

Abra **Analytics → Localização** ao planejar entrega, campanhas regionais ou eventos presenciais. Os cartões mostram sessões com país reconhecido, sessões sem localização, cobertura geográfica (sessões com país ÷ total) e conversão por sessão. País conhecido não garante estado ou cidade. Os rankings de país, estado/região e cidade resumem sessões, visitantes, conversão e receita dos agrupamentos conhecidos; a conversão é de sessões selecionadas que compraram, não uma taxa da população da cidade.

## Usar os recortes

Para descobrir de quais cidades vêm as visitas, mantenha o período amplo e consulte o ranking **Cidades**. Depois combine **País + Estado**, por exemplo BR e SP, ou **Cidade + Campanha** para estudar uma divulgação local. Veja [os filtros compartilhados](?topico=analytics#filtros-e-combinacoes). Compare o tamanho do grupo antes de decidir: 1 compra em 2 sessões não torna aquela cidade melhor que outra com 20 compras em 100.

## Por que a cidade é desconhecida?

Dependemos de Cloudflare autorizado no servidor e selecionado nas Configurações, além de uma origem reconhecida pelo servidor. VPNs e redes intermediárias também podem reduzir a precisão. A localização não é endereço de entrega nem GPS; não há mapa, rua ou IP no relatório. Se o ranking estiver vazio, confira cobertura e [Diagnóstico](?topico=analytics-diagnostico): a seção de geolocalização mostra se os cabeçalhos chegaram, se a origem foi confiável e se a sessão foi gravada com país, estado e cidade. Dados novos aparecem após consolidação, normalmente em até um ciclo de 15 minutos.
