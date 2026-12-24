<?php
/**
 * Archive cleanup provider.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 4.1.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Cedaro\WP\Plugin\AbstractHookProvider;
use DirectoryIterator;
use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Storage\Local;
use function add_action;
use function apply_filters;
use function array_diff;
use function array_values;
use function count;
use function get_option;
use function get_theme_root;
use function in_array;
use function is_dir;
use function is_file;
use function path_join;
use function rmdir;
use function scandir;
use function update_option;
use const WP_PLUGIN_DIR;

/**
 * Deletes archived releases of plugins and themes that are no longer installed.
 *
 * Runs when a plugin or theme is deleted, and after SatisPress upgrades so
 * archives left behind by earlier versions are cleaned up too.
 *
 * @since 4.1.0
 */
class ArchiveCleanup extends AbstractHookProvider
{
    /**
     * Filter that can turn the cleanup off.
     */
    final public const string FILTER_ENABLED = 'satispress_delete_orphaned_archives';

    /**
     * Filter that decides whether one package's archives are orphaned.
     */
    final public const string FILTER_IS_ORPHANED = 'satispress_is_orphaned_package';

    /**
     * Option holding the managed plugin basenames.
     */
    final public const string PLUGINS_OPTION = 'satispress_plugins';

    /**
     * Option holding the managed theme slugs.
     */
    final public const string THEMES_OPTION = 'satispress_themes';

    /**
     * Constructor method.
     *
     * @since 4.1.0
     *
     * @param Local $storage Local package storage.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(
        protected readonly Local $storage,
        protected readonly LoggerInterface $logger
    ) {
    }

    /**
     * Register hooks.
     *
     * @since 4.1.0
     */
    public function register_hooks(): void
    {
        add_action('deleted_plugin', [$this, 'handle_deleted_plugin'], 10, 2);
        add_action('deleted_theme', [$this, 'handle_deleted_theme'], 10, 2);
        add_action('update_option_' . Upgrade::VERSION_OPTION_NAME, [$this, 'delete_orphaned_archives'], 10, 0);
    }

    /**
     * Stop managing a deleted plugin and delete orphaned archives.
     *
     * @since 4.1.0
     *
     * @param string $plugin_file Plugin basename.
     * @param bool $deleted Whether the plugin was deleted.
     */
    public function handle_deleted_plugin($plugin_file, $deleted): void
    {
        if (!$deleted) {
            return;
        }

        $this->remove_from_option(self::PLUGINS_OPTION, (string)$plugin_file);
        $this->delete_orphaned_archives();
    }

    /**
     * Stop managing a deleted theme and delete orphaned archives.
     *
     * @since 4.1.0
     *
     * @param string $stylesheet Theme slug.
     * @param bool $deleted Whether the theme was deleted.
     */
    public function handle_deleted_theme($stylesheet, $deleted): void
    {
        if (!$deleted) {
            return;
        }

        $this->remove_from_option(self::THEMES_OPTION, (string)$stylesheet);
        $this->delete_orphaned_archives();
    }

    /**
     * Delete the archives of every package whose plugin or theme isn't installed.
     *
     * @since 4.1.0
     *
     * @return string[] Slugs whose archives were deleted.
     */
    public function delete_orphaned_archives(): array
    {
        /**
         * Whether to delete archives of plugins and themes that are no longer installed.
         *
         * @since 4.1.0
         *
         * @param bool $enabled Whether to delete orphaned archives. Default true.
         */
        if (!apply_filters(self::FILTER_ENABLED, true)) {
            return [];
        }

        $deleted = [];

        foreach ($this->get_archived_slugs() as $slug) {
            if (!$this->is_orphaned($slug)) {
                continue;
            }

            $this->delete_archives($slug);
            $deleted[] = $slug;
        }

        return $deleted;
    }

    /**
     * Slugs that have an archive directory.
     *
     * @since 4.1.0
     *
     * @return string[]
     */
    protected function get_archived_slugs(): array
    {
        $directory = $this->storage->get_absolute_path();

        if (!is_dir($directory)) {
            return [];
        }

        $slugs = [];

        foreach (new DirectoryIterator($directory) as $fileinfo) {
            if ($fileinfo->isDir() && !$fileinfo->isDot()) {
                $slugs[] = $fileinfo->getFilename();
            }
        }

        return $slugs;
    }

    /**
     * Whether a package's archives are orphaned and can be deleted.
     *
     * @since 4.2.0
     *
     * @param string $slug Package slug.
     * @return bool
     */
    protected function is_orphaned(string $slug): bool
    {
        /**
         * Whether a package's archives are orphaned and can be deleted.
         *
         * Integrations that serve packages that aren't installed plugins or
         * themes should return false for their packages, so their archives
         * are kept.
         *
         * @since 4.2.0
         *
         * @param bool $is_orphaned Whether no installed plugin or theme has the slug.
         * @param string $slug Package slug.
         */
        return (bool)apply_filters(self::FILTER_IS_ORPHANED, !$this->is_installed($slug), $slug);
    }

    /**
     * Whether a plugin or theme with the slug is installed.
     *
     * Checks the filesystem instead of the plugin and theme caches, which can
     * still list a package in the request that deletes it.
     *
     * @since 4.1.0
     *
     * @param string $slug Package slug.
     * @return bool
     */
    protected function is_installed(string $slug): bool
    {
        $plugin_directory = $this->get_plugin_directory();

        if (is_dir(path_join($plugin_directory, $slug)) || is_file(path_join($plugin_directory, $slug . '.php'))) {
            return true;
        }

        foreach ($this->get_theme_directories() as $theme_directory) {
            if (is_dir(path_join($theme_directory, $slug))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Delete a package's archives, and its directory once it's empty.
     *
     * @since 4.1.0
     *
     * @param string $slug Package slug.
     */
    protected function delete_archives(string $slug): void
    {
        $files = $this->storage->list_files($slug);

        foreach ($files as $filename) {
            $this->storage->delete(path_join($slug, $filename));
        }

        $directory = $this->storage->get_absolute_path($slug);
        $remaining = array_diff((array)scandir($directory), ['.', '..']);

        if (empty($remaining)) {
            rmdir($directory);
        }

        $this->logger->info(
            'Deleted {count} archives for {package}, which is no longer installed.',
            [
                'count' => count($files),
                'package' => $slug,
            ]
        );
    }

    /**
     * Remove a value from a list option.
     *
     * @since 4.1.0
     *
     * @param string $option Option name.
     * @param string $value Value to remove.
     */
    protected function remove_from_option(string $option, string $value): void
    {
        $values = (array)get_option($option, []);

        if (in_array($value, $values, true)) {
            update_option($option, array_values(array_diff($values, [$value])));
        }
    }

    /**
     * The plugins directory.
     *
     * @since 4.1.0
     *
     * @return string
     */
    protected function get_plugin_directory(): string
    {
        return WP_PLUGIN_DIR;
    }

    /**
     * Registered theme directories.
     *
     * @since 4.1.0
     *
     * @return string[]
     */
    protected function get_theme_directories(): array
    {
        global $wp_theme_directories;

        return empty($wp_theme_directories) ? [get_theme_root()] : (array)$wp_theme_directories;
    }
}
