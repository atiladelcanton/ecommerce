<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Deployment\ProjectCloner;
use Illuminate\Console\Command;
use RuntimeException;
use Symfony\Component\Process\Process;

final class CloneProjectCommand extends Command
{
    protected $signature = 'project:clone
        {destination : Pasta da loja de destino, relativa ao diretório atual ou absoluta}
        {--dry-run : Apenas mostrar o que seria copiado, sem fazer alterações}
        {--no-backup : Não guardar cópias dos arquivos substituídos}
        {--skip-cache-clear : Não limpar o cache Laravel no destino}';

    protected $description = 'Atualiza outra instalação da loja sem copiar .env, uploads, vendor ou caches.';

    public function handle(): int
    {
        $this->components->info($this->option('dry-run') ? 'Prévia da atualização entre lojas' : 'Atualização segura entre lojas');

        try {
            $result = (new ProjectCloner(
                base_path(),
                (string) $this->argument('destination'),
                (bool) $this->option('dry-run'),
                ! (bool) $this->option('no-backup'),
            ))->execute();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $this->line('Origem: '.$result['source']);
        $this->line('Destino: '.$result['destination']);
        $this->table(['Verificação', 'Resultado'], [
            ['Arquivos '.($this->option('dry-run') ? 'a copiar' : 'copiados/atualizados'), $result['copied']],
            ['Arquivos já iguais', $result['unchanged']],
            ['Arquivos anteriores preservados em backup', $result['backups']],
            ['Links simbólicos da origem ignorados', $result['skipped_links']],
            ['Storage da loja', $result['storage_link']],
            ['Configuração .env do destino', $result['env_exists'] ? 'preservada' : 'não encontrada'],
        ]);
        if ($result['backup_directory'] !== null) {
            $this->line('Backup de código: '.$result['backup_directory']);
        }
        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }

        if ($this->option('dry-run')) {
            $this->comment('Prévia concluída. Execute sem --dry-run para aplicar.');
            return self::SUCCESS;
        }

        if ($result['env_exists'] && is_file($result['destination'].'/vendor/autoload.php') && ! $this->option('skip-cache-clear')) {
            $process = new Process([PHP_BINARY, 'artisan', 'optimize:clear', '--no-interaction'], $result['destination']);
            $process->setTimeout(120);
            try {
                $process->run();
                if ($process->isSuccessful()) {
                    $this->info('Cache Laravel do destino limpo.');
                } else {
                    $this->warn('Não foi possível limpar o cache automaticamente. Execute no destino: php artisan optimize:clear');
                }
            } catch (\Throwable $exception) {
                $this->warn('Falha ao executar optimize:clear no destino: '.$exception->getMessage());
            }
        } else {
            $this->comment('Limpeza automática do cache não executada (sem .env/vendor ou desativada).');
        }
        if ($result['migrations_changed']) {
            $this->warn('Existem migrations novas/alteradas. Após fazer backup do banco do DESTINO, revise e execute nele: php artisan migrate --force');
        }
        if ($result['dependencies_changed']) {
            $this->warn('composer.json/lock alterados: confira a necessidade de composer install --no-dev --optimize-autoloader NO DESTINO.');
        }
        if (! $result['env_exists']) {
            $this->warn('Para colocar uma loja NOVA no ar, configure seu próprio .env, banco, APP_KEY, dependências, servidor web e migrations. Não copie o .env de outro cliente.');
        }
        if (str_starts_with($result['storage_link'], 'ATENÇÃO')) {
            $this->warn('O link de uploads não pôde ser ajustado: existe pasta real em public/storage. Preserve os arquivos e peça revisão técnica.');
        }
        $this->info('Cópia concluída sem excluir arquivos do destino nem alterar seu banco de dados.');

        return self::SUCCESS;
    }
}
