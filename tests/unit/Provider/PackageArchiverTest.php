<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Exception\FileDownloadFailed;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\Provider\PackageArchiver;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\AbstractRepository;
use TheFrosty\SatisPress\Repository\Allowlist;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\Tests\SatisPress\TestCase;
use TheFrosty\WpUtilities\Plugin\PluginInterface;
use function add_filter;
use function apply_filters;
use function do_action;
use function implode;
use function remove_all_actions;
use function remove_all_filters;

/**
 * Tests the archiver through the hooks WordPress runs.
 * @package TheFrosty\Tests\SatisPress\Provider
 */
class PackageArchiverTest extends TestCase
{
    private const array HOOKS = [
        'add_option_satispress_plugins',
        'update_option_satispress_themes',
        'pre_set_site_transient_update_plugins',
        'pre_set_site_transient_update_themes',
        'upgrader_post_install',
    ];

    private const string PACKAGE_URL = 'https://example.org/basic-2.0.zip';

    private const string PLUGIN_FILE = 'basic/basic.php';

    /**
     * Version in the header of the plugin in the fixtures.
     */
    private const string PLUGIN_VERSION = '1.3.1';

    private const string SATISPRESS_BASENAME = 'satispress/satispress.php';

    /**
     * Releases the archiver archived, as "slug version source URL".
     * @var string[]
     */
    private array $archived = [];

    public static function dataUpdates(): array
    {
        $update = ['new_version' => '2.0', 'package' => self::PACKAGE_URL];
        $built = ['new_version' => '2.0 | built on 01.02.2021 10:00', 'package' => self::PACKAGE_URL];

        return [
            'plugin' => [['basic 2.0 ' . self::PACKAGE_URL], 'update_plugins', self::PLUGIN_FILE, (object)$update],
            'theme' => [['basic-theme 2.0 ' . self::PACKAGE_URL], 'update_themes', 'basic-theme', $update],
            'version with more text' => [
                ['basic-theme 2.0 ' . self::PACKAGE_URL],
                'update_themes',
                'basic-theme',
                $built,
            ],
            'package SatisPress does not manage' => [[], 'update_plugins', 'other/other.php', (object)$update],
            'package that is not installed' => [[], 'update_plugins', 'missing/missing.php', (object)$update],
            'theme with the slug of a plugin' => [[], 'update_themes', 'basic', $update],
            'null version' => [[], 'update_themes', 'basic-theme', ['new_version' => null] + $update],
            'no version' => [[], 'update_themes', 'basic-theme', ['package' => self::PACKAGE_URL]],
            'no URL' => [[], 'update_themes', 'basic-theme', ['new_version' => '2.0', 'package' => '']],
            'invalid URL' => [[], 'update_themes', 'basic-theme', ['new_version' => '2.0', 'package' => []]],
            'invalid row' => [[], 'update_themes', 'basic-theme', false],
        ];
    }

    public static function dataInvalidTransients(): array
    {
        return [
            'false' => [false],
            'no updates' => [(object)[]],
            'invalid updates' => [(object)['response' => 'none']],
        ];
    }

    public static function dataUpgrades(): array
    {
        return [
            'update' => [['plugin' => self::PLUGIN_FILE], ['destination_name' => 'basic']],
            'bulk update' => [
                ['plugin' => self::PLUGIN_FILE, 'temp_backup' => ['slug' => 'basic']],
                ['destination_name' => 'basic'],
            ],
            'uploaded zip file' => [['type' => 'plugin', 'action' => 'install'], ['destination_name' => 'basic']],
        ];
    }

    public static function dataOtherUpgrades(): array
    {
        return [
            'plugin SatisPress does not manage' => [['plugin' => 'other/other.php'], ['destination_name' => 'other']],
            'new plugin' => [['type' => 'plugin', 'action' => 'install'], ['destination_name' => 'new']],
            'translation' => [['language_update_type' => 'plugin'], ['destination_name' => 'languages']],
            'nothing known' => [[], []],
        ];
    }

    public static function dataSelfUpgrades(): array
    {
        return [
            'update' => [['plugin' => self::SATISPRESS_BASENAME], ['destination_name' => 'satispress']],
            'uploaded zip file' => [['type' => 'plugin', 'action' => 'install'], ['destination_name' => 'satispress']],
        ];
    }

    public function setUp(): void
    {
        parent::setUp();

        // Only run the test's archiver, not the plugin's own.
        foreach (self::HOOKS as $hook) {
            remove_all_filters($hook);
        }

        $this->manage([self::PLUGIN_FILE], ['basic-theme']);
    }

    public function testAddedPackageIsArchived(): void
    {
        $this->addArchiver();
        do_action('add_option_satispress_plugins', 'satispress_plugins', [self::PLUGIN_FILE, 'removed/removed.php']);

        // The installed release, and the latest one, which is the same.
        $this->assertSame(['basic 1.0.0 ', 'basic 1.0.0 '], $this->archived);
    }

    public function testOnlyNewPackagesAreArchivedWhenTheListChanges(): void
    {
        $this->addArchiver();
        do_action('update_option_satispress_themes', ['basic-theme'], ['basic-theme'], 'satispress_themes');
        do_action('update_option_satispress_themes', ['basic-theme'], [], 'satispress_themes');
        $this->assertSame([], $this->archived);

        do_action('update_option_satispress_themes', [], ['basic-theme'], 'satispress_themes');
        $this->assertSame(['basic-theme 1.0.0 ', 'basic-theme 1.0.0 '], $this->archived);
    }

    #[DataProvider('dataUpdates')]
    public function testUpdatesAreArchived(array $expected, string $transient, string $id, mixed $update): void
    {
        $this->addArchiver();
        $value = (object)['response' => [$id => $update]];

        $this->assertSame($value, apply_filters("pre_set_site_transient_{$transient}", $value));
        $this->assertSame($expected, $this->archived);
    }

    #[DataProvider('dataInvalidTransients')]
    public function testInvalidTransientsAreLeftAlone(mixed $value): void
    {
        $this->addArchiver();

        $this->assertSame($value, apply_filters('pre_set_site_transient_update_plugins', $value));
    }

    /**
     * What SatisPress and WordPress remember about the plugin is from before the update: version 1.0.0.
     */
    #[DataProvider('dataUpgrades')]
    public function testUpdatedPluginIsArchivedAsTheVersionOfItsNewFiles(array $hook_extra, array $data): void
    {
        $this->addArchiver();
        $this->setUpdates('update_plugins', [
            self::PLUGIN_FILE => (object)['new_version' => self::PLUGIN_VERSION, 'package' => self::PACKAGE_URL],
        ]);

        $this->assertTrue(apply_filters('upgrader_post_install', true, $hook_extra, $data));
        // There's no source URL, because the files are already here.
        $this->assertSame(['basic ' . self::PLUGIN_VERSION . ' '], $this->archived);
    }

    #[DataProvider('dataOtherUpgrades')]
    public function testOtherUpgradesAreIgnored(array $hook_extra, array $data): void
    {
        $this->addArchiver();
        apply_filters('upgrader_post_install', true, $hook_extra, $data);

        $this->assertSame([], $this->archived);
    }

    #[DataProvider('dataSelfUpgrades')]
    public function testNothingIsArchivedAfterSatisPressIsReplaced(array $hook_extra, array $data): void
    {
        $this->addArchiver();

        $this->assertTrue(apply_filters('upgrader_post_install', true, $hook_extra, $data));

        // Bulk updates continue with other plugins, and WordPress checks for updates at the end.
        apply_filters('upgrader_post_install', true, ['plugin' => self::PLUGIN_FILE], ['destination_name' => 'basic']);
        apply_filters('pre_set_site_transient_update_plugins', (object)[
            'response' => [self::PLUGIN_FILE => (object)['new_version' => '2.0', 'package' => self::PACKAGE_URL]],
        ]);

        $this->assertSame([], $this->archived);
    }

    public function testErrorsAreLoggedAndDoNotStopWordPress(): void
    {
        $release_manager = $this->createStub(ReleaseManager::class);
        $release_manager->method('archive')->willThrowException(new FileDownloadFailed('Not found.'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $this->addArchiver($release_manager, $logger);

        $this->assertTrue(
            apply_filters('upgrader_post_install', true, ['plugin' => self::PLUGIN_FILE], ['destination_name' => 'basic'])
        );
    }

    /**
     * Set the packages SatisPress manages, without saving the options.
     * @param string[] $plugins Plugin files.
     * @param string[] $themes Theme slugs.
     */
    private function manage(array $plugins, array $themes): void
    {
        remove_all_actions('satispress_plugins');
        remove_all_actions('satispress_themes');
        add_filter('satispress_plugins', static fn(): array => $plugins);
        add_filter('satispress_themes', static fn(): array => $themes);
    }

    private function addArchiver(?ReleaseManager $release_manager = null, ?LoggerInterface $logger = null): void
    {
        $plugin = $this->createStub(PluginInterface::class);
        $plugin->method('getBasename')->willReturn(self::SATISPRESS_BASENAME);

        $archiver = new PackageArchiver(
            $this->getInstalledPackages(),
            new Allowlist(),
            new PackageFactory($this->createStub(ReleaseManager::class)),
            $release_manager ?? $this->getReleaseManager(),
            $logger ?? new NullLogger()
        );
        $archiver->setPlugin($plugin);
        $archiver->addHooks();
    }

    private function getReleaseManager(): ReleaseManager
    {
        $release_manager = $this->createStub(ReleaseManager::class);
        $release_manager->method('archive')->willReturnCallback(function (Release $release): Release {
            $this->archived[] = implode(' ', [
                $release->getPackage()->getSlug(),
                $release->getVersion(),
                $release->getSourceUrl(),
            ]);

            return $release;
        });

        return $release_manager;
    }

    private function getInstalledPackages(): PackageRepository
    {
        $factory = new PackageFactory($this->createStub(ReleaseManager::class));
        $packages = [];

        foreach (['basic' => self::PLUGIN_FILE, 'other' => 'other/other.php'] as $slug => $plugin_file) {
            $packages[] = $factory->create(Package::TYPE_PLUGIN)
                ->setBasename($plugin_file)
                ->setSlug($slug)
                ->setType(Package::TYPE_PLUGIN)
                ->setInstalled(true)
                ->setInstalledVersion('1.0.0')
                ->addInitialReleases()
                ->build();
        }

        $packages[] = $factory->create(Package::TYPE_THEME)
            ->setSlug('basic-theme')
            ->setType(Package::TYPE_THEME)
            ->setInstalled(true)
            ->setInstalledVersion('1.0.0')
            ->addInitialReleases()
            ->build();

        return new class ($packages) extends AbstractRepository {
            public function __construct(private readonly array $packages)
            {
            }

            #[Override]
            public function all(): array
            {
                return $this->packages;
            }
        };
    }
}
