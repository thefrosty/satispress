<?php
/**
 * Local storage adapter.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Storage;

use DirectoryIterator;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\HTTP\Response;
use function dirname;
use function file_exists;
use function filemtime;
use function hash_file;
use function iterator_count;
use function ltrim;
use function rename;
use function rtrim;
use function touch;
use function unlink;
use function wp_mkdir_p;

/**
 * Local storage adapter class.
 *
 * @since 0.3.0
 */
class Local implements Storage
{
    /**
     * Base directory.
     *
     * @var string
     */
    protected string $base_directory = '';

    /**
     * Constructor.
     *
     * @since 0.3.0
     *
     * @param string $base_directory Base storage directory.
     */
    public function __construct(string $base_directory)
    {
        $this->setBaseDirectory($base_directory);
    }

    /**
     * Retrieve the hash value of the contents of a file.
     *
     * @since 0.3.0
     *
     * @param string $algorithm Algorithm.
     * @param string $file Relative file path.
     * @throws FileNotFound If the file doesn't exist.
     * @return string
     */
    public function checksum(string $algorithm, string $file): string
    {
        $filename = $this->getAbsolutePath($file);

        if (!file_exists($filename)) {
            throw FileNotFound::forInvalidChecksum($filename);
        }

        return hash_file($algorithm, $filename);
    }

    /**
     * Delete a file.
     *
     * @since 0.3.0
     *
     * @param string $file Relative file path.
     * @return bool
     */
    public function delete(string $file): bool
    {
        return unlink($this->getAbsolutePath($file));
    }

    /**
     * Whether a file exists.
     *
     * @since 0.3.0
     *
     * @param string $file Relative file path.
     * @return bool
     */
    public function exists(string $file): bool
    {
        $filename = $this->getAbsolutePath($file);
        return file_exists($filename);
    }

    /**
     * List files.
     *
     * @since 0.3.0
     *
     * @param string $path Relative path.
     * @return array Array of relative file paths.
     */
    public function listFiles(string $path): array
    {
        $directory = $this->getAbsolutePath($path);
        if (!file_exists($directory)) {
            return [];
        }

        $iterator = new DirectoryIterator($directory);
        if (iterator_count($iterator) < 1) {
            return [];
        }

        $files = [];
        foreach ($iterator as $fileinfo) {
            if (!$fileinfo->isFile() || $fileinfo->getExtension() !== 'zip') {
                continue;
            }

            $files[] = $fileinfo->getFilename();
        }

        return $files;
    }

    /**
     * Retrieve the time a file or directory was last modified.
     *
     * Release artifacts are written once when they're archived, so this is
     * effectively the time SatisPress first stored the release.
     *
     * @since 4.0.0
     *
     * @param string $file Relative file or directory path.
     * @throws FileNotFound If the file doesn't exist.
     * @return int Unix timestamp.
     */
    public function modifiedTime(string $file): int
    {
        $filename = $this->getAbsolutePath($file);
        $time = file_exists($filename) ? filemtime($filename) : false;

        if ($time === false) {
            throw FileNotFound::forInvalidModifiedTime($filename);
        }

        return $time;
    }

    /**
     * Move a file.
     *
     * @since 0.3.0
     *
     * @param string $source Absolute path to a file on the local file system.
     * @param string $destination Relative destination path; includes the file name.
     * @return bool
     */
    public function move(string $source, string $destination): bool
    {
        $filename = $this->getAbsolutePath($destination);

        if (!wp_mkdir_p(dirname($filename))) {
            return false;
        }

        if (!rename($source, $filename)) {
            return false;
        }

        // Stamp the artifact with the time it was stored, since rename()
        // keeps the source file's modified time.
        touch($filename);

        return true;
    }

    /**
     * Send a file for client download.
     *
     * @since 0.3.0
     *
     * @param string $file Relative file path.
     * @return Response
     */
    public function send(string $file): Response
    {
        $filename = $this->getAbsolutePath($file);
        return Response::forFile($filename);
    }

    /**
     * Retrieve the base storage directory.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getBaseDirectory(): string
    {
        return $this->base_directory;
    }

    /**
     * Set the base storage directory.
     *
     * @since 0.3.0
     *
     * @param string $directory Absolute path.
     * @return $this
     */
    public function setBaseDirectory(string $directory): Storage
    {
        $this->base_directory = rtrim($directory, '/') . '/';
        return $this;
    }

    /**
     * Join a relative path with the base storage directory.
     *
     * @since 0.3.0
     *
     * @param string $path Relative path.
     * @return string
     */
    public function getAbsolutePath(string $path = ''): string
    {
        return $this->getBaseDirectory() . ltrim($path, '/');
    }
}
