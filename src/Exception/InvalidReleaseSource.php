<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use LogicException;
use TheFrosty\SatisPress\Release;

/**
 * A release cannot be archived.
 * @package TheFrosty\SatisPress\Exception
 */
final class InvalidReleaseSource extends LogicException implements SatispressException
{
    /**
     * Create an exception for a release that has no source URL and is not installed.
     * @param Release $release Release.
     * @return self
     */
    public static function forRelease(Release $release): self
    {
        return new self("Unable to create release artifact for {$release->getPackage()->getName()}; source could not be determined.");
    }
}
