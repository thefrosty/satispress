<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Integration;

use TheFrosty\SatisPress\Capabilities;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function __;
use function members_register_cap;
use function members_register_cap_group;

/**
 * Adds SatisPress' capabilities to the Members plugin.
 * @package TheFrosty\SatisPress\Integration
 * @link https://wordpress.org/plugins/members/
 */
class Members extends AbstractHookProvider
{
    /**
     * Name of the capability group.
     */
    private const string GROUP = 'satispress';

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('members_register_cap_groups', [$this, 'registerCapabilityGroup']);
        $this->addAction('members_register_caps', [$this, 'registerCapabilities']);
    }

    /**
     * Register the capability group.
     */
    protected function registerCapabilityGroup(): void
    {
        members_register_cap_group(self::GROUP, [
            'label' => __('SatisPress', 'satispress'),
            'caps' => [],
            'icon' => 'dashicons-admin-generic',
            'priority' => 50,
        ]);
    }

    /**
     * Register the capabilities.
     */
    protected function registerCapabilities(): void
    {
        $labels = [
            Capabilities::DOWNLOAD_PACKAGES => __('Download Packages', 'satispress'),
            Capabilities::VIEW_PACKAGES => __('View Packages', 'satispress'),
            Capabilities::MANAGE_OPTIONS => __('Manage Options', 'satispress'),
        ];

        foreach ($labels as $capability => $label) {
            members_register_cap($capability, ['label' => $label, 'group' => self::GROUP]);
        }
    }
}
