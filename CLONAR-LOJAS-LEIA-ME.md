# Atualizar ou copiar uma loja sem prejudicar outra

Este projeto oferece o comando **`php artisan project:clone`**, próprio para instalar o mesmo código em lojas diferentes no mesmo servidor. Ele substitui o uso de `\cp -R * ../outra-loja/`.

## Atualizar a Lojinha a partir da pasta do SABA

Entre na pasta da instalação que **possui a versão mais atualizada do código** e execute:

```bash
php artisan project:clone ../lojinha-da-amora.zensolutions.com.br/
```

Não é preciso passar outros argumentos para atualizar uma loja que já funciona e tem `.env`, `vendor` e banco próprios. O destino pode ser um caminho absoluto ou relativo ao diretório de onde o comando é executado.

**Se quiser conferir antes de copiar**:

```bash
php artisan project:clone ../lojinha-da-amora.zensolutions.com.br/ --dry-run
```

A prévia não altera arquivos, backups, links nem caches. A execução normal atualiza os arquivos diferentes, **sem apagar arquivos ausentes na origem**, cria backup dos arquivos de código substituídos e tenta limpar o cache do Laravel no destino.

## O que é compartilhado e o que é exclusivo de cada cliente

| Copiado da origem | Preservado no destino |
|---|---|
| `app/`, `routes/`, `config/`, `resources/` | `.env` e outros arquivos `.env.*` |
| `database/migrations/` e demais códigos do projeto | `storage/` inteiro: imagens, logos, sessões, logs, backups, uploads |
| `public/build/` (assets compilados do Vite) | `vendor/`, `node_modules/`, arquivos SQLite e caches |
| `composer.json` e `composer.lock` | `bootstrap/cache/`, links particulares e credenciais |
| scripts, testes e atualizações da **Ajuda** | banco de dados da loja |

Não há sincronização de produtos, usuários, pedidos ou configurações comerciais entre lojas. Cada cliente deve ter **seu próprio banco**. O comando nunca faz `migrate:fresh`, `key:generate`, alterações em usuários ou alterações no `.env`.

## O link das imagens é ajustado automaticamente

Se o destino possuir um `public/storage` que aponte indevidamente para outra instalação, o comando substituirá **somente o link simbólico**, criando este formato relativo:

```text
public/storage -> ../storage/app/public
```

Ele **não apaga as imagens nem a pasta `storage/`**. Se encontrar `public/storage` como uma **pasta real**, vai mantê-la intacta e indicar que o responsável técnico deve analisar essa situação antes de alterar a estrutura de uploads.

## Backups e pós-atualização

Os arquivos de código modificados pelo comando ficam guardados sob:

```text
storage/app/project-clone-backups/AAAAmmdd-HHMMSS-identificador/
```

A pasta de backup é **privada**, não fica em `public/`. Se um arquivo não mudou, não é recopiado nem gera backup.

- Quando já há `.env` e `vendor/` no destino, o comando tenta executar `php artisan optimize:clear` **no destino**.
- Se copiar migrations novas, ele avisa: faça backup do **banco do destino** e só então avalie `php artisan migrate --force` dentro da pasta daquela loja.
- Se copiar `composer.json` ou `composer.lock`, ele avisa para revisar se é necessário `composer install --no-dev --optimize-autoloader` **no destino**. Não executa Composer por conta própria.
- Não exige Node.js no servidor se os arquivos de `public/build/` já estiverem compilados na origem.
- Não usa `--delete` e não exclui arquivos antigos do destino, inclusive se estiverem fora da versão atual. Exclusões de arquivos de código devem ser feitas conscientemente, depois de revisar o impacto.

## Uma loja inteiramente nova

O comando também consegue criar uma **pasta de destino inexistente** e copiar o código. Contudo, para **entrar em produção** é necessário configurar, de maneira independente: `.env`, `APP_KEY` nova (apenas para a loja nova), banco próprio, domínio, `vendor/`/Composer, migrations, servidor web e tarefas de fila/agendamento. Por segurança ele **não copia as chaves da origem** nem inventa uma conexão com banco de dados.

Não use `php artisan key:generate` numa loja já em operação: isso pode tornar ilegíveis informações criptografadas. Em uma instalação nova e vazia, gere a chave antes de guardar dados criptografados.

## Se receber erro 403 no `/admin`

O comando não altera grupos de usuários ou bancos. Confira se cada instalação aponta para **seu próprio banco**, tem `APP_URL` correto, `SESSION_COOKIE` diferente e grupo Administrador atribuído ao usuário correto.

Na pasta de cada loja, execute:

```bash
php artisan loja:diagnosticar
```

Não tente resolver 403 desativando autorizações do Filament.

## Mais opções

```bash
php artisan project:clone ../lojinha-da-amora.zensolutions.com.br/ --dry-run
php artisan project:clone ../lojinha-da-amora.zensolutions.com.br/ --skip-cache-clear
php artisan project:clone ../lojinha-da-amora.zensolutions.com.br/ --no-backup
```

A opção `--no-backup` não é recomendada para lojas de produção. O comando recusa copiar sobre sua própria pasta, sobre pastas ancestrais, para dentro da origem ou sobre diretórios existentes que não pareçam projetos Laravel.
