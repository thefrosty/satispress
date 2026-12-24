<?php
/**
 * HTTP exception.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use Exception;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use Throwable;
use WP_Http as HTTP;
use function get_current_user_id;
use function TheFrosty\WpUtilities\getRequest;

/**
 * HTTP exception class.
 *
 * @since 0.3.0
 */
class HttpException extends Exception implements SatispressException
{
    /**
     * HTTP status code.
     *
     * @var int
     */
    protected int $status_code;

    /**
     * Constructor.
     *
     * @since 0.3.0
     *
     * @param string $message Message.
     * @param int $status_code Optional. HTTP status code. Defaults to 500.
     * @param int $code Exception code.
     * @param Throwable|null $previous Previous exception.
     */
    public function __construct(
        string $message,
        int $status_code = HTTP::INTERNAL_SERVER_ERROR,
        int $code = 0,
        ?Throwable $previous = null
    ) {
        $this->status_code = $status_code;
        $message = $message ?: 'Internal Server Error';

        parent::__construct($message, $code, $previous);
    }

    /**
     * Create an exception for a request to an unknown route.
     *
     * @since 4.0.0
     *
     * @param string $route Route identifier.
     * @param int $code Optional. The Exception code.
     * @param Throwable|null $previous Optional. The previous throwable used for the exception chaining.
     * @return HttpException
     */
    public static function forUnknownRoute(
        string $route,
        int $code = 0,
        ?Throwable $previous = null
    ): self {
        $message = "Route does not exist; Route: {$route}";

        return new static($message, HTTP::NOT_FOUND, $code, $previous);
    }

    /**
     * Create an exception for a forbidden resource request.
     *
     * @since 0.3.0.
     *
     * @param int $code Optional. The Exception code.
     * @param Throwable|null $previous Optional. The previous throwable used for the exception chaining.
     * @return HttpException
     */
    public static function forForbiddenResource(
        int $code = 0,
        ?Throwable $previous = null
    ): self {
        $user_id = get_current_user_id();
        $request_uri = getRequest()->getRequestUri();
        $message = "Forbidden resource requested; User: {$user_id}; URI: {$request_uri}";

        return new static($message, HTTP::FORBIDDEN, $code, $previous);
    }

    /**
     * Create an exception for an unknown package request.
     *
     * @since 0.3.0.
     *
     * @param string $slug Package slug.
     * @param int $code Optional. The Exception code.
     * @param Throwable|null $previous Optional. The previous throwable used for the exception chaining.
     * @return HttpException
     */
    public static function forUnknownPackage(
        string $slug,
        int $code = 0,
        ?Throwable $previous = null
    ): self {
        $message = "Package does not exist; Package: {$slug}";

        return new static($message, HTTP::NOT_FOUND, $code, $previous);
    }

    /**
     * Create an exception for a forbidden package request.
     *
     * @since 0.3.0.
     *
     * @param Package $package Package.
     * @param int $code Optional. The Exception code.
     * @param Throwable|null $previous Optional. The previous throwable used for the exception chaining.
     * @return HttpException
     */
    public static function forForbiddenPackage(
        Package $package,
        int $code = 0,
        ?Throwable $previous = null
    ): self {
        $user_id = get_current_user_id();
        $slug = $package->getSlug();
        $message = "Forbidden package requested; Package: {$slug}; User: {$user_id}";

        return new static($message, HTTP::FORBIDDEN, $code, $previous);
    }

    /**
     * Create an exception for an invalid release request.
     *
     * @since 0.3.0.
     *
     * @param Package $package Package.
     * @param string $version Version.
     * @param int $code Optional. The Exception code.
     * @param Throwable|null $previous Optional. The previous throwable used for the exception chaining.
     * @return HttpException
     */
    public static function forInvalidRelease(
        Package $package,
        string $version,
        int $code = 0,
        ?Throwable $previous = null
    ): self {
        $name = $package->getName();
        $message = "An artifact for {$name} {$version} does not exist.";

        return new static($message, HTTP::NOT_FOUND, $code, $previous);
    }

    /**
     * Create an exception for a missing release request.
     *
     * @since 0.3.0.
     *
     * @param Release $release Release.
     * @param int $code Optional. The Exception code.
     * @param Throwable|null $previous Optional. The previous throwable used for the exception chaining.
     * @return HttpException
     */
    public static function forMissingRelease(
        Release $release,
        int $code = 0,
        ?Throwable $previous = null
    ): self {
        $name = $release->getPackage()->getName();
        $version = $release->getVersion();
        $file = $release->getFile();
        $message = "The artifact for {$name} {$version} is missing at {$file}.";

        return new static($message, HTTP::NOT_FOUND, $code, $previous);
    }

    /**
     * Retrieve the HTTP status code.
     *
     * @since 0.3.0
     *
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->status_code;
    }
}
