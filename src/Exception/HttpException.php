<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use RuntimeException;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use Throwable;
use WP_Http;
use function get_current_user_id;
use function sprintf;
use function TheFrosty\WpUtilities\getRequest;

/**
 * An expected error that becomes an HTTP response.
 *
 * The message is for logs. The response only has a general one, so it doesn't tell clients what exists.
 * @package TheFrosty\SatisPress\Exception
 */
class HttpException extends RuntimeException implements SatispressException
{
    /**
     * HttpException constructor.
     * @param string $message Message for logs.
     * @param int $status_code HTTP status code.
     * @param Throwable|null $previous Optional previous exception.
     */
    public function __construct(
        string $message,
        private readonly int $status_code = WP_Http::INTERNAL_SERVER_ERROR,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, previous: $previous);
    }

    /**
     * Create an exception for a route that doesn't exist.
     * @param string $route Route name.
     * @return self
     */
    public static function forUnknownRoute(string $route): self
    {
        return new self("Route does not exist; Route: {$route}", WP_Http::NOT_FOUND);
    }

    /**
     * Create an exception for a resource the user can't access.
     * @return self
     */
    public static function forForbiddenResource(): self
    {
        return new self(
            sprintf(
                'Forbidden resource requested; User: %d; URI: %s',
                get_current_user_id(),
                getRequest()->getRequestUri()
            ),
            WP_Http::FORBIDDEN
        );
    }

    /**
     * Create an exception for a package that doesn't exist, or that the user can't view.
     * @param string $slug Package slug or name.
     * @return self
     */
    public static function forUnknownPackage(string $slug): self
    {
        return new self("Package does not exist; Package: {$slug}", WP_Http::NOT_FOUND);
    }

    /**
     * Create an exception for a package the user can't download.
     * @param Package $package Package.
     * @return self
     */
    public static function forForbiddenPackage(Package $package): self
    {
        return new self(
            sprintf(
                'Forbidden package requested; Package: %s; User: %d',
                $package->getSlug(),
                get_current_user_id()
            ),
            WP_Http::FORBIDDEN
        );
    }

    /**
     * Create an exception for a version the package doesn't have.
     * @param Package $package Package.
     * @param string $version Version.
     * @param Throwable|null $previous Optional previous exception.
     * @return self
     */
    public static function forInvalidRelease(Package $package, string $version, ?Throwable $previous = null): self
    {
        return new self(
            "An artifact for {$package->getName()} {$version} does not exist.",
            WP_Http::NOT_FOUND,
            $previous
        );
    }

    /**
     * Create an exception for a release that can't be archived.
     * @param Release $release Release.
     * @param Throwable|null $previous Optional previous exception.
     * @return self
     */
    public static function forMissingRelease(Release $release, ?Throwable $previous = null): self
    {
        return new self(
            sprintf(
                'The artifact for %s %s is missing at %s.',
                $release->getPackage()->getName(),
                $release->getVersion(),
                $release->getFile()
            ),
            WP_Http::NOT_FOUND,
            $previous
        );
    }

    /**
     * Get the HTTP status code.
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->status_code;
    }
}
