<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use RuntimeException;

/**
 * A file could not be created or moved.
 * @package TheFrosty\SatisPress\Exception
 */
final class FileOperationFailed extends RuntimeException implements SatispressException
{
    /**
     * Create an exception for an archive that could not be stored.
     * @param string $filename File name.
     * @param string $destination Path in storage.
     * @return self
     */
    public static function unableToMoveReleaseArtifactToStorage(string $filename, string $destination): self
    {
        return new self("Unable to move release artifact {$filename} to storage: {$destination}.");
    }

    /**
     * Create an exception for a file that could not be copied to the temporary directory.
     * @param string $filename File name.
     * @return self
     */
    public static function unableToCopyFile(string $filename): self
    {
        return new self("Unable to copy {$filename}.");
    }

    /**
     * Create an exception for a temporary directory that is not writable.
     * @param string $filename File name.
     * @return self
     */
    public static function unableToCreateTemporaryFile(string $filename): self
    {
        return new self("Unable to create a temporary file for {$filename}.");
    }

    /**
     * Create an exception for a zip file that could not be created.
     * @param string $filename File name.
     * @return self
     */
    public static function unableToCreateZipFile(string $filename): self
    {
        return new self("Unable to create zip file for {$filename}.");
    }
}
