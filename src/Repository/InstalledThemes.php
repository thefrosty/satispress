<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use Override;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use function wp_get_themes;

/**
 * The installed themes.
 * @package TheFrosty\SatisPress\Repository
 */
final class InstalledThemes extends AbstractRepository
{
    /**
     * InstalledThemes constructor.
     * @param PackageFactory $factory Package factory.
     */
    public function __construct(private readonly PackageFactory $factory)
    {
    }

    #[Override]
    public function all(): array
    {
        $packages = [];

        foreach (wp_get_themes() as $slug => $theme) {
            // PHP turns a directory name such as "2020" into an integer key.
            $packages[] = $this->factory
                ->create(Package::TYPE_THEME)
                ->fromSource((string)$slug, $theme)
                ->build();
        }

        return $packages;
    }
}
