<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress;

use DI\Container;
use Override;
use TheFrosty\SatisPress\CacheWarmer;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\Provider\ArchiveCleanup;
use TheFrosty\SatisPress\Repository\AbstractRepository;
use TheFrosty\SatisPress\Repository\ManagedPackages;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\Tests\SatisPress\Storage\MemoryStorage;
use function add_filter;
use function array_column;
use function array_keys;
use function current_user_can;
use function json_decode;
use function ob_get_clean;
use function ob_start;
use function sha1;
use function wp_set_current_user;

/**
 * Tests what the documentation says other plugins can do: serve packages that aren't installed, and store the archives
 * somewhere else.
 * @package TheFrosty\Tests\SatisPress
 */
class ExtensionTest extends TestCase
{
    private const string FILE = 'my-product/my-product-1.0.0.zip';

    private Container $container;

    private MemoryStorage $storage;

    public function setUp(): void
    {
        parent::setUp();

        $user = self::factory()->user->create_and_get();
        $user->add_cap(Capabilities::DOWNLOAD_PACKAGES);
        $user->add_cap(Capabilities::VIEW_PACKAGES);
        wp_set_current_user($user->ID);

        $this->storage = new MemoryStorage([self::FILE => 'zip']);
        $this->container = $this->createContainer();

        add_filter(ServiceProvider::FILTER_STORAGE, fn(): MemoryStorage => $this->storage);
        add_filter(ManagedPackages::FILTER_REPOSITORIES, fn(array $repositories): array => [
            ...$repositories,
            $this->createRepository($this->container->get(ServiceProvider::PACKAGE_FACTORY)),
        ]);
    }

    public function testPackageIsServed(): void
    {
        $this->assertSame(
            ['satispress/my-product'],
            $this->getJson(ServiceProvider::ROUTE_COMPOSER)['available-packages']
        );

        $metadata = $this->getJson(ServiceProvider::ROUTE_METADATA, ['package' => 'satispress/my-product']);
        $versions = $metadata['packages']['satispress/my-product'];

        $this->assertSame(['1.0.0'], array_column($versions, 'version'));
        $this->assertSame('wordpress-plugin', $versions[0]['type']);
        $this->assertSame(sha1('zip'), $versions[0]['dist']['shasum']);

        $response = $this->getResponse(
            ServiceProvider::ROUTE_DOWNLOAD,
            ['slug' => 'my-product', 'version' => '1.0.0']
        );

        $this->assertSame(MemoryStorage::URL . self::FILE, $response->getHeaders()['Location']);
    }

    public function testPackageIsInTheRestApiButCannotBeRemovedThere(): void
    {
        $package = $this->container->get(ServiceProvider::REPOSITORY_MANAGED)->firstWhere(['slug' => 'my-product']);
        $controller = $this->container->get(ServiceProvider::REST_CONTROLLER_PACKAGES);
        $request = new Request('DELETE');
        $request->set_url_params(['slug' => 'my-product', 'type' => Package::TYPE_PLUGIN]);

        $this->assertSame('my-product', $controller->prepare_item_for_response($package, $request)->get_data()['id']);
        $this->assertWPError($controller->delete_item($request));
        $this->assertTrue(current_user_can(Capabilities::VIEW_PACKAGES));
    }

    public function testCleanupOnlyDeletesOtherArchives(): void
    {
        $this->storage->files['removed/removed-1.0.0.zip'] = 'zip';

        $this->assertSame(['removed'], $this->container->get(ArchiveCleanup::class)->deleteOrphanedArchives());
        $this->assertSame([self::FILE], array_keys($this->storage->files));
    }

    public function testCacheWarmerHashesTheArchives(): void
    {
        $package = $this->container->get(ServiceProvider::REPOSITORY_MANAGED)->firstWhere(['slug' => 'my-product']);
        $errors = ['from the previous package'];

        $this->assertSame(1, $this->container->get(CacheWarmer::class)->warm($package, $errors));
        $this->assertSame([], $errors);
        $this->assertSame(1, $this->storage->checksums);

        $this->getJson(ServiceProvider::ROUTE_METADATA, ['package' => 'satispress/my-product']);
        $this->assertSame(1, $this->storage->checksums);
    }

    private function createRepository(PackageFactory $factory): AbstractRepository
    {
        return new class ($factory) extends AbstractRepository {
            public function __construct(private readonly PackageFactory $factory)
            {
            }

            #[Override]
            public function all(): array
            {
                return [
                    $this->factory->create(Package::TYPE_PLUGIN)
                        ->setName('My Product')
                        ->setSlug('my-product')
                        ->setType(Package::TYPE_PLUGIN)
                        ->build(),
                ];
            }
        };
    }

    private function getJson(string $route, array $params = []): array
    {
        ob_start();
        $this->getResponse($route, $params)->getBody()->emit();

        return json_decode((string)ob_get_clean(), true);
    }

    private function getResponse(string $route, array $params): Response
    {
        $request = new Request();
        $request->set_url_params($params);

        return $this->container->get($route)->handle($request);
    }
}
