<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use TheFrosty\SatisPress\Provider\UpdateChecker;
use TheFrosty\Tests\SatisPress\TestCase;
use TheFrosty\WpUtilities\Plugin\Plugin;
use TheFrosty\WpUtilities\Plugin\PluginInterface;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginAutoUpdates;
use function add_filter;
use function apply_filters;
use function mkdir;
use function touch;

class UpdateCheckerTest extends TestCase
{
    protected string $directory;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = $this->createDirectory() . '/';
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
        $update_checker->setPlugin($this->getPlugin());

        $this->assertFalse($update_checker->isEnabled());
    }

    public function testFilterCanEnableUpdateChecker(): void
    {
        add_filter('satispress_enable_update_checker', '__return_true');

        $this->assertTrue($this->getUpdateChecker()->isEnabled());
    }

    public function testExplainsThatComposerInstallsHaveNoAutoUpdates(): void
    {
        $update_checker = $this->getUpdateChecker();
        $update_checker->addHooks();
        $filter = DisablePluginAutoUpdates::TAG_SETTING_TEXT;

        $this->assertSame(
            'Updates are managed with Composer.',
            apply_filters($filter, 'Default', $update_checker->getPlugin())
        );
        $this->assertSame('Default', apply_filters($filter, 'Default', new Plugin()));
    }

    protected function addBundledVendor(): void
    {
        mkdir($this->directory . 'vendor');
        touch($this->directory . 'vendor/autoload.php');
    }

    protected function getUpdateChecker(): UpdateChecker
    {
        $update_checker = new UpdateChecker();
        $update_checker->setPlugin($this->getPlugin());

        return $update_checker;
    }

    protected function getPlugin(): PluginInterface
    {
        return new Plugin()->setDirectory($this->directory);
    }
}
