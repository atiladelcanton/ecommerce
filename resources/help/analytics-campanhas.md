## Para que servem campanhas de divulgação

Uma campanha organiza links que você compartilha de forma orgânica, como uma divulgação no Instagram, WhatsApp, Facebook, TikTok, YouTube, e-mail ou site parceiro. Ela não é promoção, cupom, anúncio pago nem programa de influenciadores. O sistema acrescenta identificadores ao link e reconhece a origem quando alguém aceita a categoria de cookies **Análise**.

## Cadastrar ou editar uma campanha

No painel, abra **Analytics → Campanhas**. Escolha **Nova campanha**, informe o nome e, se quiser, uma descrição e as datas de início e término. Deixe o status como **Ativa** para criar novos links. Salve. O identificador técnico é criado a partir do nome na primeira gravação; ele não muda quando você renomeia a campanha.

O acesso requer a permissão **Analytics — Gerenciar campanhas e links orgânicos**. O grupo Administrador e o grupo Operacional já têm essa permissão; em grupos personalizados, um administrador pode habilitá-la em **Acessos → Grupos**.

Para alterar uma campanha existente, escolha **Abrir**, edite os campos e salve. **Arquivar** conserva os resultados e os links já compartilhados. Links antigos continuam abrindo a página da loja; a tela não permite gerar links novos para uma campanha arquivada.

## Criar links para divulgar

Abra a campanha e, em **Novo link de divulgação**, escolha um destino. Para um produto ou categoria, use o campo de pesquisa e selecione o cadastro. Também há páginas públicas da loja e uma URL personalizada do mesmo domínio.

Escolha o canal e o local/formato, por exemplo **Instagram → Stories**, **Facebook → Grupos**, **WhatsApp → Status**, **TikTok → Vídeo**, **YouTube → Shorts**, **E-mail → Newsletter**, **Telegram → Postagem** ou **Sites parceiros → Artigo**. A identificação do conteúdo é opcional; use-a para diferenciar uma peça, como “coleção verão”. Clique em **Gerar link de divulgação** e depois em **Copiar**. Compartilhe esse endereço direto, sem remover o final que começa com `?`.

Exemplos: Instagram Stories gera origem `instagram`, mídia `social` e conteúdo `stories`; Facebook em grupo usa `facebook`, `social` e `grupo`; WhatsApp Status usa `whatsapp`, `messaging` e `status`; newsletter usa `email`, `email` e `newsletter`.

Se o mesmo link já existir na campanha, ele é reutilizado em vez de duplicado. Você pode arquivar um link sem apagar histórico ou invalidar o endereço que já foi compartilhado.

## O que significam os parâmetros

- `utm_source`: canal de origem, como `instagram`, `whatsapp` ou `email`.
- `utm_medium`: tipo de divulgação, como `social`, `messaging`, `referral` ou `email`.
- `utm_campaign`: identificador estável da campanha, criado pelo sistema.
- `utm_content`: local/formato ou identificação opcional do conteúdo.
- `utm_term`: continua sendo aceito na coleta de links existentes, mas não é necessário para criar links nesta tela.

Você não precisa editar esses códigos. Outros parâmetros que já existirem na URL são preservados; os UTMs são substituídos pelos valores da campanha para evitar duplicação.

## Consultar e interpretar resultados

Selecione uma campanha e ajuste o período. A tela apresenta visitantes únicos identificados, sessões, visualizações, adições ao carrinho, checkouts iniciados, pedidos criados, compras aprovadas, conversão e receita atribuída. Abaixo, os agrupamentos mostram o desempenho por combinação de origem/mídia/conteúdo, equivalente aos links identificáveis, e os produtos que tiveram visualizações ou adições observadas.

**Visitantes únicos** são identidades analíticas consentidas; **sessões** são visitas agrupadas; **visualizações** são páginas abertas observadas. Nenhuma delas é uma contagem de cliques externos no Instagram ou em outra plataforma. **Pedidos criados** inclui pedidos atribuídos que podem ainda não ter sido pagos. **Compras aprovadas** e **receita atribuída** vêm dos eventos de pagamento aprovado registrados pelo Analytics; a receita não é contada novamente por pedido.

Os dados consolidados podem levar cerca de 15 minutos para aparecer. Visitantes que recusaram Análise podem não estar representados. Campanhas UTM criadas fora desta página continuam aparecendo em **Analytics → Aquisição**; essa página também mostra referências sem cadastro no gerenciamento de campanhas. Aquisição reúne fontes e campanhas observadas, enquanto Campanhas ajuda a organizar links próprios e consultar seu desempenho.

Resultados dependem de consentimento, coleta ativa, navegador e dados ainda dentro do período de retenção. Uma campanha ou link sem números pode ainda não ter tráfego consentido ou consolidação concluída; não significa que houve zero cliques externos.
