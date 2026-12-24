<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Provider;

use Brain\Monkey\Actions;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Provider\ArchiveCleanup;
use TheFrosty\SatisPress\Provider\Upgrade;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function array_diff;
use function is_dir;
use function ltrim;
use function mkdir;
use function rmdir;
use function rtrim;
use function scandir;
use function sys_get_temp_dir;
use function touch;
use function uniqid;
use function unlink;

class ArchiveCleanupTest extends TestCase
{
    protected string $root = '';

    protected array $options = [];

    public function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir() . '/satispress-cleanup-' . uniqid();
        mkdir($this->root . '/packages', 0777, true);
        mkdir($this->root . '/plugins', 0777, true);
        mkdir($this->root . '/themes', 0777, true);

        Functions\when('path_join')->alias(static fn($base, $path) => rtrim($base, '/') . '/' . ltrim($path, '/'));

        $this->options = [];
        Functions\when('get_option')->alias(fn($name, $default = false) => $this->options[ $name ] ?? $default);
        Functions\when('update_option')->alias(
            function ($name, $value) {
                $this->options[ $name ] = $value;
                return true;
            }
        );
    }

    public function tearDown(): void
    {
        $this->remove_directory($this->root);
        parent::tearDown();
    }

    public function test_register_hooks(): void
    {
        // Brain Monkey can't record callbacks on anonymous classes, so use the real class.
        $provider = new ArchiveCleanup(new Local($this->root . '/packages'), new NullLogger());

        Actions\expectAdded('deleted_plugin')->once()->with([$provider, 'handle_deleted_plugin'], 10, 2);
        Actions\expectAdded('deleted_theme')->once()->with([$provider, 'handle_deleted_theme'], 10, 2);
        Actions\expectAdded('update_option_' . Upgrade::VERSION_OPTION_NAME)->once()->with([$provider, 'delete_orphaned_archives'], 10, 0);

        $provider->register_hooks();
    }

    public function test_deletes_archives_of_packages_that_are_not_installed(): void
    {
        $this->archive('removed-plugin', ['1.0.0', '1.1.0']);
        $this->archive('installed-plugin', ['2.0.0']);
        $this->archive('single-file-plugin', ['1.0.0']);
        $this->archive('installed-theme', ['3.0.0']);

        mkdir($this->root . '/plugins/installed-plugin');
        touch($this->root . '/plugins/single-file-plugin.php');
        mkdir($this->root . '/themes/installed-theme');

        $deleted = $this->get_provider()->delete_orphaned_archives();

        $this->assertSame(['removed-plugin'], $deleted);
        $this->assertDirectoryDoesNotExist($this->root . '/packages/removed-plugin');
        $this->assertFileExists($this->root . '/packages/installed-plugin/installed-plugin-2.0.0.zip');
        $this->assertFileExists($this->root . '/packages/single-file-plugin/single-file-plugin-1.0.0.zip');
        $this->assertFileExists($this->root . '/packages/installed-theme/installed-theme-3.0.0.zip');
    }

    public function test_keeps_a_directory_that_still_has_other_files(): void
    {
        $this->archive('removed-plugin', ['1.0.0']);
        touch($this->root . '/packages/removed-plugin/notes.txt');

        $this->get_provider()->delete_orphaned_archives();

        $this->assertFileDoesNotExist($this->root . '/packages/removed-plugin/removed-plugin-1.0.0.zip');
        $this->assertFileExists($this->root . '/packages/removed-plugin/notes.txt');
    }

    public function test_filter_can_turn_cleanup_off(): void
    {
        $this->archive('removed-plugin', ['1.0.0']);
        Filters\expectApplied(ArchiveCleanup::FILTER_ENABLED)->once()->andReturn(false);

        $this->assertSame([], $this->get_provider()->delete_orphaned_archives());
        $this->assertFileExists($this->root . '/packages/removed-plugin/removed-plugin-1.0.0.zip');
    }

    public function test_filter_can_keep_one_package(): void
    {
        $this->archive('served-elsewhere', ['1.0.0']);
        $this->archive('removed-plugin', ['1.0.0']);

        Filters\expectApplied(ArchiveCleanup::FILTER_IS_ORPHANED)
            ->twice()
            ->andReturnUsing(static fn(bool $is_orphaned, string $slug): bool => $slug === 'served-elsewhere' ? false : $is_orphaned);

        $this->assertSame(['removed-plugin'], $this->get_provider()->delete_orphaned_archives());
        $this->assertFileExists($this->root . '/packages/served-elsewhere/served-elsewhere-1.0.0.zip');
    }

    public function test_deleted_plugin_stops_managing_it_and_cleans_up(): void
    {
        $this->archive('removed-plugin', ['1.0.0']);
        $this->options[ ArchiveCleanup::PLUGINS_OPTION ] = ['removed-plugin/removed-plugin.php', 'other/other.php'];

        $this->get_provider()->handle_deleted_plugin('removed-plugin/removed-plugin.php', true);

        $this->assertSame(['other/other.php'], $this->options[ ArchiveCleanup::PLUGINS_OPTION ]);
        $this->assertDirectoryDoesNotExist($this->root . '/packages/removed-plugin');
    }

    public function test_failed_plugin_deletion_changes_nothing(): void
    {
        $this->archive('removed-plugin', ['1.0.0']);
        $this->options[ ArchiveCleanup::PLUGINS_OPTION ] = ['removed-plugin/removed-plugin.php'];

        $this->get_provider()->handle_deleted_plugin('removed-plugin/removed-plugin.php', false);

        $this->assertSame(['removed-plugin/removed-plugin.php'], $this->options[ ArchiveCleanup::PLUGINS_OPTION ]);
        $this->assertFileExists($this->root . '/packages/removed-plugin/removed-plugin-1.0.0.zip');
    }

    public function test_deleted_theme_stops_managing_it_and_cleans_up(): void
    {
        $this->archive('removed-theme', ['1.0.0']);
        $this->options[ ArchiveCleanup::THEMES_OPTION ] = ['removed-theme'];

        $this->get_provider()->handle_deleted_theme('removed-theme', true);

        $this->assertSame([], $this->options[ ArchiveCleanup::THEMES_OPTION ]);
        $this->assertDirectoryDoesNotExist($this->root . '/packages/removed-theme');
    }

    protected function get_provider(): ArchiveCleanup
    {
        $root = $this->root;

        return new class (new Local($root . '/packages'), new NullLogger(), $root) extends ArchiveCleanup {
            public function __construct(Local $storage, NullLogger $logger, private readonly string $root)
            {
                parent::__construct($storage, $logger);
            }

            protected function get_plugin_directory(): string
            {
                return $this->root . '/plugins';
            }

            protected function get_theme_directories(): array
            {
                return [$this->root . '/themes'];
            }
        };
    }

    protected function archive(string $slug, array $versions): void
    {
        mkdir($this->root . '/packages/' . $slug);

        foreach ($versions as $version) {
            touch($this->root . '/packages/' . $slug . '/' . $slug . '-' . $version . '.zip');
        }
    }

    protected function remove_directory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (array_diff(scandir($directory), ['.', '..']) as $item) {
            $path = $directory . '/' . $item;
            is_dir($path) ? $this->remove_directory($path) : unlink($path);
        }

        rmdir($directory);
    }
}
