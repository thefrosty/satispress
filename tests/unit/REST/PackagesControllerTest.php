<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\REST;

use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Repository\Allowlist;
use TheFrosty\Tests\SatisPress\TestCase;
use WP_Http;
use WP_REST_Request;
use WP_REST_Response;
use function add_filter;
use function array_column;
use function array_unique;
use function array_values;
use function get_option;
use function rest_do_request;
use function wp_set_current_user;

/**
 * @package TheFrosty\Tests\SatisPress\REST
 */
class PackagesControllerTest extends TestCase
{
    private const string ROUTE_NAMESPACE = '/satispress/v1';

    public static function dataInvalidPackages(): array
    {
        $bad_request = WP_Http::BAD_REQUEST;

        return [
            'add a plugin that is not installed' => [
                $bad_request,
                'POST',
                '/packages',
                ['slug' => 'missing', 'type' => 'plugin'],
            ],
            'add with another type' => [$bad_request, 'POST', '/packages', ['slug' => 'basic', 'type' => 'other']],
            'add without a type' => [$bad_request, 'POST', '/packages', ['slug' => 'basic']],
            'add a path' => [$bad_request, 'POST', '/packages', ['slug' => 'a/b/c', 'type' => 'plugin']],
            'remove one that is not managed' => [$bad_request, 'DELETE', '/packages/basic', ['type' => 'plugin']],
            'remove one with a dot in its name' => [$bad_request, 'DELETE', '/packages/a.b', ['type' => 'theme']],
        ];
    }

    public static function dataPermissions(): array
    {
        $params = ['slug' => 'missing', 'type' => 'plugin'];

        return [
            'list packages' => [Capabilities::VIEW_PACKAGES, 'GET', '/packages', []],
            'add a package' => [Capabilities::MANAGE_OPTIONS, 'POST', '/packages', $params],
            'remove a package' => [Capabilities::MANAGE_OPTIONS, 'DELETE', '/packages/missing', ['type' => 'plugin']],
            'list plugins' => [Capabilities::MANAGE_OPTIONS, 'GET', '/plugins', []],
            'list themes' => [Capabilities::MANAGE_OPTIONS, 'GET', '/themes', []],
        ];
    }

    public function testAddListAndRemove(): void
    {
        $this->logIn(Capabilities::MANAGE_OPTIONS, Capabilities::VIEW_PACKAGES);
        $response = $this->request('POST', '/packages', ['slug' => 'basic', 'type' => 'plugin']);
        $package = $response->get_data();

        $this->assertSame(WP_Http::CREATED, $response->get_status());
        $this->assertSame('basic/basic', $package['id']);
        $this->assertSame(['name' => 'satispress/basic', 'type' => 'wordpress-plugin'], $package['composer']);
        $this->assertSame(['1.3.1'], array_column($package['releases'], 'version'));
        $this->assertStringEndsWith('/satispress/basic/1.3.1', $package['releases'][0]['url']);
        $this->assertSame(['basic/basic.php'], get_option(Allowlist::PLUGINS_OPTION_NAME));

        $this->assertSame([$package], $this->request('GET', '/packages')->get_data());
        $this->assertSame([], $this->request('GET', '/packages', ['type' => 'theme'])->get_data());

        $response = $this->request('DELETE', '/packages/basic', ['type' => 'plugin']);

        $this->assertSame(['deleted' => true, 'previous' => $package], $response->get_data());
        $this->assertSame([], get_option(Allowlist::PLUGINS_OPTION_NAME));
        $this->assertSame([], $this->request('GET', '/packages')->get_data());
    }

    public function testInstalledPackages(): void
    {
        $this->logIn(Capabilities::MANAGE_OPTIONS);
        $plugins = $this->request('GET', '/plugins')->get_data();

        $this->assertContains('basic', array_column($plugins, 'slug'));
        $this->assertSame(['plugin'], array_values(array_unique(array_column($plugins, 'type'))));
        $this->assertArrayNotHasKey('releases', $plugins[0]);
        $this->assertSame(
            ['theme'],
            array_values(array_unique(array_column($this->request('GET', '/themes')->get_data(), 'type')))
        );
    }

    public function testReleasesTheUserCannotSeeAreLeftOut(): void
    {
        $this->logIn(Capabilities::MANAGE_OPTIONS, Capabilities::VIEW_PACKAGES);
        $this->request('POST', '/packages', ['slug' => 'basic', 'type' => 'plugin']);
        add_filter(
            'map_meta_cap',
            static fn(array $caps, string $cap): array => $cap === Capabilities::VIEW_PACKAGE ? ['do_not_allow'] : $caps,
            20,
            2
        );

        $this->assertSame([], $this->request('GET', '/packages')->get_data()[0]['releases']);
    }

    #[DataProvider('dataInvalidPackages')]
    public function testInvalidPackages(int $expected, string $method, string $route, array $params): void
    {
        $this->logIn(Capabilities::MANAGE_OPTIONS);

        $this->assertSame($expected, $this->request($method, $route, $params)->get_status());
    }

    #[DataProvider('dataPermissions')]
    public function testRoutesNeedTheirCapability(string $capability, string $method, string $route, array $params): void
    {
        $this->assertSame(WP_Http::UNAUTHORIZED, $this->request($method, $route, $params)->get_status());

        $this->logIn();
        $this->assertSame(WP_Http::FORBIDDEN, $this->request($method, $route, $params)->get_status());

        $this->logIn($capability);
        $this->assertNotSame(WP_Http::FORBIDDEN, $this->request($method, $route, $params)->get_status());
    }

    private function logIn(string ...$capabilities): void
    {
        $user = self::factory()->user->create_and_get();

        foreach ($capabilities as $capability) {
            $user->add_cap($capability);
        }

        wp_set_current_user($user->ID);
    }

    private function request(string $method, string $route, array $params = []): WP_REST_Response
    {
        $request = new WP_REST_Request($method, self::ROUTE_NAMESPACE . $route);

        foreach ($params as $key => $value) {
            $request->set_param($key, $value);
        }

        return rest_do_request($request);
    }
}
