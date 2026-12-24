<?php
/**
 * Members plugin integration.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Integration;

use TheFrosty\SatisPress\Capabilities;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function esc_html__;
use function members_register_cap;
use function members_register_cap_group;

/**
 * Members plugin integration provider class.
 *
 * @since 0.3.0
 */
class Members extends AbstractHookProvider
{
    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function addHooks(): void
    {
        $this->addAction('members_register_cap_groups', [$this, 'registerCapabilityGroup']);
        $this->addAction('members_register_caps', [$this, 'registerCapabilities']);
    }

    /**
     * Register a capability group for the Members plugin.
     *
     * @since 0.3.0
     *
     * @link https://wordpress.org/plugins/members/
     */
    protected function registerCapabilityGroup(): void
    {
        members_register_cap_group(
            'satispress',
            [
                'label' => esc_html__('SatisPress', 'satispress'),
                'caps' => [],
                'icon' => 'dashicons-admin-generic',
                'priority' => 50,
            ]
        );
    }

    /**
     * Register capabilities for the Members plugin.
     *
     * @since 0.3.0
     *
     * @link https://wordpress.org/plugins/members/
     */
    protected function registerCapabilities(): void
    {
        members_register_cap(
            Capabilities::DOWNLOAD_PACKAGES,
            [
                'label' => esc_html__('Download Packages', 'satispress'),
                'group' => 'satispress',
            ]
        );

        members_register_cap(
            Capabilities::VIEW_PACKAGES,
            [
                'label' => esc_html__('View Packages', 'satispress'),
                'group' => 'satispress',
            ]
        );

        members_register_cap(
            Capabilities::MANAGE_OPTIONS,
            [
                'label' => esc_html__('Manage Options', 'satispress'),
                'group' => 'satispress',
            ]
        );
    }
}
