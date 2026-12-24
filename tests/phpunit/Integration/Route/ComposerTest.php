<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Integration\Route;

use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Repository\AbstractRepository;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Route\Composer;
use TheFrosty\SatisPress\Transformer\PackageRepositoryTransformer;
use TheFrosty\Tests\SatisPress\Integration\TestCase;
use WP_Http as HTTP;
use function add_filter;
use function array_map;
use function wp_set_current_user;

class ComposerTest extends TestCase
{
    const HIDDEN_SLUG = 'hidden';

    const VISIBLE_SLUG = 'visible';

    protected static int $user_id;

    public static function wpSetUpBeforeClass($factory): void
    {
        $user = $factory->user->create_and_get();
        $user->add_cap(Capabilities::VIEW_PACKAGES);

        self::$user_id = $user->ID;
    }

    public static function wpTearDownAfterClass(): void
    {
        self::delete_user(self::$user_id);
    }

    public function setUp(): void
    {
        parent::setUp();
        wp_set_current_user(self::$user_id);
    }

    public function testForbiddenWithoutViewCapability(): void
    {
        wp_set_current_user(0);

        try {
            $this->getRoute($this->createMock(PackageRepositoryTransformer::class))->handle(new Request('GET'));
        } catch (HttpException $e) {
            $this->assertSame(HTTP::FORBIDDEN, $e->getStatusCode());
            return;
        }

        $this->fail('Expected an HttpException.');
    }

    public function testListsEveryPackageByDefault(): void
    {
        $this->assertSame([self::VISIBLE_SLUG, self::HIDDEN_SLUG], $this->getListedSlugs());
    }

    public function testListsOnlyPackagesTheUserCanView(): void
    {
        add_filter(
            'map_meta_cap',
            static function ($caps, $cap, $user_id, $args) {
                $package = $args[0] ?? null;

                if ($cap === Capabilities::VIEW_PACKAGE && $package instanceof Package && $package->getSlug() === self::HIDDEN_SLUG) {
                    return ['do_not_allow'];
                }

                return $caps;
            },
            10,
            4
        );

        $this->assertSame([self::VISIBLE_SLUG], $this->getListedSlugs());
    }

    /**
     * Slugs of the packages the route passes to the transformer.
     *
     * @return string[]
     */
    protected function getListedSlugs(): array
    {
        $listed = [];
        $transformer = $this->createMock(PackageRepositoryTransformer::class);
        $transformer
            ->expects($this->once())
            ->method('transform')
            ->willReturnCallback(
                static function (PackageRepository $repository) use (&$listed): array {
                    $listed = array_map(static fn(Package $package): string => $package->getSlug(), $repository->all());
                    return [];
                }
            );

        $response = $this->getRoute($transformer)->handle(new Request('GET'));

        $this->assertSame(HTTP::OK, $response->getStatus());

        return $listed;
    }

    protected function getRoute(PackageRepositoryTransformer $transformer): Composer
    {
        $packages = [];

        foreach ([self::VISIBLE_SLUG, self::HIDDEN_SLUG] as $slug) {
            $package = $this->createMock(Package::class);
            $package->method('getSlug')->willReturn($slug);
            $packages[] = $package;
        }

        $repository = new class ($packages) extends AbstractRepository implements PackageRepository {
            public function __construct(private readonly array $packages)
            {
            }

            public function all(): array
            {
                return $this->packages;
            }
        };

        return new Composer($repository, $transformer);
    }
}
