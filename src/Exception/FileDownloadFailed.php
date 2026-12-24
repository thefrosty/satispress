<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use RuntimeException;

/**
 * A release could not be downloaded.
 * @package TheFrosty\SatisPress\Exception
 */
final class FileDownloadFailed extends RuntimeException implements SatispressException
{
    /**
     * Create an exception for an archive that could not be downloaded.
     * @param string $filename File name.
     * @return self
     */
    public static function forFileName(string $filename): self
    {
        return new self("Artifact download failed for file {$filename}.");
    }
}
