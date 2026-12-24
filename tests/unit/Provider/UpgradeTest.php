<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Authentication\ApiKey\ApiKey;
use TheFrosty\SatisPress\Authentication\ApiKey\Repository;
use TheFrosty\SatisPress\Htaccess;
use TheFrosty\SatisPress\Provider\RewriteRules;
use TheFrosty\SatisPress\Provider\Upgrade;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\Tests\SatisPress\TestCase;
use function add_user_meta;
use function file_put_contents;
use function get_option;
use function get_user_meta;
use function implode;
use function mkdir;
use function update_option;
use const TheFrosty\SatisPress\VERSION;

class UpgradeTest extends TestCase
{
    const PREVIOUS_VERSION = '3.0.0';

    protected string $directory;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = $this->createDirectory() . '/satispress';
        update_option(Upgrade::VERSION_OPTION_NAME, self::PREVIOUS_VERSION);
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

    public function testUpgradeHashesApiKeys(): void
    {
        $user = self::factory()->user->create_and_get();
        add_user_meta($user->ID, Repository::LEGACY_META_PREFIX . 'token', ['name' => 'Server']);

        $htaccess = $this->createStub(Htaccess::class);
        $htaccess->method('getFile')->willReturn($this->directory . '/.htaccess');
        $this->getUpgrade($htaccess)->maybeUpgrade();

        $this->assertSame('', get_user_meta($user->ID, Repository::LEGACY_META_PREFIX . 'token', true));
        $this->assertSame(
            'Server',
            get_user_meta($user->ID, Repository::META_PREFIX . ApiKey::createId('token'), true)['name']
        );
    }

    public function testUpgradeRunsOnce(): void
    {
        update_option(RewriteRules::FLUSH_OPTION_NAME, RewriteRules::FLUSH_NO);
        $htaccess = $this->createMock(Htaccess::class);
        $htaccess->method('getFile')->willReturn($this->directory . '/.htaccess');
        $htaccess->expects($this->once())->method('save');

        $upgrade = $this->getUpgrade($htaccess);
        $upgrade->maybeUpgrade();
        $upgrade->maybeUpgrade();

        $this->assertSame(VERSION, get_option(Upgrade::VERSION_OPTION_NAME));
        $this->assertSame(RewriteRules::FLUSH_YES, get_option(RewriteRules::FLUSH_OPTION_NAME));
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
            new Repository($GLOBALS['wpdb']),
            new NullLogger()
        );
    }
}
