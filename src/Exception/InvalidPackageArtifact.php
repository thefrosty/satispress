<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use RuntimeException;

/**
 * A downloaded archive is not a valid package.
 * @package TheFrosty\SatisPress\Exception
 */
final class InvalidPackageArtifact extends RuntimeException implements SatispressException
{
    /**
     * Create an exception for an archive with a `__MACOSX` directory, which WordPress would install.
     * @param string $filename File name.
     * @return self
     */
    public static function containsMacOsxDirectory(string $filename): self
    {
        return new self("Package artifact {$filename} has a top level __MACOSX directory.");
    }

    /**
     * Create an exception for an archive that a validator did not accept.
     * @param string $filename File name.
     * @return self
     */
    public static function rejected(string $filename): self
    {
        return new self("Package artifact {$filename} is not valid.");
    }

    /**
     * Create an exception for an archive that is not a zip file.
     * @param string $filename File name.
     * @return self
     */
    public static function unreadableZip(string $filename): self
    {
        return new self("Unable to parse {$filename} as a valid zip archive.");
    }
}
