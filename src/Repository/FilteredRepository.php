<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use Closure;
use Override;
use function array_filter;
use function array_values;

/**
 * Another repository's packages that a callback accepts.
 * @package TheFrosty\SatisPress\Repository
 */
final class FilteredRepository extends AbstractRepository
{
    /**
     * Receives a package and returns whether to keep it.
     * @var Closure
     */
    private readonly Closure $callback;

    /**
     * FilteredRepository constructor.
     * @param PackageRepository $repository Repository to filter.
     * @param callable $callback Receives a package and returns whether to keep it.
     */
    public function __construct(private readonly PackageRepository $repository, callable $callback)
    {
        $this->callback = $callback(...);
    }

    #[Override]
    public function all(): array
    {
        return array_values(array_filter($this->repository->all(), $this->callback));
    }
}
