<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Authentication\ApiKey\ApiKeyRepository;
use TheFrosty\SatisPress\Authentication\ApiKey\Repository;
use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Exception\SatispressException;
use TheFrosty\SatisPress\Htaccess;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Storage\Local;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function dirname;
use function file_exists;
use function file_put_contents;
use function get_option;
use function trailingslashit;
use function update_option;
use function version_compare;
use function wp_mkdir_p;
use const TheFrosty\SatisPress\VERSION;

/**
 * Sets SatisPress up after it's installed or updated.
 *
 * It runs on the first request after that, because updates through WP-CLI, Composer or a deployment don't need anyone
 * to open the dashboard.
 * @package TheFrosty\SatisPress\Provider
 */
class Upgrade extends AbstractHookProvider
{
    /**
     * Rules that keep Apache 2.2 and 2.4 from serving the archives.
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
     * Contents of the files that keep servers from listing the archives.
     */
    final public const string INDEX_FILE_CONTENTS = "<?php\n// Silence is golden.\n";

    /**
     * Option with the version SatisPress was last set up for.
     */
    final public const string VERSION_OPTION_NAME = 'satispress_version';

    /**
     * Value of the option before SatisPress is set up.
     */
    private const string VERSION_NONE = '0';

    /**
     * Upgrade constructor.
     * @param PackageRepository $repository Managed packages.
     * @param ReleaseManager $release_manager Release manager.
     * @param Local $storage Directory with the archives.
     * @param Htaccess $htaccess Manages the `.htaccess` file.
     * @param ApiKeyRepository $api_keys API key repository.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(
        private readonly PackageRepository $repository,
        private readonly ReleaseManager $release_manager,
        private readonly Local $storage,
        private readonly Htaccess $htaccess,
        private readonly ApiKeyRepository $api_keys,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        // Before RewriteRules flushes the rules on `wp_loaded`.
        $this->addAction('init', [$this, 'maybeUpgrade'], 1);
    }

    /**
     * Set SatisPress up, unless that's already done for this version.
     */
    public function maybeUpgrade(): void
    {
        $saved_version = (string)get_option(self::VERSION_OPTION_NAME, self::VERSION_NONE);

        if (version_compare($saved_version, VERSION, '>=')) {
            return;
        }

        if ($saved_version === self::VERSION_NONE) {
            Capabilities::register();
            $this->archivePackages();
        }

        if ($this->api_keys instanceof Repository) {
            $this->api_keys->hashLegacyKeys();
        }

        $this->protectStorage();
        update_option(RewriteRules::FLUSH_OPTION_NAME, RewriteRules::FLUSH_YES);
        update_option(self::VERSION_OPTION_NAME, VERSION);
    }

    /**
     * Archive the managed packages. There are some if another plugin adds them with a filter, or if SatisPress was
     * deleted and installed again.
     */
    private function archivePackages(): void
    {
        foreach ($this->repository->all() as $package) {
            if (!$package->isInstalled()) {
                continue;
            }

            try {
                $this->release_manager->archive($package->getInstalledRelease());
                $this->release_manager->archive($package->getLatestRelease());
            } catch (SatispressException $exception) {
                $this->logger->error('Error archiving {package} during upgrade.', [
                    'exception' => $exception,
                    'package' => $package->getName(),
                ]);
            }
        }
    }

    /**
     * Keep the archives from being downloaded or listed without going through SatisPress.
     */
    private function protectStorage(): void
    {
        $packages_directory = $this->storage->getBaseDirectory();

        if (!wp_mkdir_p($packages_directory)) {
            $this->logger->error('Unable to create {directory}.', ['directory' => $packages_directory]);

            return;
        }

        $this->htaccess->addRules(self::HTACCESS_RULES);
        $this->htaccess->save();

        foreach ([dirname($this->htaccess->getFile()), $packages_directory] as $directory) {
            $index_file = trailingslashit($directory) . 'index.php';

            if (!file_exists($index_file)) {
                file_put_contents($index_file, self::INDEX_FILE_CONTENTS);
            }
        }
    }
}
