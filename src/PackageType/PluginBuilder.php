<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\PackageType;

use Override;
use TheFrosty\SatisPress\Package;
use function basename;
use function dirname;
use function get_plugin_data;
use const WP_PLUGIN_DIR;

/**
 * Builds a plugin.
 * @package TheFrosty\SatisPress\PackageType
 */
final class PluginBuilder extends PackageBuilder
{
    /**
     * Create the plugin.
     * @return Plugin
     */
    #[Override]
    public function build(): Plugin
    {
        return new Plugin(...$this->arguments, load_releases: $this->getReleaseLoader());
    }

    /**
     * Set the plugin file.
     * @param string $basename Plugin file, relative to the plugins directory.
     * @return static
     */
    public function setBasename(string $basename): static
    {
        return $this->set('basename', $basename);
    }

    /**
     * Use the details of an installed plugin.
     * @param string $plugin_file Plugin file, relative to the plugins directory.
     * @param array $plugin_data Optional plugin headers, as `get_plugins()` returns them.
     * @return static
     */
    public function fromSource(string $plugin_file, array $plugin_data = []): static
    {
        $directory = dirname($plugin_file);
        // Single-file plugins have no directory.
        $is_single_file = $directory === '.';

        if ($plugin_data === []) {
            $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin_file, false, false);
        }

        return $this
            ->setAuthor($plugin_data['AuthorName'])
            ->setAuthorUrl($plugin_data['AuthorURI'])
            ->setBasename($plugin_file)
            ->setDescription($plugin_data['Description'])
            ->setDirectory(WP_PLUGIN_DIR . ($is_single_file ? '' : "/{$directory}"))
            ->setName($plugin_data['Name'])
            ->setHomepage($plugin_data['PluginURI'])
            ->setInstalled(true)
            ->setInstalledVersion($plugin_data['Version'])
            ->setSlug($is_single_file ? basename($plugin_file, '.php') : $directory)
            ->setType(Package::TYPE_PLUGIN)
            ->addInitialReleases();
    }

    #[Override]
    public function withPackage(Package $package): static
    {
        if ($package instanceof Plugin) {
            $this->setBasename($package->getBasename());
        }

        return parent::withPackage($package);
    }
}
