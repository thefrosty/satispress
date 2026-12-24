<?php
/**
 * Edit User screen provider.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Screen;

use TheFrosty\SatisPress\Authentication\ApiKey\ApiKeyRepository;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_User;
use function esc_attr;
use function esc_html__;
use function printf;
use function TheFrosty\SatisPress\get_edited_user_id;
use function TheFrosty\SatisPress\preload_rest_data;
use function user_can;
use function wp_enqueue_script;
use function wp_enqueue_style;
use function wp_localize_script;

/**
 * Edit User screen provider class.
 *
 * @since 0.3.0
 */
class EditUser extends AbstractHookProvider
{
    /**
     * API Key repository.
     *
     * @var ApiKeyRepository
     */
    protected ApiKeyRepository $api_keys;

    /**
     * Create the setting screen.
     *
     * @param ApiKeyRepository $api_keys API Key repository.
     */
    public function __construct(ApiKeyRepository $api_keys)
    {
        $this->api_keys = $api_keys;
    }

    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function addHooks(): void
    {
        $user_id = get_edited_user_id();

        // Only load the screen for users that can view or download packages.
        if (
            !user_can($user_id, Capabilities::DOWNLOAD_PACKAGES)
            && !user_can($user_id, Capabilities::VIEW_PACKAGES)
        ) {
            return;
        }

        $this->addAction('load-profile.php', [$this, 'loadScreen']);
        $this->addAction('load-user-edit.php', [$this, 'loadScreen']);
    }

    /**
     * Set up the screen.
     *
     * @since 0.3.0
     */
    protected function loadScreen(): void
    {
        $this->addAction('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        $this->addAction('edit_user_profile', [$this, 'renderApiKeysSection']);
        $this->addAction('show_user_profile', [$this, 'renderApiKeysSection']);
    }

    /**
     * Enqueue assets.
     *
     * @since 0.3.0
     */
    protected function enqueueAssets(): void
    {
        wp_enqueue_script('satispress-admin');
        wp_enqueue_style('satispress-admin');

        wp_enqueue_script('satispress-access');

        wp_localize_script(
            'satispress-access',
            '_satispressAccessData',
            [
                'editedUserId' => get_edited_user_id(),
            ]
        );

        preload_rest_data(
            [
                '/satispress/v1/apikeys?user=' . get_edited_user_id(),
            ]
        );
    }

    /**
     * Display the API Keys section.
     *
     * @param WP_User $user WordPress user instance.
     */
    protected function renderApiKeysSection(WP_User $user): void
    {
        printf('<h2>%s</h2>', esc_html__('SatisPress API Keys', 'satispress'));
        printf('<div id="satispress-api-key-manager" data-user-id="%s"></div>', esc_attr($user->ID));
    }
}
