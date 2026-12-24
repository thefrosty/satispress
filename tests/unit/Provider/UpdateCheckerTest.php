<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use TheFrosty\SatisPress\Provider\UpdateChecker;
use TheFrosty\Tests\SatisPress\TestCase;
use TheFrosty\WpUtilities\Plugin\Plugin;
use TheFrosty\WpUtilities\Plugin\PluginInterface;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginAutoUpdates;
use function add_filter;
use function apply_filters;
use function array_map;
use function dirname;
use function is_array;
use function is_object;
use function mkdir;
use function str_ends_with;
use function touch;
use function uniqid;
use function wp_json_encode;

class UpdateCheckerTest extends TestCase
{
    private const string NEW_VERSION = '99.0.0';

    protected string $directory;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = $this->createDirectory() . '/';
    }

    public function testEnabledForReleaseZipInstalls(): void
    {
        $this->addBundledVendor();

        $this->assertTrue($this->getUpdateChecker()->isEnabled());
    }

    public function testDisabledForComposerInstalls(): void
    {
        $this->assertFalse($this->getUpdateChecker()->isEnabled());
    }

    public function testDisabledForGitCheckouts(): void
    {
        $this->addBundledVendor();
        mkdir($this->directory . '.git');

        $this->assertFalse($this->getUpdateChecker()->isEnabled());
    }

    public function testDisabledWhenGitUpdaterIsActive(): void
    {
        $this->addBundledVendor();

        $update_checker = new class () extends UpdateChecker {
            public const array GIT_UPDATER_CLASSES = [UpdateCheckerTest::class];
        };
        $update_checker->setPlugin($this->getPlugin());

        $this->assertFalse($update_checker->isEnabled());
    }

    public function testFilterCanEnableUpdateChecker(): void
    {
        add_filter('satispress_enable_update_checker', '__return_true');

        $this->assertTrue($this->getUpdateChecker()->isEnabled());
    }

    public function testDoesNotOfferReleaseWithoutZip(): void
    {
        $this->assertNull($this->getOfferedDownload([]));
        $this->assertNull($this->getOfferedDownload(['satispress-' . self::NEW_VERSION . '.zip']));
    }

    public function testOffersZipOfRelease(): void
    {
        $this->assertSame(
            'https://github.com/satispress.zip',
            $this->getOfferedDownload(['satispress-' . self::NEW_VERSION . '.zip', 'satispress.zip'])
        );
    }

    public function testExplainsThatComposerInstallsHaveNoAutoUpdates(): void
    {
        $update_checker = $this->getUpdateChecker();
        $update_checker->addHooks();
        $filter = DisablePluginAutoUpdates::TAG_SETTING_TEXT;

        $this->assertSame(
            'Updates are managed with Composer.',
            apply_filters($filter, 'Default', $update_checker->getPlugin())
        );
        $this->assertSame('Default', apply_filters($filter, 'Default', new Plugin()));
    }

    /**
     * Check for updates, with a new release on GitHub that has these files.
     * @param string[] $files File names.
     * @return string|null URL of the file that would be installed.
     */
    protected function getOfferedDownload(array $files): ?string
    {
        $release = [
            'tag_name' => self::NEW_VERSION,
            'zipball_url' => 'https://api.github.com/source.zip',
            'created_at' => '2026-12-24T00:00:00Z',
            'assets' => array_map(static fn(string $file): array => [
                'name' => $file,
                'browser_download_url' => 'https://github.com/' . $file,
                'download_count' => 0,
            ], $files),
        ];
        add_filter('satispress_enable_update_checker', '__return_true');
        add_filter('pre_http_request', static function (mixed $response, array $args, string $url) use ($release): array {
            $body = match (true) {
                str_ends_with($url, '/releases/latest') => $release,
                str_ends_with($url, '/tags') => [['name' => $release['tag_name']] + $release],
                default => null,
            };

            return [
                'headers' => [],
                'body' => (string)wp_json_encode($body),
                'response' => ['code' => $body === null ? 404 : 200, 'message' => ''],
                'cookies' => [],
                'filename' => null,
            ];
        }, 10, 3);

        $slug = uniqid('satispress-');
        $update_checker = new UpdateChecker();
        $plugin = $this->getPlugin()->setSlug($slug)->setFile(dirname(__DIR__, 3) . '/satispress.php');
        $update_checker->setPlugin($plugin);
        $update_checker->addHooks();

        foreach ($GLOBALS['wp_filter']['site_transient_update_plugins']->callbacks as $callbacks) {
            foreach ($callbacks as $callback) {
                $object = is_array($callback['function']) ? $callback['function'][0] : null;

                if (is_object($object) && ($object->slug ?? null) === $slug) {
                    return $object->requestUpdate()?->download_url;
                }
            }
        }

        $this->fail('No update checker was added.');
    }

    protected function addBundledVendor(): void
    {
        mkdir($this->directory . 'vendor');
        touch($this->directory . 'vendor/autoload.php');
    }

    protected function getUpdateChecker(): UpdateChecker
    {
        $update_checker = new UpdateChecker();
        $update_checker->setPlugin($this->getPlugin());

        return $update_checker;
    }

    protected function getPlugin(): PluginInterface
    {
        return new Plugin()->setDirectory($this->directory);
    }
}
