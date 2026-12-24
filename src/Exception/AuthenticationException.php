<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use WP_Http;

/**
 * A request without valid credentials. The response has the message and headers.
 * @package TheFrosty\SatisPress\Exception
 */
final class AuthenticationException extends HttpException
{
    /**
     * Headers that make a client ask for a username and password.
     */
    public const array CHALLENGE_HEADERS = ['WWW-Authenticate' => 'Basic realm="SatisPress"'];

    /**
     * AuthenticationException constructor.
     * @param string $error_code Error code for REST API responses.
     * @param string $message Message for the client.
     * @param int $status_code HTTP status code.
     * @param array<string, string> $headers Response headers.
     */
    public function __construct(
        private readonly string $error_code,
        string $message,
        int $status_code = WP_Http::UNAUTHORIZED,
        private readonly array $headers = self::CHALLENGE_HEADERS
    ) {
        parent::__construct($message, $status_code);
    }

    /**
     * Create an exception for a request without credentials.
     * @return self
     */
    public static function forAuthenticationRequired(): self
    {
        return new self('invalid_request', 'Authentication is required for this resource.');
    }

    /**
     * Create an exception for credentials that aren't valid.
     * @return self
     */
    public static function forInvalidCredentials(): self
    {
        return new self('invalid_credentials', 'Invalid credentials.');
    }

    /**
     * Create an exception for a request whose credentials didn't reach PHP.
     * @return self
     */
    public static function forMissingAuthorizationHeader(): self
    {
        return new self('invalid_credentials', 'Missing authorization header.');
    }

    /**
     * Get the error code.
     * @return string
     */
    public function getErrorCode(): string
    {
        return $this->error_code;
    }

    /**
     * Get the response headers.
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }
}
