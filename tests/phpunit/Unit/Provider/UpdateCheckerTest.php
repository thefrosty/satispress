<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Provider;

use Brain\Monkey\Filters;
use Cedaro\WP\Plugin\PluginInterface;
use TheFrosty\SatisPress\Provider\UpdateChecker;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function ltrim;
use function mkdir;
use function rmdir;
use function sys_get_temp_dir;
use function touch;
use function uniqid;
use function unlink;

class UpdateCheckerTest extends TestCase
{
    protected string $directory;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/satispress-update-checker-' . uniqid() . '/';
        mkdir($this->directory);
    }

    public function tearDown(): void
    {
        @unlink($this->directory . 'vendor/autoload.php');
        @rmdir($this->directory . 'vendor');
        @rmdir($this->directory . '.git');
        @rmdir($this->directory);

        parent::tearDown();
    }

    public function testEnabledForReleaseZipInstalls(): void
    {
        $this->addBundledVendor();

        $this->assertTrue($this->getUpdateChecker()->isEnabled());
    }

    public function testDisabledForComposerInstalls(): void
    {
        $this->assertFalse($this->getUpdateChecker()->isEnabled());
    }

    public function testDisabledForGitCheckouts(): void
    {
        $this->addBundledVendor();
        mkdir($this->directory . '.git');

        $this->assertFalse($this->getUpdateChecker()->isEnabled());
    }

    public function testDisabledWhenGitUpdaterIsActive(): void
    {
        $this->addBundledVendor();

        $update_checker = new class () extends UpdateChecker {
            public const array GIT_UPDATER_CLASSES = [UpdateCheckerTest::class];
        };
        $update_checker->set_plugin($this->getPlugin());

        $this->assertFalse($update_checker->isEnabled());
    }

    public function testFilterCanEnableUpdateChecker(): void
    {
        Filters\expectApplied('satispress_enable_update_checker')
            ->once()
            ->with(false)
            ->andReturn(true);

        $this->assertTrue($this->getUpdateChecker()->isEnabled());
    }

    protected function addBundledVendor(): void
    {
        mkdir($this->directory . 'vendor');
        touch($this->directory . 'vendor/autoload.php');
    }

    protected function getUpdateChecker(): UpdateChecker
    {
        $update_checker = new UpdateChecker();
        $update_checker->set_plugin($this->getPlugin());

        return $update_checker;
    }

    protected function getPlugin(): PluginInterface
    {
        $plugin = $this->createMock(PluginInterface::class);
        $plugin->method('get_path')->willReturnCallback(fn(string $path = '') => $this->directory . ltrim($path, '/'));

        return $plugin;
    }
}
