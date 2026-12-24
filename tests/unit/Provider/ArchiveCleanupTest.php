<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Provider\ArchiveCleanup;
use TheFrosty\SatisPress\Provider\Upgrade;
use TheFrosty\SatisPress\Repository\Allowlist;
use TheFrosty\SatisPress\Repository\MultiRepository;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\Tests\SatisPress\TestCase;
use function add_filter;
use function do_action;
use function get_option;
use function mkdir;
use function touch;
use function update_option;

class ArchiveCleanupTest extends TestCase
{
    protected string $root = '';

    public function setUp(): void
    {
        parent::setUp();

        $this->root = $this->createDirectory();

        foreach (['packages', 'plugins', 'themes'] as $directory) {
            mkdir("{$this->root}/{$directory}");
        }
    }

    public function testRegisterHooks(): void
    {
        $this->archive('removed-plugin', ['1.0.0']);
        $this->archive('removed-theme', ['1.0.0']);
        $provider = $this->getProvider();
        $provider->addHooks();

        do_action('deleted_plugin', 'removed-plugin/removed-plugin.php', true);

        $this->assertDirectoryDoesNotExist($this->root . '/packages/removed-plugin');
        $this->assertDirectoryDoesNotExist($this->root . '/packages/removed-theme');

        $this->archive('removed-plugin', ['1.0.0']);
        do_action('deleted_theme', 'removed-theme', true);
        $this->assertDirectoryDoesNotExist($this->root . '/packages/removed-plugin');

        $this->archive('removed-plugin', ['1.0.0']);
        do_action('update_option_' . Upgrade::VERSION_OPTION_NAME, '4.0.0', '4.1.0');
        $this->assertDirectoryDoesNotExist($this->root . '/packages/removed-plugin');
    }

    public function testDeletesArchivesOfPackagesThatAreNotInstalled(): void
    {
        $this->archive('removed-plugin', ['1.0.0', '1.1.0']);
        $this->archive('installed-plugin', ['2.0.0']);
        $this->archive('single-file-plugin', ['1.0.0']);
        $this->archive('installed-theme', ['3.0.0']);

        mkdir($this->root . '/plugins/installed-plugin');
        touch($this->root . '/plugins/single-file-plugin.php');
        mkdir($this->root . '/themes/installed-theme');

        $deleted = $this->getProvider()->deleteOrphanedArchives();

        $this->assertSame(['removed-plugin'], $deleted);
        $this->assertDirectoryDoesNotExist($this->root . '/packages/removed-plugin');
        $this->assertFileExists($this->root . '/packages/installed-plugin/installed-plugin-2.0.0.zip');
        $this->assertFileExists($this->root . '/packages/single-file-plugin/single-file-plugin-1.0.0.zip');
        $this->assertFileExists($this->root . '/packages/installed-theme/installed-theme-3.0.0.zip');
    }

    public function testKeepsADirectoryThatStillHasOtherFiles(): void
    {
        $this->archive('removed-plugin', ['1.0.0']);
        touch($this->root . '/packages/removed-plugin/notes.txt');

        $this->getProvider()->deleteOrphanedArchives();

        $this->assertFileDoesNotExist($this->root . '/packages/removed-plugin/removed-plugin-1.0.0.zip');
        $this->assertFileExists($this->root . '/packages/removed-plugin/notes.txt');
    }

    public function testFilterCanTurnCleanupOff(): void
    {
        $this->archive('removed-plugin', ['1.0.0']);
        add_filter(ArchiveCleanup::FILTER_ENABLED, '__return_false');

        $this->assertSame([], $this->getProvider()->deleteOrphanedArchives());
        $this->assertFileExists($this->root . '/packages/removed-plugin/removed-plugin-1.0.0.zip');
    }

    public function testFilterCanKeepOnePackage(): void
    {
        $this->archive('served-elsewhere', ['1.0.0']);
        $this->archive('removed-plugin', ['1.0.0']);

        add_filter(
            ArchiveCleanup::FILTER_IS_ORPHANED,
            static fn(bool $is_orphaned, string $slug): bool => $slug === 'served-elsewhere' ? false : $is_orphaned,
            10,
            2
        );

        $this->assertSame(['removed-plugin'], $this->getProvider()->deleteOrphanedArchives());
        $this->assertFileExists($this->root . '/packages/served-elsewhere/served-elsewhere-1.0.0.zip');
    }

    public function testDeletedPluginStopsManagingItAndCleansUp(): void
    {
        $this->archive('removed-plugin', ['1.0.0']);
        update_option(Allowlist::PLUGINS_OPTION_NAME, ['removed-plugin/removed-plugin.php', 'other/other.php']);

        $this->getProvider()->addHooks();
        do_action('deleted_plugin', 'removed-plugin/removed-plugin.php', true);

        $this->assertSame(['other/other.php'], get_option(Allowlist::PLUGINS_OPTION_NAME));
        $this->assertDirectoryDoesNotExist($this->root . '/packages/removed-plugin');
    }

    public function testFailedPluginDeletionChangesNothing(): void
    {
        $this->archive('removed-plugin', ['1.0.0']);
        update_option(Allowlist::PLUGINS_OPTION_NAME, ['removed-plugin/removed-plugin.php']);

        $this->getProvider()->addHooks();
        do_action('deleted_plugin', 'removed-plugin/removed-plugin.php', false);

        $this->assertSame(['removed-plugin/removed-plugin.php'], get_option(Allowlist::PLUGINS_OPTION_NAME));
        $this->assertFileExists($this->root . '/packages/removed-plugin/removed-plugin-1.0.0.zip');
    }

    public function testDeletedThemeStopsManagingItAndCleansUp(): void
    {
        $this->archive('removed-theme', ['1.0.0']);
        update_option(Allowlist::THEMES_OPTION_NAME, ['removed-theme']);

        $this->getProvider()->addHooks();
        do_action('deleted_theme', 'removed-theme', true);

        $this->assertSame([], get_option(Allowlist::THEMES_OPTION_NAME));
        $this->assertDirectoryDoesNotExist($this->root . '/packages/removed-theme');
    }

    protected function getProvider(): ArchiveCleanup
    {
        $root = $this->root;

        return new class (new Local($root . '/packages'), new NullLogger(), $root) extends ArchiveCleanup {
            public function __construct(Local $storage, NullLogger $logger, private readonly string $root)
            {
                parent::__construct($storage, new Allowlist(), new MultiRepository([]), $logger);
            }

            protected function getPluginDirectory(): string
            {
                return $this->root . '/plugins';
            }

            protected function getThemeDirectories(): array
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
}
