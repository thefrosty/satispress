<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\SatisPress\Transformer\ComposerPackageTransformer;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function get_option;
use function is_array;

/**
 * Uses the vendor from the settings in Composer package names.
 * @package TheFrosty\SatisPress\Provider
 */
class CustomVendor extends AbstractHookProvider
{
    /**
     * Option with SatisPress' settings.
     */
    final public const string OPTION_NAME = 'satispress';

    /**
     * Setting with the vendor.
     */
    final public const string SETTING_VENDOR = 'vendor';

    /**
     * Get the vendor from the settings.
     * @return string Empty if there's none.
     */
    public static function getVendor(): string
    {
        $settings = get_option(self::OPTION_NAME);

        return is_array($settings) ? (string)($settings[self::SETTING_VENDOR] ?? '') : '';
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addFilter(ComposerPackageTransformer::FILTER_VENDOR, [$this, 'filterVendor'], 5);
    }

    /**
     * Use the vendor from the settings, if there's one.
     * @param mixed $vendor Vendor.
     * @return mixed
     */
    protected function filterVendor(mixed $vendor): mixed
    {
        return self::getVendor() ?: $vendor;
    }
}
