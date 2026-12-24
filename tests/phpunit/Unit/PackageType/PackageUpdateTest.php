<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\PackageType;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\PackageType\PluginBuilder;
use TheFrosty\SatisPress\PackageType\Theme;
use TheFrosty\SatisPress\PackageType\ThemeBuilder;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function array_keys;

class PackageUpdateTest extends TestCase
{
    const INSTALLED_VERSION = '1.0.0';

    const PACKAGE_URL = 'https://example.org/download/basic/2.0.0.zip';

    const UPDATE_VERSION = '2.0.0';

    public static function update_row_provider(): array
    {
        $valid = [
            'new_version' => self::UPDATE_VERSION,
            'package' => self::PACKAGE_URL,
        ];

        return [
            'valid array row' => [ $valid, true ],
            'valid object row' => [ (object)$valid, true ],
            'null new_version' => [ [ 'new_version' => null, 'package' => self::PACKAGE_URL ], false ],
            'missing new_version' => [ [ 'package' => self::PACKAGE_URL ], false ],
            'empty new_version' => [ [ 'new_version' => '', 'package' => self::PACKAGE_URL ], false ],
            'null new_version object' => [ (object)[ 'new_version' => null, 'package' => self::PACKAGE_URL ], false ],
            'empty package' => [ [ 'new_version' => self::UPDATE_VERSION, 'package' => '' ], false ],
            'missing package' => [ [ 'new_version' => self::UPDATE_VERSION ], false ],
            'non-scalar package' => [ [ 'new_version' => self::UPDATE_VERSION, 'package' => [] ], false ],
            'non-array/object row' => [ 'invalid', false ],
        ];
    }

    #[DataProvider('update_row_provider')]
    public function test_plugin_pending_update(mixed $row, bool $expected): void
    {
        $this->mock_transient('update_plugins', 'basic/basic.php', $row);

        $package = new PluginBuilder(new Plugin(), $this->get_release_manager())
            ->set_basename('basic/basic.php')
            ->set_slug('basic');

        $this->assert_pending_update($package->set_installed(true)->set_installed_version(self::INSTALLED_VERSION)->add_initial_releases()->build(), $expected);
    }

    #[DataProvider('update_row_provider')]
    public function test_theme_pending_update(mixed $row, bool $expected): void
    {
        $this->mock_transient('update_themes', 'basic', $row);

        $package = new ThemeBuilder(new Theme(), $this->get_release_manager())
            ->set_slug('basic');

        $this->assert_pending_update($package->set_installed(true)->set_installed_version(self::INSTALLED_VERSION)->add_initial_releases()->build(), $expected);
    }

    public function test_missing_transient_has_no_pending_update(): void
    {
        Functions\when('get_site_transient')->justReturn(false);

        $package = new ThemeBuilder(new Theme(), $this->get_release_manager())
            ->set_slug('basic')
            ->set_installed(true)
            ->set_installed_version(self::INSTALLED_VERSION)
            ->add_initial_releases()
            ->build();

        $this->assert_pending_update($package, false);
    }

    public function test_installed_and_update_versions_are_sanitized(): void
    {
        $this->mock_transient(
            'update_plugins',
            'basic/basic.php',
            [
                'new_version' => '2.8 | built on 01.02.2021 10:00',
                'package' => self::PACKAGE_URL,
            ]
        );

        $package = new PluginBuilder(new Plugin(), $this->get_release_manager())
            ->set_basename('basic/basic.php')
            ->set_slug('basic')
            ->set_installed(true)
            ->set_installed_version('2.7 | built on 11.12.2020 11:47')
            ->add_initial_releases()
            ->build();

        $this->assertSame('2.7', $package->get_installed_version());
        $this->assertSame(['2.8', '2.7'], array_keys($package->get_releases()));
    }

    protected function assert_pending_update(Package $package, bool $expected): void
    {
        $releases = $package->get_releases();

        $this->assertArrayHasKey(self::INSTALLED_VERSION, $releases);
        $this->assertSame($expected, isset($releases[ self::UPDATE_VERSION ]));

        if ($expected) {
            $this->assertSame(self::PACKAGE_URL, $releases[ self::UPDATE_VERSION ]->get_source_url());
        }
    }

    protected function mock_transient(string $transient, string $key, mixed $row): void
    {
        Functions\expect('get_site_transient')
            ->with($transient)
            ->andReturn((object)['response' => [$key => $row]]);
    }

    protected function get_release_manager(): ReleaseManager
    {
        return $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();
    }
}
