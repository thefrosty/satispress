<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Route;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Archiver;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\AbstractRepository;
use TheFrosty\SatisPress\Route\Download;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\Tests\SatisPress\TestCase;
use WP_Http;
use function add_filter;
use function wp_set_current_user;
use const SATISPRESS_TESTS_DIR;

/**
 * Tests downloading releases.
 * @package TheFrosty\Tests\SatisPress\Route
 */
class DownloadTest extends TestCase
{
    private Download $route;

    public static function versionProvider(): array
    {
        return [
            'exact version' => ['1.0.0'],
            'latest' => ['latest'],
        ];
    }

    public static function missingProvider(): array
    {
        return [
            'unknown package' => ['unknown', '1.0.0'],
            'no package' => ['', '1.0.0'],
            'unknown version' => ['basic', '9.0'],
            'no version' => ['basic', ''],
            'path traversal' => ['../basic', '1.0.0'],
        ];
    }

    public function setUp(): void
    {
        parent::setUp();

        $release_manager = new ReleaseManager(
            new Local(SATISPRESS_TESTS_DIR . '/fixtures/wp-content/uploads/satispress/packages'),
            new Archiver(new NullLogger())
        );
        $package = new PackageFactory($release_manager)
            ->create(Package::TYPE_PLUGIN)
            ->setName('Basic')
            ->setSlug('basic')
            ->setType(Package::TYPE_PLUGIN)
            ->addCachedReleases()
            ->build();

        $repository = new class ($package) extends AbstractRepository {
            public function __construct(private readonly Package $package)
            {
            }

            #[Override]
            public function all(): array
            {
                return [$this->package];
            }
        };

        $this->route = new Download($repository, $release_manager);

        $user = self::factory()->user->create_and_get();
        $user->add_cap(Capabilities::DOWNLOAD_PACKAGES);
        wp_set_current_user($user->ID);
    }

    #[DataProvider('versionProvider')]
    public function testDownloadsARelease(string $version): void
    {
        $response = $this->download('basic', $version);

        $this->assertSame(WP_Http::OK, $response->getStatus());
        $this->assertSame('application/zip', $response->getHeaders()['Content-Type']);
        $this->assertSame('attachment; filename="basic-1.0.0.zip"', $response->getHeaders()['Content-Disposition']);
    }

    #[DataProvider('missingProvider')]
    public function testMissingReleaseIsNotFound(string $slug, string $version): void
    {
        $this->assertDownloadFails(WP_Http::NOT_FOUND, $slug, $version);
    }

    public function testNeedsTheDownloadCapability(): void
    {
        wp_set_current_user(0);

        $this->assertDownloadFails(WP_Http::FORBIDDEN, 'basic', '1.0.0');
        // Doesn't reveal which packages exist.
        $this->assertDownloadFails(WP_Http::FORBIDDEN, 'unknown', '1.0.0');
    }

    public function testCapabilityIsCheckedForThePackageAndRelease(): void
    {
        add_filter('map_meta_cap', static function (array $caps, string $cap, int $user_id, array $args): array {
            [$package, $release] = $args + [null, null];

            return $cap === Capabilities::DOWNLOAD_PACKAGE && $package->getSlug() === 'basic' &&
                $release->getVersion() === '1.0.0' ? ['do_not_allow'] : $caps;
        }, 20, 4);

        $this->assertDownloadFails(WP_Http::FORBIDDEN, 'basic', '1.0.0');
    }

    private function download(string $slug, string $version): Response
    {
        $request = new Request();
        $request->set_url_params(['slug' => $slug, 'version' => $version]);

        return $this->route->handle($request);
    }

    private function assertDownloadFails(int $status, string $slug, string $version): void
    {
        try {
            $this->download($slug, $version);
            $this->fail('Expected the download to fail.');
        } catch (HttpException $exception) {
            $this->assertSame($status, $exception->getStatusCode());
        }
    }
}
