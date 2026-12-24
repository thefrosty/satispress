<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\REST;

use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\Authentication\ApiKey\ApiKey;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\Tests\SatisPress\TestCase;
use WP_Http;
use WP_REST_Request;
use WP_REST_Response;
use WP_UnitTest_Factory;
use function array_column;
use function rest_do_request;
use function wp_json_encode;
use function wp_set_current_user;
use const PHP_INT_MAX;

/**
 * @package TheFrosty\Tests\SatisPress\REST
 */
class ApiKeysControllerTest extends TestCase
{
    private const string ROUTE = '/satispress/v1/apikeys';

    private static int $admin_id;

    private static int $subscriber_id;

    public static function wpSetUpBeforeClass(WP_UnitTest_Factory $factory): void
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

    public static function dataEmptyNames(): array
    {
        return [
            'missing' => [[]],
            'empty' => [['name' => '']],
            'spaces' => [['name' => '  ']],
        ];
    }

    public static function dataRequests(): array
    {
        return [
            'list' => ['GET', '', []],
            'create' => ['POST', '', ['name' => 'Laptop']],
            'delete' => ['DELETE', '/' . ApiKey::createId('unknown'), []],
        ];
    }

    public function setUp(): void
    {
        parent::setUp();
        wp_set_current_user(self::$admin_id);
    }

    public function testKeyIsOnlyInTheResponseThatCreatesIt(): void
    {
        $response = $this->request('POST', '', ['user' => self::$admin_id, 'name' => ' Laptop ']);
        $created = $response->get_data();

        $this->assertSame(WP_Http::CREATED, $response->get_status());
        $this->assertSame('Laptop', $created['name']);
        $this->assertSame(ApiKey::createId($created['token']), $created['id']);

        $response = $this->request('GET', '', ['user' => self::$admin_id]);

        $this->assertSame([$created['id']], array_column($response->get_data(), 'id'));
        $this->assertStringNotContainsString($created['token'], wp_json_encode($response->get_data()));
    }

    public function testDeletedKeyStopsWorking(): void
    {
        $created = $this->request('POST', '', ['user' => self::$admin_id, 'name' => 'Laptop'])->get_data();
        $response = $this->request('DELETE', '/' . $created['id'], ['user' => self::$admin_id]);

        $this->assertSame(WP_Http::OK, $response->get_status());
        $this->assertSame('Laptop', $response->get_data()['previous']['name']);
        $this->assertArrayNotHasKey('token', $response->get_data()['previous']);
        $this->assertNull(self::getContainer()->get(ServiceProvider::API_KEY_REPOSITORY)->findByToken($created['token']));
    }

    public function testKeyIsOnlyDeletedForItsUser(): void
    {
        $created = $this->request('POST', '', ['user' => self::$admin_id, 'name' => 'Laptop'])->get_data();
        $response = $this->request('DELETE', '/' . $created['id'], ['user' => self::$subscriber_id]);

        $this->assertSame(WP_Http::NOT_FOUND, $response->get_status());
        $this->assertCount(1, $this->request('GET', '', ['user' => self::$admin_id])->get_data());
    }

    #[DataProvider('dataEmptyNames')]
    public function testKeyNeedsAName(array $params): void
    {
        $response = $this->request('POST', '', $params + ['user' => self::$admin_id]);

        $this->assertSame(WP_Http::BAD_REQUEST, $response->get_status());
        $this->assertSame([], $this->request('GET', '', ['user' => self::$admin_id])->get_data());
    }

    #[DataProvider('dataRequests')]
    public function testManagingKeysNeedsTheCapability(string $method, string $path, array $params): void
    {
        wp_set_current_user(self::$subscriber_id);

        // The response is the same for users that don't exist, so it doesn't tell which ones do.
        foreach ([self::$subscriber_id, self::$admin_id, PHP_INT_MAX] as $user_id) {
            $response = $this->request($method, $path, $params + ['user' => $user_id]);

            $this->assertSame(WP_Http::FORBIDDEN, $response->get_status());
        }

        wp_set_current_user(0);
        $response = $this->request($method, $path, $params + ['user' => self::$admin_id]);

        $this->assertSame(WP_Http::UNAUTHORIZED, $response->get_status());
    }

    #[DataProvider('dataRequests')]
    public function testUnknownUserIsNotFound(string $method, string $path, array $params): void
    {
        $response = $this->request($method, $path, $params + ['user' => PHP_INT_MAX]);

        $this->assertSame(WP_Http::NOT_FOUND, $response->get_status());
    }

    #[DataProvider('dataRequests')]
    public function testUserIsRequired(string $method, string $path, array $params): void
    {
        $this->assertSame(WP_Http::BAD_REQUEST, $this->request($method, $path, $params)->get_status());
    }

    private function request(string $method, string $path, array $params): WP_REST_Response
    {
        $request = new WP_REST_Request($method, self::ROUTE . $path);

        foreach ($params as $key => $value) {
            $request->set_param($key, $value);
        }

        return rest_do_request($request);
    }
}
