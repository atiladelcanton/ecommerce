## Antes de procurar suporte: diagnóstico rápido

### Produto cadastrado não aparece na loja

1. Confira o produto **Ativo**.
2. Confira a **categoria** ativa e correta.
3. Confirme que o produto não está **Indisponível**.
4. Abra a URL do produto diretamente ou faça uma busca pelo nome/SKU.
5. Caso esteja em promoção, confirme preço promocional válido (maior que zero e inferior ao normal).

### Foto não aparece

- Confira extensão JPG, PNG ou WebP e tamanho de até 5 MB.
- Verifique se a associação de imagem foi salva e se existe foto principal.
- Se várias imagens de toda a loja não aparecem, o armazenamento público pode precisar de ajuste técnico (`storage:link`, permissões ou servidor web). Não mova imagens manualmente para lugares desconhecidos.

### Banner não aparece ou parece “cortado”

- Confira **Ativo**, início/fim e link de mídia.
- Refaça arte de desktop em proporção horizontal recomendada (referência 1600×600), e use imagem mobile adaptada.
- O sistema não exige medidas exatas; altere a composição da arte quando a proporção não corresponder à área de exibição.

### Frete retorna indisponível

1. Confira **CEP de origem** da loja e CEP de destino.
2. Confira **peso em kg** e as três dimensões em cm.
3. Verifique se o serviço/transportadora está habilitado e atendendo a região.
4. Se o item for muito grande, veja restrições de tamanho e peso.
5. Use frete sob consulta, quando oferecido, sem inventar valor de frete nem medidas.

### Cupom não funciona

- Confira código, datas, ativo, limite e subtotal mínimo.
- Veja se a categoria/produto está contemplado e se itens promocionais são permitidos.
- Verifique se o CPF/CNPJ já usou o cupom ou possui reserva pendente.
- Não altere tabelas de cupons diretamente para liberar uso.

### Pagamento consta pendente, mas cliente pagou

1. Consulte a cobrança no painel **Asaas**.
2. Confira **Meios de Pagamento → Últimas cobranças** e o status do pedido.
3. Confira se a URL e token de webhook estão corretos, além do ambiente Sandbox/Produção.
4. **Não marque como pago manualmente** apenas com foto de comprovante: solicite diagnóstico técnico da confirmação.

### Etiqueta não foi gerada

- Confira pedido pago, modo de frete, documento fiscal/de conteúdo, chave de NF-e e medidas.
- Rejeição 422 exige correção dos dados indicados.
- Compra de resultado incerto exige **Verificar envio** antes de qualquer nova tentativa.
- Em Sandbox, algumas impressões/formatos podem não estar disponíveis.

### IA apresenta erro

- Faça **Salvar e testar conexão** na página de IA.
- Confira chave, modelo, ativação e limite mensal interno.
- Se a resposta estiver ruim, forneça dados técnicos melhores e revise manualmente.

### Blog ou seção “Últimas do Blog” não aparece

- Em **Configurações da loja → Blog**, ative o blog.
- Ative separadamente **Exibir “Últimas do Blog”**.
- Confirme que existem artigos com status publicado e data válida.

### Trocar o visual do template

O administrador **não troca templates**. Ele altera logo e cores em Configurações da loja. Para mudar o template inteiro, fale com a equipe técnica da instalação.

## Quando a situação exige suporte técnico

- Erros HTTP 500, páginas em branco, arquivos internos expostos.
- Cobrança/estorno duplicado, webhook suspeito ou pedido marcado pago incorretamente.
- Resultado incerto de compra de etiqueta ainda não resolvido por **Verificar envio**.
- Inconsistência de estoque, documento fiscal incorreto ou violação de autorização de dados.
- Ambiente de testes ligado em loja que deveria cobrar de verdade.

Guarde número do pedido, data/hora, tela da operação e mensagem de erro **sem expor chaves, senhas, tokens ou documentos completos**.

### Logo nova faz upload, mas abre 404 após copiar o sistema para outra loja

Isso pode acontecer quando `public/storage` ficou apontando para o diretório da instalação antiga ou quando o servidor não publica os arquivos desse diretório.

1. Confirme que o técnico configurou o domínio correto em `APP_URL` e que o endereço da loja aponta para a pasta `public` do seu próprio projeto.
2. Peça que o técnico execute `php artisan loja:diagnosticar` **na pasta de cada loja** e compare os resultados. O comando é somente leitura.
3. O arquivo precisa existir em `storage/app/public/store/branding` e ser acessível pelo link `public/storage` **da mesma loja**.
4. Não apague a pasta de imagens. Se o problema for um link simbólico antigo, remova somente o link após confirmar seu destino e refaça-o com `php artisan storage:link`.
5. Depois da correção, atualize a página forçando a recarga. Caso persista, o servidor pode estar bloqueando o acesso a links simbólicos.

### Admin retorna 403 depois de criar uma segunda loja

O erro 403 é uma **negação de acesso**, não um erro da logo. No sistema atual, somente usuários associados a grupos administrativos podem entrar no `/admin`.

1. Primeiro, faça login novamente em uma janela privativa, no domínio correto.
2. Solicite ao técnico uma comparação dos arquivos `.env` **sem revelar senhas**: as duas lojas devem possuir `APP_URL`, banco e cookie de sessão adequados a cada instalação.
3. Execute `php artisan loja:diagnosticar` nas duas pastas. Verifique se o grupo Administrador existe e se há contas sem grupo.
4. Se o usuário estiver sem grupo, somente o responsável técnico deve restaurar o grupo correto da conta legítima, depois de conferir o banco. Não desligue a proteção do Filament para contornar o erro.
5. **Não execute `migrate:fresh` nem `key:generate` como tentativa de correção**: podem causar perda de dados ou invalidar credenciais criptografadas.

### Como o responsável técnico atualiza uma loja sem apagar os dados de outra?

Para quem mantém várias instalações deste e-commerce, existe o comando seguro `php artisan project:clone`. Ele substitui a cópia manual de uma pasta inteira com `cp -R`, que pode sobrescrever logos, arquivos e sessões de outra empresa.

1. O responsável técnico entra **na pasta que contém a versão atualizada** do e-commerce.
2. Para conferir o que mudaria, usa `php artisan project:clone ../pasta-da-outra-loja/ --dry-run`.
3. Para aplicar, executa `php artisan project:clone ../pasta-da-outra-loja/`.
4. O comando mantém o `.env`, as imagens enviadas, os backups, a pasta de dependências e o banco da outra loja. Se encontrar um link antigo em `public/storage`, corrige o link para apontar para os uploads **daquela própria instalação**, sem excluir imagens.
5. O comando cria backup dos arquivos de código substituídos e tenta limpar o cache da loja atualizada.
6. Se houver migrations ou dependências diferentes, o responsável técnico recebe um aviso para aplicar os passos necessários no **destino**. Isso não é feito automaticamente, pois exige revisão e backup do banco.

**Atenção:** este procedimento é para quem administra o **servidor**; o lojista não precisa rodar comandos para usar o catálogo, o checkout ou o painel. Uma loja nova ainda precisa ter `.env`, banco, domínio e configurações próprios. Nunca copie chaves de pagamento ou a chave de aplicação de outro cliente. Consulte o arquivo `CLONAR-LOJAS-LEIA-ME.md` entregue com o projeto para todos os cuidados.
