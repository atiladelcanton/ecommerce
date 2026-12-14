# Privacidade e cookies

## Escopo

A entrega DEV-08C/DEV-08D adiciona uma página pública de política de privacidade editável e um aviso compartilhado de cookies. Não instala analytics, pixel, tag manager, campanhas ou rastreamento de visitantes.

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
- Categorias técnicas: `config/cookies.php`, com `necessary`, `functional`, `analytics` e `marketing`. Somente categorias habilitadas aparecem no aviso. Nesta instalação, apenas `necessary` está ativa.
- Quando só existem cookies necessários, o aviso oferece apenas ciência (`Entendi`) e não simula aceitar/rejeitar categorias inexistentes.
- Quando alguma categoria opcional for habilitada no futuro, o aviso passa a exibir aceitar todos, rejeitar opcionais e personalização. Aceitar e rejeitar usam o mesmo destaque visual.
- O painel não aceita JavaScript nem HTML arbitrário: título, mensagem e informações de categorias são texto simples escapado na renderização.

## Persistência

- Nome do cookie: `saba_cookie_consent` (configurável em `config/cookies.php`).
- Conteúdo JSON: `schema`, `version`, `decided_at`, `expires_at`, `necessary` e `accepted`.
- O cookie é criptografado pelo middleware web, `HttpOnly`, `SameSite=Lax`, `Secure` quando a requisição é HTTPS e expira em 180 dias por padrão.
- Nenhum IP, user agent, e-mail ou tabela de visitantes é criado.
- A preferência é considerada inválida quando ausente, expirada, adulterada, com esquema/versão antigos ou com categoria desconhecida/desabilitada. Nesses casos o aviso reaparece.
- Alterações de título, mensagem ou categorias incrementam `cookie_consent_version`; visitantes com preferência de versão anterior precisam manifestar novamente.
- O rodapé inclui **Gerenciar cookies**, que reabre o aviso sem login. Sem JavaScript, o link leva à política de privacidade.

## Controle de recursos opcionais

O starter não possui integração opcional de analytics, marketing ou mídia carregada por script de terceiro. O mecanismo preparado consiste em:

- categorias explícitas em `config/cookies.php`;
- `window.SabaConsent.has(category)` e `window.SabaConsent.open()` em `resources/js/cookie-consent.js`;
- suporte a scripts futuros marcados como `type="text/plain"` com `data-consent-category="analytics"` (ou outra categoria), ativados apenas após autorização e uma única vez;
- evento `cookie-consent-updated` para componentes Livewire que precisem reagir à mudança.

Não é um gerenciador de tags. Uma integração futura deve ser adicionada por desenvolvedor, habilitar a categoria correspondente e testar carregamento antes/depois do consentimento e após revogação.

## Inventário observado no código

| Item | Classificação | Observação |
|---|---|---|
| Cookie de sessão Laravel (`SESSION_COOKIE`) | Estritamente necessário | Sessão, carrinho, checkout, autenticação e CSRF. |
| `XSRF-TOKEN` | Estritamente necessário | Token CSRF usado pelo Laravel/axios. |
| Cookie de "lembrar de mim" do guard `customer` | Estritamente necessário quando o cliente marca a opção | Mantém a autenticação escolhida pelo cliente. |
| `saba_cookie_consent` | Preferência de privacidade | Criptografado, sem dados pessoais desnecessários. |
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

## Testes

- `tests/Feature/Filament/PrivacyPolicyAdminTest.php`
- `tests/Feature/Store/PrivacyPolicyTest.php`
- `tests/Feature/Filament/CookieConsentAdminTest.php`
- `tests/Feature/Store/CookieConsentTest.php`

Os testes cobrem autorização, criação/atualização, sanitização, estado sem conteúdo, links nos cinco templates, cadastro/checkout, primeiro acesso, ciência, aceite/rejeição/personalização/revogação de categorias opcionais, expiração, versão, XSS em texto simples e preservação de sessão/autenticação/carrinho.
