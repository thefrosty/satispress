<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Screen;

use TheFrosty\SatisPress\Bootstrap;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Screen\Settings;
use TheFrosty\Tests\SatisPress\TestCase;
use function do_action;
use function get_option;
use function get_plugin_page_hookname;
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
