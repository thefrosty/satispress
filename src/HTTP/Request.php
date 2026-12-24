<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\HTTP;

use Symfony\Component\HttpFoundation\Request as HttpFoundationRequest;
use WP_REST_Request;
use function array_change_key_case;
use function function_exists;
use function get_home_url;
use function getallheaders;
use function ltrim;
use function str_starts_with;
use function strlen;
use function substr;
use function wp_parse_url;
use const CASE_LOWER;
use const PHP_URL_PATH;

/**
 * An HTTP request, with the parameter and header access of a REST API request.
 * @package TheFrosty\SatisPress\HTTP
 */
class Request extends WP_REST_Request
{
    private const string HEADER_AUTHORIZATION = 'authorization';

    /**
     * Path of the request's URL.
     * @var string
     */
    private string $path = '';

    /**
     * Create the request from the one WordPress is handling.
     *
     * Create it before WordPress adds slashes to the superglobals, which it does after `plugins_loaded`.
     * @param HttpFoundationRequest $http_request Current request.
     * @return self
     */
    public static function fromHttpFoundation(HttpFoundationRequest $http_request): self
    {
        $request = new self($http_request->getMethod());
        $request->path = (string)wp_parse_url($http_request->getRequestUri(), PHP_URL_PATH);
        $request->set_query_params($http_request->query->all());
        $request->set_headers($http_request->headers->all());

        // Apache's PHP module doesn't pass schemes other than Basic and Digest in the server variables.
        if (!$http_request->headers->has(self::HEADER_AUTHORIZATION) && function_exists('getallheaders')) {
            $authorization = array_change_key_case(getallheaders(), CASE_LOWER)[self::HEADER_AUTHORIZATION] ?? null;

            if ($authorization !== null) {
                $request->set_header(self::HEADER_AUTHORIZATION, $authorization);
            }
        }

        return $request;
    }

    /**
     * Get the request's path, relative to the site's home URL.
     * @return string Path with a leading slash, or an empty string if the request has none.
     */
    public function getPath(): string
    {
        if ($this->path === '') {
            return '';
        }

        $home = (string)get_home_url(null, '/', 'relative');
        $path = str_starts_with($this->path, $home) ? substr($this->path, strlen($home)) : $this->path;

        return '/' . ltrim($path, '/');
    }
}
