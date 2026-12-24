<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Integration\Provider;

use Override;
use Pimple\ServiceIterator;
use ReflectionClass;
use TheFrosty\SatisPress\Capabilities as Caps;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\Provider\Authentication;
use TheFrosty\Tests\SatisPress\Integration\TestCase;
use WP_Error;
use WPDieException;
use function add_filter;
use function apply_filters;
use function base64_encode;
use function current_user_can;
use function Patchwork\always;
use function Patchwork\redefine;
use function Patchwork\restore;
use function remove_filter;
use function TheFrosty\SatisPress\get_packages_permalink;
use function TheFrosty\SatisPress\plugin;
use function wp_get_current_user;
use function wp_set_current_user;

class AuthenticationTest extends TestCase
{
    protected static $api_key;
    protected static $user_id;
    protected static $redefine_handle;
    protected Authentication $provider;

    public static function wpSetUpBeforeClass($factory): void
    {
        $container = plugin()->get_container();
        $user = $factory->user->create_and_get();
        $api_key = $container->get('api_key.factory')->create($user);

        self::$user_id = $user->ID;
        self::$api_key = $api_key->getToken();
        self::$redefine_handle = redefine('header', always(null));

        $container->get('api_key.repository')->save($api_key);
    }

    public static function wpTearDownAfterClass(): void
    {
        self::delete_user(self::$user_id);
        restore(self::$redefine_handle);
    }

    public function setUp(): void
    {
        parent::setUp();

        $GLOBALS['current_user'] = null;

        $this->provider = plugin()->get_container()->get('hooks.authentication');
        add_filter('determine_current_user', [$this->provider, 'determineCurrentUser']);
    }

    #[Override]
    public function tearDown(): void
    {
        $this->setRequestHeaders();
        $this->resetAuthStatus();
        remove_filter('determine_current_user', [$this->provider, 'determineCurrentUser']);
    }

    public function testAuthenticationSucceedsWithValidCredentials(): void
    {
        $this->setRequestHeaders([
            'Authorization' => 'Basic ' . base64_encode(self::$api_key . ':satispress'),
            'PHP_AUTH_USER' => self::$api_key,
            'PHP_AUTH_PW' => 'satispress',
        ]);

        $user = wp_get_current_user();
        $this->assertSame(self::$user_id, $user->ID);
    }

    public function testAuthenticationReturnsAlreadyAuthenticatedUser(): void
    {
        wp_set_current_user(self::$user_id);
        $user = wp_get_current_user();
        $this->assertSame(self::$user_id, $user->ID);
    }

    public function testAuthenticationFailsWithInvalidScheme(): void
    {
        $this->setRequestHeaders([
            'Authorization' => 'Bearer ' . base64_encode(self::$api_key . ':satispress'),
            'PHP_AUTH_USER' => self::$api_key,
            'PHP_AUTH_PW' => 'satispress',
        ]);

        $user = wp_get_current_user();
        $this->assertSame(0, $user->ID);

        $this->expectException(WPDieException::class);
        $this->go_to(get_packages_permalink());
    }

    public function testAuthenticationFailsWithInvalidRealm(): void
    {
        $this->setRequestHeaders([
            'Authorization' => 'Basic ' . base64_encode(self::$api_key . ':'),
            'PHP_AUTH_USER' => self::$api_key,
            'PHP_AUTH_PW' => '', // The Basic Auth password field is used for the realm.
        ]);

        $user = wp_get_current_user();
        $this->assertSame(0, $user->ID);

        $this->expectException(WPDieException::class);
        $this->go_to(get_packages_permalink());
    }

    public function testAuthenticationFailsWithMissingKey(): void
    {
        $this->setRequestHeaders([
            'Authorization' => 'Basic ' . base64_encode(':satispress'),
            'PHP_AUTH_PW' => 'satispress',
        ]);

        $user = wp_get_current_user();
        $this->assertSame(0, $user->ID);

        $this->expectException(WPDieException::class);
        $this->go_to(get_packages_permalink());
    }

    public function testAuthenticationFailsWithInvalidKey(): void
    {
        $this->setRequestHeaders([
            'Authorization' => 'Basic ' . base64_encode('abcdef:satispress'),
            'PHP_AUTH_USER' => 'abcdef',
            'PHP_AUTH_PW' => 'satispress',
        ]);

        $user = wp_get_current_user();
        $this->assertSame(0, $user->ID);

        $this->expectException(WPDieException::class);
        $this->go_to(get_packages_permalink());
    }

    public function testGetErrorsReturnsNonNullValue(): void
    {
        $error = new WP_Error();
        $result = $this->provider->getAuthenticationErrors($error);
        $this->assertSame($error, $result);
    }

    public function testGetErrorsReturnsEarlyIfUserLoggedIn(): void
    {
        wp_set_current_user(self::$user_id);
        $result = $this->provider->getAuthenticationErrors(null);
        $this->assertNull($result);
    }

    public function testServersAreResolvedWhenFirstNeeded(): void
    {
        $container = plugin()->get_container();
        $resolved = 0;
        $provider = new Authentication(
            static function () use ($container, &$resolved) {
                ++$resolved;

                // Like the container entry, read the filter only when resolving.
                return new ServiceIterator($container, apply_filters('satispress_authentication_servers', []));
            },
            new Request()
        );

        $this->assertSame(0, $resolved);

        // A plugin that loads after SatisPress adds a server.
        add_filter('satispress_authentication_servers', static fn($servers) => $servers + [20 => 'authentication.api_key']);

        $allcaps = $provider->maybeAllowPublicAccess([]);
        $provider->maybeAllowPublicAccess([]);

        $this->assertSame(1, $resolved);
        $this->assertArrayNotHasKey(Caps::DOWNLOAD_PACKAGES, $allcaps, 'The late server should disable public access.');
    }

    public function testPublicAccessWhenAuthenticationIsDisabled(): void
    {
        $container = plugin()->get_container();
        $servers = new ServiceIterator($container, []);
        $provider = new Authentication($servers, new Request());
        add_filter('user_has_cap', [$provider, 'maybeAllowPublicAccess']);

        $this->assertTrue(current_user_can(Caps::DOWNLOAD_PACKAGES));
        $this->assertTrue(current_user_can(Caps::VIEW_PACKAGES));
    }

    protected function setRequestHeaders($headers = []): void
    {
        $request = new Request();
        $request->set_headers($headers, true);

        $class = new ReflectionClass($this->provider);
        $property = $class->getProperty('request');
        $property->setValue($this->provider, $request);
    }

    protected function resetAuthStatus($auth_status = null): void
    {
        $class = new ReflectionClass($this->provider);

        $property = $class->getProperty('auth_status');
        $property->setValue($this->provider, $auth_status);

        $property = $class->getProperty('should_attempt');
        $property->setValue($this->provider, true);
    }
}
