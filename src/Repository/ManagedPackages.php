<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use Override;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use function array_map;

/**
 * Adds the archived releases to another repository's packages.
 * @package TheFrosty\SatisPress\Repository
 */
final class ManagedPackages extends AbstractRepository
{
    /**
     * ManagedPackages constructor.
     * @param PackageRepository $repository Repository with the packages SatisPress manages.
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
        return array_map(
            fn(Package $package): Package => $this->factory
                ->create($package->getType())
                ->withPackage($package)
                ->addCachedReleases()
                ->build(),
            $this->repository->all()
        );
    }
}
