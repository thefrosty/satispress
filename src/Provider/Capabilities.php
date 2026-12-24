<?php
/**
 * Capabilities provider.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\SatisPress\Capabilities as Caps;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;

/**
 * Capabilities provider class.
 *
 * @since 0.3.0
 */
class Capabilities extends AbstractHookProvider
{
    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function addHooks(): void
    {
        $this->addFilter('map_meta_cap', [$this, 'mapMetaCap'], 10, 4);
    }

    /**
     * Map meta capabilities to primitive capabilities.
     *
     * @since 0.3.0
     *
     * @param array $caps Returns the user's actual capabilities.
     * @param string $cap Capability name.
     * @return array
     */
    protected function mapMetaCap(array $caps, string $cap): array
    {
        $caps = match ($cap) {
            Caps::DOWNLOAD_PACKAGE => [Caps::DOWNLOAD_PACKAGES],
            Caps::VIEW_PACKAGE => [Caps::VIEW_PACKAGES],
            default => $caps,
        };

        return $caps;
    }
}
