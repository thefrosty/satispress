<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use Override;
use function array_map;
use function array_merge;
use function array_values;

/**
 * Several repositories as one.
 * @package TheFrosty\SatisPress\Repository
 */
final class MultiRepository extends AbstractRepository
{
    /**
     * MultiRepository constructor.
     * @param PackageRepository[] $repositories Repositories.
     */
    public function __construct(private readonly array $repositories)
    {
    }

    #[Override]
    public function all(): array
    {
        return array_merge(
            ...array_map(
                static fn(PackageRepository $repository): array => $repository->all(),
                array_values($this->repositories)
            )
        );
    }
}
