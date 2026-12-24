<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Screen;

use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\Provider\AdminAssets;
use function current_user_can;
use function esc_html_e;
use function get_current_user_id;
use function user_can;
use function wp_enqueue_style;

/**
 * Adds API keys to the screens that edit a user.
 * @package TheFrosty\SatisPress\Screen
 */
class EditUser extends AbstractScreen
{
    /**
     * EditUser constructor.
     * @param Request $request Current request.
     */
    public function __construct(private readonly Request $request)
    {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('load-profile.php', [$this, 'loadScreen']);
        $this->addAction('load-user-edit.php', [$this, 'loadScreen']);
    }

    /**
     * Add the section if the current user can manage API keys, and the edited user can use them.
     */
    protected function loadScreen(): void
    {
        $user_id = $this->getEditedUserId();

        if (!current_user_can(Capabilities::MANAGE_OPTIONS) || !$this->canUseApiKeys($user_id)) {
            return;
        }

        $this->addAction('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        $this->addAction('edit_user_profile', [$this, 'renderApiKeysSection']);
        $this->addAction('show_user_profile', [$this, 'renderApiKeysSection']);
    }

    /**
     * Enqueue the scripts and styles.
     */
    protected function enqueueAssets(): void
    {
        $user_id = $this->getEditedUserId();

        wp_enqueue_style(AdminAssets::ADMIN_STYLE);
        $this->enqueueApiKeyManager($user_id, false);
        $this->preloadRestData(['/satispress/v1/apikeys?user=' . $user_id]);
    }

    /**
     * Render the section.
     */
    protected function renderApiKeysSection(): void
    {
        ?>
        <h2><?php esc_html_e('SatisPress API Keys', 'satispress'); ?></h2>
        <div id="satispress-api-key-manager"></div>
        <?php
    }

    /**
     * Whether a user can view or download packages.
     * @param int $user_id User ID.
     * @return bool
     */
    private function canUseApiKeys(int $user_id): bool
    {
        return user_can($user_id, Capabilities::DOWNLOAD_PACKAGES) || user_can($user_id, Capabilities::VIEW_PACKAGES);
    }

    /**
     * Get the ID of the user being edited. The profile screen has no `user_id` parameter.
     * @return int
     */
    private function getEditedUserId(): int
    {
        return (int)($this->request->get_query_params()['user_id'] ?? 0) ?: get_current_user_id();
    }
}
