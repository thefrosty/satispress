<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use Override;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use function get_plugins;

/**
 * The installed plugins.
 * @package TheFrosty\SatisPress\Repository
 */
final class InstalledPlugins extends AbstractRepository
{
    /**
     * InstalledPlugins constructor.
     * @param PackageFactory $factory Package factory.
     */
    public function __construct(private readonly PackageFactory $factory)
    {
    }

    #[Override]
    public function all(): array
    {
        $packages = [];

        foreach (get_plugins() as $plugin_file => $plugin_data) {
            $packages[] = $this->factory
                ->create(Package::TYPE_PLUGIN)
                ->fromSource($plugin_file, $plugin_data)
                ->build();
        }

        return $packages;
    }
}
