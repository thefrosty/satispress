<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Repository;

use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\PackageType\Theme;
use TheFrosty\SatisPress\Repository\Allowlist;
use TheFrosty\Tests\SatisPress\TestCase;
use function add_filter;
use function get_option;
use function remove_all_actions;
use function update_option;

/**
 * @package TheFrosty\Tests\SatisPress\Repository
 */
class AllowlistTest extends TestCase
{
    private Allowlist $allowlist;

    public function setUp(): void
    {
        parent::setUp();

        // Don't archive the packages.
        foreach ([Allowlist::PLUGINS_OPTION_NAME, Allowlist::THEMES_OPTION_NAME] as $option_name) {
            remove_all_actions("add_option_{$option_name}");
            remove_all_actions("update_option_{$option_name}");
        }

        $this->allowlist = new Allowlist();
    }

    public function testAddAndRemove(): void
    {
        $plugin = new Plugin('basic/basic.php', slug: 'basic', is_installed: true);
        $other_plugin = new Plugin('another.php', slug: 'another', is_installed: true);
        $theme = new Theme(slug: 'basic', is_installed: true);

        $this->assertFalse($this->allowlist->contains($plugin));

        $this->allowlist->add($plugin);
        $this->allowlist->add($other_plugin);
        $this->allowlist->add($plugin);

        $this->assertTrue($this->allowlist->contains($plugin));
        $this->assertFalse($this->allowlist->contains($theme));
        $this->assertSame(['another.php', 'basic/basic.php'], get_option(Allowlist::PLUGINS_OPTION_NAME));

        $this->allowlist->add($theme);
        $this->allowlist->remove($plugin);

        $this->assertFalse($this->allowlist->contains($plugin));
        $this->assertSame(['another.php'], get_option(Allowlist::PLUGINS_OPTION_NAME));
        $this->assertSame(['basic'], get_option(Allowlist::THEMES_OPTION_NAME));
    }

    public function testFilterCanAddPackages(): void
    {
        add_filter('satispress_plugins', static fn(array $plugins): array => [...$plugins, 'basic/basic.php']);
        $plugin = new Plugin('basic/basic.php', slug: 'basic', is_installed: true);

        $this->assertTrue($this->allowlist->contains($plugin));

        // The filter's packages aren't saved.
        $this->allowlist->add(new Plugin('another.php', slug: 'another', is_installed: true));
        $this->assertSame(['another.php'], get_option(Allowlist::PLUGINS_OPTION_NAME));
    }

    public function testOnlyHasInstalledPluginsAndThemes(): void
    {
        update_option(Allowlist::THEMES_OPTION_NAME, ['download']);
        $package = new Theme(slug: 'download', type: 'theme');

        $this->assertFalse($this->allowlist->supports($package));
        $this->assertFalse($this->allowlist->contains($package));
    }
}
