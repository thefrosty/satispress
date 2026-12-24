<?php
/**
 * SatisPress request handler.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Cedaro\WP\Plugin\AbstractHookProvider;
use Psr\Container\ContainerInterface;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Route\Route;
use Throwable;
use WP;
use WP_REST_Server;
use function add_action;
use function apply_filters;
use function defined;
use function header;
use function headers_sent;
use function is_wp_error;
use function preg_replace;
use function sprintf;
use function status_header;
use const WP_DEBUG;

/**
 * Request handler class.
 *
 * @since 0.3.0
 */
class RequestHandler extends AbstractHookProvider
{
    /**
     * Route controllers.
     *
     * @var ContainerInterface
     */
    protected ContainerInterface $controllers;

    /**
     * Server request.
     *
     * @var Request
     */
    protected Request $request;

    /**
     * Constructor.
     *
     * @since 0.3.0
     *
     * @param Request $request Request instance.
     * @param ContainerInterface $controllers Route controllers.
     */
    public function __construct(Request $request, ContainerInterface $controllers)
    {
        $this->request = $request;
        $this->controllers = $controllers;
    }

    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function register_hooks(): void
    {
        add_action('parse_request', [$this, 'dispatch']);
    }

    /**
     * Dispatch the request to an endpoint.
     *
     * @since 0.3.0
     *
     * @param WP $wp Main WP instance.
     * @throws Throwable If an exception is caught and debug mode is enabled.
     */
    public function dispatch(WP $wp): void
    {
        if (empty($wp->query_vars['satispress_route'])) {
            return;
        }

        $route = $wp->query_vars['satispress_route'];
        $this->request->set_route($route);

        if (!empty($wp->query_vars['satispress_params'])) {
            $this->request->set_url_params($wp->query_vars['satispress_params']);
        }

        try {
            $response = $this->checkAuthentication();

            if ($response === null) {
                $controller = $this->getRouteController($route);
                $response = $controller->handle($this->request);
            }
        } catch (Throwable $e) {
            if ($this->shouldRethrow($e)) {
                throw $e;
            }

            $response = Response::fromException($e);
        }

        $this->sendHeaders($response->getHeaders());
        status_header($response->getStatus());
        $response->getBody()->emit();
        exit;
    }

    /**
     * Check authentication.
     *
     * Calls the WP_REST_Server authentication method to leverage authentication
     * handlers built for the REST API.
     *
     * @since 0.3.0
     *
     * @see WP_REST_Server::check_authentication()
     *
     * @return Response|null
     */
    protected function checkAuthentication(): ?Response
    {
        $server = new WP_REST_Server();
        $result = $server->check_authentication();

        if (!is_wp_error($result)) {
            return null;
        }

        return Response::fromRestAuthenticationError($result);
    }

    /**
     * Send an HTTP header.
     *
     * @since 0.3.0
     *
     * @see WP_REST_Server::sendHeader()
     *
     * @param string $name Header name.
     * @param string|bool $value Header value.
     */
    protected function sendHeader(string $name, $value): void
    {
        /*
         * Sanitize as per RFC2616 (Section 4.2):
         *
         * Any LWS that occurs between field-content MAY be replaced with a
         * single SP before interpreting the field value or forwarding the
         * message downstream.
         */
        $value = preg_replace('/\s+/', ' ', $value);
        header(sprintf('%s: %s', $name, $value));
    }

    /**
     * Send HTTP headers.
     *
     * @since 0.3.0
     *
     * @param array $headers HTTP headers.
     */
    protected function sendHeaders(array $headers): void
    {
        if (headers_sent()) {
            return;
        }

        foreach ($headers as $name => $value) {
            $this->sendHeader($name, $value);
        }
    }

    /**
     * Retrieve the controller for a route.
     *
     * @since 0.3.0
     *
     * @param string $route Route identifier.
     * @throws HttpException If the route doesn't exist.
     * @return Route
     */
    protected function getRouteController(string $route): Route
    {
        if (!$this->controllers->has($route)) {
            throw HttpException::forUnknownRoute($route);
        }

        return $this->controllers->get($route);
    }

    /**
     * Whether to rethrow an exception instead of sending an error response.
     *
     * In debug mode, unexpected exceptions are rethrown to surface the error.
     * HTTP exceptions (unknown routes, missing packages, forbidden or
     * unauthenticated requests) are expected and become error responses, so
     * a bad URL returns a 404 and authentication challenges still send their
     * headers to prompt for credentials.
     *
     * @since 4.0.0
     *
     * @param Throwable $e Exception.
     * @return bool
     */
    protected function shouldRethrow(Throwable $e): bool
    {
        return !$e instanceof HttpException && $this->isDebugMode();
    }

    /**
     * Whether debug mode is enabled.
     *
     * @since 0.3.0
     *
     * @return bool
     */
    protected function isDebugMode(): bool
    {
        $is_debug_mode = defined('WP_DEBUG') && WP_DEBUG === true;
        return apply_filters('satispress_debug_mode', $is_debug_mode);
    }
}
