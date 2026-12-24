<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use LogicException;

/**
 * A package does not have a release.
 * @package TheFrosty\SatisPress\Exception
 */
final class InvalidReleaseVersion extends LogicException implements SatispressException
{
    /**
     * Create an exception for a version the package does not have.
     * @param string $version Version.
     * @param string $package_name Package name.
     * @return self
     */
    public static function fromVersion(string $version, string $package_name): self
    {
        return new self("Invalid release version for {$package_name}: {$version}");
    }

    /**
     * Create an exception for a package without releases.
     * @param string $package_name Package name.
     * @return self
     */
    public static function hasNoReleases(string $package_name): self
    {
        return new self("Package {$package_name} has no releases.");
    }
}
