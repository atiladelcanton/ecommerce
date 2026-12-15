# Implantação no cPanel com Git

## Arquivos que não devem ser versionados

O repositório ignora arquivos `.env*`, exceto `.env.example`, dependências locais (`vendor/` e `node_modules/`), caches Laravel/Filament, views compiladas, sessões, temporários do Livewire e logs. Os arquivos `.gitkeep` permanecem para manter a estrutura necessária dos diretórios. O link `public/storage` também é local.

O arquivo `public/build/manifest.json` permanece rastreado como referência da estratégia atual de implantação. Inclua no pacote da mesma versão os assets compilados de `public/build`; não remova nem substitua esses arquivos durante a limpeza de caches.

## Primeira atualização após a limpeza do índice

Em instalações cPanel que ainda têm esses artefatos rastreados, a atualização que remove os arquivos do índice pode encontrar alterações locais nos mesmos caminhos. Antes de atualizar, faça backup conforme o procedimento da loja e confira `git status --short`. Se o Git apontar conflito em cache, sessão, view compilada, temporário ou log, preserve uma cópia e reconcilie somente esses artefatos gerados; não use `git reset --hard` ou `git clean` e não substitua `.env`, uploads ou outros dados de `storage/`.

Depois que a primeira atualização concluir, esses artefatos deixam de ser rastreados e as regras de `.gitignore` impedem que novas versões locais bloqueiem os próximos `git pull`. O Laravel pode recriar os caches conforme necessário. A configuração local da loja continua em `.env` e os dados persistentes continuam no servidor.
