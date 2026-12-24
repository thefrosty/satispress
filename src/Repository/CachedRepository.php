<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use Override;

/**
 * Remembers another repository's packages for the rest of the request.
 * @package TheFrosty\SatisPress\Repository
 */
final class CachedRepository extends AbstractRepository
{
    /**
     * The packages, once they've been loaded.
     * @var \TheFrosty\SatisPress\Package[]|null
     */
    private ?array $packages = null;

    /**
     * CachedRepository constructor.
     * @param PackageRepository $repository Repository to cache.
     */
    public function __construct(private readonly PackageRepository $repository)
    {
    }

    #[Override]
    public function all(): array
    {
        return $this->packages ??= $this->repository->all();
    }
}
