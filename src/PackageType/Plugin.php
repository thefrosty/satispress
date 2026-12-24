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
use function str_contains;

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
     * Retrieve the relative path to the main plugin file from the plugins
     * directory.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function get_basename(): string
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
    public function get_files(array $excludes = []): array
    {
        // Single-file plugins should only include the main plugin file.
        if ($this->is_single_file()) {
            return [$this->get_path($this->get_basename())];
        }

        return parent::get_files($excludes);
    }

    /**
     * Whether the plugin is a single-file plugin.
     *
     * @since 0.3.0
     *
     * @return bool
     */
    public function is_single_file(): bool
    {
        return !str_contains($this->get_basename(), '/');
    }
}
