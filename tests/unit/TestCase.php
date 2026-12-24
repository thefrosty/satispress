<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress;

use DI\Container;
use FilesystemIterator;
use Psr\Container\ContainerInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use TheFrosty\SatisPress\Bootstrap;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\WpUtilities\Plugin\PluginFactory;
use WP_UnitTestCase;
use function add_filter;
use function get_temp_dir;
use function is_dir;
use function mkdir;
use function rmdir;
use function uniqid;
use function unlink;

/**
 * Base class for SatisPress' tests, which run on the WordPress test suite.
 * @package TheFrosty\Tests\SatisPress
 */
abstract class TestCase extends WP_UnitTestCase
{
    /**
     * Temporary directories to delete after the test.
     * @var string[]
     */
    private array $directories = [];

    /**
     * Delete the test's temporary directories.
     */
    public function tearDown(): void
    {
        foreach ($this->directories as $directory) {
            $this->deleteDirectory($directory);
        }

        $this->directories = [];
        parent::tearDown();
    }

    /**
     * Get SatisPress' container.
     * @return ContainerInterface
     */
    protected static function getContainer(): ContainerInterface
    {
        return PluginFactory::getInstance(Bootstrap::SLUG)->getContainer();
    }

    /**
     * Create a container with SatisPress' default entries.
     * @return Container
     */
    protected function createContainer(): Container
    {
        $container = new Container();
        $container->set(Bootstrap::SLUG, self::getContainer()->get(Bootstrap::SLUG));

        foreach (new ServiceProvider()->getDefinitions() as $id => $definition) {
            $container->set($id, $definition);
        }

        return $container;
    }

    /**
     * Create a temporary directory that's deleted after the test.
     * @return string Path without a trailing slash.
     */
    protected function createDirectory(): string
    {
        $directory = get_temp_dir() . uniqid('satispress-test-');
        mkdir($directory);
        $this->directories[] = $directory;

        return $directory;
    }

    /**
     * Set the updates WordPress knows about, without running the `pre_set` filters.
     * @param string $transient The `update_plugins` or `update_themes` transient.
     * @param array $response Update rows, keyed by plugin file or theme slug.
     */
    protected function setUpdates(string $transient, array $response): void
    {
        add_filter("pre_site_transient_{$transient}", static fn(): object => (object)['response' => $response]);
    }

    /**
     * Delete a directory and everything in it.
     * @param string $directory Path.
     */
    private function deleteDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $file) {
            $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($directory);
    }
}
