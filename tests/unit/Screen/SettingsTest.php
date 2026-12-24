<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Screen;

use TheFrosty\SatisPress\Bootstrap;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Screen\Settings;
use TheFrosty\Tests\SatisPress\TestCase;
use function add_filter;
use function apply_filters;
use function array_diff_key;
use function array_keys;
use function do_action;
use function get_option;
use function get_plugin_page_hookname;
use function home_url;
use function html_entity_decode;
use function ob_get_clean;
use function ob_start;
use function remove_all_actions;
use function set_current_screen;
use function update_option;
use function wp_set_current_user;
use const ABSPATH;

/**
 * Tests the settings screen through the hooks WordPress runs for it.
 * @package TheFrosty\Tests\SatisPress\Screen
 */
class SettingsTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        require_once ABSPATH . 'wp-admin/includes/admin.php';
        Capabilities::register();
        // Leave out what WordPress does on these hooks.
        remove_all_actions('admin_init');
        remove_all_actions('admin_menu');

        $settings = self::getContainer()->get(Settings::class);
        $settings->setPlugin(self::getContainer()->get(Bootstrap::SLUG));
        $settings->addHooks();
    }

    public function testAdministratorSeesEveryTab(): void
    {
        $output = $this->renderScreen('administrator');

        foreach (['repository', 'access', 'composer', 'settings'] as $tab) {
            $this->assertStringContainsString("id=\"satispress-{$tab}\"", $output);
        }

        $this->assertStringContainsString('name="satispress[vendor]"', $output);
    }

    public function testOnlyShowsTheTabsThatTheUserCanUse(): void
    {
        add_filter('user_has_cap', static fn(array $caps): array => array_diff_key(
            $caps,
            [Capabilities::VIEW_PACKAGES => true]
        ));
        $output = $this->renderScreen('administrator');

        $this->assertStringNotContainsString('id="satispress-repository"', $output);
        $this->assertStringNotContainsString('id="satispress-composer"', $output);
        $this->assertMatchesRegularExpression('/id="satispress-access"\s+class="satispress-tab-panel is-active"/', $output);
    }

    public function testShowsHowToAddTheRepositoryToAProject(): void
    {
        update_option('permalink_structure', '/%postname%/');
        $output = html_entity_decode($this->renderScreen('administrator'));
        $url = home_url('/satispress/');

        $this->assertStringContainsString("composer config repositories.satispress composer {$url}", $output);
        $this->assertStringContainsString("\"url\": \"{$url}\"", $output);
        $this->assertStringContainsString($url . 'packages.json', $output);
    }

    public function testLinksToTheScreenFromThePluginsScreen(): void
    {
        $this->renderScreen('administrator');
        $filter = 'plugin_action_links_' . self::getContainer()->get(Bootstrap::SLUG)->getBasename();
        $links = apply_filters($filter, ['deactivate' => 'Deactivate']);

        $this->assertSame(['satispress', 'deactivate'], array_keys($links));
        $this->assertStringContainsString('page=satispress', $links['satispress']);

        wp_set_current_user(self::factory()->user->create(['role' => 'editor']));
        $this->assertSame(['Deactivate'], apply_filters($filter, ['Deactivate']));
    }

    public function testVendorIsSanitized(): void
    {
        do_action('admin_init');
        update_option('satispress', ['vendor' => '<b>My Vendor</b>']);

        $this->assertSame('bMyVendorb', get_option('satispress')['vendor']);
    }

    /**
     * Render the screen the way WordPress does.
     * @param string $role Role of the current user.
     * @return string
     */
    private function renderScreen(string $role): string
    {
        wp_set_current_user(self::factory()->user->create(['role' => $role]));
        set_current_screen('dashboard');
        do_action('admin_menu');
        do_action('admin_init');

        ob_start();
        do_action(get_plugin_page_hookname('satispress', 'options-general.php'));

        return (string)ob_get_clean();
    }
}
