<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use RuntimeException;

/**
 * A file does not exist.
 * @package TheFrosty\SatisPress\Exception
 */
final class FileNotFound extends RuntimeException implements SatispressException
{
    /**
     * Create an exception for a missing file that needs a checksum.
     * @param string $filename File name.
     * @return self
     */
    public static function forInvalidChecksum(string $filename): self
    {
        return new self("Cannot compute a checksum for an unknown file at {$filename}.");
    }

    /**
     * Create an exception for a missing file whose modified time is needed.
     * @param string $filename File name.
     * @return self
     */
    public static function forInvalidModifiedTime(string $filename): self
    {
        return new self("Cannot retrieve the modified time for an unknown file at {$filename}.");
    }

    /**
     * Create an exception for a missing file that has to be archived.
     * @param string $filename File name.
     * @return self
     */
    public static function forInvalidSource(string $filename): self
    {
        return new self("Cannot archive an unknown file at {$filename}.");
    }
}
