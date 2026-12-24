<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Integration\REST;

use TheFrosty\SatisPress\Capabilities;
use TheFrosty\Tests\SatisPress\Integration\TestCase;
use WP_Http as HTTP;
use WP_REST_Request;
use function rest_do_request;
use function wp_set_current_user;
use const PHP_INT_MAX;

class ApiKeysControllerTest extends TestCase
{
    const ROUTE = '/satispress/v1/apikeys';

    const UNKNOWN_TOKEN = 'abcdefghijklmnopqrstuvwxyz012345';

    protected static int $admin_id;

    protected static int $subscriber_id;

    public static function wpSetUpBeforeClass($factory): void
    {
        $admin = $factory->user->create_and_get(['role' => 'administrator']);
        $admin->add_cap(Capabilities::MANAGE_OPTIONS);

        self::$admin_id = $admin->ID;
        self::$subscriber_id = $factory->user->create(['role' => 'subscriber']);
    }

    public static function wpTearDownAfterClass(): void
    {
        self::delete_user(self::$admin_id);
        self::delete_user(self::$subscriber_id);
    }

    public function test_delete_without_capability_does_not_reveal_token_existence(): void
    {
        wp_set_current_user(self::$subscriber_id);

        $request = new WP_REST_Request('DELETE', self::ROUTE . '/' . self::UNKNOWN_TOKEN);
        $request->set_param('user', self::$subscriber_id);

        $response = rest_do_request($request);

        $this->assertSame(HTTP::FORBIDDEN, $response->get_status());
    }

    public function test_listing_keys_for_unknown_user_returns_not_found(): void
    {
        wp_set_current_user(self::$admin_id);

        $request = new WP_REST_Request('GET', self::ROUTE);
        $request->set_param('user', PHP_INT_MAX);

        $this->assertSame(HTTP::NOT_FOUND, rest_do_request($request)->get_status());
    }

    public function test_creating_key_for_unknown_user_returns_not_found(): void
    {
        wp_set_current_user(self::$admin_id);

        $request = new WP_REST_Request('POST', self::ROUTE);
        $request->set_param('user', PHP_INT_MAX);
        $request->set_param('name', 'Test');

        $this->assertSame(HTTP::NOT_FOUND, rest_do_request($request)->get_status());
    }

    public function test_listing_keys_requires_user_param(): void
    {
        wp_set_current_user(self::$admin_id);

        $response = rest_do_request(new WP_REST_Request('GET', self::ROUTE));

        $this->assertSame(HTTP::BAD_REQUEST, $response->get_status());
    }
}
