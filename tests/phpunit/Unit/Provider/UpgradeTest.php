<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Provider;

use Brain\Monkey\Functions;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Htaccess;
use TheFrosty\SatisPress\Provider\Upgrade;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function define;
use function defined;
use function file_put_contents;
use function implode;
use function is_dir;
use function mkdir;
use function rmdir;
use function rtrim;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

class UpgradeTest extends TestCase
{
    const PREVIOUS_VERSION = '3.0.0';

    protected string $directory;

    public function setUp(): void
    {
        parent::setUp();

        if (!defined('TheFrosty\SatisPress\VERSION')) {
            define('TheFrosty\SatisPress\VERSION', '4.0.0');
        }

        $this->directory = sys_get_temp_dir() . '/satispress-upgrade-' . uniqid();

        Functions\when('get_option')->justReturn(self::PREVIOUS_VERSION);
        Functions\when('update_option')->justReturn(true);
        Functions\when('trailingslashit')->alias(static fn($path) => rtrim($path, '/') . '/');
        Functions\when('wp_mkdir_p')->alias(static fn($path) => is_dir($path) || mkdir($path, 0777, true));
    }

    public function tearDown(): void
    {
        foreach ([$this->directory . '/packages/index.php', $this->directory . '/index.php'] as $file) {
            @unlink($file);
        }

        @rmdir($this->directory . '/packages');
        @rmdir($this->directory);

        parent::tearDown();
    }

    public function testUpgradeProtectsStorage(): void
    {
        $htaccess = $this->createMock(Htaccess::class);
        $htaccess->method('getFile')->willReturn($this->directory . '/.htaccess');
        $htaccess->expects($this->once())->method('addRules')->with(Upgrade::HTACCESS_RULES);
        $htaccess->expects($this->once())->method('save');

        $this->getUpgrade($htaccess)->maybeUpgrade();

        $this->assertStringEqualsFile($this->directory . '/index.php', Upgrade::INDEX_FILE_CONTENTS);
        $this->assertStringEqualsFile($this->directory . '/packages/index.php', Upgrade::INDEX_FILE_CONTENTS);
    }

    public function testExistingIndexFileIsNotOverwritten(): void
    {
        mkdir($this->directory . '/packages', 0777, true);
        file_put_contents($this->directory . '/index.php', 'custom');

        $htaccess = $this->createMock(Htaccess::class);
        $htaccess->method('getFile')->willReturn($this->directory . '/.htaccess');

        $this->getUpgrade($htaccess)->maybeUpgrade();

        $this->assertStringEqualsFile($this->directory . '/index.php', 'custom');
    }

    public function testHtaccessRulesSupportApache22And24(): void
    {
        $rules = implode("\n", Upgrade::HTACCESS_RULES);

        $this->assertStringContainsString('Require all denied', $rules);
        $this->assertStringContainsString('Deny from all', $rules);
        $this->assertStringContainsString('<IfModule mod_authz_core.c>', $rules);
    }

    protected function getUpgrade(Htaccess $htaccess): Upgrade
    {
        $release_manager = $this->getMockBuilder(ReleaseManager::class)
            ->disableOriginalConstructor()
            ->getMock();

        return new Upgrade(
            $this->createMock(PackageRepository::class),
            $release_manager,
            new Local($this->directory . '/packages/'),
            $htaccess,
            new NullLogger()
        );
    }
}
