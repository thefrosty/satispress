<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Storage;

use Override;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\HTTP\Response;
use function delete_transient;
use function get_transient;
use function is_array;
use function md5;
use function set_transient;

/**
 * Remembers another storage's checksums, since hashing a large archive for every request is slow.
 *
 * A checksum is only used while the file's modified time is the same, so it's also correct after a file is replaced
 * outside SatisPress, such as by a backup or a deployment.
 * @package TheFrosty\SatisPress\Storage
 */
final readonly class CachedStorage implements Storage
{
    public const string TRANSIENT_PREFIX = 'satispress_checksums_';

    private const string KEY_CHECKSUMS = 'checksums';

    private const string KEY_MODIFIED_TIME = 'modified_time';

    /**
     * CachedStorage constructor.
     * @param Storage $storage Storage to cache.
     * @param int $cache_ttl Number of seconds to keep checksums.
     */
    public function __construct(
        private Storage $storage,
        private int $cache_ttl
    ) {
    }

    #[Override]
    public function checksum(string $algorithm, string $file): string
    {
        $transient = $this->getTransientName($file);

        try {
            $modified_time = $this->storage->modifiedTime($file);
        } catch (FileNotFound $exception) {
            delete_transient($transient);

            throw $exception;
        }

        $cache = get_transient($transient);
        $checksums = is_array($cache) && ($cache[self::KEY_MODIFIED_TIME] ?? null) === $modified_time ?
            $cache[self::KEY_CHECKSUMS] : [];

        if (!isset($checksums[$algorithm])) {
            $checksums[$algorithm] = $this->storage->checksum($algorithm, $file);
            set_transient(
                $transient,
                [self::KEY_CHECKSUMS => $checksums, self::KEY_MODIFIED_TIME => $modified_time],
                $this->cache_ttl
            );
        }

        return $checksums[$algorithm];
    }

    #[Override]
    public function delete(string $file): bool
    {
        delete_transient($this->getTransientName($file));

        return $this->storage->delete($file);
    }

    #[Override]
    public function exists(string $file): bool
    {
        return $this->storage->exists($file);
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
        delete_transient($this->getTransientName($destination));

        return $this->storage->move($source, $destination);
    }

    #[Override]
    public function send(string $file): Response
    {
        return $this->storage->send($file);
    }

    /**
     * Get the name of the transient with a file's checksums.
     * @param string $file File path.
     * @return string
     */
    private function getTransientName(string $file): string
    {
        return self::TRANSIENT_PREFIX . md5($file);
    }
}
