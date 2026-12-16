# Storefront UI

## Principles

- reflect Saba Equipamentos branding;
- commercial and direct, not visually overloaded;
- responsive first;
- accessible controls and keyboard-friendly search;
- fast product discovery.

## Home

Planned sequence:

1. Shared header: logo, wide existing autocomplete search, configured WhatsApp/contact link and cart icon linking to `/carrinho` with a reactive total-unit badge; second row with Início, Produtos, Categorias, Quem Somos and Contato. Account links are reserved for when those features exist.
2. Rotating hero banners
3. Compact category navigation: 128px cards, registered image with dark overlay, white name and a small arrow; typographic fallback without an image. Grid: 1/2/4/5 columns on mobile/tablet/desktop/wide desktop.
4. Up to 8 featured products; prefer products absent from the displayed promotions, filling with overlaps only when necessary.
5. Up to 8 promotions, only when valid promotional products exist
6. Institutional/WhatsApp callout and footer

Hero-to-category spacing is 56px; subsequent sections use 64px, with 72px before the footer. Home, promotions, related products and `/produtos` share `components/store/product-card.blade.php` and its common CSS. The catalog grid uses 1/2/3/4 columns across mobile/tablet/desktop/wide desktop; filters retain their existing behavior.

## Enquadramento das imagens nos cards (2026-12-16)

Os cards da vitrine usam `App\Support\Storefront\ProductImageFraming` para detectar margens brancas internas nos arquivos cadastrados e enquadrar o produto com `clip-path` e transformação CSS, sem alterar os arquivos originais, o upload ou o armazenamento. O cálculo é feito uma vez por arquivo e versão, com cache, e cada proporção de card (`1:1`, `4:5`, `.86`, `.85`) ajusta o preenchimento por variável CSS. Imagens que já preenchem o quadro permanecem sem recorte. O `object-fit: contain` continua sendo usado apenas depois do recorte, preservando o produto inteiro.

Os CSS estáticos da vitrine (`blog.css`, templates e `appearance.css`) recebem versão por hash do arquivo via `App\Support\Storefront\Asset::versioned`, evitando cache antigo do navegador após alterações visuais.

## Product detail

- breadcrumb
- image carousel
- product name
- availability
- regular price
- promotional price presentation when valid
- Add to cart for purchasable products; `coming_soon` products show “Lançamento em breve” without a purchase or WhatsApp quote action
- Quote on WhatsApp
- optional accessible, expandable size guide next to product options; measurements are shown only when the product has a completed guide
- formatted description, sanitized through `ProductDescription` using a restricted HTML allowlist; legacy plain text retains line breaks
- optional YouTube demonstration area
- related products

When discounted, show the current promotional price prominently and the original regular price smaller with strike-through styling.

The color selector is shared by the Livewire “Adicionar ao carrinho” action and the WhatsApp quote. Selecting a color is required for products with Cor variants. Successful addition dispatches a global success toast and refreshes the header badge without leaving the product page. Validation failures keep the existing server-side validation and dispatch a warning/error toast.

### Galeria ampliada (DEV-02B)

Os cinco templates usam `components/store/product-gallery.blade.php` e o componente Alpine `productGallery`. A ordem, a imagem principal, as miniaturas e o enquadramento `object-contain` são os mesmos. Com mouse e ponteiro preciso, o zoom segue o cursor somente sobre a área da foto; não altera o tamanho da galeria. O limite é 2×, ou menos se a resolução do arquivo não comportar mais ampliação.

Clique ou toque na foto para abrir o visualizador nativo. Use **+ / −** ou pinça para ampliar, arraste para mover e use as setas ou os botões de navegação para trocar de foto. **Shift + setas** move a foto ampliada; **Escape** fecha e devolve o foco. A troca de foto restaura zoom e posição, e a seleção permanece na galeria ao fechar. Os gestos se limitam à área da foto; o zoom do navegador permanece disponível no restante da loja. O visualizador usa o arquivo já cadastrado, sem novo upload, configuração ou dependência.

## Storefront notifications

The public layout includes `components/store/toast-container.blade.php`, powered by the existing Alpine instance and `resources/js/store-toasts.js`. Any Livewire component can dispatch `toast` with `type`, `title`, `message` and optional `actionLabel`/`actionUrl`. Supported types are `success`, `error`, `warning` and `info`; only the icon and discreet progress bar use the type color. Text is rendered with `x-text`; action URLs must belong to the storefront origin.

White cards sit 96px from the top and 24px from the right on desktop, with a 380px width. Mobile uses 12px top/side margins. New notifications enter at the top, with a maximum of three; a fourth replaces the oldest. Each expires after 4 seconds, pausing while hovered or while its controls have keyboard focus. A close button dismisses manually. Enter/exit transitions use 300ms/200ms and a 20px horizontal translation, respecting reduced-motion preferences. Polite live announcements serve success/warning/info; errors use an assertive live region. There are no external notification dependencies or Filament notifications in the storefront.

## Public cart

`/carrinho` is available without login. Desktop shows a full-width product table and, on wide screens, a side summary; mobile presents each table row as a compact product card and stacks the summary below. Rows show the primary photo (or image fallback), catalog name, optional color, current unit price, Livewire minus/quantity/plus control, subtotal and explicit removal.

The summary shows subtotal, “Frete: Calculado no checkout” and total parcial. “Continuar para o checkout” points to `/checkout`. “Continuar comprando” returns to `/produtos`. An empty cart shows “Seu carrinho está vazio.” and “Ver produtos”. Clearing all items uses Livewire confirmation. Controls prevent decrementing below 1 and disable while requests are pending.

## Guest checkout and initial order confirmation

`/checkout` uses a thin Livewire component and the shared public layout. Customer, delivery and demo-payment fields are grouped into bordered white cards, with a responsive two-column field grid. The order summary sits alongside the form on wide screens and stacks below on mobile. Choosing an option updates server-calculated shipping and total. A visible “Pagamento de demonstração” section explains that no charge is made. “Finalizar pedido de teste” disables during submission; field errors and shipping failures are accessible and do not invent a free fallback. Empty checkout uses the existing empty-cart state.

Success redirects to `/pedido/{number}/confirmacao`. The page presents the readable order number, immutable item/price/color snapshots, customer and delivery data, chosen delivery method and approved demonstration payment. Only the originating session can access it; responses use private/no-store cache control. Local/development additionally displays “Este pedido utilizou pagamento simulado.” No account screen, real gateway flow, order admin or real shipping quotation is introduced.

The CEP input uses the existing Alpine mask plugin (`00000-000`) and `wire:model.blur`. Leaving the input triggers lookup only for valid eight-digit CEPs; incomplete values produce a field validation message without an external request. A small “Buscando endereço...” status appears during lookup. Success fills street, neighborhood, city and state, leaving the number unchanged. A useful provider complement fills an empty complement only. All address fields remain editable. Not-found/service-failure messages appear below the CEP input; they do not prevent manually completing checkout. Results are cached for 24 hours; temporary failures are not cached.

## Search autocomplete

- Livewire component
- ~300ms debounce as starting point
- bounded suggestions (e.g. 5 products + a small number of categories)
- keyboard navigation
- “see all results” action
- indexed database queries
- no unbounded `%term%` scans across large text columns

## Public navigation and institutional pages

- Desktop uses a compact sticky header in two rows. The category mega menu opens on hover/click, supports keyboard/Escape, and lists only active database categories, linking to `/produtos?categoria={slug}`.
- Shortcuts use existing routes/filters: all products and promotions (`promocao=1`). No featured-products filter currently exists, so no unsupported featured shortcut is displayed.
- Mobile uses logo, search toggle and menu button. The native dialog drawer contains navigation, expandable categories and WhatsApp only when configured; Escape closes the drawer and preserves native focus behavior.
- `/quem-somos` (`store.about`) uses neutral editorial content from `config/storefront.php`. Copy is separate from its view and can later be provided by admin-managed content, without adding persistence now.
- `/contato` (`store.contact`) reads phone, WhatsApp, email and complete/partial address from StoreSettings through `GetContactPageDataAction`. Empty channels are omitted; if none exist, show a neutral empty state. No contact form, mail sending, persistence or simulated confirmation is implemented.

## Customer area

Menu:

- Account
- Orders
- Addresses
- Change password
- Logout

Order detail includes current status, totals, items, shipping/tracking and status timeline.

## Seletor de variações — 26/10/2026

O componente `ProductPurchase` usa opções visuais responsivas no lugar de dropdowns. Para 1–2 características há botões compactos com indicação explícita de selecionado/desabilitado e amostras visuais de cores conhecidas; para 3+ características há cartões compactos de combinações completas, com preço por combinação, seleção com um clique e expansão quando existem mais de oito opções. O preço do produto e o link de WhatsApp continuam reativos. A seleção no navegador não determina preço/estoque da venda; a validação de carrinho e oferta é feita novamente no servidor.

## Identidade visual parametrizável (2026-10-29)

O lojista pode definir a logo e as cores `color_primary`, `color_secondary` e `color_button` em **Configurações da loja → Identidade visual**. São opcionais e persistidas no registro único `store_settings`. A apresentação pública usa `App\Support\Storefront\Appearance` para sanitizar/derivar variáveis CSS aplicadas no `<body>` e `public/css/storefront/appearance.css` depois dos estilos do Vite. O cabeçalho, rodapé, favicon e OG padrão leem a logo no disco público, mantendo a marca SABA como fallback. Templates 1 e 2 têm padrões distintos. A escolha de template continua exclusivamente no comando Artisan, via `.env`. O painel Filament permanece com a identidade própria e não é temático. Não é necessário rebuild de assets ao alterar cores ou logo.

## Institutional pages and cookie consent

`/quem-somos`, `/politica-de-trocas-e-devolucoes` and `/politica-de-privacidade` share `components/store/layout`, breadcrumb, institutional typography and sanitized rich text. The privacy page reuses `institutional_pages` with key `privacy`; without a record it shows a neutral “em preparação” state.

The shared layout also renders `components/store/cookie-consent.blade.php` after the footer. The notice is a fixed, dismissible white card using the active template colors through the existing CSS variables. It is server-rendered hidden when the encrypted preference cookie is valid, shows only enabled categories, and reopens through the footer link **Gerenciar cookies** without login. When only necessary cookies exist, it offers acknowledgement rather than simulated accept/reject controls. The JavaScript module `resources/js/cookie-consent.js` persists choices through `POST /cookies/consentimento` and exposes `window.SabaConsent` for future opt-in integrations; there is no tag manager.
