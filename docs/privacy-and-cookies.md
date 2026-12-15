# Privacidade e cookies

## Escopo

A loja tem página pública de política de privacidade editável e aviso compartilhado de cookies. Analytics próprio é opcional e só coleta após consentimento explícito da categoria `analytics`; não há Google Analytics, pixel, tag manager ou rastreador de terceiros embutido no código. Veja `docs/analytics.md`.

## Política de privacidade

- Rota pública: `GET /politica-de-privacidade` (`store.privacy`), sem autenticação.
- Conteúdo: tabela `institutional_pages`, chave estável `privacy`. Reutiliza o mesmo editor, sanitização, SEO e autorização de Quem somos e Política de trocas e devoluções.
- Editor: **Conteúdo da loja → Política de privacidade** (`App\Filament\Pages\PrivacyPolicyPage`).
- Sem registro, a página exibe estado neutro de política em preparação, sem texto jurídico fictício.
- O HTML é sanitizado por `ProductDescription` ao salvar e novamente ao renderizar.
- A data de atualização do registro é exibida na página pública.
- Links: rodapé dos três componentes de rodapé usados pelos cinco templates, cadastro de clientes, checkout e aviso de cookies. Os links em formulários abrem em nova aba para preservar os dados preenchidos.

## Aviso e consentimento de cookies

- Componente compartilhado: `resources/views/components/store/cookie-consent.blade.php`, incluído por `components/store/layout.blade.php`.
- Configuração editorial: `store_settings.cookie_notice_title`, `cookie_notice_message`, `cookie_notice_categories` e `cookie_consent_version`, editável em **Conteúdo da loja → Cookies e consentimento**.
- Categorias técnicas: `config/cookies.php`, com `necessary`, `functional`, `analytics` e `marketing`. Somente categorias habilitadas aparecem no aviso. `analytics` fica disponível quando `ANALYTICS_ENABLED=true`; `necessary` é sempre obrigatória.
- Quando só existem cookies necessários, o aviso oferece apenas ciência (`Entendi`) e não simula aceitar/rejeitar categorias inexistentes.
- Quando alguma categoria opcional está habilitada, o aviso exibe aceitar todos, rejeitar opcionais e personalização. Aceitar e rejeitar usam o mesmo destaque visual.
- O painel não aceita JavaScript nem HTML arbitrário: título, mensagem e informações de categorias são texto simples escapado na renderização.

## Persistência

- Nome do cookie de preferência: `saba_cookie_consent` (configurável em `config/cookies.php`).
- Conteúdo JSON: `schema`, `version`, `decided_at`, `expires_at`, `necessary` e `accepted`.
- O cookie é criptografado pelo middleware web, `HttpOnly`, `SameSite=Lax`, `Secure` quando a requisição é HTTPS e expira em 180 dias por padrão.
- Sem consentimento da categoria `analytics`, não existe cookie de visitante nem registro analítico. Com consentimento, o cookie `saba_analytics_visitor` guarda apenas UUID e expiração.
- A preferência é considerada inválida quando ausente, expirada, adulterada, com esquema/versão antigos ou com categoria desconhecida/desabilitada. Nesses casos o aviso reaparece.
- Alterações de título, mensagem ou categorias incrementam `cookie_consent_version`; visitantes com preferência de versão anterior precisam manifestar novamente.
- O rodapé inclui **Gerenciar cookies**, que reabre o aviso sem login. Sem JavaScript, o link leva à política de privacidade.
- Revogar analytics remove o cookie de identidade e grava um tombstone no servidor. A limpeza do cookie ocorre mesmo se a gravação analítica falhar; a preferência de recusa continua sendo salva.

## Dados analíticos coletados (quando ativados)

- Visitante: UUID aleatório, datas de primeira/última atividade, expiração da identidade e revogação.
- Sessão: UUID, páginas de entrada/saída, referrer/domínio, UTMs sanitizadas, origem de tráfego, dispositivo/navegador/SO, contadores de visualizações/engajamento.
- Geografia: somente país, estado, código do estado e cidade quando o provedor Cloudflare estiver configurado e a requisição for confiável. IP, latitude e longitude não são armazenados.
- Eventos: nome, path público allowlisted, IDs de catálogo/pedido, quantidade, valor em centavos, propriedades sanitizadas e timestamps UTC.
- Pesquisas consentidas: contagem, contexto do envio e, quando confirmado, apenas o slug público do catálogo. Consultas livres não são persistidas no Analytics, mesmo quando não retornam produtos. A pesquisa comercial continua usando o campo de busca da URL da vitrine.
- Atribuição de pedido: vínculo entre pedido e sessão consentida, versão/expiração do consentimento e data de registro da compra.

Retenção padrão: 90 dias para eventos brutos, sessões e atribuições; fatos consolidados pseudônimos têm retenção padrão de 24 meses. Tombstones de revogação permanecem até a expiração da identidade. Revogar interrompe novas gravações e associações à identidade anterior; não elimina automaticamente o histórico anterior. Pedidos e dados comerciais não são apagados pelo Analytics.

## Controle de recursos opcionais

O mecanismo de consentimento suporta categorias explícitas em `config/cookies.php`:

- `window.SabaConsent.has(category)` e `window.SabaConsent.open()` em `resources/js/cookie-consent.js`;
- scripts futuros ou existentes marcados como `type="text/plain"` com `data-consent-category="analytics"` (ou outra categoria), ativados apenas após autorização;
- evento `cookie-consent-updated` para componentes Livewire e o coletor `resources/js/store-analytics.js` reagirem à mudança;
- recusa/revogação interrompe a coleta e dispara limpeza de identidade no servidor.

Não é um gerenciador de tags. Nova integração deve ser habilitada por desenvolvedor, respeitar a categoria correspondente e ser testada antes/depois do consentimento e após revogação.

## Inventário observado no código

| Item | Classificação | Observação |
|---|---|---|
| Cookie de sessão Laravel (`SESSION_COOKIE`) | Estritamente necessário | Sessão, carrinho, checkout, autenticação e CSRF. |
| `XSRF-TOKEN` | Estritamente necessário | Token CSRF usado pelo Laravel/axios. |
| Cookie de "lembrar de mim" do guard `customer` | Estritamente necessário quando o cliente marca a opção | Mantém a autenticação escolhida pelo cliente. |
| `saba_cookie_consent` | Preferência de privacidade | Criptografado, sem dados pessoais desnecessários. |
| `saba_analytics_visitor` | Analítico opcional | Só existe após aceitar analytics; UUID e expiração, criptografado. |
| Sessão/Livewire | Estritamente necessário | Estado de UI e carrinho no servidor. |
| YouTube `youtube-nocookie.com` | Conteúdo externo sob demanda | Iframe exibido apenas em produto que tenha vídeo demonstrativo cadastrado. Não é usado para analytics; o bloqueio por consentimento não foi aplicado nesta entrega. |
| Asaas / Melhor Envio | Integrações de pagamento e frete | Comunicação servidor a servidor ou redirecionamento; não carregam scripts de rastreamento no storefront. |

Não foram encontrados Google Analytics, Meta Pixel, Google Tag Manager, Hotjar, Clarity ou scripts equivalentes no código.

## Limitações

O formulário de interesse de lançamento não usa a preferência de cookies como evidência: registra a manifestação expressa, nome opcional e e-mail somente para aviso daquele produto. A lista tem permissão própria e não é integrada a marketing. Antes de ativar a captação, aprove a retenção e atualize a política. Veja [operação e proposta de retenção](commercial-launch.md).

- A implementação não declara conformidade integral com a LGPD. O texto da política e as bases legais dependem do responsável pelo tratamento de dados (CFG-02).
- Cookies de terceiros definidos após redirecionamento para pagamento ou transporte estão fora do controle desta aplicação.
- O embed do YouTube não é bloqueado por consentimento nesta entrega. Se a loja quiser tratar mídia externa como recurso opcional, ela deve ser migrada para o mecanismo acima e a categoria `functional` habilitada.
- Revogar uma categoria impede novas inicializações do mecanismo, mas não descarrega scripts já executados na página atual; a orientação é recarregar a página após revogar.
- O visitante pode apagar o cookie de preferência pelo navegador, fazendo o aviso reaparecer.
- Geolocalização depende de configuração confiável do Cloudflare; sem ela, as colunas geográficas permanecem vazias.

## Testes

- `tests/Feature/Filament/PrivacyPolicyAdminTest.php`
- `tests/Feature/Store/PrivacyPolicyTest.php`
- `tests/Feature/Filament/CookieConsentAdminTest.php`
- `tests/Feature/Store/CookieConsentTest.php`
- `tests/Feature/AnalyticsCollectionTest.php`
- `tests/Feature/AnalyticsMaintenanceTest.php`

Os testes cobrem autorização, criação/atualização, sanitização, estado sem conteúdo, links nos cinco templates, cadastro/checkout, primeiro acesso, ciência, aceite/rejeição/personalização/revogação de categorias opcionais, expiração, versão, XSS em texto simples, preservação de sessão/autenticação/carrinho, coleta/revogação analítica e retenção.
