<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Screen;

use TheFrosty\SatisPress\Bootstrap;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Screen\EditUser;
use TheFrosty\Tests\SatisPress\TestCase;
use function do_action;
use function ob_get_clean;
use function ob_start;
use function wp_set_current_user;

/**
 * Tests the API keys section on the profile screen.
 * @package TheFrosty\Tests\SatisPress\Screen
 */
class EditUserTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Capabilities::register();
    }

    public function testShowsApiKeysToUsersWithAccess(): void
    {
        $this->assertStringContainsString('satispress-api-key-manager', $this->renderProfile('administrator'));
    }

    public function testHidesApiKeysFromUsersWithoutAccess(): void
    {
        $this->assertStringNotContainsString('satispress-api-key-manager', $this->renderProfile('subscriber'));
    }

    /**
     * Render the profile screen's sections for a user.
     * @param string $role Role of the user.
     * @return string
     */
    private function renderProfile(string $role): string
    {
        $user = self::factory()->user->create_and_get(['role' => $role]);
        wp_set_current_user($user->ID);

        $screen = self::getContainer()->get(EditUser::class);
        $screen->setPlugin(self::getContainer()->get(Bootstrap::SLUG));
        $screen->addHooks();

        ob_start();
        do_action('load-profile.php');
        do_action('show_user_profile', $user);

        return (string)ob_get_clean();
    }
}
