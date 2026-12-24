<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\PackageType\Theme;
use function apply_filters;
use function array_diff;
use function array_filter;
use function array_unique;
use function array_values;
use function get_option;
use function in_array;
use function sort;
use function update_option;

/**
 * The installed plugins and themes someone chose to serve with SatisPress.
 * @package TheFrosty\SatisPress\Repository
 */
final class Allowlist
{
    /**
     * Option with the plugins' files, such as `basic/basic.php`. A filter with the same name can change them.
     */
    public const string PLUGINS_OPTION_NAME = 'satispress_plugins';

    /**
     * Option with the themes' slugs. A filter with the same name can change them.
     */
    public const string THEMES_OPTION_NAME = 'satispress_themes';

    /**
     * Get the package type an option is for.
     * @param string $option_name Option name.
     * @return string
     */
    public static function getType(string $option_name): string
    {
        return $option_name === self::PLUGINS_OPTION_NAME ? Package::TYPE_PLUGIN : Package::TYPE_THEME;
    }

    /**
     * Whether the package can be on the list. That's not the case for packages other plugins add.
     * @param Package $package Package.
     * @return bool
     */
    public function supports(Package $package): bool
    {
        return $package->isInstalled() && ($package instanceof Plugin || $package instanceof Theme);
    }

    /**
     * Whether a package is on the list.
     * @param Package $package Package.
     * @return bool
     */
    public function contains(Package $package): bool
    {
        if (!$this->supports($package)) {
            return false;
        }

        [$option_name, $id] = $this->getOption($package);

        return in_array($id, (array)apply_filters($option_name, $this->getIds($option_name)), true);
    }

    /**
     * Add a package.
     * @param Package $package Installed plugin or theme.
     */
    public function add(Package $package): void
    {
        [$option_name, $id] = $this->getOption($package);

        $ids = array_filter(array_unique([...$this->getIds($option_name), $id]));
        sort($ids);
        update_option($option_name, $ids);
    }

    /**
     * Remove a package.
     * @param Package $package Plugin or theme.
     */
    public function remove(Package $package): void
    {
        $this->removeId(...$this->getOption($package));
    }

    /**
     * Remove a plugin or theme that may not be installed anymore.
     * @param string $option_name Option name.
     * @param string $id Plugin file or theme slug.
     */
    public function removeId(string $option_name, string $id): void
    {
        $ids = $this->getIds($option_name);

        if (in_array($id, $ids, true)) {
            update_option($option_name, array_values(array_diff($ids, [$id])));
        }
    }

    /**
     * Get the saved plugin files or theme slugs.
     * @param string $option_name Option name.
     * @return array
     */
    private function getIds(string $option_name): array
    {
        return (array)get_option($option_name, []);
    }

    /**
     * Get the name of a package's option, and the value that identifies it there.
     * @param Package $package Plugin or theme.
     * @return string[]
     */
    private function getOption(Package $package): array
    {
        return $package instanceof Plugin
            ? [self::PLUGINS_OPTION_NAME, $package->getBasename()]
            : [self::THEMES_OPTION_NAME, $package->getSlug()];
    }
}
