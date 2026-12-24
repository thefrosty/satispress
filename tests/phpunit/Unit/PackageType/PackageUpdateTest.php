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

    public static function updateRowProvider(): array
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

    #[DataProvider('updateRowProvider')]
    public function testPluginPendingUpdate(mixed $row, bool $expected): void
    {
        $this->mockTransient('update_plugins', 'basic/basic.php', $row);

        $package = new PluginBuilder(new Plugin(), $this->getReleaseManager())
            ->setBasename('basic/basic.php')
            ->setSlug('basic');

        $this->assertPendingUpdate($package->setInstalled(true)->setInstalledVersion(self::INSTALLED_VERSION)->addInitialReleases()->build(), $expected);
    }

    #[DataProvider('updateRowProvider')]
    public function testThemePendingUpdate(mixed $row, bool $expected): void
    {
        $this->mockTransient('update_themes', 'basic', $row);

        $package = new ThemeBuilder(new Theme(), $this->getReleaseManager())
            ->setSlug('basic');

        $this->assertPendingUpdate($package->setInstalled(true)->setInstalledVersion(self::INSTALLED_VERSION)->addInitialReleases()->build(), $expected);
    }

    public function testMissingTransientHasNoPendingUpdate(): void
    {
        Functions\when('get_site_transient')->justReturn(false);

        $package = new ThemeBuilder(new Theme(), $this->getReleaseManager())
            ->setSlug('basic')
            ->setInstalled(true)
            ->setInstalledVersion(self::INSTALLED_VERSION)
            ->addInitialReleases()
            ->build();

        $this->assertPendingUpdate($package, false);
    }

    public function testInstalledAndUpdateVersionsAreSanitized(): void
    {
        $this->mockTransient(
            'update_plugins',
            'basic/basic.php',
            [
                'new_version' => '2.8 | built on 01.02.2021 10:00',
                'package' => self::PACKAGE_URL,
            ]
        );

        $package = new PluginBuilder(new Plugin(), $this->getReleaseManager())
            ->setBasename('basic/basic.php')
            ->setSlug('basic')
            ->setInstalled(true)
            ->setInstalledVersion('2.7 | built on 11.12.2020 11:47')
            ->addInitialReleases()
            ->build();

        $this->assertSame('2.7', $package->getInstalledVersion());
        $this->assertSame(['2.8', '2.7'], array_keys($package->getReleases()));
    }

    protected function assertPendingUpdate(Package $package, bool $expected): void
    {
        $releases = $package->getReleases();

        $this->assertArrayHasKey(self::INSTALLED_VERSION, $releases);
        $this->assertSame($expected, isset($releases[ self::UPDATE_VERSION ]));

        if ($expected) {
            $this->assertSame(self::PACKAGE_URL, $releases[ self::UPDATE_VERSION ]->getSourceUrl());
        }
    }

    protected function mockTransient(string $transient, string $key, mixed $row): void
    {
        Functions\expect('get_site_transient')
            ->with($transient)
            ->andReturn((object)['response' => [$key => $row]]);
    }

    protected function getReleaseManager(): ReleaseManager
    {
        return $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();
    }
}
