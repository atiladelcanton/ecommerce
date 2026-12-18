# Analytics próprio da loja

## Escopo

O analytics é opcional e controlado por `ANALYTICS_ENABLED` (`config/analytics.php`). Quando ativo, registra visitantes, sessões, aquisição, geografia agregada, dispositivos, eventos públicos allowlisted e eventos comerciais gerados pelo backend. A administração possui um grupo próprio **Analytics** no Filament, com relatórios consolidados, configurações e diagnóstico. Não há Google Analytics, pixel ou serviço externo de analytics.

O recurso é fail-open: falhas no analytics nunca bloqueiam carrinho, checkout, pagamento, frete, autenticação ou consentimento. Nenhum identificador analítico é criado antes do consentimento da categoria `analytics`.

## Configuração

Variáveis em `.env`:

```dotenv
ANALYTICS_ENABLED=false
ANALYTICS_GEOLOCATION_PROVIDER=none
ANALYTICS_CLOUDFLARE_SECRET=
ANALYTICS_CLOUDFLARE_DIRECT_PEER=true
```

`ANALYTICS_ENABLED` é a chave técnica/emergencial: sem ela, nenhuma coleta ocorre e a tela administrativa não consegue reativar o registro. A configuração administrativa `store_settings.analytics_enabled` é uma segunda condição e pode ser alterada em **Analytics → Configurações**. A coleta efetiva exige as duas condições e consentimento válido. `ANALYTICS_GEOLOCATION_PROVIDER=cloudflare` aceita país, estado, código do estado e cidade somente de requisições confiáveis: peer direto em faixas oficiais Cloudflare (`ANALYTICS_CLOUDFLARE_DIRECT_PEER=true`, padrão) ou cabeçalho `X-Analytics-Origin` igual a `ANALYTICS_CLOUDFLARE_SECRET` (comparação time-safe). A geolocalização também precisa estar selecionada como Cloudflare em **Analytics → Configurações**; quando o servidor autoriza e o painel guarda `none`, a captura continua desativada até salvar a seleção. Sem confiança, a localização fica vazia; IP, latitude e longitude nunca são persistidos.

A resolução acontece de forma síncrona na requisição HTTP que cria/complementa a sessão analítica (`POST /analytics/eventos` ou eventos comerciais do backend), não em job assíncrono; os fatos diários apenas copiam os campos já gravados em `analytics_sessions`. Se o host restaura o IP do visitante em `REMOTE_ADDR` (Apache `mod_remoteip`, LiteSpeed ou Nginx `real_ip`), o peer direto deixa de ser Cloudflare e a autenticação deve usar um Transform Rule do Cloudflare que grave `X-Analytics-Origin` com o segredo. `TRUSTED_PROXIES` do Laravel não autentica cabeçalhos `CF-*` e não é usado nessa decisão.

O **Diagnóstico** exibe a última tentativa sanitizada de geolocalização (provedor no servidor, administrativo e efetivo, presença de `CF-IPCountry`, `CF-Region`, `CF-Region-Code` e `CF-IPCity`, confiança da origem, motivo de descarte e campos resolvidos) e a última persistência de sessão, sem IP, coordenadas, cookies, tokens, segredos ou todos os cabeçalhos. `php artisan analytics:diagnose` mostra o mesmo resumo sanitizado. O registro fica no cache `database` por sete dias.

Configurações operacionais ficam em `store_settings`: habilitação, exclusão de administradores e bots, retenção bruta (90 dias, faixa 30–365) e consolidada (24 meses, faixa 6–36). `analytics_options` guarda tempo ativo (ligado por padrão), inatividade da sessão (30 min), intervalo de envio (15 s), lote (20), amostragem (60 s), janela de abandono (24 h) e provedor. Padrões técnicos são usados sem configuração administrativa; o painel pode restringir, mas nunca substituir a chave emergencial nem autorizar Cloudflare quando o servidor não o permite. A identidade do navegador tem validade técnica de até 365 dias. Falha ao consultar a autorização de coleta desativa o registro.

## Relatórios administrativos

O grupo **Analytics** é acessível pelo Filament e contém: Visão geral, Tempo real, Público, Aquisição, Localização, Tecnologia, Navegação, Pesquisas, Produtos, Eventos, Conversão, Retenção, Configurações e Diagnóstico.

- **Visão geral**: KPIs, série temporal, origens, dispositivos, páginas e funil.
- **Tempo real**: atividade bruta dos últimos cinco minutos, com atualização a cada 30 segundos na área visível. Não usa os filtros dos relatórios consolidados.
- **Público/Aquisição/Localização/Tecnologia/Navegação/Pesquisas/Produtos/Eventos/Conversão/Retenção**: recortes consolidados, com filtros e comparação com o período anterior.
- **Configurações**: exige permissão de configuração; altera coleta, exclusões e retenções.
- **Diagnóstico**: exige permissão de visualização; mostra volumes, consolidação, expurgo, reconciliação, scheduler e avisos sem expor segredos.

Permissões: `analytics_view` (relatórios e diagnóstico) e `analytics_settings` (configurações). O grupo **Administrador** tem ambas; o grupo **Operacional** recebe somente `analytics_view`; grupos personalizados podem receber qualquer combinação.

Filtros padrão: últimos 30 dias, com comparação de visitantes, sessões e eventos no painel compartilhado e variação nos KPIs que têm comparação individual. Os filtros por dimensão usam os dados da sessão original; produto e categoria selecionam interações no recorte ou itens vendidos correspondentes. Evento restringe as ocorrências; seleção de outro evento não contabiliza vendas como ocorrências daquele evento. Rankings são limitados, ordenáveis e paginados em 15 linhas. Datas são locais (`America/Sao_Paulo`), timestamps brutos em UTC.

## Fórmulas e limites

| Indicador | Base |
|---|---|
| Visitantes únicos e sessões | Identidades pseudônimas e sessões distintas no recorte, não soma de únicos diários. A identidade não equivale a pessoa física. |
| Navegação e engajamento | Contadores por sessão iniciada no recorte. Tempo médio = soma do tempo ativo / sessões; páginas por sessão = soma das visualizações / sessões. Engajada: 10 s observados, duas páginas ou compra real no recorte; rejeição é o complemento. |
| Receita e pedidos | Aprovação ocorrida no recorte e atribuída com consentimento. Um pedido por `order_id`. O fato é validado contra pagamento comercial de produção; fake, demo e sandbox não compõem vendas. Total comercial em centavos, antes de eventuais estornos. Com filtro de produto/categoria soma somente itens históricos correspondentes, sem frete e antes de desconto no pedido. Não equivale a faturamento. |
| Conversão | Visitantes/sessões do recorte com compra real, divididos pela população correspondente. Aprovação posterior pode gerar receita sem representar conversão da população iniciada naquele dia. Por produto, pares produto/sessão com compra após visualização divididos pelos pares com visualização. |
| Funil | Sessões com etapas em ordem na mesma sessão, com confirmação correspondente a um pedido criado no percurso. Eventos no mesmo instante não provam ordem. Sem produto filtrado, não prova que o produto visto é o vendido. |
| Abandono estimado | Última adição ao carrinho ou início de checkout da sessão, após janela configurada, sem criação posterior de pedido observada para a mesma identidade. Não considera pedido aberto como abandono; não existe identificação durável de cada carrinho. |
| Retenção e recompra | Coortes semanais pela primeira visita no histórico disponível; retorno exatamente no dia D1/D7/D14/D30, com janela completa. Recompra = clientes cadastrados com ≥2 pedidos atribuídos / clientes cadastrados com pedido atribuído; convidados não identificados não entram. |

Permanência é tempo ativo observado, não tempo de permanência integral. Resultados de busca e tempo ativo mais antigos não podem ser recuperados após expurgo dos brutos. Novos e recorrentes usam a primeira visita **observada** no histórico; o expurgo pode ocultar visitas anteriores. Desconhecido ou sem base de cálculo é indicado por `—` quando não é possível calcular a taxa. Métricas de eventos técnicos podem incluir testes, mas não somam receita.

## Consolidação diária

A Fase 2 introduz duas tabelas de fatos diários, `analytics_daily_sessions` e `analytics_daily_events`, preenchidas por `ConsolidateAnalyticsAction`:

- `analytics_daily_sessions` preserva uma linha pela data local de início da sessão, com dimensões de aquisição, geografia, tecnologia, contadores e flags de engajamento/rejeição.
- `analytics_daily_events` preserva uma linha por evento, incluindo `search_term` canônico extraído de `properties`, IDs comerciais e valores em centavos.
- A consolidação usa checkpoint em `analytics:consolidation:checkpoint`, janela de sobreposição de 30 minutos, lotes de 500 e upsert idempotente. `php artisan analytics:consolidate {--full}` reprocessa todo o histórico; sem `--full`, reprocessa apenas os dias afetados desde o checkpoint.
- O comando roda a cada 15 minutos via scheduler quando a coleta efetiva está ativa. O expurgo sempre consolida antes de remover brutos e só apaga uma linha bruta se existir o fato diário correspondente.
- Fatos diários são mantidos por 24 meses (configurável) e brutos por 90 dias (configurável).

## Consentimento e identidade

- A categoria opcional `analytics` usa o aviso compartilhado de cookies. `saba_cookie_consent` registra a escolha; o consentimento é exigido no servidor para coletar e para gravar eventos comerciais.
- O cookie `saba_analytics_visitor` é criptografado pelo middleware web, `HttpOnly`, `SameSite=Lax` e contém somente UUID e expiração. Sem consentimento, não é emitido.
- Aceitar analytics cria uma identidade nova quando não existe uma aceita. Revogar grava um tombstone (`analytics_visitors.revoked_at`) e limpa o cookie de identidade mesmo se o banco analítico falhar; a escolha de consentimento ainda é persistida.
- Visitantes revogados não voltam a ser associados à identidade antiga. Reaceitar analytics gera novo UUID e nova identidade.
- O consentimento expira junto com o cookie de preferência; identidade e atribuições também têm validade explícita no servidor.

## Coleta pública

- Endpoint: `POST /analytics/eventos` (`store.analytics.collect`), JSON máximo de 16 KiB (16.384 bytes).
- Requer analytics ativo, consentimento válido, cookie de identidade válido, sessão Laravel e origem não administrativa; sem isso retorna 403. Analytics desativo retorna 404. Content-Type não JSON retorna 415, corpo acima do limite 413, JSON inválido ou esquema inválido 422.
- Limites: 300 requisições por minuto por rede (HMAC do IP) e 60 por minuto por identidade. O limitador usa explicitamente o cache `database`; uso excedido retorna 429. Respostas de erro e sucesso enviam `Cache-Control: no-store`.
- Cada lote tem no máximo 20 eventos, IDs UUID únicos, nomes allowlisted, paths públicos allowlisted e propriedades tipadas conforme o esquema de `CollectBehavior`.
- `idempotência`: replay de UUID já persistido é reconhecido sem duplicar linha nem contador. Eventos fora da janela temporal permitida, malformados ou com referências inexistentes são descartados sem gravar o lote inteiro.
- Sessões agrupam atividade por visitante com intervalo configurável (`session_minutes`), renovam `last_activity_at`, mantêm `landing_page`/`exit_page` e contadores `page_views_count`/`engagement_ms`.
- `page_view` inicial preenche `landing_page` e `started_at`; aquisição/geografia/device são resolvidos no servidor. UTM e referrer da query/Referer passam por sanitização; busca orgânica Google usa domínio validado.
- Eventos `page_engagement` são validados contra o `page_view` pai da mesma sessão, path e data.
- Catálogo público: `page_view`, `page_engagement`, `view_item`, `select_item`, `view_item_list`, `select_variant`, `view_cart`, `begin_checkout`, `view_banner`, `banner_click`, `whatsapp_click`.

## Eventos gravados pelo backend

Eventos privilegiados não são aceitos pelo endpoint público. São gravados por `RecordStoreSearch`, `RecordCommercialEvent` e `RecordOrderAnalytics` somente dentro da sessão analítica consentida do visitante:

- Comportamentais/comerciais: `search`, `search_no_results`, `add_to_cart`, `remove_from_cart`, `update_cart_quantity`, `cart_cleared`, `checkout_started`, `begin_checkout`, `shipping_quote`, `shipping_unavailable`, `shipping_quote_requested`, `add_shipping_info`, `coupon_applied`, `coupon_rejected`, `coupon_removed`, `customer_logged_in`, `customer_logged_out`, `customer_registered`.
- Pedido/pagamento: `order_created`, `payment_started`, `shipping_quote_accepted`, `purchase`, `order_cancelled`, `payment_failed`, `refund`.
- IDs de produto, variante, categoria, pedido, quantidade e valores em centavos são validados; `search_term` só é persistido quando é token público canônico de catálogo, nunca consulta bruta ou dado pessoal.
- Gravação de pedido/pagamento usa callback pós-commit e chave determinística por entidade para evitar duplicação. `analytics:reconcile` recupera compras aprovadas ausentes dentro das janelas de retenção e consentimento; eventos de falha/estorno dependem dos fluxos comerciais instrumentados.

### Buscas na vitrine

O cabeçalho e o link **Ver todos os resultados** geram uma intenção por envio consentido no navegador. Na primeira página de resultados, `RecordStoreSearch` usa a contagem real de `ListProductsAction`, sem mudar a relevância de `SearchProductsAction`. Um envio gera `search` (com resultado) **ou** `search_no_results` (zero resultados). São persistidos a contagem, o contexto limitado a `header`/`autocomplete_results`, a sessão e as datas. O UUID do evento vincula a intenção ao visitante e é verificado nos brutos e consolidados; retries, recargas e atualizações Livewire não criam pesquisas, mas novo envio intencional cria. Abrir links sem intenção, usar navegador sem JavaScript/API de geração de UUID e escolher diretamente um produto sugerido não contabilizam pesquisa.

O termo livre nunca vira propriedade analítica. Somente slug público confirmado no catálogo (normalização de palavras, acentos e hífens) pode rotular a busca. As demais entram nos totais, sem rótulo. O relatório antigo contava apenas fatos com `search_term`; o atual também inclui os fatos históricos sem rótulo já existentes, sem migração ou recuperação de consultas privadas. O ranking exibe até 50 termos, mas não limita a base dos indicadores. Para o operador, veja **Ajuda e tutoriais → Analytics**.

Na homologação local desta correção, Chromium e MySQL confirmaram três envios consentidos (cabeçalho, repetição pelo autocomplete e busca sem resultado), sem duplicar a recarga. Após `analytics:consolidate`, o Filament mostrou 33,3% sem resultado e abriu o artigo contextual. A bateria direcionada de Analytics, consentimento, eventos comerciais e Ajuda passou com 87 testes e 1.086 asserções. Na bateria, `ANALYTICS_ENABLED=false` é o padrão externo para os testes de consentimento que pressupõem nenhuma categoria opcional; os cenários analíticos habilitam o recurso explicitamente.

## Banco de dados

Seis tabelas próprias: `analytics_visitors`, `analytics_sessions`, `analytics_events`, `analytics_order_attributions`, `analytics_daily_sessions` e `analytics_daily_events`. As quatro primeiras usam timestamps UTC com precisão de milissegundos e FKs em cascata; os fatos diários usam data local consolidada e chave idempotente. Nenhuma tabela comercial de catálogo, pedido, pagamento ou frete é alterada. Detalhes de colunas e índices em `docs/database.md`.

## Manutenção e diagnóstico

Ver `docs/analytics-maintenance.md`. Comandos disponíveis:

- `php artisan analytics:consolidate` (agendado a cada 15 minutos quando ativo; `--full` para reprocessar)
- `php artisan analytics:reconcile` (agendado a cada cinco minutos quando ativo)
- `php artisan analytics:prune` (agendado a cada hora em UTC, também com analytics desativo)
- `php artisan analytics:diagnose` (somente leitura)

## Testes

- `tests/Feature/AnalyticsCollectionTest.php`: coleta, consentimento/identidade, revogação, payloads inválidos, backfill, sessões, referências, engajamento, Cloudflare e busca pública.
- `tests/Feature/AnalyticsMaintenanceTest.php`: retenção, reconciliação, diagnóstico, locks e comandos.
- `tests/Feature/Order/OrderAnalyticsTest.php`: eventos de pedido/pagamento, idempotência, reconciliação e callbacks pós-commit.
- `tests/Feature/Store/CommercialHooksTest.php`: eventos gerados pelos hooks comerciais.
- `tests/JavaScript/store-analytics.test.mjs`: coletor JavaScript.
- `tests/Feature/Store/CookieConsentTest.php`: consentimento e revogação no storefront.
- `tests/Feature/AnalyticsConsolidationTest.php`: consolidação idempotente, termos de busca e expurgo com fatos diários.
- `tests/Feature/AnalyticsReportsTest.php`: relatórios, filtros, retenção e diagnóstico.
- `tests/Feature/Filament/AnalyticsPagesTest.php`: páginas, permissões e formulário de configurações.

## Checkpoint de homologação

- Fase 1 preservada e testada: consentimento, coleta, deduplicação, Cloudflare simulado, revogação, atribuição e eventos comerciais. Homologação com tráfego/checkout reais pendente.
- Fase 2: 13 páginas mais Diagnóstico, vendas por data de aprovação, deduplicação de receita, exclusão de vendas de teste, funil ordenado, retenção madura, navegação, ajustes e Ajuda em português. Migrations incrementais, sem nova tabela nesta revisão.
- Sail/PHP 8.4, SQLite: Analytics, coleta comercial, consentimento e Ajuda aprovados (85 testes, 851 asserções).
- MySQL 8.4.9, banco isolado `analytics_validation`, Redis não iniciado, host Redis inválido, cache/sessão/fila em `database`: 61 testes, 513 asserções aprovadas. `schedule:list` e `analytics:diagnose` executados com cache no banco. Em Sail, o `.env` local apontava o cache global para Redis; sem sobrescrever o ambiente somente para as verificações, `schedule:list` e login Livewire falharam por causa dessa configuração preexistente.
- Chromium local sem Redis: login Livewire e abertura das 13 páginas mais Diagnóstico em 1440 px e 390 px, sem transbordamento horizontal da página; polling somente em Tempo real. A validação com dados comerciais reais fica para a homologação.
- JavaScript do coletor: 19 testes aprovados. Build Vite, Pint direcionado e sincronização dos 33 artigos aprovados. Pint global ainda sinaliza formatação fora dos arquivos verificados no recorte.
- Suíte PHP completa (limite de 768 MB só no processo): 715 testes, 4.536 asserções, 16 erros, 32 falhas, 5 pulados. No `HEAD` isolado `af310f2` com o mesmo template padrão, foram os mesmos 48 casos com erro ou falha (673 testes e 4.138 asserções). Nas seis classes originalmente reportadas, ambas as versões repetiram os mesmos 3 erros e 8 falhas (71 testes e 286 asserções): casts sem conexão Eloquent, resposta Asaas simulada reutilizando `external_id`, incompatibilidades dos testes dos editores IA, cenário de variações inativas e divergências de importação. Outros casos incluem rollback SQLite de migrations de Influenciadores, testes de estoque/frete e divergências de tema/texto. Não foram alteradas as regras comerciais para acomodar os testes.
- Parecer: apto para homologação, não para ativação direta em produção. Validar origem geográfica, cron real, conciliação comercial, indicadores com tráfego consentido conhecido e carga no cPanel.
