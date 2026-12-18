## Separar coleta, processamento e relatório

Abra **Analytics → Diagnóstico** quando os números não aparecem ou parecem desatualizados. A tela mostra coleta técnica e efetiva, provedor de localização, retenção, volumes brutos e consolidados, último evento recebido, primeira e última data dos fatos, tipos de evento mais comuns e atribuições pendentes. A seção **Geolocalização — última verificação** mostra o provedor no servidor, o provedor administrativo e o efetivo, se os cabeçalhos `CF-IPCountry`, `CF-Region`, `CF-Region-Code` e `CF-IPCity` chegaram, se a origem foi considerada confiável e por quê, o resultado da validação e a última sessão persistida. Esses dados são sanitizados: não exibem IP, coordenadas, cookies, tokens, segredos nem todos os cabeçalhos. Pendências são vínculos ainda não registrados como compra, não uma lista de pagamentos aprovados. Não há filtros por período, gráfico de jornada ou atualização automática; reabra ou atualize a página para conferir novos valores.

## Para o operador: verificar em ordem

1. Se a coleta efetiva está desligada, abra [Configurações](?topico=analytics-configuracoes) e confira também a chave técnica. Use um navegador sem login administrativo, aceite **Análise** e abra um produto ou envie uma busca.
2. Se o último evento recebido não mudou, verifique consentimento, exclusão de equipe, bloqueios de robôs ou do navegador. [Tempo real](?topico=analytics-tempo-real) ajuda a observar a janela de cinco minutos.
3. Se há novos brutos, mas não há fatos, confira a última consolidação. Aguarde cerca de um ciclo de 15 minutos; use o histórico disponível e limpe os filtros do relatório. Se só a tabela de termos estiver vazia, veja **Buscas sem termo exibido** em [Pesquisas](?topico=analytics-pesquisas).
4. Compare último sucesso e última falha em consolidação, reconciliação e expurgo. Registre horários e avisos para o suporte. Nenhuma dessas etapas exige ver IP, e-mail, chave ou dados do cliente.

## Para o administrador do servidor

Um comando listado no Scheduler indica que está cadastrado, não que o cron está rodando. Confirme a execução recorrente e os carimbos de sucesso. Consulte `analytics:diagnose` para inspeção e, em homologação, `analytics:consolidate` para conferir a atualização. Para ausência de cobertura geográfica, use a seção de geolocalização do Diagnóstico: confira provedor efetivo Cloudflare, presença dos quatro cabeçalhos, confiança da origem e resultado da validação. Cabeçalhos recebidos com origem não confiável ou provedor administrativo desativado explicam localização vazia. Em hospedagem que restaura o IP do visitante, use `X-Analytics-Origin` com segredo em vez do peer direto. Veja `docs/analytics-maintenance.md` para procedimentos e retenção.
