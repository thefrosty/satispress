<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use Override;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use function apply_filters;
use function array_map;

/**
 * The packages SatisPress serves, with their archived releases.
 * @package TheFrosty\SatisPress\Repository
 */
final class ManagedPackages extends AbstractRepository
{
    /**
     * Filter for the repositories with the packages to serve. Receives an array of `PackageRepository` objects. The
     * first has the plugins and themes that are chosen in the settings.
     */
    public const string FILTER_REPOSITORIES = 'satispress_repositories';

    /**
     * ManagedPackages constructor.
     * @param PackageRepository $repository Repository with the plugins and themes that are chosen in the settings.
     * @param PackageFactory $factory Package factory.
     */
    public function __construct(
        private readonly PackageRepository $repository,
        private readonly PackageFactory $factory
    ) {
    }

    #[Override]
    public function all(): array
    {
        $repositories = (array)apply_filters(self::FILTER_REPOSITORIES, [$this->repository]);

        return array_map(
            fn(Package $package): Package => $this->factory
                ->create($package->getType())
                ->withPackage($package)
                ->addCachedReleases()
                ->build(),
            new MultiRepository($repositories)->all()
        );
    }
}
