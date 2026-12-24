<?php
/**
 * Failed file download exception.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use RuntimeException;
use Throwable;

/**
 * Failed file download exception class.
 *
 * @since 0.3.0
 */
class FileDownloadFailed extends RuntimeException implements SatispressException
{
    /**
     * Create an exception for artifact download failure.
     *
     * @since 0.3.0.
     *
     * @param string $filename File name.
     * @param int $code Optional. The Exception code.
     * @param Throwable|null $previous Optional. The previous throwable used for the exception chaining.
     * @return FileDownloadFailed
     */
    public static function forFileName(
        string $filename,
        int $code = 0,
        ?Throwable $previous = null
    ): self {
        $message = "Artifact download failed for file {$filename}.";

        return new static($message, $code, $previous);
    }
}
