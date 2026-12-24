<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\Bootstrap;
use TheFrosty\SatisPress\Provider\AdminAssets;
use TheFrosty\Tests\SatisPress\TestCase;
use function array_column;
use function array_diff;
use function array_keys;
use function array_map;
use function do_action;
use function file_get_contents;
use function glob;
use function ob_get_clean;
use function ob_start;
use function preg_match_all;
use function realpath;
use function remove_all_actions;
use function str_replace;
use function stripslashes;
use function wp_script_modules;

/**
 * @package TheFrosty\Tests\SatisPress\Provider
 */
class AdminAssetsTest extends TestCase
{
    private const string PLUGIN_DIRECTORY = __DIR__ . '/../../../';

    public static function dataModules(): array
    {
        return AdminAssets::MODULES;
    }

    /**
     * WordPress only adds the modules in this list to the page, so a missing one breaks the screen.
     */
    #[DataProvider('dataModules')]
    public function testModulesListWhatTheirFilesImport(string $file, array $imports): void
    {
        $source = (string)file_get_contents(self::PLUGIN_DIRECTORY . $file);
        preg_match_all("/^import (?:.+ from )?'([^']+)'/m", $source, $matches);

        $this->assertEqualsCanonicalizing($matches[1], $imports);
        $this->assertSame([], array_diff($imports, array_keys(AdminAssets::MODULES)));
    }

    public function testEveryModuleFileIsRegistered(): void
    {
        $directory = realpath(self::PLUGIN_DIRECTORY) . '/';
        $files = array_map(
            static fn(string $file): string => str_replace($directory, '', $file),
            [...glob($directory . 'assets/js/*.js'), ...glob($directory . 'assets/js/*/*.js')]
        );

        $this->assertEqualsCanonicalizing(
            array_diff($files, ['assets/js/admin.js']),
            array_column(AdminAssets::MODULES, 0)
        );
    }

    public function testModulesHaveVersionedUrls(): void
    {
        remove_all_actions('admin_enqueue_scripts');
        $assets = new AdminAssets();
        $assets->setPlugin(self::getContainer()->get(Bootstrap::SLUG));
        $assets->addHooks();
        do_action('admin_enqueue_scripts');
        wp_script_modules()->enqueue(AdminAssets::ACCESS_MODULE);

        ob_start();
        wp_script_modules()->print_import_map();
        $import_map = (string)ob_get_clean();

        $this->assertMatchesRegularExpression('~assets/js/utils/index\.js\?ver=\d+~', stripslashes($import_map));
        $this->assertStringNotContainsString('package-table', $import_map);
    }
}
