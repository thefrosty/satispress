<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\PackageType;

use Override;
use function is_string;
use function str_contains;
use function str_ends_with;

/**
 * A plugin.
 * @package TheFrosty\SatisPress\PackageType
 */
final class Plugin extends BasePackage
{
    /**
     * Plugin constructor.
     * @param string $basename Plugin file, relative to the plugins directory.
     * @param mixed ...$arguments The base package's arguments, by name.
     */
    public function __construct(private readonly string $basename = '', mixed ...$arguments)
    {
        parent::__construct(...$arguments);
    }

    /**
     * Whether a value is a plugin file, such as `basic/basic.php`, rather than a slug.
     * @param mixed $value Plugin file or slug.
     * @return bool
     */
    public static function isPluginFile(mixed $value): bool
    {
        return is_string($value) && str_ends_with($value, '.php');
    }

    /**
     * Get the plugin file, relative to the plugins directory.
     * @return string
     */
    public function getBasename(): string
    {
        return $this->basename;
    }

    #[Override]
    public function getFiles(array $excludes = []): array
    {
        // The directory of a single-file plugin is the whole plugins directory.
        return $this->isSingleFile() ? [$this->getPath($this->basename)] : parent::getFiles($excludes);
    }

    /**
     * Whether the plugin is a file that isn't in its own directory.
     * @return bool
     */
    public function isSingleFile(): bool
    {
        return !str_contains($this->basename, '/');
    }
}
