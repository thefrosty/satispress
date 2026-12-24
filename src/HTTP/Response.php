<?php
/**
 * HTTP response.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\HTTP;

use InvalidArgumentException;
use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\ResponseBody\ErrorBody;
use TheFrosty\SatisPress\HTTP\ResponseBody\FileBody;
use TheFrosty\SatisPress\HTTP\ResponseBody\JsonBody;
use TheFrosty\SatisPress\HTTP\ResponseBody\ResponseBody;
use Throwable;
use WP_Error;
use WP_Http as HTTP;
use WP_REST_Response;
use function array_merge;
use function array_shift;
use function basename;
use function count;
use function filesize;
use function is_array;
use function is_wp_error;
use function rest_ensure_response;
use function wp_get_nocache_headers;

/**
 * HTTP response class.
 *
 * @since 0.3.0
 */
class Response
{
    /**
     * Message body.
     *
     * @var ResponseBody
     */
    protected ResponseBody $body;

    /**
     * Response headers.
     *
     * @var array
     */
    protected array $headers;

    /**
     * Response status code.
     *
     * @var int
     */
    protected int $status_code;

    /**
     * Create an HTTP response.
     *
     * @since 0.3.0
     *
     * @param ResponseBody $body Message body.
     * @param int $status_code HTTP status code.
     * @param array $headers HTTP headers.
     */
    public function __construct(ResponseBody $body, int $status_code = HTTP::OK, array $headers = [])
    {
        $this->body = $body;
        $this->set_headers($headers);
        $this->set_status($status_code);
    }

    /**
     * Create a response to stream a file.
     *
     * @since 0.3.0
     *
     * @param string $filename Absolute path to the file to stream.
     * @return Response
     */
    public static function for_file(string $filename): self
    {
        $headers = [
            'Robots' => 'none',
            'Content-Type' => 'application/zip',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Description' => 'File Transfer',
            'Content-Disposition' => 'attachment; filename="' . basename($filename) . '";',
            'Content-Length' => (string)filesize($filename),
            'Content-Transfer-Encoding' => 'binary',
        ];

        $headers = array_merge(wp_get_nocache_headers(), $headers);

        // WordPress sets this to false in wp_get_nocache_headers() and either
        // overrides the 'Last-Modified' value or removes it anywhere it's called.
        unset($headers['Last-Modified']);

        return new static(
            new FileBody($filename),
            HTTP::OK,
            $headers
        );
    }

    /**
     * Create a response from an exception.
     *
     * @since 0.3.0
     *
     * @param Throwable $e Exception.
     * @return Response
     */
    public static function from_exception(Throwable $e): self
    {
        $status_code = 500;
        $headers = [];

        if ($e instanceof HttpException) {
            $status_code = $e->getStatusCode();
        }

        $message = 'Internal Server Error';
        if ($status_code === HTTP::NOT_FOUND) {
            $message = 'Resource not found.';
        } elseif ($status_code === HTTP::FORBIDDEN) {
            $message = 'Sorry, you cannot view this resource.';
        }

        if ($e instanceof AuthenticationException) {
            $headers = $e->getHeaders();
            $message = $e->getMessage();
        }

        return new static(
            new ErrorBody($message, $status_code),
            $status_code,
            $headers
        );
    }

    /**
     * Create a response from a REST authentication error.
     *
     * @since 0.3.0
     *
     * @param WP_Error|WP_REST_Response $response WP REST response.
     * @return Response
     */
    public static function from_rest_authentication_error($response): self
    {
        $response = rest_ensure_response($response);

        if (is_wp_error($response)) {
            $response = self::error_to_response($response);
        } elseif ($response->is_error()) {
            $response = self::error_to_response($response->as_error());
        }

        return new static(
            new JsonBody($response->get_data()),
            $response->get_status(),
            $response->get_headers()
        );
    }

    /**
     * Retrieve response body.
     *
     * @since 0.3.0
     *
     * @return ResponseBody
     */
    public function get_body(): ResponseBody
    {
        return $this->body;
    }

    /**
     * Retrieve headers.
     *
     * @since 0.3.0
     *
     * @return array Map of header name to header value.
     */
    public function get_headers(): array
    {
        return $this->headers;
    }

    /**
     * Set response headers.
     *
     * @since 0.3.0
     *
     * @param array $headers Map of header name to header value.
     */
    public function set_headers(array $headers): void
    {
        $this->headers = $headers;
    }

    /**
     * Retrieve the HTTP status code.
     *
     * @since 0.3.0
     *
     * @return int The 3-digit HTTP status code.
     */
    public function get_status(): int
    {
        return $this->status_code;
    }

    /**
     * Set the HTTP status code.
     *
     * @since 0.3.0
     *
     * @param int $status_code HTTP status.
     * @throws \InvalidArgumentException If the status code is not between 100 and 599.
     */
    public function set_status(int $status_code): void
    {
        if ($status_code < 100 || $status_code > 599) {
            throw new InvalidArgumentException("Invalid status code '$status_code'.");
        }

        $this->status_code = $status_code;
    }

    /**
     * Convert an error to a response object.
     *
     * @see WP_REST_Server::error_to_response()
     *
     * @since 0.3.0
     *
     * @param WP_Error $error Error object.
     * @return WP_REST_Response
     */
    protected static function error_to_response(WP_Error $error): WP_REST_Response
    {
        $error_data = $error->get_error_data();

        $status = 500;
        if (is_array($error_data) && !empty($error_data['status'])) {
            $status = $error_data['status'];
        }

        $errors = [];

        foreach ((array)$error->errors as $code => $messages) {
            foreach ((array)$messages as $message) {
                $errors[] = [
                    'code' => $code,
                    'message' => $message,
                    'data' => $error->get_error_data($code),
                ];
            }
        }

        $data = $errors[0];
        if (count($errors) > 1) {
            // Remove the primary error.
            array_shift($errors);
            $data['additional_errors'] = $errors;
        }

        return new WP_REST_Response($data, $status);
    }
}
