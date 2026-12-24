<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Storage;

use Override;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\WpUtilities\Api\TransientsTrait;
use function basename;
use function delete_transient;
use function dirname;
use function is_array;
use function md5;

/**
 * Remembers another storage's checksums, since hashing a large archive for every request is slow.
 *
 * A directory's checksums are kept together, so a package needs one lookup no matter how many releases it has. A
 * checksum is only used while the file's modified time is the same, so it's also correct after a file is replaced
 * outside SatisPress, such as by a backup or a deployment.
 * @package TheFrosty\SatisPress\Storage
 */
final class CachedStorage implements Storage
{

    use TransientsTrait;

    public const string TRANSIENT_PREFIX = 'satispress_checksums_';

    private const string KEY_CHECKSUMS = 'checksums';

    private const string KEY_MODIFIED_TIME = 'modified_time';

    /**
     * CachedStorage constructor.
     * @param Storage $storage Storage to cache.
     * @param int $cache_ttl Number of seconds to keep checksums.
     */
    public function __construct(
        private readonly Storage $storage,
        private readonly int $cache_ttl
    ) {
    }

    #[Override]
    public function checksum(string $algorithm, string $file): string
    {
        try {
            $modified_time = $this->storage->modifiedTime($file);
        } catch (FileNotFound $exception) {
            $this->forget($file);

            throw $exception;
        }

        $cache = $this->getEntries($file);
        $entry = $cache[basename($file)] ?? null;

        if (($entry[self::KEY_MODIFIED_TIME] ?? null) !== $modified_time) {
            $entry = [self::KEY_CHECKSUMS => [], self::KEY_MODIFIED_TIME => $modified_time];
        }

        if (!isset($entry[self::KEY_CHECKSUMS][$algorithm])) {
            $entry[self::KEY_CHECKSUMS][$algorithm] = $this->storage->checksum($algorithm, $file);
            $cache[basename($file)] = $entry;
            $this->setEntries($file, $cache);
        }

        return $entry[self::KEY_CHECKSUMS][$algorithm];
    }

    #[Override]
    public function delete(string $file): bool
    {
        $this->forget($file);

        return $this->storage->delete($file);
    }

    #[Override]
    public function exists(string $file): bool
    {
        return $this->storage->exists($file);
    }

    #[Override]
    public function listDirectories(): array
    {
        return $this->storage->listDirectories();
    }

    #[Override]
    public function listFiles(string $path): array
    {
        return $this->storage->listFiles($path);
    }

    #[Override]
    public function modifiedTime(string $file): int
    {
        return $this->storage->modifiedTime($file);
    }

    #[Override]
    public function move(string $source, string $destination): bool
    {
        $this->forget($destination);

        return $this->storage->move($source, $destination);
    }

    #[Override]
    public function send(string $file): Response
    {
        return $this->storage->send($file);
    }

    /**
     * Get what's cached for the files in a file's directory.
     * @param string $file File path.
     * @return array<string, array> Entries keyed by file name.
     */
    private function getEntries(string $file): array
    {
        $cache = $this->getTransient($this->getTransientName($file));

        return is_array($cache) ? $cache : [];
    }

    /**
     * Cache the entries for the files in a file's directory.
     * @param string $file File path.
     * @param array<string, array> $cache Entries keyed by file name.
     */
    private function setEntries(string $file, array $cache): void
    {
        if ($cache === []) {
            delete_transient($this->getTransientName($file));

            return;
        }

        $this->setTransient($this->getTransientName($file), $cache, $this->cache_ttl);
    }

    /**
     * Forget a file's checksums.
     * @param string $file File path.
     */
    private function forget(string $file): void
    {
        $cache = $this->getEntries($file);

        if (isset($cache[basename($file)])) {
            unset($cache[basename($file)]);
            $this->setEntries($file, $cache);
        }
    }

    /**
     * Get the name of the transient for a file's directory.
     * @param string $file File path.
     * @return string
     */
    private function getTransientName(string $file): string
    {
        return self::TRANSIENT_PREFIX . md5(dirname($file));
    }
}
