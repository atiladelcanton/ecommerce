# Tabelas de medidas reutilizáveis e clonagem de produtos

## Comportamento

O produto pode não ter medidas, guardar uma tabela personalizada em `products.size_guide` ou referenciar uma tabela compartilhada por `products.size_guide_id`. Os dados personalizados existentes continuam no JSON e não são convertidos automaticamente. O vínculo é opcional e protegido por FK `RESTRICT`; um registro de `size_guides` pode ser associado a vários produtos. A validação do editor compartilhado preserva os mesmos limites e regras das tabelas personalizadas.

Atualizar uma `SizeGuide` altera a prévia pública de todos os produtos vinculados. Desvincular copia basis, instruções, tolerância e linhas para o JSON do produto e limpa o FK, dentro de transação. A interface requer confirmação antes de substituir ou remover dados personalizados. Tabelas vinculadas não podem ser apagadas; há validação amigável na Action e uma constraint no banco como última defesa.

A vitrine carrega a relação apenas nos contextos que exibem detalhe/galeria e resolve a tabela compartilhada com eager loading. As páginas públicas usam a mesma renderização sem depender do template ativo; todos os cinco templates são cobertos pelo teste do guia. Não há cache de aplicação para detalhes do produto/tabela que exija invalidação.

## Clonagem de produtos

`CloneProductAction` usa uma lista explícita de atributos, bloqueia a linha do produto original e cria a cópia em transação. SKU fica nulo, slug é calculado contra os slugs existentes e permanece sujeito à constraint única, nome indica cópia, estado fica inativo e sem destaque. A opção de imagens copia os bytes para caminhos UUID no disco `public`; os registros novos apontam apenas para esses caminhos. Falha de leitura/cópia ou inserção remove somente arquivos gerados para aquela tentativa e a transação desfaz os registros.

Variações ativas são recriadas pela Action existente, com estoque zero e sem SKU; o estoque do produto também é zero. Não são carregados nem copiados pedidos, reservas, movimentações, quantidades vendidas, analytics, favoritos, avaliações, identificadores externos ou estados operacionais. Uma tabela personalizada é gravada como JSON independente; uma tabela reutilizável conserva seu FK. Imagens são opcionais e desmarcadas no modal. Pré-venda também é opcional; a janela expirada ou expedição vencida é descartada e a cópia passa a disponibilidade imediata, continuando inativa. Preço promocional sem janela temporal do modelo é copiado somente quando a opção de preços está marcada; operador deve revisar o preço antes de ativar.

O modal cria um UUID de solicitação, protegido por lock de cache para tornar a repetição do mesmo envio idempotente durante o período de retenção. A action valida categoria e preço de substituição no servidor. A tela ainda exige permissões de criação e visualização. Slugs e SKUs não têm constraints enfraquecidas.

## Banco e deploy

As migrations incrementais são:

1. `2026_12_18_000002_create_size_guides_table.php`: cria `size_guides`, nome único, conteúdo JSON validado e timestamps.
2. `2026_12_18_000003_add_size_guide_id_to_products_table.php`: adiciona FK nullable com exclusão restrita.

Antes de atualizar uma instalação, faça backup de código e banco conforme o procedimento operacional. Atualize o código e rode `php artisan migrate --force`; não é necessário backfill, job ou troca de configuração. Não reverta a migration enquanto existirem vínculos. Para atualizar código distribuído em instalações independentes, use o procedimento de `project:clone` descrito em `AGENTS.md` e aplique migrations após revisão no destino.

## Homologação manual

1. Crie uma tabela de medidas e confirme que tamanho, medida, tolerância e instrução salvam.
2. Vincule-a a dois produtos e confirme que ambos mostram a tabela no storefront.
3. Edite a tabela; confirme que ambos refletem a alteração sem regravar produtos.
4. Tente excluir a tabela vinculada e confirme o bloqueio e o contador.
5. Desvincule um produto, atualize a reutilizável e confirme que a cópia daquele produto não muda; o outro produto deve refletir a atualização.
6. Teste ausência, guia personalizada e guia reutilizável nos templates 1 a 5.
7. Clone produto simples e produto com variações usando as opções padrão. Confirme SKU vazio, slug distinto, inatividade, destaque desligado, estoque geral/variações em zero e ausência de pedidos/reservas.
8. Teste clone com imagens e sem imagens. Apague/substitua a imagem da cópia no fluxo administrativo e confirme que a original segue íntegra.
9. Teste copiar uma tabela personalizada, reutilizar uma tabela vinculada e manter pré-venda desligada por padrão. Simule janela de pré-venda expirada e confirme que ela não é reativada.
10. Revise preços, conteúdo, embalagem e SEO do clone antes de ativar. Homologue também com usuário sem permissão de catálogo.
