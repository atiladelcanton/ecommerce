## Para o operador: começar ou pausar a coleta

Abra **Analytics → Configurações** com permissão de gerenciamento. Confira **Coleta técnica** e **Coleta efetiva**. Ative a opção da loja e clique em **Salvar configurações** se o servidor estiver habilitado. A coleta ainda exige que cada visitante aceite **Análise** e tenha identidade válida. Recusar ou revogar não impede compras e interrompe novos registros autorizados; não apaga automaticamente dados anteriores. Se apenas a loja foi desativada, você pode religá-la no painel; se a chave técnica estiver desligada, acione o responsável pelo servidor.

## Para o operador: entender cada opção

| Opção | Efeito |
|---|---|
| Excluir administradores | Se ligada, não registra administradores logados na vitrine. Para testar, use outra janela ou perfil sem login administrativo. |
| Ignorar robôs conhecidos | Descarta navegadores identificados como robôs, por exemplo pela identificação informada pelo navegador. Não identifica toda automação. |
| Monitorar tempo ativo | Controla eventos de medição de tempo ativo. Páginas, buscas e outros eventos continuam habilitados independentemente dessa opção. |
| Provedor de geolocalização | Desativado ou Cloudflare, quando autorizado no servidor. Se o servidor já autoriza Cloudflare, selecione Cloudflare e clique em **Salvar configurações**; a opção pode continuar como Desativado até isso ser feito. Sem origem confiável, o relatório fica sem localização, mesmo com o provedor selecionado. |
| Inatividade da sessão | Minutos sem atividade para uma nova sessão (padrão 30, faixa 5 a 120). Alterar afeta o agrupamento futuro. |
| Intervalo de envio / tamanho do lote | Segundos entre envios do coletor (15, faixa 5 a 60) e limite de eventos por envio (20, faixa 1 a 20). Não configuram a frequência do relatório. |
| Amostragem do tempo ativo | Segundos entre medições do navegador (60, faixa 15 a 90), quando habilitado. Não é duração mínima de visita. |
| Brutos / consolidados | Eventos de origem: 90 dias (30 a 365). Fatos usados em relatórios: 24 meses (6 a 36). Reduzir pode apagar dados no próximo expurgo; aumentar não recupera dados apagados. Não afeta pedidos e pagamentos. |
| Janela de abandono | Horas de espera antes de estimar abandono (24, faixa 1 a 168). Não altera reserva de estoque nem prazo de pagamento. |

Esta tela tem opções e estado técnico, não gráficos, tabela de vendas nem filtros de período. Configurações salvas valem para novas medições; consolidados continuam seguindo a rotina de cerca de 15 minutos. Para testar, salve, pesquise em navegador consentido separado e observe [Tempo real](?topico=analytics-tempo-real) e [Diagnóstico](?topico=analytics-diagnostico).

## Para o administrador do servidor

`ANALYTICS_ENABLED` é a chave técnica. Em emergência, desligue-a no ambiente do servidor e atualize o cache de configuração. Para capturar localização, `ANALYTICS_GEOLOCATION_PROVIDER=cloudflare` precisa estar ativo no servidor, o cache de configuração atualizado e a opção Cloudflare salva no painel. Cloudflare exige origem confiável: peer direto em faixas oficiais ou cabeçalho `X-Analytics-Origin` com segredo; a mera existência de `CF-Ray` ou `TRUSTED_PROXIES` não basta. Em hospedagem que restaura o IP do visitante, use o cabeçalho com segredo. Não exponha segredos nem copie credenciais para a Wiki ou para chamados. Valide o Scheduler e a configuração em `docs/analytics-maintenance.md`.
