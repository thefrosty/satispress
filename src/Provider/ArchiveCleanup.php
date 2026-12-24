<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use DirectoryIterator;
use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Repository\Allowlist;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function apply_filters;
use function array_any;
use function array_diff;
use function array_filter;
use function array_values;
use function count;
use function get_theme_root;
use function is_dir;
use function is_file;
use function path_join;
use function rmdir;
use function scandir;
use const WP_PLUGIN_DIR;

/**
 * Deletes the archives of plugins and themes that aren't installed anymore.
 *
 * It runs when one is deleted, and after SatisPress is updated.
 * @package TheFrosty\SatisPress\Provider
 */
class ArchiveCleanup extends AbstractHookProvider
{
    /**
     * Filter that can turn the cleanup off. Receives whether it's on.
     */
    final public const string FILTER_ENABLED = 'satispress_delete_orphaned_archives';

    /**
     * Filter for whether a package's archives can be deleted. Receives whether no installed plugin or theme has the
     * slug, and the slug. Plugins that serve other packages have to return false for them.
     */
    final public const string FILTER_IS_ORPHANED = 'satispress_is_orphaned_package';

    /**
     * ArchiveCleanup constructor.
     * @param Local $storage Directory with the archives.
     * @param Allowlist $allowlist Managed plugins and themes.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(
        private readonly Local $storage,
        private readonly Allowlist $allowlist,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('deleted_plugin', [$this, 'handleDeletedPlugin'], 10, 2);
        $this->addAction('deleted_theme', [$this, 'handleDeletedTheme'], 10, 2);
        $this->addAction('update_option_' . Upgrade::VERSION_OPTION_NAME, [$this, 'deleteOrphanedArchives'], 10, 0);
    }

    /**
     * Delete the archives of every package whose plugin or theme isn't installed.
     * @return string[] Slugs of the packages.
     */
    public function deleteOrphanedArchives(): array
    {
        if (!apply_filters(self::FILTER_ENABLED, true)) {
            return [];
        }

        $slugs = array_values(array_filter($this->getArchivedSlugs(), $this->isOrphaned(...)));

        foreach ($slugs as $slug) {
            $this->deleteArchives($slug);
        }

        return $slugs;
    }

    /**
     * Stop managing a deleted plugin, and delete orphaned archives.
     * @param mixed $plugin_file Plugin file.
     * @param mixed $deleted Whether WordPress could delete the plugin.
     */
    protected function handleDeletedPlugin(mixed $plugin_file, mixed $deleted): void
    {
        if ($deleted) {
            $this->allowlist->removeId(Allowlist::PLUGINS_OPTION_NAME, (string)$plugin_file);
            $this->deleteOrphanedArchives();
        }
    }

    /**
     * Stop managing a deleted theme, and delete orphaned archives.
     * @param mixed $slug Theme slug.
     * @param mixed $deleted Whether WordPress could delete the theme.
     */
    protected function handleDeletedTheme(mixed $slug, mixed $deleted): void
    {
        if ($deleted) {
            $this->allowlist->removeId(Allowlist::THEMES_OPTION_NAME, (string)$slug);
            $this->deleteOrphanedArchives();
        }
    }

    /**
     * Get the plugins directory.
     * @return string
     */
    protected function getPluginDirectory(): string
    {
        return WP_PLUGIN_DIR;
    }

    /**
     * Get the directories themes can be installed in.
     * @return string[]
     */
    protected function getThemeDirectories(): array
    {
        global $wp_theme_directories;

        return empty($wp_theme_directories) ? [get_theme_root()] : (array)$wp_theme_directories;
    }

    /**
     * Get the slugs of the packages that have an archive directory.
     * @return string[]
     */
    private function getArchivedSlugs(): array
    {
        $directory = $this->storage->getAbsolutePath();
        $slugs = [];

        if (!is_dir($directory)) {
            return $slugs;
        }

        foreach (new DirectoryIterator($directory) as $file) {
            if ($file->isDir() && !$file->isDot()) {
                $slugs[] = $file->getFilename();
            }
        }

        return $slugs;
    }

    /**
     * Whether a package's archives can be deleted.
     * @param string $slug Package slug.
     * @return bool
     */
    private function isOrphaned(string $slug): bool
    {
        return (bool)apply_filters(self::FILTER_IS_ORPHANED, !$this->isInstalled($slug), $slug);
    }

    /**
     * Whether a plugin or theme is installed.
     *
     * It looks at the files, because WordPress' list can still have a plugin that was just deleted.
     * @param string $slug Slug.
     * @return bool
     */
    private function isInstalled(string $slug): bool
    {
        $directories = [$this->getPluginDirectory(), ...$this->getThemeDirectories()];

        return is_file(path_join($this->getPluginDirectory(), "{$slug}.php")) ||
            array_any($directories, static fn(string $directory): bool => is_dir(path_join($directory, $slug)));
    }

    /**
     * Delete a package's archives, and their directory if nothing else is in it.
     * @param string $slug Package slug.
     */
    private function deleteArchives(string $slug): void
    {
        $files = $this->storage->listFiles($slug);

        foreach ($files as $filename) {
            $this->storage->delete(path_join($slug, $filename));
        }

        $directory = $this->storage->getAbsolutePath($slug);

        if (array_diff((array)scandir($directory), ['.', '..']) === []) {
            rmdir($directory);
        }

        $this->logger->info('Deleted {count} archives for {package}, which is no longer installed.', [
            'count' => count($files),
            'package' => $slug,
        ]);
    }
}
