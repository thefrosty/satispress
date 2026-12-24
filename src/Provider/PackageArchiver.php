<?php
/**
 * Package archiver.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Cedaro\WP\Plugin\AbstractHookProvider;
use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Exception\SatispressException;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\VersionSanitizer;
use function add_action;
use function add_filter;
use function array_diff;
use function compact;
use function current_filter;
use function dirname;
use function is_array;
use function is_scalar;

/**
 * Package archiver class.
 *
 * @since 0.3.0
 */
class PackageArchiver extends AbstractHookProvider
{
    /**
     * Logger.
     *
     * @var LoggerInterface
     */
    protected LoggerInterface $logger;

    /**
     * Installed packages repository.
     *
     * @var PackageRepository
     */
    protected PackageRepository $packages;

    /**
     * Release manager.
     *
     * @var ReleaseManager
     */
    protected ReleaseManager $release_manager;

    /**
     * Managed packages repository.
     *
     * @var PackageRepository
     */
    protected PackageRepository $managed_packages;

    /**
     * Whether SatisPress itself was upgraded in the current request.
     *
     * @var bool
     */
    protected bool $is_upgrading_self = false;

    /**
     * Constructor.
     *
     * @since 0.3.0
     *
     * @param PackageRepository $packages Installed packages repository.
     * @param PackageRepository $managed_packages Managed packages repository.
     * @param ReleaseManager $release_manager Release manager.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(
        PackageRepository $packages,
        PackageRepository $managed_packages,
        ReleaseManager $release_manager,
        LoggerInterface $logger
    ) {
        $this->packages = $packages;
        $this->managed_packages = $managed_packages;
        $this->release_manager = $release_manager;
        $this->logger = $logger;
    }

    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function register_hooks(): void
    {
        add_action('add_option_satispress_plugins', [$this, 'archive_on_option_add'], 10, 2);
        add_action('add_option_satispress_themes', [$this, 'archive_on_option_add'], 10, 2);
        add_action('update_option_satispress_plugins', [$this, 'archive_on_option_update'], 10, 3);
        add_action('update_option_satispress_themes', [$this, 'archive_on_option_update'], 10, 3);
        add_filter('pre_set_site_transient_update_plugins', [$this, 'archive_updates'], 9999);
        add_filter('pre_set_site_transient_update_themes', [$this, 'archive_updates'], 9999);
        add_filter('upgrader_post_install', [$this, 'archive_on_upgrade'], 10, 3);
    }

    /**
     * Archive packages when they're added to the allowlist.
     *
     * Archiving packages when they're added helps ensure a checksum can
     * be included in packages.json.
     *
     * @since 0.3.0
     *
     * @param string $option_name Option name.
     * @param array $value Value.
     */
    public function archive_on_option_add(string $option_name, $value): void
    {
        if (empty($value) || !is_array($value)) {
            return;
        }

        $type = $option_name === 'satispress_plugins' ? 'plugin' : 'theme';
        $this->archive_packages($value, $type);
    }

    /**
     * Archive packages when they're added to the allowlist.
     *
     * Archiving packages when they're added helps ensure a checksum can
     * be included in packages.json.
     *
     * @since 0.3.0
     *
     * @param array $old_value Old value.
     * @param array $value New value.
     * @param string $option_name Option name.
     */
    public function archive_on_option_update($old_value, $value, string $option_name): void
    {
        $slugs = array_diff((array)$value, (array)$old_value);

        if (empty($slugs)) {
            return;
        }

        $type = $option_name === 'satispress_plugins' ? 'plugin' : 'theme';
        $this->archive_packages($slugs, $type);
    }

    /**
     * Archive updates as they become available.
     *
     * @since 0.3.0
     *
     * @param object $value Update transient value.
     * @return mixed
     */
    public function archive_updates($value): mixed
    {
        if ($this->is_upgrading_self || empty($value->response)) {
            return $value;
        }

        $type = current_filter() === 'pre_set_site_transient_update_plugins' ? 'plugin' : 'theme';

        // The $id will be a theme slug or the plugin file.
        foreach ($value->response as $slug => $update_data) {
            // Plugin data is stored as an object. Coerce to an array.
            $update_data = (array)$update_data;
            $version = $update_data['new_version'] ?? null;
            $source_url = $update_data['package'] ?? null;

            // Bail if a version or URL isn't available. Third-party updaters
            // can add incomplete rows to the update transients.
            if (!is_scalar($version) || !is_scalar($source_url) || (string)$source_url === '') {
                continue;
            }

            $version = VersionSanitizer::sanitize((string)$version);
            if ($version === '') {
                continue;
            }

            $args = [
                'slug' => (string)$slug,
                'type' => $type,
            ];

            // Bail if the package isn't in the allowlist.
            if (!$this->managed_packages->contains($args)) {
                continue;
            }

            $package = $this->packages->first_where($args);
            if (!$package instanceof Package) {
                continue;
            }

            try {
                $this->release_manager->archive(new Release($package, $version, (string)$source_url));
            } catch (SatispressException $e) {
                $this->logger->error(
                    'Error archiving update for {package}.',
                    [
                        'exception' => $e,
                        'package' => $package->get_name(),
                        'version' => $version,
                    ]
                );
            }
        }

        return $value;
    }

    /**
     * Archive a package when upgrading through the admin panel UI.
     *
     * @since 0.6.0
     *
     * @param bool|WP_Error $result Installation result.
     * @param array $hook_extra Extra arguments passed to hooked filters.
     * @param array $data Installation result data.
     * @return mixed
     */
    public function archive_on_upgrade($result, array $hook_extra, array $data): mixed
    {
        // When SatisPress replaces its own files, this request keeps running
        // the previous version's code while autoloading classes from the new
        // files. Mixing the two can fatal (e.g. a new class calling a function
        // the old src/functions.php doesn't define), so skip archiving for the
        // rest of the request; the next request runs only the new code.
        if ($this->is_satispress_upgrade($hook_extra, $data)) {
            $this->is_upgrading_self = true;
            return $result;
        }

        $type = $hook_extra['type'] ?? '';

        // Determine the type from the the extra info.
        if (empty($type) && isset($hook_extra['plugin'])) {
            $type = 'plugin';
        } elseif (empty($type) && isset($hook_extra['theme'])) {
            $type = 'theme';
        }

        $slug = $data['destination_name'] ?? '';
        $args = compact('slug', 'type');

        if ($this->managed_packages->contains($args)) {
            $this->archive_package($slug, $type);
        }

        return $result;
    }

    /**
     * Archive a list of packages.
     *
     * @since 0.3.0
     *
     * @param array $slugs Array of package slugs.
     * @param string $type Type of packages.
     */
    protected function archive_packages(array $slugs, string $type): void
    {
        foreach ($slugs as $slug) {
            $this->archive_package($slug, $type);
        }
    }

    /**
     * Whether an upgrader is installing SatisPress itself.
     *
     * @since 4.0.1
     *
     * @param array $hook_extra Extra arguments passed to hooked filters.
     * @param array $data Installation result data.
     * @return bool
     */
    protected function is_satispress_upgrade(array $hook_extra, array $data): bool
    {
        $basename = $this->plugin->get_basename();

        if (isset($hook_extra['plugin'])) {
            return $basename === $hook_extra['plugin'];
        }

        // Uploaded zips ("Replace current with uploaded") only report the
        // destination directory.
        return ( $hook_extra['type'] ?? '' ) === 'plugin'
            && dirname($basename) === ( $data['destination_name'] ?? '' );
    }

    /**
     * Archive a package.
     *
     * @since 0.3.0
     *
     * @param string $slug Package slug.
     * @param string $type Type of package.
     */
    protected function archive_package(string $slug, string $type): void
    {
        $package = $this->packages->first_where(compact('slug', 'type'));

        // The package may have been removed since it was added to the option.
        if (!$package instanceof Package || !$package->is_installed()) {
            return;
        }

        try {
            $this->release_manager->archive($package->get_installed_release());
            $this->release_manager->archive($package->get_latest_release());
        } catch (SatispressException $e) {
            $this->logger->error(
                'Error archiving {package}.',
                [
                    'exception' => $e,
                    'package' => $package->get_name(),
                ]
            );
        }
    }
}
