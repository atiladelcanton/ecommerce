# Analytics maintenance

O scheduler em `routes/console.php` executa `analytics:consolidate` a cada 15 minutos e `analytics:reconcile` a cada cinco minutos somente quando a coleta efetiva está ativa, e `analytics:prune` a cada hora em UTC, mesmo com a coleta desativada. Os comandos também podem ser executados manualmente com `php artisan`.

## Comandos

| Comando | Uso | Efeito |
|---|---|---|
| `php artisan analytics:consolidate [--full]` | Manual ou agendado (15 min, coleta ativa) | Consolida sessões/eventos em fatos diários de forma incremental e idempotente. `--full` reprocessa o histórico disponível. Retorna `days`, `sessions` e `events`. |
| `php artisan analytics:reconcile` | Manual ou agendado (5 min, coleta ativa) | Percorre atribuições de pedido pendentes dentro da retenção/consentimento e recupera eventos de compra aprovada uma única vez. Retorna `purchases_recorded`. |
| `php artisan analytics:prune` | Manual ou agendado (hora em UTC) | Consolida antes de apagar; remove em lotes brutos com fato diário correspondente e expurga fatos diários além da retenção consolidada. |
| `php artisan analytics:diagnose` | Manual, somente leitura | Exibe configuração, último sucesso/falha, contagens, último evento, consolidação, histórico diário, distribuição por tipo e pendências. |

## Locks e cache

Os comandos de manutenção compartilham um lock não bloqueante de 3600 segundos no cache `database` (`analytics:maintenance:lock`). Se outra execução estiver ativa, a invocação seguinte é ignorada sem sobrescrever o status. Configure todas as máquinas do scheduler da mesma instalação com o mesmo banco/cache e prefixo de cache. O analytics não usa Redis.

O status fica no cache `database` (`analytics:maintenance:{task}:last_success` e `last_failure`) contendo apenas timestamps UTC, contagens agregadas e código fixo de falha, sem identificadores analíticos nem mensagens de exceção. Falhas de manutenção não alteram pedidos, pagamentos ou carrinho. A consolidação usa o checkpoint `analytics:consolidation:checkpoint` no mesmo cache.

## Retenção

`analytics_retention_days` (padrão 90, configurável no painel) define o corte em UTC para dados brutos. Eventos vencem por `received_at`; atribuições por `created_at`; uma sessão permanece enquanto tiver eventos ou atribuições; um visitante só é removido quando não tem sessões e atende a uma das condições:

- visitante ativo com `last_seen_at` anterior ao corte;
- visitante ativo com identidade expirada (`identity_expires_at` no passado);
- visitante revogado com identidade expirada.

Cada invocação de `analytics:prune` remove no máximo dez lotes de 200 linhas por tabela. Em caso de backlog, execute novamente. O comando nunca apaga pedidos, itens, pagamentos ou dados financeiros.

Antes de remover brutos, o prune executa a consolidação. A remoção de eventos brutos exige `analytics_daily_events.event_uuid`; a de sessões exige `analytics_daily_sessions.session_id`. Fatos diários são removidos somente após `analytics_consolidated_retention_months` (padrão 24, faixa 6–36). Se a consolidação falhar, a remoção correspondente não ocorre.

## Diagnóstico

`php artisan analytics:diagnose` informa se o analytics está ativo, retenção, último sucesso/falha de prune/reconcile, pendências de atribuição ainda dentro das janelas de retenção e consentimento, provedor de geolocalização, totais de visitantes/sessões/eventos/atribuições, sessões com país, compras registradas, último `received_at` e distribuição por `event_name`. A contagem de pendências não é contagem de pagamentos aprovados.

Em falha de leitura do banco ou do cache `database`, o comando retorna código de erro sem expor detalhes de exceção.

## Instalação e homologação no cPanel

1. Em ambiente de homologação, confirme PHP CLI na versão compatível com `composer.lock`, extensão `pdo_mysql`, MySQL, tabelas de cache e lock e document root apontando para `public/`. Faça backup de código e banco e preserve o `.env` e `APP_KEY` em uso. Publique com `ANALYTICS_ENABLED=false` até concluir as verificações.
2. Após aprovar o pacote/código, instale dependências com `composer install --no-dev --optimize-autoloader`, inclua `public/build` da mesma versão e rode `php artisan migrate --force`. Use o binário PHP correto do cPanel tanto no terminal quanto no cron.
3. Para conferir o Scheduler sem Redis, a instalação não pode apontar o cache global para um Redis indisponível. Use a configuração de hospedagem já homologada (`CACHE_STORE=database` é compatível com os locks dos demais agendamentos); não é necessário trocar os drivers globais só para o Analytics. O módulo não enfileira jobs próprios. Webhooks comerciais seguem a estratégia de filas existente na loja.
4. Em **Cron Jobs** registre uma única execução por minuto, trocando os caminhos de exemplo: `* * * * * cd /home/CONTA/loja && /caminho/php artisan schedule:run >> /home/CONTA/scheduler.log 2>&1`. Controle a rotação e acesso ao log. Confira `php artisan schedule:list` e `php artisan analytics:diagnose`. A lista verifica registro, não comprova que o cron real roda; confirme os carimbos de sucesso em Diagnóstico.
5. Para Cloudflare Free, mantenha proxy e Full (strict) e habilite Add visitor location headers. Defina `ANALYTICS_GEOLOCATION_PROVIDER=cloudflare`, `ANALYTICS_CLOUDFLARE_DIRECT_PEER=true` (padrão; só aceita `REMOTE_ADDR` em faixas oficiais Cloudflare) e selecione **Cloudflare** em **Analytics → Configurações**. Se a hospedagem restaura o IP do visitante em `REMOTE_ADDR` (Apache `mod_remoteip`, LiteSpeed ou Nginx `real_ip`), o peer direto não será Cloudflare: crie um Transform Rule do Cloudflare que grave o cabeçalho `X-Analytics-Origin` com um segredo forte, defina o mesmo valor em `ANALYTICS_CLOUDFLARE_SECRET` e mantenha a origem protegida contra bypass. `TRUSTED_PROXIES` do Laravel e `CF-Ray` sozinhos não autenticam a origem. Não coloque o segredo no painel ou em logs.
6. Ative `ANALYTICS_ENABLED=true` e, após qualquer alteração de `.env`, execute `php artisan config:cache` (ou `php artisan optimize:clear` seguido de `php artisan config:cache`) e recarregue PHP-FPM/OPcache se a hospedagem não invalidar arquivos automaticamente. Confirme habilitação e provedor em **Analytics → Diagnóstico** e no painel; teste recusa, aceitação e revogação em navegadores separados. Valide uma nova visita consentida: com o provedor efetivo Cloudflare, o Diagnóstico deve mostrar os quatro cabeçalhos recebidos, origem confiável, país/estado/cidade resolvidos e persistência gravada; depois confira Tempo real, exclusão de admin, primeira consolidação, permissões e filtro de período. Faça uma compra real autorizada controlada para validar webhook assíncrono e compare a atribuição com o pedido; sandbox não soma receita.
7. Em emergência: altere `ANALYTICS_ENABLED=false` no servidor, rode `php artisan config:cache` e valide ausência de nova coleta, com a loja funcionando normalmente. O expurgo continua agendado; não apague registros comerciais. Para preencher os novos campos de fatos a partir de brutos ainda disponíveis, execute `php artisan analytics:consolidate --full` em horário de baixo tráfego, antes do próximo expurgo.
