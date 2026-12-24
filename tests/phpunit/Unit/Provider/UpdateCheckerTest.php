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

    public function test_enabled_for_release_zip_installs(): void
    {
        $this->add_bundled_vendor();

        $this->assertTrue($this->get_update_checker()->is_enabled());
    }

    public function test_disabled_for_composer_installs(): void
    {
        $this->assertFalse($this->get_update_checker()->is_enabled());
    }

    public function test_disabled_for_git_checkouts(): void
    {
        $this->add_bundled_vendor();
        mkdir($this->directory . '.git');

        $this->assertFalse($this->get_update_checker()->is_enabled());
    }

    public function test_disabled_when_git_updater_is_active(): void
    {
        $this->add_bundled_vendor();

        $update_checker = new class () extends UpdateChecker {
            public const array GIT_UPDATER_CLASSES = [UpdateCheckerTest::class];
        };
        $update_checker->set_plugin($this->get_plugin());

        $this->assertFalse($update_checker->is_enabled());
    }

    public function test_filter_can_enable_update_checker(): void
    {
        Filters\expectApplied('satispress_enable_update_checker')
            ->once()
            ->with(false)
            ->andReturn(true);

        $this->assertTrue($this->get_update_checker()->is_enabled());
    }

    protected function add_bundled_vendor(): void
    {
        mkdir($this->directory . 'vendor');
        touch($this->directory . 'vendor/autoload.php');
    }

    protected function get_update_checker(): UpdateChecker
    {
        $update_checker = new UpdateChecker();
        $update_checker->set_plugin($this->get_plugin());

        return $update_checker;
    }

    protected function get_plugin(): PluginInterface
    {
        $plugin = $this->createMock(PluginInterface::class);
        $plugin->method('get_path')->willReturnCallback(fn(string $path = '') => $this->directory . ltrim($path, '/'));

        return $plugin;
    }
}
