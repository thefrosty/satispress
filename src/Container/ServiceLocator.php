<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Container;

use Countable;
use IteratorAggregate;
use OutOfBoundsException;
use Psr\Container\ContainerInterface;
use Traversable;
use function count;
use function sprintf;

/**
 * A group of container entries, such as the REST controllers or the authentication servers.
 * Each entry is only created when it's used, by its alias or by iterating over the group.
 * @package TheFrosty\SatisPress\Container
 */
final readonly class ServiceLocator implements ContainerInterface, Countable, IteratorAggregate
{
    /**
     * ServiceLocator constructor.
     * @param ContainerInterface $container Container that has the entries.
     * @param array<int|string, string> $ids Container IDs, keyed by alias.
     */
    public function __construct(
        private ContainerInterface $container,
        private array $ids
    ) {
    }

    /**
     * Get an entry by its alias.
     * @param string $id Alias.
     * @return mixed
     * @throws OutOfBoundsException If the group has no such alias.
     */
    public function get(string $id): mixed
    {
        if (!isset($this->ids[$id])) {
            throw new OutOfBoundsException(sprintf('Unknown service: "%s".', $id));
        }

        return $this->container->get($this->ids[$id]);
    }

    /**
     * Whether the group has an alias, and the container has its entry.
     * @param string $id Alias.
     * @return bool
     */
    public function has(string $id): bool
    {
        return isset($this->ids[$id]) && $this->container->has($this->ids[$id]);
    }

    /**
     * Count the entries without creating them.
     * @return int
     */
    public function count(): int
    {
        return count($this->ids);
    }

    /**
     * Iterate over the entries, creating each one when it's reached.
     * @return Traversable<int|string, mixed>
     */
    public function getIterator(): Traversable
    {
        foreach ($this->ids as $alias => $id) {
            yield $alias => $this->container->get($id);
        }
    }
}
