<?php
/**
 * Authentication provider.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Cedaro\WP\Plugin\AbstractHookProvider;
use Closure;
use LogicException;
use Pimple\ServiceIterator;
use TheFrosty\SatisPress\Authentication\Server;
use TheFrosty\SatisPress\Capabilities as Caps;
use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\HTTP\Request;
use WP_Error;
use function add_filter;
use function defined;
use function get_home_url;
use function is_user_logged_in;
use function iterator_count;
use function ltrim;
use function remove_filter;
use function str_starts_with;
use function strlen;
use function substr;
use function wp_parse_url;
use const PHP_URL_PATH;
use const REST_REQUEST;

/**
 * Authentication provider class.
 *
 * @since 0.3.0
 */
class Authentication extends AbstractHookProvider
{
    /**
     * Errors that occurred during authentication.
     *
     * @var AuthenticationException|null
     */
    protected ?AuthenticationException $auth_status = null;

    /**
     * Server request.
     *
     * @var Request
     */
    protected Request $request;

    /**
     * Authentication servers, or a closure that returns them.
     *
     * @var ServiceIterator|\Closure
     */
    protected ServiceIterator|Closure $servers;

    /**
     * Whether to attempt to authenticate.
     *
     * Helps prevent recursion and processing multiple times per request.
     *
     * @var bool
     */
    protected bool $should_attempt = true;

    /**
     * Constructor.
     *
     * @param ServiceIterator|\Closure $servers Authentication servers, or a closure that returns them.
     *                                          A closure delays the `satispress_authentication_servers`
     *                                          filter until a request is authenticated.
     * @param Request $request Request instance.
     */
    public function __construct(ServiceIterator|Closure $servers, Request $request)
    {
        $this->servers = $servers;
        $this->request = $request;
    }

    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function register_hooks(): void
    {
        if (!$this->is_satispress_request()) {
            return;
        }

        add_filter('determine_current_user', [$this, 'determine_current_user']);
        add_filter('user_has_cap', [$this, 'maybe_allow_public_access']);

        // Allow cookie authentication to work for download requests.
        if (str_starts_with($this->get_request_path(), '/satispress')) {
            remove_filter('rest_authentication_errors', 'rest_cookie_check_errors', 100);
        }
    }

    /**
     * Handle authentication.
     *
     * @since 0.4.0
     *
     * @param int|bool $user_id Current user ID or false if unknown.
     * @throws \LogicException If a registered server doesn't implement the server interface.
     * @return mixed
     */
    public function determine_current_user($user_id): mixed
    {
        if (!empty($user_id) || !$this->should_attempt) {
            return $user_id;
        }

        $this->should_attempt = false;

        foreach ($this->get_servers() as $server) {
            if (!$server instanceof Server) {
                throw new LogicException('Authentication servers must implement \TheFrosty\SatisPress\Authentication\Server.');
            }

            if (!$server->check_scheme($this->request)) {
                continue;
            }

            try {
                $user_id = $server->authenticate($this->request);
            } catch (AuthenticationException $e) {
                $this->auth_status = $e;

                add_filter('rest_authentication_errors', [$this, 'get_authentication_errors']);
            }

            break;
        }

        return $user_id;
    }

    /**
     * Report authentication errors.
     *
     * @since 0.4.0
     *
     * @param WP_Error|mixed $value Error from another authentication handler,
     *                              null if we should handle it, or another value if not.
     * @throws AuthenticationException If this isn't a REST request.
     * @return mixed
     */
    public function get_authentication_errors($value): mixed
    {
        if ($value !== null || is_user_logged_in()) {
            return $value;
        }

        $e = $this->auth_status;

        if (!defined('REST_REQUEST') || !REST_REQUEST) {
            throw $e;
        }

        return new WP_Error(
            $e->getCode(),
            $e->getMessage(),
            ['status' => $e->getStatusCode()]
        );
    }

    /**
     * Sets and returns all the capabilities the current user has and should have.
     *
     * Appends `allcaps` with satispress_download_packages
     * as well as satispress_view_packages if there are no servers,
     * meaning that authentication should be skipped.
     *
     * @since 0.4.0
     *
     * @param array $allcaps All capabilities the current user has.
     * @return array
     */
    public function maybe_allow_public_access(array $allcaps): array
    {
        if (0 >= iterator_count($this->get_servers())) {
            $allcaps[ Caps::DOWNLOAD_PACKAGES ] = true;
            $allcaps[ Caps::VIEW_PACKAGES ] = true;
        }

        return $allcaps;
    }

    /**
     * Whether the current request is for a SatisPress route or REST endpoint.
     *
     * @since 0.3.0
     *
     * @return bool
     */
    protected function is_satispress_request(): bool
    {
        $request_path = $this->get_request_path();

        return !empty($_GET['satispress_route']) || str_starts_with($request_path, '/satispress');
    }

    /**
     * Retrieve the request path.
     *
     * @since 0.3.0
     *
     * @return string
     */
    protected function get_request_path(): string
    {
        $request_path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);

        if (!$request_path) {
            return '';
        }

        $wp_base = get_home_url(null, '/', 'relative');
        if ($request_path && str_starts_with((string)$request_path, (string)$wp_base)) {
            $request_path = substr((string)$request_path, strlen((string)$wp_base));
        }

        return '/' . ltrim((string)$request_path, '/');
    }

    /**
     * Retrieve the authentication servers, resolving them on first use.
     *
     * @since 4.2.0
     *
     * @return ServiceIterator
     */
    protected function get_servers(): ServiceIterator
    {
        if ($this->servers instanceof Closure) {
            $this->servers = ( $this->servers )();
        }

        return $this->servers;
    }
}
