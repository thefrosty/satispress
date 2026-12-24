<?php
/**
 * Cached repository.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

/**
 * Cached repository class.
 *
 * @since 0.3.0
 */
class CachedRepository extends AbstractRepository implements PackageRepository
{
    /**
     * Whether the repository has been initialized.
     *
     * @var bool
     */
    protected bool $initialized = false;

    /**
     * Items in the repository.
     *
     * @var Package[]
     */
    protected array $items = [];

    /**
     * Package repository.
     *
     * @var PackageRepository
     */
    protected PackageRepository $repository;

    /**
     * Create a repository.
     *
     * @since 0.3.0
     *
     * @param PackageRepository $repository Package repository.
     */
    public function __construct(PackageRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Retrieve all items.
     *
     * @since 0.3.0
     *
     * @return Package[]
     */
    public function all(): array
    {
        if ($this->initialized) {
            return $this->items;
        }

        $this->initialized = true;
        $this->items = $this->repository->all();

        return $this->items;
    }
}
