<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Integration\Route;

use Composer\MetadataMinifier\MetadataMinifier;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\ResponseBody\JsonBody;
use TheFrosty\SatisPress\HTTP\ResponseBody\NullBody;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Route\Metadata;
use TheFrosty\SatisPress\Transformer\ComposerRepositoryTransformer;
use TheFrosty\Tests\SatisPress\Integration\TestCase;
use WP_Http as HTTP;
use function add_filter;
use function json_decode;
use function ob_get_clean;
use function ob_start;
use function wp_set_current_user;
use const DAY_IN_SECONDS;

class MetadataTest extends TestCase
{
    const LAST_MODIFIED = 1735689600;

    const LAST_MODIFIED_HEADER = 'Wed, 01 Jan 2025 00:00:00 GMT';

    const PACKAGE_NAME = 'satispress/basic';

    const VERSIONS = [
        [
            'name' => self::PACKAGE_NAME,
            'version' => '2.0.0',
            'description' => 'Basic plugin.',
        ],
        [
            'name' => self::PACKAGE_NAME,
            'version' => '1.0.0',
            'description' => 'Basic plugin.',
        ],
    ];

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

    public static function not_found_provider(): array
    {
        return [
            'dev versions' => [ self::PACKAGE_NAME . '~dev' ],
            'unknown package' => [ 'satispress/unknown' ],
            'empty name' => [ '' ],
        ];
    }

    public function setUp(): void
    {
        parent::setUp();
        wp_set_current_user(self::$user_id);
    }

    public function test_forbidden_without_view_capability(): void
    {
        wp_set_current_user(0);

        $this->assert_http_exception(HTTP::FORBIDDEN, $this->get_route(), self::PACKAGE_NAME);
    }

    #[DataProvider('not_found_provider')]
    public function test_not_found(string $name): void
    {
        $this->assert_http_exception(HTTP::NOT_FOUND, $this->get_route(), $name);
    }

    public function test_dev_request_does_not_build_repository(): void
    {
        $repository = $this->createMock(PackageRepository::class);
        $repository->expects($this->never())->method('all');

        $this->assert_http_exception(HTTP::NOT_FOUND, $this->get_route($repository), self::PACKAGE_NAME . '~dev');
    }

    public function test_package_metadata_is_served(): void
    {
        $response = $this->get_route()->handle($this->get_request('Satispress/Basic'));
        $body = $response->get_body();

        $this->assertSame(HTTP::OK, $response->get_status());
        $this->assertInstanceOf(JsonBody::class, $body);
        $this->assertSame(self::LAST_MODIFIED_HEADER, $response->get_headers()['Last-Modified']);

        ob_start();
        $body->emit();
        $data = json_decode((string)ob_get_clean(), true);

        $this->assertSame(Metadata::MINIFIED_FORMAT, $data['minified']);

        // Later versions only list what changed.
        $this->assertSame(
            [
                self::VERSIONS[0],
                [ 'version' => '1.0.0' ],
            ],
            $data['packages'][ self::PACKAGE_NAME ]
        );

        $this->assertSame(self::VERSIONS, MetadataMinifier::expand($data['packages'][ self::PACKAGE_NAME ]));
    }

    public function test_not_modified_when_cache_is_current(): void
    {
        $request = $this->get_request(self::PACKAGE_NAME);
        $request->set_header('If-Modified-Since', self::LAST_MODIFIED_HEADER);

        $response = $this->get_route()->handle($request);

        $this->assertSame(HTTP::NOT_MODIFIED, $response->get_status());
        $this->assertInstanceOf(NullBody::class, $response->get_body());
    }

    public function test_modified_when_cache_is_stale(): void
    {
        $request = $this->get_request(self::PACKAGE_NAME);
        $request->set_header('If-Modified-Since', 'Tue, 31 Dec 2024 23:59:59 GMT');

        $this->assertSame(HTTP::OK, $this->get_route()->handle($request)->get_status());
    }

    public function test_package_the_user_cannot_view_is_not_found(): void
    {
        $this->deny_view_package();

        $this->assert_http_exception(HTTP::NOT_FOUND, $this->get_route(), self::PACKAGE_NAME);
    }

    public function test_package_the_user_cannot_view_is_not_confirmed_from_cache(): void
    {
        $this->deny_view_package();

        $request = $this->get_request(self::PACKAGE_NAME);
        $request->set_header('If-Modified-Since', self::LAST_MODIFIED_HEADER);

        try {
            $this->get_route()->handle($request);
        } catch (HttpException $e) {
            $this->assertSame(HTTP::NOT_FOUND, $e->getStatusCode());
            return;
        }

        $this->fail('Expected an HttpException instead of a Not Modified response.');
    }

    public function test_minimum_modified_time_is_reported(): void
    {
        $minimum = self::LAST_MODIFIED + DAY_IN_SECONDS;
        $response = $this->get_route(null, $minimum)->handle($this->get_request(self::PACKAGE_NAME));

        $this->assertSame('Thu, 02 Jan 2025 00:00:00 GMT', $response->get_headers()['Last-Modified']);
    }

    protected function assert_http_exception(int $status_code, Metadata $route, string $package): void
    {
        try {
            $route->handle($this->get_request($package));
        } catch (HttpException $e) {
            $this->assertSame($status_code, $e->getStatusCode());
            return;
        }

        $this->fail('Expected an HttpException.');
    }

    protected function deny_view_package(): void
    {
        add_filter(
            'map_meta_cap',
            static fn($caps, $cap) => $cap === Capabilities::VIEW_PACKAGE ? ['do_not_allow'] : $caps,
            10,
            2
        );
    }

    protected function get_route(?PackageRepository $repository = null, int $minimum_modified_time = 0): Metadata
    {
        $package = $this->createMock(Package::class);
        $package->method('has_releases')->willReturn(true);

        if ($repository === null) {
            $repository = $this->createMock(PackageRepository::class);
            $repository->method('all')->willReturn(['basic' => $package]);
        }

        $transformer = $this->getMockBuilder(ComposerRepositoryTransformer::class)
            ->disableOriginalConstructor()
            ->getMock();
        $transformer->method('get_package_name')->willReturn(self::PACKAGE_NAME);
        $transformer->method('transform_package')->willReturn(self::VERSIONS);

        $release_manager = $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();
        $release_manager
            ->method('last_modified')
            ->willReturn(new DateTimeImmutable('@' . self::LAST_MODIFIED));

        return new Metadata($repository, $transformer, $release_manager, $minimum_modified_time);
    }

    protected function get_request(string $package): Request
    {
        $request = new Request('GET');
        $request->set_url_params(['package' => $package]);

        return $request;
    }
}
