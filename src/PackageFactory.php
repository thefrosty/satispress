<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use TheFrosty\SatisPress\PackageType\PackageBuilder;
use TheFrosty\SatisPress\PackageType\PluginBuilder;
use TheFrosty\SatisPress\PackageType\ThemeBuilder;

/**
 * Creates package builders.
 * @package TheFrosty\SatisPress
 */
final readonly class PackageFactory
{
    /**
     * PackageFactory constructor.
     * @param ReleaseManager $release_manager Release manager.
     */
    public function __construct(private ReleaseManager $release_manager)
    {
    }

    /**
     * Create a builder for a type of package.
     * @param string $package_type Package type.
     * @return ($package_type is 'plugin' ? PluginBuilder : ($package_type is 'theme' ? ThemeBuilder : PackageBuilder))
     */
    public function create(string $package_type): PackageBuilder
    {
        return match ($package_type) {
            Package::TYPE_PLUGIN => new PluginBuilder($this->release_manager),
            Package::TYPE_THEME => new ThemeBuilder($this->release_manager),
            default => new PackageBuilder($this->release_manager),
        };
    }
}
