<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use TheFrosty\SatisPress\Package;

/**
 * A collection of packages.
 *
 * The `$args` of the methods below can have a `slug`, `type`, `name` and `basename` (plugins only). A package has to
 * match all of them. A plugin file is also accepted as the `slug`.
 * @package TheFrosty\SatisPress\Repository
 */
interface PackageRepository
{
    /**
     * Get every package.
     * @return Package[]
     */
    public function all(): array;

    /**
     * Whether any package matches.
     * @param array<string, string> $args Values to match.
     * @return bool
     */
    public function contains(array $args): bool;

    /**
     * Get the packages that match.
     * @param array<string, string> $args Values to match.
     * @return Package[]
     */
    public function where(array $args): array;

    /**
     * Get the first package that matches.
     * @param array<string, string> $args Values to match.
     * @return Package|null
     */
    public function firstWhere(array $args): ?Package;

    /**
     * Get a repository with only the packages that a callback accepts.
     * @param callable $callback Receives a package and returns whether to keep it.
     * @return PackageRepository
     */
    public function withFilter(callable $callback): self;
}
