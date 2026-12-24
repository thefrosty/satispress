<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Provider;

use Brain\Monkey\Filters;
use Cedaro\WP\Plugin\PluginInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Provider\PackageArchiver;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function apply_filters;

class PackageArchiverTest extends TestCase
{
    const HOOK = 'pre_set_site_transient_update_themes';

    const PACKAGE_URL = 'https://example.org/basic-2.0.zip';

    const SATISPRESS_BASENAME = 'satispress/satispress.php';

    public static function invalid_row_provider(): array
    {
        return [
            'null new_version' => [ [ 'new_version' => null, 'package' => self::PACKAGE_URL ] ],
            'missing new_version' => [ [ 'package' => self::PACKAGE_URL ] ],
            'empty package' => [ [ 'new_version' => '2.0', 'package' => '' ] ],
            'non-scalar package' => [ [ 'new_version' => '2.0', 'package' => [] ] ],
        ];
    }

    public static function self_upgrade_provider(): array
    {
        return [
            'update from the Plugins screen' => [ [ 'plugin' => self::SATISPRESS_BASENAME, 'type' => 'plugin' ], [ 'destination_name' => 'satispress' ] ],
            'uploaded zip replacing SatisPress' => [ [ 'type' => 'plugin', 'action' => 'install' ], [ 'destination_name' => 'satispress' ] ],
        ];
    }

    #[DataProvider('invalid_row_provider')]
    public function test_incomplete_update_rows_are_skipped(array $row): void
    {
        $release_manager = $this->get_release_manager();
        $release_manager->expects($this->never())->method('archive');

        $transient = $this->run_archive_updates($this->get_archiver($release_manager), $row);

        $this->assertSame($row, $transient->response['basic']);
    }

    public function test_update_version_is_sanitized(): void
    {
        $release_manager = $this->get_release_manager();
        $release_manager
            ->expects($this->once())
            ->method('archive')
            ->with(
                $this->callback(
                    static fn(Release $release) => $release->get_version() === '2.0'
                        && $release->get_source_url() === self::PACKAGE_URL
                )
            )
            ->willReturnArgument(0);

        $this->run_archive_updates(
            $this->get_archiver($release_manager),
            [
                'new_version' => '2.0 | built on 01.02.2021 10:00',
                'package' => self::PACKAGE_URL,
            ]
        );
    }

    public function test_unmanaged_updates_are_skipped(): void
    {
        $release_manager = $this->get_release_manager();
        $release_manager->expects($this->never())->method('archive');

        $this->run_archive_updates(
            $this->get_archiver($release_manager, false),
            [
                'new_version' => '2.0',
                'package' => self::PACKAGE_URL,
            ]
        );
    }

    public function test_missing_package_is_skipped_when_option_changes(): void
    {
        $packages = $this->createMock(PackageRepository::class);
        $packages->method('first_where')->willReturn(null);

        $release_manager = $this->get_release_manager();
        $release_manager->expects($this->never())->method('archive');

        $archiver = new PackageArchiver($packages, $this->createMock(PackageRepository::class), $release_manager, new NullLogger());
        $archiver->archive_on_option_update([], ['removed-theme'], 'satispress_themes');
    }

    #[DataProvider('self_upgrade_provider')]
    public function test_upgrading_satispress_skips_archiving_for_the_request(array $hook_extra, array $data): void
    {
        $managed = $this->createMock(PackageRepository::class);
        $managed->expects($this->never())->method('contains');

        $release_manager = $this->get_release_manager();
        $release_manager->expects($this->never())->method('archive');

        $packages = $this->createMock(PackageRepository::class);
        $packages->method('first_where')->willReturn($this->createMock(Package::class));

        $archiver = new PackageArchiver($packages, $managed, $release_manager, new NullLogger());
        $archiver->set_plugin($this->get_plugin());

        $this->assertTrue($archiver->archive_on_upgrade(true, $hook_extra, $data));

        // Later update checks in the same request are skipped too.
        $this->run_archive_updates($archiver, ['new_version' => '2.0', 'package' => self::PACKAGE_URL]);
    }

    public function test_upgrading_another_plugin_still_archives(): void
    {
        $managed = $this->createMock(PackageRepository::class);
        $managed->expects($this->once())->method('contains')->willReturn(false);

        $archiver = new PackageArchiver($this->createMock(PackageRepository::class), $managed, $this->get_release_manager(), new NullLogger());
        $archiver->set_plugin($this->get_plugin());

        $archiver->archive_on_upgrade(true, ['plugin' => 'basic/basic.php', 'type' => 'plugin'], ['destination_name' => 'basic']);
    }

    protected function get_plugin(): PluginInterface
    {
        $plugin = $this->createMock(PluginInterface::class);
        $plugin->method('get_basename')->willReturn(self::SATISPRESS_BASENAME);

        return $plugin;
    }

    protected function run_archive_updates(PackageArchiver $archiver, array $row): object
    {
        Filters\expectApplied(self::HOOK)
            ->once()
            ->andReturnUsing(static fn($value) => $archiver->archive_updates($value));

        return apply_filters(self::HOOK, (object)['response' => ['basic' => $row]]);
    }

    protected function get_archiver(ReleaseManager $release_manager, bool $is_managed = true): PackageArchiver
    {
        $package = $this->createMock(Package::class);
        $package->method('get_name')->willReturn('satispress/basic');
        $package->method('get_slug')->willReturn('basic');

        $packages = $this->createMock(PackageRepository::class);
        $packages->method('first_where')->willReturn($package);

        $managed = $this->createMock(PackageRepository::class);
        $managed->method('contains')->willReturn($is_managed);

        return new PackageArchiver($packages, $managed, $release_manager, new NullLogger());
    }

    protected function get_release_manager(): ReleaseManager
    {
        return $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();
    }
}
