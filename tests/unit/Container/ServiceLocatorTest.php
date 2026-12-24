<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Container;

use DI\Container;
use OutOfBoundsException;
use stdClass;
use TheFrosty\SatisPress\Container\ServiceLocator;
use TheFrosty\Tests\SatisPress\TestCase;
use function array_keys;
use function iterator_to_array;

/**
 * Tests the lazy group of container entries.
 * @package TheFrosty\Tests\SatisPress\Container
 */
class ServiceLocatorTest extends TestCase
{
    private int $created = 0;

    public function testEntriesAreCreatedWhenUsed(): void
    {
        $locator = $this->getLocator();

        $this->assertCount(2, $locator);
        $this->assertSame(0, $this->created);

        $this->assertInstanceOf(stdClass::class, $locator->get('one'));
        $this->assertSame(1, $this->created);
    }

    public function testIteratesInOrder(): void
    {
        $this->assertSame(['one', 'two'], array_keys(iterator_to_array($this->getLocator())));
        $this->assertSame(2, $this->created);
    }

    public function testOnlyKnowsItsOwnAliases(): void
    {
        $locator = $this->getLocator();

        $this->assertTrue($locator->has('one'));
        // The container has this ID, but it isn't an alias.
        $this->assertFalse($locator->has('service.one'));

        $this->expectException(OutOfBoundsException::class);
        $locator->get('service.one');
    }

    private function getLocator(): ServiceLocator
    {
        $container = new Container();

        foreach (['service.one', 'service.two'] as $id) {
            $container->set($id, function (): stdClass {
                ++$this->created;

                return new stdClass();
            });
        }

        return new ServiceLocator($container, ['one' => 'service.one', 'two' => 'service.two']);
    }
}
