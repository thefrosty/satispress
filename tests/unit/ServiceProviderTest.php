<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress;

use DI\Container;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LogLevel;
use Psr\Log\NullLogger;
use ReflectionClass;
use TheFrosty\SatisPress\Bootstrap;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\WpUtilities\Plugin\Plugin;
use TheFrosty\WpUtilities\Plugin\WpHooksInterface;
use function did_action;

/**
 * Tests that the container can create every entry, and that other plugins can replace them.
 * @package TheFrosty\Tests\SatisPress
 */
class ServiceProviderTest extends TestCase
{
    public static function entryProvider(): iterable
    {
        foreach (new ServiceProvider()->getDefinitions() as $id => $definition) {
            yield $id => [$id];
        }
    }

    public static function hookProviderProvider(): iterable
    {
        $constants = new ReflectionClass(Bootstrap::class)->getConstants();

        foreach (['LOAD_PROVIDERS', 'PROVIDERS', 'ADMIN_PROVIDERS', 'INTEGRATIONS'] as $group) {
            foreach ($constants[$group] as $class) {
                yield $class => [$class];
            }
        }
    }

    #[DataProvider('entryProvider')]
    public function testCreatesEntry(string $id): void
    {
        $this->assertNotNull($this->createContainer()->get($id));
    }

    #[DataProvider('hookProviderProvider')]
    public function testCreatesHookProvider(string $class): void
    {
        $this->assertInstanceOf(WpHooksInterface::class, $this->createContainer()->get($class));
    }

    public function testEntriesAreShared(): void
    {
        $container = $this->createContainer();

        $this->assertSame(
            $container->get(ServiceProvider::RELEASE_MANAGER),
            $container->get(ServiceProvider::RELEASE_MANAGER)
        );
    }

    public function testReplacedEntryIsUsedByOthers(): void
    {
        $container = $this->createContainer();
        $container->set(ServiceProvider::STORAGE_WORKING_DIRECTORY, '/srv/archives/');

        $storage = $container->get(ServiceProvider::STORAGE_LOCAL);

        $this->assertInstanceOf(Local::class, $storage);
        $this->assertSame('/srv/archives/packages/', $storage->getBaseDirectory());
    }

    public function testComposeActionReceivesThePluginAndContainer(): void
    {
        // The test bootstrap replaces the logger in a `satispress_compose` callback.
        $this->assertInstanceOf(NullLogger::class, self::getContainer()->get(ServiceProvider::LOGGER));
        $this->assertInstanceOf(Plugin::class, self::getContainer()->get(Bootstrap::SLUG));
        $this->assertSame(1, did_action(Bootstrap::ACTION_COMPOSE));
        $this->assertSame(1, did_action(Bootstrap::ACTION_COMPOSED));
    }

    public function testLogsWarningsInDebugMode(): void
    {
        $this->assertSame(LogLevel::WARNING, $this->createContainer()->get(ServiceProvider::LOGGER_LEVEL));
    }

    private function createContainer(): Container
    {
        $container = new Container();
        $container->set(Bootstrap::SLUG, self::getContainer()->get(Bootstrap::SLUG));

        foreach (new ServiceProvider()->getDefinitions() as $id => $definition) {
            $container->set($id, $definition);
        }

        return $container;
    }
}
