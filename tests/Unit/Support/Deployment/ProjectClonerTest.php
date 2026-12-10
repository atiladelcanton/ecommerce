<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Deployment;

use App\Support\Deployment\ProjectCloner;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ProjectClonerTest extends TestCase
{
    private string $root;
    private string $source;
    private string $destination;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/project-cloner-test-'.bin2hex(random_bytes(6));
        $this->source = $this->root.'/saba';
        $this->destination = $this->root.'/lojinha';
        mkdir($this->source, 0755, true);
        mkdir($this->destination, 0755, true);
        $this->put($this->source, 'artisan', 'laravel source');
        $this->put($this->source, 'app/Models/Product.php', '<?php // atualizado');
        $this->put($this->source, 'public/build/manifest.json', '{"build":true}');
        $this->put($this->source, 'storage/app/public/store/branding/logo.png', 'source-logo');
        $this->put($this->source, 'vendor/autoload.php', 'source-vendor');
        $this->put($this->source, '.env', "APP_KEY=base64:source-secret\nDB_HOST=localhost\nDB_DATABASE=saba\nSESSION_COOKIE=saba_session\n");
        $this->put($this->source, 'bootstrap/cache/config.php', 'source-cache');

        $this->put($this->destination, 'artisan', 'laravel destination');
        $this->put($this->destination, 'app/Models/Product.php', '<?php // antigo');
        $this->put($this->destination, 'storage/app/public/store/branding/logo.png', 'destination-logo');
        $this->put($this->destination, 'vendor/autoload.php', 'destination-vendor');
        $this->put($this->destination, '.env', "APP_KEY=base64:destination-secret\nDB_HOST=localhost\nDB_DATABASE=lojinha\nSESSION_COOKIE=lojinha_session\n");
        $this->put($this->destination, 'bootstrap/cache/config.php', 'destination-cache');
    }

    protected function tearDown(): void
    {
        if (isset($this->root)) {
            $this->delete($this->root);
        }
        parent::tearDown();
    }

    public function test_updates_code_but_preserves_each_shops_private_state_and_backs_up_old_files(): void
    {
        mkdir($this->destination.'/public', 0755, true);
        symlink($this->source.'/storage/app/public', $this->destination.'/public/storage');
        $result = (new ProjectCloner($this->source, $this->destination))->execute();

        self::assertSame('<?php // atualizado', file_get_contents($this->destination.'/app/Models/Product.php'));
        self::assertSame('destination-logo', file_get_contents($this->destination.'/storage/app/public/store/branding/logo.png'));
        self::assertSame('destination-vendor', file_get_contents($this->destination.'/vendor/autoload.php'));
        self::assertSame('destination-cache', file_get_contents($this->destination.'/bootstrap/cache/config.php'));
        self::assertStringContainsString('destination-secret', file_get_contents($this->destination.'/.env'));
        self::assertSame('{"build":true}', file_get_contents($this->destination.'/public/build/manifest.json'));
        self::assertSame('../storage/app/public', readlink($this->destination.'/public/storage'));
        self::assertSame('<?php // antigo', file_get_contents($result['backup_directory'].'/app/Models/Product.php'));
        self::assertGreaterThan(0, $result['backups']);
        self::assertTrue($result['env_exists']);
    }

    public function test_dry_run_does_not_modify_code_or_storage_link(): void
    {
        mkdir($this->destination.'/public', 0755, true);
        symlink($this->source.'/storage/app/public', $this->destination.'/public/storage');
        $result = (new ProjectCloner($this->source, $this->destination, dryRun: true))->execute();

        self::assertGreaterThan(0, $result['copied']);
        self::assertSame('<?php // antigo', file_get_contents($this->destination.'/app/Models/Product.php'));
        self::assertSame($this->source.'/storage/app/public', readlink($this->destination.'/public/storage'));
        self::assertNull($result['backup_directory']);
    }

    public function test_repeating_the_command_does_not_duplicate_backups_for_unchanged_files(): void
    {
        (new ProjectCloner($this->source, $this->destination))->execute();
        $second = (new ProjectCloner($this->source, $this->destination))->execute();

        self::assertSame(0, $second['copied']);
        self::assertSame(0, $second['backups']);
        self::assertNull($second['backup_directory']);
    }

    public function test_prohibits_self_copy_and_nested_targets(): void
    {
        foreach ([$this->source, $this->source.'/nested', $this->root] as $unsafe) {
            try {
                (new ProjectCloner($this->source, $unsafe, dryRun: true))->execute();
                self::fail('Deveria rejeitar o destino '.$unsafe);
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('destino', strtolower($exception->getMessage()));
            }
        }
    }

    public function test_refuses_overwriting_unrelated_directory(): void
    {
        $other = $this->root.'/outra-aplicacao';
        $this->put($other, 'important.txt', 'nao-alterar');
        $this->expectException(RuntimeException::class);
        (new ProjectCloner($this->source, $other))->execute();
    }

    public function test_new_destination_gets_code_and_relative_storage_link_but_not_the_source_env(): void
    {
        $new = $this->root.'/nova-loja';
        $result = (new ProjectCloner($this->source, $new))->execute();

        self::assertTrue($result['created']);
        self::assertFileExists($new.'/artisan');
        self::assertFileDoesNotExist($new.'/.env');
        self::assertFileDoesNotExist($new.'/vendor/autoload.php');
        self::assertSame('../storage/app/public', readlink($new.'/public/storage'));
        self::assertDirectoryExists($new.'/storage/framework/sessions');
        self::assertNotEmpty($result['warnings']);
    }

    private function put(string $base, string $relative, string $contents): void
    {
        $full = $base.'/'.$relative;
        if (! is_dir(dirname($full))) {
            mkdir(dirname($full), 0755, true);
        }
        file_put_contents($full, $contents);
    }

    private function delete(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            unlink($path);
            return;
        }
        if (! is_dir($path)) {
            return;
        }
        foreach (new \FilesystemIterator($path, \FilesystemIterator::SKIP_DOTS) as $file) {
            $this->delete($file->getPathname());
        }
        rmdir($path);
    }
}
