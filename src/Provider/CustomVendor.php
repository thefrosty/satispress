<?php
/**
 * Custom vendor provider.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function get_option;

/**
 * Custom vendor provider class.
 *
 * @since 0.3.0
 */
class CustomVendor extends AbstractHookProvider
{
    /**
     * Register hooks.
     */
    public function addHooks(): void
    {
        $this->addFilter('satispress_vendor', [$this, 'filterVendor'], 5);
    }

    /**
     * Update the vendor string based on the vendor setting value.
     *
     * @since 0.3.0
     *
     * @param string $vendor Vendor string.
     * @return string
     */
    protected function filterVendor(string $vendor): string
    {
        $option = get_option('satispress');
        if (!empty($option['vendor'])) {
            $vendor = $option['vendor'];
        }

        return $vendor;
    }
}
