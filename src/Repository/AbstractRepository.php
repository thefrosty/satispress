<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Repository;

use Closure;
use Override;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageType\Plugin;
use function array_all;
use function array_any;
use function array_filter;
use function array_find;
use function array_values;

/**
 * Base class for repositories, which only need to implement `all()`.
 * @package TheFrosty\SatisPress\Repository
 */
abstract class AbstractRepository implements PackageRepository
{
    #[Override]
    abstract public function all(): array;

    #[Override]
    public function contains(array $args): bool
    {
        return array_any($this->all(), $this->getMatcher($args));
    }

    #[Override]
    public function where(array $args): array
    {
        return array_values(array_filter($this->all(), $this->getMatcher($args)));
    }

    #[Override]
    public function firstWhere(array $args): ?Package
    {
        return array_find($this->all(), $this->getMatcher($args));
    }

    #[Override]
    public function withFilter(callable $callback): PackageRepository
    {
        return new FilteredRepository($this, $callback);
    }

    /**
     * Get a function that checks whether a package matches.
     * @param array<string, string> $args Values to match.
     * @return Closure
     */
    private function getMatcher(array $args): Closure
    {
        if (Plugin::isPluginFile($args['slug'] ?? null)) {
            $args['basename'] = $args['slug'];
            unset($args['slug']);
        }

        return static fn(Package $package): bool => array_all(
            $args,
            static fn(string $value, string $name): bool => $value === match ($name) {
                'basename' => $package instanceof Plugin ? $package->getBasename() : null,
                'name' => $package->getName(),
                'slug' => $package->getSlug(),
                'type' => $package->getType(),
                default => null,
            }
        );
    }
}
