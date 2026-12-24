<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Storage;

use FilesystemIterator;
use Override;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Exception\InvalidFileName;
use TheFrosty\SatisPress\HTTP\Response;
use function dirname;
use function file_exists;
use function filemtime;
use function hash_file;
use function is_dir;
use function is_file;
use function ltrim;
use function rename;
use function rmdir;
use function rtrim;
use function touch;
use function uniqid;
use function unlink;
use function validate_file;
use function wp_mkdir_p;

/**
 * Stores archives in a directory on the server.
 * @package TheFrosty\SatisPress\Storage
 */
class Local implements Storage
{
    private const string ARCHIVE_EXTENSION = 'zip';

    /**
     * Absolute path of the directory, with a trailing slash.
     * @var string
     */
    private readonly string $base_directory;

    /**
     * Local constructor.
     * @param string $base_directory Absolute path of the directory.
     */
    public function __construct(string $base_directory)
    {
        $this->base_directory = rtrim($base_directory, '/') . '/';
    }

    #[Override]
    public function checksum(string $algorithm, string $file): string
    {
        $filename = $this->getAbsolutePath($file);

        if (!is_file($filename)) {
            throw FileNotFound::forInvalidChecksum($filename);
        }

        return (string)hash_file($algorithm, $filename);
    }

    #[Override]
    public function delete(string $file): bool
    {
        $filename = $this->getAbsolutePath($file);

        if (!is_file($filename) || !unlink($filename)) {
            return false;
        }

        $directory = dirname($filename);

        if ($directory . '/' !== $this->base_directory && !new FilesystemIterator($directory)->valid()) {
            rmdir($directory);
        }

        return true;
    }

    #[Override]
    public function exists(string $file): bool
    {
        return file_exists($this->getAbsolutePath($file));
    }

    #[Override]
    public function listDirectories(): array
    {
        $directories = [];

        if (!is_dir($this->base_directory)) {
            return $directories;
        }

        foreach (new FilesystemIterator($this->base_directory) as $file) {
            if ($file->isDir()) {
                $directories[] = $file->getFilename();
            }
        }

        return $directories;
    }

    #[Override]
    public function listFiles(string $path): array
    {
        $directory = $this->getAbsolutePath($path);

        if (!is_dir($directory)) {
            return [];
        }

        $files = [];

        foreach (new FilesystemIterator($directory) as $file) {
            if ($file->isFile() && $file->getExtension() === self::ARCHIVE_EXTENSION) {
                $files[] = $file->getFilename();
            }
        }

        return $files;
    }

    #[Override]
    public function modifiedTime(string $file): int
    {
        $filename = $this->getAbsolutePath($file);
        $time = file_exists($filename) ? filemtime($filename) : false;

        return $time === false ? throw FileNotFound::forInvalidModifiedTime($filename) : $time;
    }

    #[Override]
    public function move(string $source, string $destination): bool
    {
        $filename = $this->getAbsolutePath($destination);

        if (!wp_mkdir_p(dirname($filename))) {
            return false;
        }

        // The source can be on another disk, where moving it means copying it. Give it its final name once it's
        // complete, so a download at the same time never gets part of a file.
        $temporary = $filename . '.' . uniqid();

        if (!rename($source, $temporary)) {
            return false;
        }

        // Moving a file keeps its modified time, but this has to be the time it was stored.
        touch($temporary);

        return rename($temporary, $filename);
    }

    #[Override]
    public function send(string $file): Response
    {
        return Response::forFile($this->getAbsolutePath($file));
    }

    /**
     * Get the absolute path of the directory.
     * @return string Path with a trailing slash.
     */
    public function getBaseDirectory(): string
    {
        return $this->base_directory;
    }

    /**
     * Get the absolute path of a file.
     * @param string $path Optional path in storage.
     * @return string
     * @throws InvalidFileName If the path leaves the directory.
     */
    public function getAbsolutePath(string $path = ''): string
    {
        $path = ltrim($path, '/');
        $result = validate_file($path);

        if ($result !== 0) {
            throw InvalidFileName::withValidationCode($path, $result);
        }

        return $this->base_directory . $path;
    }
}
