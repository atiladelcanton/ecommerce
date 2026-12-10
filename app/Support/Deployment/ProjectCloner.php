<?php

declare(strict_types=1);

namespace App\Support\Deployment;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Copia somente o código compartilhado entre instalações de uma mesma aplicação.
 * Não segue links simbólicos, não copia dados privados e não apaga arquivos no destino.
 */
final class ProjectCloner
{
    /** @var list<string> */
    private const EXCLUDED_DIRECTORIES = [
        '.git', '.github', '.idea', '.vscode', '.fleet',
        'vendor', 'node_modules', 'storage', 'coverage', '.phpunit.cache',
    ];

    /** @var list<string> */
    private const EXCLUDED_FILES = [
        'auth.json', '.npmrc', '.DS_Store', 'npm-debug.log', 'yarn-error.log',
    ];

    public function __construct(
        private readonly string $source,
        private readonly string $destination,
        private readonly bool $dryRun = false,
        private readonly bool $backup = true,
    ) {}

    /**
     * @return array{source: string, destination: string, created: bool, copied: int,
     *     unchanged: int, backups: int, skipped_links: int, skipped_private: int,
     *     backup_directory: ?string, storage_link: string, env_exists: bool,
     *     migrations_changed: bool, dependencies_changed: bool, warnings: list<string>}
     */
    public function execute(): array
    {
        $source = realpath($this->source);
        if ($source === false || ! is_file($source.'/artisan')) {
            throw new RuntimeException('A origem não é uma instalação Laravel válida.');
        }
        // Um symlink no caminho informado pode conduzir a outra instalação.
        $candidate = str_starts_with($this->destination, '/')
            ? rtrim($this->destination, '/')
            : rtrim(getcwd().'/'.$this->destination, '/');
        if (is_link($candidate)) {
            throw new RuntimeException('O caminho do destino é um link simbólico. Informe o diretório real.');
        }
        $destination = $this->resolveDestination($this->destination);

        if ($destination === $source || str_starts_with($destination.'/', $source.'/')
            || str_starts_with($source.'/', $destination.'/')) {
            throw new RuntimeException('O destino não pode ser a origem, sua pasta pai ou uma subpasta da origem.');
        }
        if (is_link($destination)) {
            throw new RuntimeException('O diretório de destino é um link simbólico; use o caminho real da instalação.');
        }
        if (file_exists($destination) && ! is_dir($destination)) {
            throw new RuntimeException('O destino existe, mas não é um diretório.');
        }

        $created = ! is_dir($destination);
        if (! $created && $this->isNonempty($destination) && ! is_file($destination.'/artisan')) {
            throw new RuntimeException('O destino não parece ser um projeto Laravel. Operação cancelada para proteger outros arquivos.');
        }

        $result = [
            'source' => $source,
            'destination' => $destination,
            'created' => $created,
            'copied' => 0,
            'unchanged' => 0,
            'backups' => 0,
            'skipped_links' => 0,
            'skipped_private' => 0,
            'backup_directory' => null,
            'storage_link' => 'não verificado',
            'env_exists' => is_file($destination.'/.env'),
            'migrations_changed' => false,
            'dependencies_changed' => false,
            'warnings' => [],
        ];

        // Escolhemos uma pasta privada diferente em cada execução. Nunca guardamos
        // backups em public/ ou sobrescrevemos um backup anterior.
        if ($created && ! $this->dryRun && ! mkdir($destination, 0755) && ! is_dir($destination)) {
            throw new RuntimeException('Não foi possível criar o diretório do destino.');
        }
        // Falha cedo se os diretórios privados do destino são links de outra loja.
        foreach (['storage', 'bootstrap', 'public', 'storage/app', 'storage/app/public', 'storage/app/project-clone-backups', 'bootstrap/cache'] as $path) {
            if (is_link($destination.'/'.$path)) {
                throw new RuntimeException("Diretório privado é um link simbólico no destino: {$path}. Revise antes de copiar.");
            }
        }

        $backupDirectory = $destination.'/storage/app/project-clone-backups/'.date('Ymd-His').'-'.bin2hex(random_bytes(4));
        // O filtro impede entrar em vendor/, storage/ e .git/; sem isso,
        // um projeto com muitos arquivos poderia levar minutos para percorrer.
        $sourceFiles = new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS);
        $filtered = new RecursiveCallbackFilterIterator(
            $sourceFiles,
            function ($item) use ($source, &$result): bool {
                $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($source) + 1));
                if ($this->shouldExclude($relative)) {
                    ++$result['skipped_private'];
                    return false;
                }
                if ($item->isLink()) {
                    ++$result['skipped_links'];
                    return false;
                }
                return true;
            },
        );
        $iterator = new RecursiveIteratorIterator($filtered, RecursiveIteratorIterator::SELF_FIRST);

        foreach ($iterator as $item) {
            $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($source) + 1));
            if ($item->isDir()) {
                // Pastas são criadas à medida que arquivos são copiados;
                // evita a propagação de diretórios vazios e cache de execução.
                continue;
            }
            if (! $item->isFile()) {
                continue;
            }

            $target = $destination.'/'.$relative;
            if (is_link($target)) {
                throw new RuntimeException("O destino contém um link inesperado: {$relative}. Nenhum link será sobrescrito.");
            }
            if (file_exists($target) && ! is_file($target)) {
                throw new RuntimeException("O arquivo {$relative} está ocupado por uma pasta no destino.");
            }
            if (is_file($target) && hash_file('sha256', $item->getPathname()) === hash_file('sha256', $target)) {
                ++$result['unchanged'];
                continue;
            }

            ++$result['copied'];
            if (str_starts_with($relative, 'database/migrations/')) {
                $result['migrations_changed'] = true;
            }
            if (in_array($relative, ['composer.json', 'composer.lock'], true)) {
                $result['dependencies_changed'] = true;
            }
            if ($this->dryRun) {
                continue;
            }

            $this->ensureDirectory(dirname($target), $destination);
            if (is_file($target) && $this->backup) {
                $backupTarget = $backupDirectory.'/'.$relative;
                $this->ensureDirectory(dirname($backupTarget), $destination);
                if (! copy($target, $backupTarget)) {
                    throw new RuntimeException("Não foi possível fazer backup de {$relative}. Cópia interrompida.");
                }
                $result['backup_directory'] = $backupDirectory;
                ++$result['backups'];
            }
            $temporary = tempnam(dirname($target), '.project-clone-');
            if ($temporary === false) {
                throw new RuntimeException("Não foi possível criar arquivo temporário para {$relative}.");
            }
            try {
                if (! copy($item->getPathname(), $temporary) || ! chmod($temporary, 0644) || ! rename($temporary, $target)) {
                    throw new RuntimeException("Falha ao copiar {$relative}.");
                }
            } finally {
                if (file_exists($temporary)) {
                    @unlink($temporary);
                }
            }
        }

        if (! $this->dryRun) {
            $this->ensureDirectory($destination.'/storage/app/public', $destination);
            foreach (['storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $directory) {
                $this->ensureDirectory($destination.'/'.$directory, $destination);
            }
        }
        $result['storage_link'] = $this->fixStorageLink($destination);
        $result['env_exists'] = is_file($destination.'/.env');
        if (! $result['env_exists']) {
            $result['warnings'][] = 'Destino sem .env: é uma instalação nova/incompleta. Configure credenciais, URL, banco e APP_KEY próprios antes de usar.';
        }
        $this->checkInstallationIsolation($source, $destination, $result['warnings']);

        return $result;
    }

    private function resolveDestination(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            throw new RuntimeException('Informe o diretório de destino.');
        }
        $full = str_starts_with($path, '/') ? $path : getcwd().'/'.$path;
        $full = rtrim($full, '/');
        if ($full === '' || $full === '/') {
            throw new RuntimeException('Não é permitido usar a raiz do sistema como destino.');
        }
        if (file_exists($full)) {
            return realpath($full) ?: throw new RuntimeException('Não foi possível identificar o destino.');
        }
        $parent = realpath(dirname($full));
        if ($parent === false || ! is_dir($parent)) {
            throw new RuntimeException('A pasta pai do destino deve existir. Confira o caminho informado.');
        }

        return $parent.'/'.basename($full);
    }

    private function isNonempty(string $path): bool
    {
        foreach (new FilesystemIterator($path, FilesystemIterator::SKIP_DOTS) as $entry) {
            return true;
        }

        return false;
    }

    private function shouldExclude(string $relative): bool
    {
        $segments = explode('/', $relative);
        $filename = end($segments);
        foreach ($segments as $segment) {
            if (in_array($segment, self::EXCLUDED_DIRECTORIES, true)) {
                return true;
            }
            if ($segment === '.env' || str_starts_with($segment, '.env.')) {
                return true;
            }
        }

        if (in_array($filename, self::EXCLUDED_FILES, true)) {
            return true;
        }
        if (str_starts_with($relative, 'bootstrap/cache/') || $relative === 'bootstrap/cache'
            || str_starts_with($relative, 'public/storage/') || $relative === 'public/storage'
            || $relative === 'public/hot') {
            return true;
        }
        if (preg_match('/\.(?:zip|tar|gz|sql|sqlite|sqlite3|log|bak)$/i', $filename) === 1) {
            return true;
        }
        if (preg_match('/^database\/.*\.(?:sqlite|sqlite3)$/i', $relative) === 1) {
            return true;
        }

        return false;
    }

    private function ensureDirectory(string $directory, string $destination): void
    {
        // Nunca atravessa um link simbólico preexistente no destino.
        $relative = substr($directory, strlen($destination));
        $cursor = $destination;
        foreach (array_filter(explode('/', $relative)) as $segment) {
            $cursor .= '/'.$segment;
            if (is_link($cursor)) {
                throw new RuntimeException("Pasta de destino é um link simbólico: {$cursor}.");
            }
            if (! is_dir($cursor) && ! mkdir($cursor, 0755) && ! is_dir($cursor)) {
                throw new RuntimeException("Não foi possível criar a pasta {$cursor}.");
            }
        }
    }

    private function fixStorageLink(string $destination): string
    {
        $link = $destination.'/public/storage';
        $target = '../storage/app/public';
        if (is_dir($link) && ! is_link($link)) {
            return 'ATENÇÃO: public/storage é uma pasta real; preservada sem alterações.';
        }
        if (is_link($link)) {
            if (readlink($link) === $target) {
                return 'OK: link relativo já configurado.';
            }
            if ($this->dryRun) {
                return 'Prévia: o link antigo será substituído por um link relativo.';
            }
            if (! unlink($link)) {
                throw new RuntimeException('Não foi possível remover o link antigo public/storage (nenhum arquivo de upload foi excluído).');
            }
        } elseif ($this->dryRun) {
            return 'Prévia: link relativo public/storage será criado.';
        }
        if (! $this->dryRun) {
            $this->ensureDirectory($destination.'/public', $destination);
            if (! symlink($target, $link)) {
                throw new RuntimeException('Não foi possível criar o link relativo public/storage.');
            }
        }

        return $this->dryRun ? 'Prévia: link de storage não modificado.' : 'OK: public/storage -> ../storage/app/public';
    }

    /** @param list<string> $warnings */
    private function checkInstallationIsolation(string $source, string $destination, array &$warnings): void
    {
        $from = $this->readEnv($source.'/.env');
        $to = $this->readEnv($destination.'/.env');
        if ($from === [] || $to === []) {
            return;
        }
        if (! empty($from['DB_DATABASE']) && $from['DB_DATABASE'] === ($to['DB_DATABASE'] ?? null)
            && ($from['DB_HOST'] ?? '') === ($to['DB_HOST'] ?? '')) {
            $warnings[] = 'ATENÇÃO: origem e destino parecem usar o mesmo banco de dados. Confira os dois .env antes de abrir a loja.';
        }
        if (! empty($from['APP_KEY']) && $from['APP_KEY'] === ($to['APP_KEY'] ?? null)) {
            $warnings[] = 'ATENÇÃO: as duas instalações compartilham APP_KEY. NÃO altere a chave de uma loja já em uso sem planejar a migração dos dados criptografados.';
        }
        if (! empty($from['SESSION_COOKIE']) && $from['SESSION_COOKIE'] === ($to['SESSION_COOKIE'] ?? null)) {
            $warnings[] = 'Origem e destino têm o mesmo SESSION_COOKIE; prefira um nome único por loja para evitar conflito entre sessões.';
        }
    }

    /** @return array<string, string> */
    private function readEnv(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            return [];
        }
        $values = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            if (preg_match('/^\s*(APP_KEY|DB_DATABASE|DB_HOST|SESSION_COOKIE)\s*=\s*(.*?)\s*$/', $line, $match)) {
                $values[$match[1]] = trim($match[2], " \t\"'");
            }
        }

        return $values;
    }
}
