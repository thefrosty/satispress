<?php
/**
 * Upgrade routines.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Cedaro\WP\Plugin\AbstractHookProvider;
use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\SatispressException;
use TheFrosty\SatisPress\Htaccess;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\SatisPress\Storage\Storage;
use function add_action;
use function basename;
use function dirname;
use function file_exists;
use function file_put_contents;
use function get_option;
use function rename;
use function strtok;
use function trailingslashit;
use function update_option;
use function version_compare;
use function wp_mkdir_p;
use function wp_upload_dir;
use const TheFrosty\SatisPress\VERSION;

/**
 * Class for upgrade routines.
 *
 * @since 0.3.0
 */
class Upgrade extends AbstractHookProvider
{
    /**
     * Version option name.
     */
    final public const string VERSION_OPTION_NAME = 'satispress_version';

    /**
     * Rules that deny direct access to the storage directory on Apache 2.2 and 2.4.
     */
    final public const array HTACCESS_RULES = [
        '<IfModule mod_authz_core.c>',
        '	Require all denied',
        '</IfModule>',
        '<IfModule !mod_authz_core.c>',
        '	Order deny,allow',
        '	Deny from all',
        '</IfModule>',
    ];

    /**
     * Contents of the index files that prevent directory listings.
     */
    final public const string INDEX_FILE_CONTENTS = "<?php\n// Silence is golden.\n";

    /**
     * Htaccess handler.
     *
     * @var Htaccess
     */
    protected Htaccess $htaccess;

    /**
     * Logger.
     *
     * @var LoggerInterface
     */
    protected LoggerInterface $logger;

    /**
     * Release manager.
     *
     * @var ReleaseManager
     */
    protected ReleaseManager $release_manager;

    /**
     * Package repository.
     *
     * @var PackageRepository
     */
    protected PackageRepository $repository;

    /**
     * Storage service.
     *
     * @var Storage
     */
    protected Storage $storage;

    /**
     * Constructor.
     *
     * @since 0.3.0
     *
     * @param PackageRepository $repository Package repository.
     * @param ReleaseManager $release_manager Release manager.
     * @param Storage $storage Storage service.
     * @param Htaccess $htaccess Htaccess handler.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(
        PackageRepository $repository,
        ReleaseManager $release_manager,
        Storage $storage,
        Htaccess $htaccess,
        LoggerInterface $logger
    ) {
        $this->htaccess = $htaccess;
        $this->repository = $repository;
        $this->release_manager = $release_manager;
        $this->storage = $storage;
        $this->logger = $logger;
    }

    /**
     * Register hooks.
     *
     * @since 0.3.0
     */
    public function register_hooks(): void
    {
        add_action('admin_init', [$this, 'maybe_upgrade']);
    }

    /**
     * Upgrade when the database version is outdated.
     *
     * @since 0.3.0
     */
    public function maybe_upgrade(): void
    {
        $saved_version = get_option(self::VERSION_OPTION_NAME, '0');

        if (version_compare($saved_version, '0.3.0-dev1', '<')) {
            Capabilities::register();
            $this->setup_storage();
            $this->cache_packages();
        }

        if (version_compare($saved_version, VERSION, '<')) {
            // Refresh storage protection in case the rules changed.
            $this->protect_storage();

            // Pick up rewrite rules added in new versions.
            update_option('satispress_flush_rewrite_rules', 'yes');
            update_option(self::VERSION_OPTION_NAME, VERSION);
        }
    }

    /**
     * Cache existing packages.
     *
     * If any packages are already managed before upgrading to 0.3.0, cache
     * them so checksums can be generated for packages.json.
     *
     * @since 0.3.0
     */
    protected function cache_packages(): void
    {
        foreach ($this->repository->all() as $package) {
            if (!$package->is_installed()) {
                continue;
            }

            try {
                $this->release_manager->archive($package->get_installed_release());
                $this->release_manager->archive($package->get_latest_release());
            } catch (SatispressException $e) {
                $this->logger->error(
                    'Error archiving {package} during upgrade.',
                    [
                        'exception' => $e,
                        'package' => $package->get_name(),
                    ]
                );
            }
        }
    }

    /**
     * Set up the local storage provider.
     *
     * Creates the cache path if it doesn't exist and adds an .htaccess file to
     * prevent HTTP access on Apache.
     *
     * @since 0.3.0
     */
    protected function setup_storage(): void
    {
        if (!$this->storage instanceof Local) {
            return;
        }

        $base_directory = $this->storage->get_base_directory();

        $this->rename_existing_directory($base_directory);
        $this->move_packages_into_subdirectory($base_directory);
    }

    /**
     * Deny direct access to the storage directory.
     *
     * Writes .htaccess rules for Apache and index.php files to prevent
     * directory listings on servers that ignore .htaccess. Other servers, like
     * nginx, need their own rules; see docs/security.md.
     *
     * @since 4.0.0
     */
    protected function protect_storage(): void
    {
        if (!$this->storage instanceof Local) {
            return;
        }

        $base_directory = $this->storage->get_base_directory();

        if (!wp_mkdir_p($base_directory)) {
            return;
        }

        $this->htaccess->add_rules(self::HTACCESS_RULES);
        $this->htaccess->save();

        $directories = [
            dirname($this->htaccess->get_file()),
            $base_directory,
        ];

        foreach ($directories as $directory) {
            $index_file = trailingslashit($directory) . 'index.php';

            if (!file_exists($index_file)) {
                file_put_contents($index_file, self::INDEX_FILE_CONTENTS);
            }
        }
    }

    /**
     * Rename the old cache directory.
     *
     * The new directory contains a random suffix.
     *
     * @since 0.3.0
     *
     * @param string $directory New directory.
     */
    protected function rename_existing_directory($directory): void
    {
        $upload_config = wp_upload_dir();
        $old_path = $upload_config['basedir'] . '/satispress';

        if (!file_exists($old_path)) {
            return;
        }

        wp_mkdir_p(dirname($directory));
        rename($old_path, $directory);
    }

    /**
     * Move packages into a subdirectory of the working directory.
     *
     * Prior to 0.3.0-dev1, packages were stored directly in the working
     * directory. Upgrade::rename_existing_directory() should handle most cases,
     * but this provides support for anyone that was running 0.3.0-dev.
     *
     * @since 0.3.0
     *
     * @param string $directory New directory.
     */
    protected function move_packages_into_subdirectory($directory): void
    {
        if (file_exists($directory)) {
            return;
        }

        $old_path = dirname($directory);

        // If a /satispress-XXXX working directory exists, but the /packages
        // subdirectory doesn't, rename it to /satispress-XXXX/packages.
        if (file_exists($old_path) && strtok(basename($old_path), '-') === 'satispress') {
            $tmpfname = dirname($old_path) . '/satispress-packages';
            rename($old_path, $tmpfname);
            wp_mkdir_p(dirname($directory));
            rename($tmpfname, $directory);
        }
    }
}
