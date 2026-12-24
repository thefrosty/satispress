<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Closure;
use LogicException;
use TheFrosty\SatisPress\Authentication\Server;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Container\ServiceLocator;
use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Error;
use function count;
use function defined;
use function is_user_logged_in;
use function remove_filter;
use function sprintf;
use function str_starts_with;
use const REST_REQUEST;

/**
 * Authenticates requests to SatisPress' routes with the registered authentication servers.
 *
 * It runs on `determine_current_user`, so it's registered while SatisPress loads.
 * @package TheFrosty\SatisPress\Provider
 */
class Authentication extends AbstractHookProvider
{
    /**
     * Path of SatisPress' routes, relative to the home URL.
     */
    private const string ROUTE_PREFIX = '/satispress';

    /**
     * Error from the server that handled the request.
     * @var AuthenticationException|null
     */
    protected ?AuthenticationException $auth_status = null;

    /**
     * Whether the request can still be authenticated. Checking a user can call `determine_current_user` again.
     * @var bool
     */
    protected bool $should_attempt = true;

    /**
     * Authentication servers, once they've been created.
     * @var ServiceLocator|null
     */
    private ?ServiceLocator $servers = null;

    /**
     * Authentication constructor.
     * @param Closure $create_servers Creates the authentication servers.
     * @param Request $request Current request.
     */
    public function __construct(
        private readonly Closure $create_servers,
        protected Request $request
    ) {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        if (!$this->isSatispressRequest()) {
            return;
        }

        $this->addFilter('determine_current_user', [$this, 'determineCurrentUser']);
        $this->addFilter('user_has_cap', [$this, 'maybeAllowPublicAccess']);

        // Allow cookie authentication to work for download requests.
        if (str_starts_with($this->request->getPath(), self::ROUTE_PREFIX)) {
            remove_filter('rest_authentication_errors', 'rest_cookie_check_errors', 100);
        }
    }

    /**
     * Authenticate the request with the first server that supports its credentials.
     * @param mixed $user_id Current user ID, or false if unknown.
     * @return mixed
     * @throws LogicException If a registered server doesn't implement the server interface.
     */
    public function determineCurrentUser(mixed $user_id): mixed
    {
        if (!empty($user_id) || !$this->should_attempt) {
            return $user_id;
        }

        $this->should_attempt = false;

        foreach ($this->getServers() as $server) {
            if (!$server instanceof Server) {
                throw new LogicException(sprintf('Authentication servers must implement %s.', Server::class));
            }

            if (!$server->checkScheme($this->request)) {
                continue;
            }

            try {
                return $server->authenticate($this->request);
            } catch (AuthenticationException $exception) {
                $this->auth_status = $exception;
                $this->addFilter('rest_authentication_errors', [$this, 'getAuthenticationErrors']);
            }

            break;
        }

        return $user_id;
    }

    /**
     * Report the authentication error.
     * @param mixed $value Error from another authentication handler, or null if there's none.
     * @return mixed
     * @throws AuthenticationException If this isn't a REST API request.
     */
    public function getAuthenticationErrors(mixed $value): mixed
    {
        if ($value !== null || $this->auth_status === null || is_user_logged_in()) {
            return $value;
        }

        if (!defined('REST_REQUEST') || !REST_REQUEST) {
            throw $this->auth_status;
        }

        return new WP_Error(
            $this->auth_status->getErrorCode(),
            $this->auth_status->getMessage(),
            ['status' => $this->auth_status->getStatusCode()]
        );
    }

    /**
     * Give everyone access to the packages when there are no authentication servers.
     * @param array $allcaps The user's capabilities.
     * @return array
     */
    public function maybeAllowPublicAccess(array $allcaps): array
    {
        if (count($this->getServers()) === 0) {
            $allcaps[Capabilities::DOWNLOAD_PACKAGES] = true;
            $allcaps[Capabilities::VIEW_PACKAGES] = true;
        }

        return $allcaps;
    }

    /**
     * Whether the current request is for one of SatisPress' routes.
     * @return bool
     */
    private function isSatispressRequest(): bool
    {
        return !empty($this->request->get_query_params()[RewriteRules::QUERY_VAR_ROUTE]) ||
            str_starts_with($this->request->getPath(), self::ROUTE_PREFIX);
    }

    /**
     * Get the authentication servers, creating them on first use.
     * @return ServiceLocator
     */
    private function getServers(): ServiceLocator
    {
        return $this->servers ??= ($this->create_servers)();
    }
}
