<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Storage;

use TheFrosty\SatisPress\HTTP\Response;

/**
 * Where release archives are stored.
 *
 * Paths are relative to the storage's root, such as `basic/basic-1.0.0.zip`. SatisPress calls `exists()` and
 * `modifiedTime()` for every release of a package that's requested, so they have to be fast.
 * @package TheFrosty\SatisPress\Storage
 */
interface Storage
{
    /**
     * Get the hash of a file's contents.
     * @param string $algorithm Hash algorithm, such as `sha1`.
     * @param string $file File path.
     * @return string
     * @throws \TheFrosty\SatisPress\Exception\FileNotFound If the file doesn't exist.
     */
    public function checksum(string $algorithm, string $file): string;

    /**
     * Delete a file, and its directory if that's empty then.
     * @param string $file File path.
     * @return bool Whether the file was deleted.
     */
    public function delete(string $file): bool;

    /**
     * Whether a file exists.
     * @param string $file File path.
     * @return bool
     */
    public function exists(string $file): bool;

    /**
     * Get the names of the directories in the storage's root. There's one for each package, with its slug as the name.
     * @return string[]
     */
    public function listDirectories(): array;

    /**
     * Get the names of the zip files in a directory.
     * @param string $path Directory path.
     * @return string[] File names without the directory, or an empty array if the directory doesn't exist.
     */
    public function listFiles(string $path): array;

    /**
     * Get the time a file last changed. For a directory, that's when a file was last added to it or removed from it.
     * @param string $file File or directory path.
     * @return int Unix timestamp.
     * @throws \TheFrosty\SatisPress\Exception\FileNotFound If the file doesn't exist.
     */
    public function modifiedTime(string $file): int;

    /**
     * Move a local file into storage, replacing the file that's there.
     * @param string $source Absolute path of the local file.
     * @param string $destination File path in storage.
     * @return bool Whether the file was moved.
     */
    public function move(string $source, string $destination): bool;

    /**
     * Create a response that downloads a file.
     * @param string $file File path.
     * @return Response
     */
    public function send(string $file): Response;
}
