<?php
/**
 * Plugin class
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.2.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\PackageType;

use Override;
use function is_string;
use function str_contains;
use function str_ends_with;

/**
 * Plugin package class.
 *
 * @since 0.2.0
 */
final class Plugin extends BasePackage
{
    /**
     * Plugin basename.
     *
     * Ex: plugin-name/plugin-name.php
     *
     * @var string
     */
    protected string $basename = '';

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
     * Retrieve the relative path to the main plugin file from the plugins
     * directory.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getBasename(): string
    {
        return $this->basename;
    }

    /**
     * Retrieve the list of files in the plugin.
     *
     * @since 0.3.0
     *
     * @param array $excludes Optional. Array of file names to exclude.
     * @return array
     */
    #[Override]
    public function getFiles(array $excludes = []): array
    {
        // Single-file plugins should only include the main plugin file.
        if ($this->isSingleFile()) {
            return [$this->getPath($this->getBasename())];
        }

        return parent::getFiles($excludes);
    }

    /**
     * Whether the plugin is a single-file plugin.
     *
     * @since 0.3.0
     *
     * @return bool
     */
    public function isSingleFile(): bool
    {
        return !str_contains($this->getBasename(), '/');
    }
}
