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

    public function test_forbidden_without_view_capability(): void
    {
        wp_set_current_user(0);

        try {
            $this->get_route($this->createMock(PackageRepositoryTransformer::class))->handle(new Request('GET'));
        } catch (HttpException $e) {
            $this->assertSame(HTTP::FORBIDDEN, $e->getStatusCode());
            return;
        }

        $this->fail('Expected an HttpException.');
    }

    public function test_lists_every_package_by_default(): void
    {
        $this->assertSame([self::VISIBLE_SLUG, self::HIDDEN_SLUG], $this->get_listed_slugs());
    }

    public function test_lists_only_packages_the_user_can_view(): void
    {
        add_filter(
            'map_meta_cap',
            static function ($caps, $cap, $user_id, $args) {
                $package = $args[0] ?? null;

                if ($cap === Capabilities::VIEW_PACKAGE && $package instanceof Package && $package->get_slug() === self::HIDDEN_SLUG) {
                    return ['do_not_allow'];
                }

                return $caps;
            },
            10,
            4
        );

        $this->assertSame([self::VISIBLE_SLUG], $this->get_listed_slugs());
    }

    /**
     * Slugs of the packages the route passes to the transformer.
     *
     * @return string[]
     */
    protected function get_listed_slugs(): array
    {
        $listed = [];
        $transformer = $this->createMock(PackageRepositoryTransformer::class);
        $transformer
            ->expects($this->once())
            ->method('transform')
            ->willReturnCallback(
                static function (PackageRepository $repository) use (&$listed): array {
                    $listed = array_map(static fn(Package $package): string => $package->get_slug(), $repository->all());
                    return [];
                }
            );

        $response = $this->get_route($transformer)->handle(new Request('GET'));

        $this->assertSame(HTTP::OK, $response->get_status());

        return $listed;
    }

    protected function get_route(PackageRepositoryTransformer $transformer): Composer
    {
        $packages = [];

        foreach ([self::VISIBLE_SLUG, self::HIDDEN_SLUG] as $slug) {
            $package = $this->createMock(Package::class);
            $package->method('get_slug')->willReturn($slug);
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
