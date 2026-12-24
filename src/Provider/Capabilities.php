<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\SatisPress\Capabilities as Caps;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;

/**
 * Gives access to each package to the users who have access to all of them.
 * @package TheFrosty\SatisPress\Provider
 */
class Capabilities extends AbstractHookProvider
{
    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addFilter('map_meta_cap', [$this, 'mapMetaCap'], 10, 2);
    }

    /**
     * Map the capabilities for one package to the ones that roles can have.
     * @param mixed $caps Capabilities the user needs.
     * @param mixed $cap Capability that's checked.
     * @return mixed
     */
    protected function mapMetaCap(mixed $caps, mixed $cap): mixed
    {
        return match ($cap) {
            Caps::DOWNLOAD_PACKAGE => [Caps::DOWNLOAD_PACKAGES],
            Caps::VIEW_PACKAGE => [Caps::VIEW_PACKAGES],
            default => $caps,
        };
    }
}
