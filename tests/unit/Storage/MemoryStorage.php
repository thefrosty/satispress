<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Storage;

use Override;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\HTTP\ResponseBody\NullBody;
use TheFrosty\SatisPress\Storage\Storage;
use WP_Http;
use function array_filter;
use function array_keys;
use function array_map;
use function array_unique;
use function array_values;
use function basename;
use function dirname;
use function file_get_contents;
use function hash;
use function str_starts_with;
use function unlink;

/**
 * Storage that keeps files in memory, and counts how often it had to hash one.
 * @package TheFrosty\Tests\SatisPress\Storage
 */
final class MemoryStorage implements Storage
{
    public const string URL = 'https://storage.example.com/';

    public int $checksums = 0;

    /**
     * MemoryStorage constructor.
     * @param array<string, string> $files Contents of the files, by path.
     * @param int $modified_time Time all files last changed.
     */
    public function __construct(public array $files = [], public int $modified_time = 1735689600)
    {
    }

    #[Override]
    public function checksum(string $algorithm, string $file): string
    {
        ++$this->checksums;

        return hash($algorithm, $this->files[$file] ?? throw FileNotFound::forInvalidChecksum($file));
    }

    #[Override]
    public function delete(string $file): bool
    {
        $exists = $this->exists($file);
        unset($this->files[$file]);

        return $exists;
    }

    #[Override]
    public function exists(string $file): bool
    {
        return isset($this->files[$file]);
    }

    #[Override]
    public function listDirectories(): array
    {
        return array_values(array_unique(array_map(dirname(...), array_keys($this->files))));
    }

    #[Override]
    public function listFiles(string $path): array
    {
        return array_values(
            array_map(
                basename(...),
                array_filter(array_keys($this->files), static fn(string $file): bool => dirname($file) === $path)
            )
        );
    }

    #[Override]
    public function modifiedTime(string $file): int
    {
        foreach (array_keys($this->files) as $path) {
            if ($path === $file || str_starts_with($path, "{$file}/")) {
                return $this->modified_time;
            }
        }

        throw FileNotFound::forInvalidModifiedTime($file);
    }

    #[Override]
    public function move(string $source, string $destination): bool
    {
        $this->files[$destination] = (string)file_get_contents($source);

        return unlink($source);
    }

    #[Override]
    public function send(string $file): Response
    {
        return new Response(new NullBody(), WP_Http::FOUND, ['Location' => self::URL . $file]);
    }
}
