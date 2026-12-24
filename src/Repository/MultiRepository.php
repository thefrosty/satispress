<?php
/**
 * Multi repository.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use function array_merge;

/**
 * Multi repository class.
 *
 * @since 0.3.0
 */
class MultiRepository extends AbstractRepository implements PackageRepository
{
    /**
     * Array of package repositories.
     *
     * @var PackageRepository[]
     */
    protected array $repositories = [];

    /**
     * Create a multi repository.
     *
     * @since 0.3.0
     *
     * @param array $repositories Array of package repositories.
     */
    public function __construct(array $repositories)
    {
        $this->repositories = $repositories;
    }

    /**
     * Retrieve all packages in the repository.
     *
     * @since 0.3.0
     *
     * @return Package[]
     */
    public function all(): array
    {
        $packages = [];

        foreach ($this->repositories as $repository) {
            $packages = array_merge($packages, $repository->all());
        }

        return $packages;
    }
}
