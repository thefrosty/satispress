<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use function get_role;

/**
 * SatisPress' capabilities.
 * @package TheFrosty\SatisPress
 */
final class Capabilities
{
    /**
     * Download one package. Checked with the package and the release, and given to users with `DOWNLOAD_PACKAGES`.
     */
    public const string DOWNLOAD_PACKAGE = 'satispress_download_package';

    /**
     * Download packages.
     */
    public const string DOWNLOAD_PACKAGES = 'satispress_download_packages';

    /**
     * Change the settings, the managed packages and API keys.
     */
    public const string MANAGE_OPTIONS = 'satispress_manage_options';

    /**
     * See one package. Checked with the package and the release, and given to users with `VIEW_PACKAGES`.
     */
    public const string VIEW_PACKAGE = 'satispress_view_package';

    /**
     * See packages.
     */
    public const string VIEW_PACKAGES = 'satispress_view_packages';

    /**
     * Give the capabilities to administrators.
     */
    public static function register(): void
    {
        // Unlike WP_Roles::add_cap(), this also updates the role for the rest of the current request.
        $role = get_role('administrator');

        foreach ([self::DOWNLOAD_PACKAGES, self::VIEW_PACKAGES, self::MANAGE_OPTIONS] as $capability) {
            $role?->add_cap($capability);
        }
    }
}
