<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Container\ServiceLocator;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Route\Route;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use Throwable;
use WP;
use WP_REST_Server;
use function apply_filters;
use function array_filter;
use function defined;
use function header;
use function headers_sent;
use function is_scalar;
use function is_string;
use function is_wp_error;
use function preg_replace;
use function sprintf;
use function status_header;
use function TheFrosty\WpUtilities\exitOrThrow;
use const WP_DEBUG;

/**
 * Answers requests to SatisPress' routes.
 * @package TheFrosty\SatisPress\Provider
 */
class RequestHandler extends AbstractHookProvider
{
    /**
     * Filters whether unexpected errors are thrown instead of becoming a "500 Internal Server Error" response.
     */
    public const string FILTER_DEBUG_MODE = 'satispress_debug_mode';

    /**
     * RequestHandler constructor.
     * @param Request $request Current request.
     * @param ServiceLocator $controllers Route controllers, keyed by route name.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(
        private readonly Request $request,
        private readonly ServiceLocator $controllers,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('parse_request', [$this, 'dispatch']);
    }

    /**
     * Send the response, if the request is for one of SatisPress' routes.
     * @param WP $wp WordPress environment.
     * @throws Throwable If something unexpected goes wrong in debug mode.
     */
    protected function dispatch(WP $wp): void
    {
        $route = $wp->query_vars[RewriteRules::QUERY_VAR_ROUTE] ?? null;

        if (!is_string($route) || $route === '') {
            return;
        }

        // Both can come from the query string, so they can have any type.
        $params = array_filter((array)($wp->query_vars[RewriteRules::QUERY_VAR_PARAMS] ?? []), is_scalar(...));
        $this->request->set_route($route);
        $this->request->set_url_params($params);

        try {
            $response = $this->checkAuthentication() ?? $this->getRouteController($route)->handle($this->request);
        } catch (HttpException $exception) {
            $this->logger->info($exception->getMessage());
            $response = Response::fromException($exception);
        } catch (Throwable $exception) {
            if ($this->isDebugMode()) {
                throw $exception;
            }

            $this->logger->error('Error handling a request for {route}.', [
                'exception' => $exception,
                'route' => $route,
            ]);
            $response = Response::fromException($exception);
        }

        $this->sendHeaders($response);
        $response->getBody()->emit();
        exitOrThrow();
    }

    /**
     * Get the error response if the request has invalid credentials.
     *
     * This runs the REST API's authentication, so its authentication handlers also work for SatisPress' routes.
     * @return Response|null
     */
    private function checkAuthentication(): ?Response
    {
        $result = new WP_REST_Server()->check_authentication();

        return is_wp_error($result) ? Response::fromRestAuthenticationError($result) : null;
    }

    /**
     * Send the status and headers.
     * @param Response $response Response.
     */
    private function sendHeaders(Response $response): void
    {
        if (headers_sent()) {
            return;
        }

        foreach ($response->getHeaders() as $name => $value) {
            // Line breaks aren't allowed in a header.
            header(sprintf('%s: %s', $name, (string)preg_replace('/\s+/', ' ', $value)));
        }

        status_header($response->getStatus());
    }

    /**
     * Get the controller for a route.
     * @param string $route Route name.
     * @return Route
     * @throws HttpException If the route doesn't exist.
     */
    private function getRouteController(string $route): Route
    {
        return $this->controllers->has($route) ?
            $this->controllers->get($route) : throw HttpException::forUnknownRoute($route);
    }

    /**
     * Whether to throw unexpected errors.
     * @return bool
     */
    private function isDebugMode(): bool
    {
        return (bool)apply_filters(self::FILTER_DEBUG_MODE, defined('WP_DEBUG') && WP_DEBUG);
    }
}
