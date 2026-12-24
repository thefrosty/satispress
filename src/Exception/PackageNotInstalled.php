<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use RuntimeException;
use TheFrosty\SatisPress\Package;

/**
 * A package has to be installed.
 * @package TheFrosty\SatisPress\Exception
 */
final class PackageNotInstalled extends RuntimeException implements SatispressException
{
    /**
     * Create an exception for a method that needs an installed package.
     * @param string $method Method name.
     * @param Package $package Package.
     * @return self
     */
    public static function forInvalidMethodCall(string $method, Package $package): self
    {
        return new self("Cannot call method {$method} for a package that is not installed; Package: {$package->getName()}.");
    }

    /**
     * Create an exception for a package that cannot be archived because it is not installed.
     * @param Package $package Package.
     * @return self
     */
    public static function unableToArchiveFromSource(Package $package): self
    {
        return new self("Unable to archive {$package->getName()}; source does not exist.");
    }
}
