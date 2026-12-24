<?php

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
use WP_Http;
use function array_merge;
use function basename;
use function filesize;
use function get_option;
use function rest_convert_error_to_response;
use function sprintf;
use function wp_get_nocache_headers;

/**
 * An HTTP response.
 * @package TheFrosty\SatisPress\HTTP
 */
final readonly class Response
{
    /**
     * Response constructor.
     * @param ResponseBody $body Body.
     * @param int $status HTTP status code.
     * @param array<string, string> $headers Headers.
     * @throws InvalidArgumentException If the status code isn't valid.
     */
    public function __construct(
        private ResponseBody $body,
        private int $status = WP_Http::OK,
        private array $headers = []
    ) {
        if ($status < 100 || $status > 599) {
            throw new InvalidArgumentException("Invalid status code '{$status}'.");
        }
    }

    /**
     * Create a JSON response.
     * @param mixed $data Data to encode.
     * @param array<string, string> $headers Optional headers.
     * @return self
     */
    public static function forJson(mixed $data, array $headers = []): self
    {
        return new self(
            new JsonBody($data),
            WP_Http::OK,
            ['Content-Type' => 'application/json; charset=' . get_option('blog_charset')] + $headers
        );
    }

    /**
     * Create a response that downloads a zip file.
     * @param string $filename Absolute path.
     * @return self
     */
    public static function forFile(string $filename): self
    {
        $headers = array_merge(wp_get_nocache_headers(), [
            'Robots' => 'none',
            'Content-Type' => 'application/zip',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Description' => 'File Transfer',
            'Content-Disposition' => sprintf('attachment; filename="%s"', basename($filename)),
            'Content-Length' => (string)filesize($filename),
            'Content-Transfer-Encoding' => 'binary',
        ]);

        // WordPress sets this to false, and removes it where it sends these headers itself.
        unset($headers['Last-Modified']);

        return new self(new FileBody($filename), WP_Http::OK, $headers);
    }

    /**
     * Create an error response from an exception.
     *
     * Only authentication errors have the exception's message. The others can have details clients shouldn't see.
     * @param Throwable $exception Exception.
     * @return self
     */
    public static function fromException(Throwable $exception): self
    {
        $status = $exception instanceof HttpException ?
            $exception->getStatusCode() : WP_Http::INTERNAL_SERVER_ERROR;

        $message = match (true) {
            $exception instanceof AuthenticationException => $exception->getMessage(),
            $status === WP_Http::NOT_FOUND => 'Resource not found.',
            $status === WP_Http::FORBIDDEN => 'Sorry, you cannot view this resource.',
            default => 'Internal Server Error',
        };

        return new self(
            new ErrorBody($message, $status),
            $status,
            $exception instanceof AuthenticationException ? $exception->getHeaders() : []
        );
    }

    /**
     * Create an error response from a REST API authentication error.
     * @param WP_Error $error Error.
     * @return self
     */
    public static function fromRestAuthenticationError(WP_Error $error): self
    {
        $response = rest_convert_error_to_response($error);

        return new self(new JsonBody($response->get_data()), $response->get_status(), $response->get_headers());
    }

    /**
     * Get the body.
     * @return ResponseBody
     */
    public function getBody(): ResponseBody
    {
        return $this->body;
    }

    /**
     * Get the headers.
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Get the HTTP status code.
     * @return int
     */
    public function getStatus(): int
    {
        return $this->status;
    }
}
