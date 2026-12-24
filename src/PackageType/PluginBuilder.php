<?php
/**
 * Plugin builder.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\PackageType;

use Override;
use TheFrosty\SatisPress\Package;
use function basename;
use function dirname;
use function get_plugin_data;
use function TheFrosty\SatisPress\is_plugin_file;
use const WP_PLUGIN_DIR;

/**
 * Plugin builder class.
 *
 * @since 0.3.0
 */
final class PluginBuilder extends PackageBuilder
{
    /**
     * Set the plugin basename.
     *
     * @param string $basename Relative path from the main plugin directory.
     * @return PluginBuilder
     */
    public function setBasename(string $basename): self
    {
        return $this->set('basename', $basename);
    }

    /**
     * Create a plugin from source.
     *
     * @since 0.3.0
     *
     * @param string $plugin_file Relative path to the main plugin file.
     * @param array $plugin_data Optional. Array of plugin data.
     * @return PluginBuilder
     */
    public function fromSource(string $plugin_file, array $plugin_data = []): self
    {
        $slug = $this->getSlugFromPluginFile($plugin_file);

        // Account for single-file plugins.
        $directory = dirname($plugin_file) === '.' ? '' : dirname($plugin_file);

        if (empty($plugin_data)) {
            $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin_file);
        }

        return $this
            ->setAuthor($plugin_data['AuthorName'])
            ->setAuthorUrl($plugin_data['AuthorURI'])
            ->setBasename($plugin_file)
            ->setDescription($plugin_data['Description'])
            ->setDirectory(WP_PLUGIN_DIR . '/' . $directory)
            ->setName($plugin_data['Name'])
            ->setHomepage($plugin_data['PluginURI'])
            ->setInstalled(true)
            ->setInstalledVersion($plugin_data['Version'])
            ->setSlug($slug)
            ->setType('plugin')
            ->addInitialReleases();
    }

    /**
     * Set properties from an existing package.
     *
     * @since 0.3.0
     *
     * @param Package $package Package.
     * @return $this
     */
    #[Override]
    public function withPackage(Package $package): PackageBuilder
    {
        parent::withPackage($package);

        if ($package instanceof Plugin) {
            $this->setBasename($package->getBasename());
        }

        return $this;
    }

    /**
     * Retrieve a plugin slug.
     *
     * @since 0.3.0
     *
     * @param string $plugin_file Plugin slug or relative path to the main plugin
     *                            file from the plugins directory.
     * @return string
     */
    protected function getSlugFromPluginFile($plugin_file): string
    {
        if (!is_plugin_file($plugin_file)) {
            return $plugin_file;
        }

        $slug = dirname($plugin_file);

        // Account for single file plugins.
        $slug = $slug === '.' ? basename($plugin_file, '.php') : $slug;

        return $slug;
    }
}
