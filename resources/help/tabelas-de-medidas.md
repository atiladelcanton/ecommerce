## Tabelas de medidas reutilizáveis

Use uma tabela reutilizável quando vários produtos compartilham a mesma grade de tamanhos e medidas. Abra **[Catálogo → Tabelas de medidas](/admin/size-guides)**. O cadastro exige acesso ao módulo de produtos do catálogo.

### Criar e editar

1. Clique em **Nova tabela de medidas**.
2. Dê um nome fácil de reconhecer, como **Camiseta adulto unissex** ou **Luva de proteção tamanho padrão**.
3. Escolha se os números são **Medidas da peça** ou **Medidas corporais**.
4. Informe instruções e tolerância somente quando forem conhecidas.
5. Adicione cada tamanho e uma ou mais medidas em centímetros. Confira os números e salve.

Na lista, **Produtos vinculados** mostra quantos produtos usam a tabela. Ao editar e salvar, os dados novos aparecem em todos eles. Teste a página de um produto para confirmar que a medida e a orientação estão corretas. Como exemplos, roupas podem usar largura e comprimento; luvas podem usar circunferência da mão; calçados podem usar comprimento do pé, se essa for a medida confirmada pelo fornecedor.

### Usar em produtos

Na edição ou criação de produto, abra **Tabela de medidas (opcional)** e escolha **Usar tabela reutilizável**. Pesquise e selecione a tabela; a prévia mostra o conteúdo que será apresentado ao comprador. Salve o produto para confirmar o vínculo.

Também é possível cadastrar uma nova tabela reutilizável no próprio formulário. Preencha nome e medidas na ação **Cadastrar nova tabela reutilizável**; a tabela será criada e selecionada. Depois salve o produto para confirmar o vínculo.

Se o produto já tiver medidas personalizadas, o formulário oferece **Salvar tabela personalizada como reutilizável**. Informe um nome único. O conteúdo atual é copiado para o cadastro compartilhado e o produto passa a usá-lo.

### Desvincular, substituir ou remover

- Para ter uma cópia independente, use **Desvincular e editar cópia personalizada** no produto. A versão atual da tabela é copiada para o produto antes de remover o vínculo; mudanças futuras na tabela compartilhada não alteram essa cópia.
- Ao trocar uma personalizada por uma reutilizável, confirme a substituição. O sistema avisa que o conteúdo local será substituído; se quiser preservá-lo, salve-o como reutilizável antes.
- Para deixar o produto sem medidas, escolha **Sem tabela de medidas** e confirme. A remoção é salva junto com o produto.
- Para clonar uma tabela cadastrada, use **Clonar tabela** na lista ou na edição. A nova tabela tem nome com “Cópia” e começa sem produtos vinculados.
- Uma tabela com produtos vinculados não pode ser excluída. Desvincule ou troque cada produto primeiro; o contador ajuda a conferir.

### Erros comuns e avisos

- Cada tamanho precisa ter ao menos uma medida. Valores precisam ser maiores que zero e podem ter até duas casas decimais.
- Não repita o nome de um tamanho, nem o nome de uma medida dentro do mesmo tamanho.
- O nome da tabela precisa ser único.
- Se não selecionar uma tabela no modo reutilizável, o produto não será salvo.
- A tabela não muda variações de venda, preço, SKU, estoque ou dimensões de envio.
- Confirme as medidas com o fabricante ou fornecedor antes de publicar. A tabela pública é exibida nos cinco templates da loja.

Para atualização de código em outra instalação, faça backup conforme o procedimento normal, atualize o código e execute `php artisan migrate --force`. As migrations são incrementais e preservam as tabelas personalizadas já existentes; não há backfill. Homologue criando uma tabela, vinculando dois produtos de teste, editando a tabela, conferindo ambos no storefront, desvinculando um deles e confirmando que a cópia personalizada permaneceu após outra edição compartilhada.
