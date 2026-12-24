<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Provider\PackageArchiver;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\Tests\SatisPress\TestCase;
use TheFrosty\WpUtilities\Plugin\PluginInterface;
use function add_filter;
use function apply_filters;
use function remove_all_filters;

class PackageArchiverTest extends TestCase
{
    const HOOK = 'pre_set_site_transient_update_themes';

    const PACKAGE_URL = 'https://example.org/basic-2.0.zip';

    const SATISPRESS_BASENAME = 'satispress/satispress.php';

    public static function invalidRowProvider(): array
    {
        return [
            'null new_version' => [ [ 'new_version' => null, 'package' => self::PACKAGE_URL ] ],
            'missing new_version' => [ [ 'package' => self::PACKAGE_URL ] ],
            'empty package' => [ [ 'new_version' => '2.0', 'package' => '' ] ],
            'non-scalar package' => [ [ 'new_version' => '2.0', 'package' => [] ] ],
        ];
    }

    public static function selfUpgradeProvider(): array
    {
        return [
            'update from the Plugins screen' => [ [ 'plugin' => self::SATISPRESS_BASENAME, 'type' => 'plugin' ], [ 'destination_name' => 'satispress' ] ],
            'uploaded zip replacing SatisPress' => [ [ 'type' => 'plugin', 'action' => 'install' ], [ 'destination_name' => 'satispress' ] ],
        ];
    }

    #[DataProvider('invalidRowProvider')]
    public function testIncompleteUpdateRowsAreSkipped(array $row): void
    {
        $release_manager = $this->getReleaseManager();
        $release_manager->expects($this->never())->method('archive');

        $transient = $this->runArchiveUpdates($this->getArchiver($release_manager), $row);

        $this->assertSame($row, $transient->response['basic']);
    }

    public function testUpdateVersionIsSanitized(): void
    {
        $release_manager = $this->getReleaseManager();
        $release_manager
            ->expects($this->once())
            ->method('archive')
            ->with(
                $this->callback(
                    static fn(Release $release) => $release->getVersion() === '2.0'
                        && $release->getSourceUrl() === self::PACKAGE_URL
                )
            )
            ->willReturnArgument(0);

        $this->runArchiveUpdates(
            $this->getArchiver($release_manager),
            [
                'new_version' => '2.0 | built on 01.02.2021 10:00',
                'package' => self::PACKAGE_URL,
            ]
        );
    }

    public function testUnmanagedUpdatesAreSkipped(): void
    {
        $release_manager = $this->getReleaseManager();
        $release_manager->expects($this->never())->method('archive');

        $this->runArchiveUpdates(
            $this->getArchiver($release_manager, false),
            [
                'new_version' => '2.0',
                'package' => self::PACKAGE_URL,
            ]
        );
    }

    public function testMissingPackageIsSkippedWhenOptionChanges(): void
    {
        $packages = $this->createMock(PackageRepository::class);
        $packages->method('firstWhere')->willReturn(null);

        $release_manager = $this->getReleaseManager();
        $release_manager->expects($this->never())->method('archive');

        $archiver = new PackageArchiver($packages, $this->createMock(PackageRepository::class), $release_manager, new NullLogger());
        $archiver->archiveOnOptionUpdate([], ['removed-theme'], 'satispress_themes');
    }

    #[DataProvider('selfUpgradeProvider')]
    public function testUpgradingSatispressSkipsArchivingForTheRequest(array $hook_extra, array $data): void
    {
        $managed = $this->createMock(PackageRepository::class);
        $managed->expects($this->never())->method('contains');

        $release_manager = $this->getReleaseManager();
        $release_manager->expects($this->never())->method('archive');

        $packages = $this->createMock(PackageRepository::class);
        $packages->method('firstWhere')->willReturn($this->createMock(Package::class));

        $archiver = new PackageArchiver($packages, $managed, $release_manager, new NullLogger());
        $archiver->setPlugin($this->getPlugin());

        $this->assertTrue($archiver->archiveOnUpgrade(true, $hook_extra, $data));

        // Later update checks in the same request are skipped too.
        $this->runArchiveUpdates($archiver, ['new_version' => '2.0', 'package' => self::PACKAGE_URL]);
    }

    public function testUpgradingAnotherPluginStillArchives(): void
    {
        $managed = $this->createMock(PackageRepository::class);
        $managed->expects($this->once())->method('contains')->willReturn(false);

        $archiver = new PackageArchiver($this->createMock(PackageRepository::class), $managed, $this->getReleaseManager(), new NullLogger());
        $archiver->setPlugin($this->getPlugin());

        $archiver->archiveOnUpgrade(true, ['plugin' => 'basic/basic.php', 'type' => 'plugin'], ['destination_name' => 'basic']);
    }

    protected function getPlugin(): PluginInterface
    {
        $plugin = $this->createMock(PluginInterface::class);
        $plugin->method('getBasename')->willReturn(self::SATISPRESS_BASENAME);

        return $plugin;
    }

    protected function runArchiveUpdates(PackageArchiver $archiver, array $row): object
    {
        // Only run this archiver, not the plugin's own.
        remove_all_filters(self::HOOK);
        add_filter(self::HOOK, [$archiver, 'archiveUpdates']);

        return apply_filters(self::HOOK, (object)['response' => ['basic' => $row]]);
    }

    protected function getArchiver(ReleaseManager $release_manager, bool $is_managed = true): PackageArchiver
    {
        $package = $this->createMock(Package::class);
        $package->method('getName')->willReturn('satispress/basic');
        $package->method('getSlug')->willReturn('basic');

        $packages = $this->createMock(PackageRepository::class);
        $packages->method('firstWhere')->willReturn($package);

        $managed = $this->createMock(PackageRepository::class);
        $managed->method('contains')->willReturn($is_managed);

        return new PackageArchiver($packages, $managed, $release_manager, new NullLogger());
    }

    protected function getReleaseManager(): ReleaseManager
    {
        return $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();
    }
}
