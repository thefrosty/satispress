<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Exception\PackageNotInstalled;
use TheFrosty\SatisPress\Exception\SatispressException;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\Allowlist;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\VersionSanitizer;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function array_diff;
use function dirname;
use function is_array;
use function is_object;
use function is_readable;
use function is_scalar;
use function wp_get_theme;
use const WP_PLUGIN_DIR;

/**
 * Archives releases when a package is added, when WordPress finds an update, and when a package is updated.
 *
 * Composer's metadata only has checksums of archived releases, and older releases can only be installed if they were
 * archived in time.
 * @package TheFrosty\SatisPress\Provider
 */
class PackageArchiver extends AbstractHookProvider
{
    /**
     * Whether SatisPress' own files were replaced during this request.
     * @var bool
     */
    private bool $is_upgrading_self = false;

    /**
     * PackageArchiver constructor.
     * @param PackageRepository $packages Installed packages.
     * @param Allowlist $allowlist Managed plugins and themes.
     * @param PackageFactory $factory Package factory.
     * @param ReleaseManager $release_manager Release manager.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(
        private readonly PackageRepository $packages,
        private readonly Allowlist $allowlist,
        private readonly PackageFactory $factory,
        private readonly ReleaseManager $release_manager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        foreach ([Allowlist::PLUGINS_OPTION_NAME, Allowlist::THEMES_OPTION_NAME] as $option_name) {
            $this->addAction("add_option_{$option_name}", [$this, 'archiveOnOptionAdd'], 10, 2);
            $this->addAction("update_option_{$option_name}", [$this, 'archiveOnOptionUpdate'], 10, 3);
        }

        $this->addFilter('pre_set_site_transient_update_plugins', [$this, 'archivePluginUpdates'], 9999);
        $this->addFilter('pre_set_site_transient_update_themes', [$this, 'archiveThemeUpdates'], 9999);
        $this->addFilter('upgrader_post_install', [$this, 'archiveOnUpgrade'], 10, 3);
    }

    /**
     * Archive the first packages that are added to the allowlist.
     * @param string $option_name Option name.
     * @param mixed $value Value.
     */
    protected function archiveOnOptionAdd(string $option_name, mixed $value): void
    {
        $this->archiveOnOptionUpdate([], $value, $option_name);
    }

    /**
     * Archive packages that are added to the allowlist.
     * @param mixed $old_value Old value.
     * @param mixed $value New value.
     * @param string $option_name Option name.
     */
    protected function archiveOnOptionUpdate(mixed $old_value, mixed $value, string $option_name): void
    {
        foreach (array_diff((array)$value, (array)$old_value) as $id) {
            $package = $this->packages->firstWhere([
                'slug' => $id,
                'type' => Allowlist::getType($option_name),
            ]);

            // Options can still have packages that were deleted.
            if ($package?->isInstalled()) {
                $this->archive($package, static fn(): Release => $package->getInstalledRelease());
                $this->archive($package, static fn(): Release => $package->getLatestRelease());
            }
        }
    }

    /**
     * Archive the plugin updates WordPress found.
     * @param mixed $value Value of the update transient.
     * @return mixed
     */
    protected function archivePluginUpdates(mixed $value): mixed
    {
        $this->archiveUpdates($value, Package::TYPE_PLUGIN);

        return $value;
    }

    /**
     * Archive the theme updates WordPress found.
     * @param mixed $value Value of the update transient.
     * @return mixed
     */
    protected function archiveThemeUpdates(mixed $value): mixed
    {
        $this->archiveUpdates($value, Package::TYPE_THEME);

        return $value;
    }

    /**
     * Archive a package after WordPress installed or updated it, unless that's SatisPress.
     *
     * After SatisPress' files are replaced, this request keeps running the old version's code, but classes that weren't
     * used yet load from the new version. They may not fit together, so there's no archiving until the next request.
     * @param mixed $result Installation result.
     * @param array $hook_extra Details of what's installed.
     * @param array $data Details of where it's installed.
     * @return mixed
     */
    protected function archiveOnUpgrade(mixed $result, array $hook_extra, array $data): mixed
    {
        $this->is_upgrading_self = $this->is_upgrading_self || $this->isUpgradingSelf($hook_extra, $data);

        if ($this->is_upgrading_self) {
            return $result;
        }

        $package = $this->getManagedPackage(
            // Uploaded zip files only have the directory's name.
            (string)($hook_extra['plugin'] ?? $hook_extra['theme'] ?? $data['destination_name'] ?? ''),
            match (true) {
                isset($hook_extra['plugin']) => Package::TYPE_PLUGIN,
                isset($hook_extra['theme']) => Package::TYPE_THEME,
                default => (string)($hook_extra['type'] ?? ''),
            }
        );

        if ($package !== null) {
            $this->archive($package, function () use ($package): Release {
                $updated_package = $this->getUpdatedPackage($package);

                return new Release($updated_package, $updated_package->getInstalledVersion());
            });
        }

        return $result;
    }

    /**
     * Archive the managed packages' updates.
     * @param mixed $updates Value of the update transient.
     * @param string $type Package type.
     */
    private function archiveUpdates(mixed $updates, string $type): void
    {
        $response = is_object($updates) ? ($updates->response ?? null) : null;

        if ($this->is_upgrading_self || !is_array($response)) {
            return;
        }

        foreach ($response as $id => $update) {
            // Other plugins can add incomplete rows.
            $update = (array)$update;
            $version = $update['new_version'] ?? null;
            $source_url = $update['package'] ?? null;

            if (!is_scalar($version) || !is_scalar($source_url) || (string)$source_url === '') {
                continue;
            }

            $version = VersionSanitizer::sanitize((string)$version);
            $package = $version === '' ? null : $this->getManagedPackage((string)$id, $type);

            if ($package !== null) {
                $this->archive($package, static fn(): Release => new Release($package, $version, (string)$source_url));
            }
        }
    }

    /**
     * Get an installed plugin or theme, if SatisPress manages it.
     * @param string $id Slug or plugin file.
     * @param string $type Package type.
     * @return Package|null
     */
    private function getManagedPackage(string $id, string $type): ?Package
    {
        $package = $this->packages->firstWhere(['slug' => $id, 'type' => $type]);

        return $package !== null && $this->allowlist->contains($package) ? $package : null;
    }

    /**
     * Archive a release, and log it if that's not possible. This runs while WordPress does something else.
     * @param Package $package Package.
     * @param callable $get_release Returns the release.
     */
    private function archive(Package $package, callable $get_release): void
    {
        try {
            $this->release_manager->archive($get_release());
        } catch (SatispressException $exception) {
            $this->logger->error('Error archiving {package}.', [
                'exception' => $exception,
                'package' => $package->getName(),
            ]);
        }
    }

    /**
     * Read an updated package's details again. What WordPress and SatisPress remember is from before the update, so
     * its files would be archived as the old version.
     * @param Package $package Package from before the update.
     * @return Package
     * @throws PackageNotInstalled If the update doesn't have the plugin's main file.
     */
    private function getUpdatedPackage(Package $package): Package
    {
        if ($package instanceof Plugin) {
            if (!is_readable(WP_PLUGIN_DIR . '/' . $package->getBasename())) {
                throw PackageNotInstalled::unableToArchiveFromSource($package);
            }

            return $this->factory->create(Package::TYPE_PLUGIN)->fromSource($package->getBasename())->build();
        }

        wp_get_theme($package->getSlug())->cache_delete();

        return $this->factory->create(Package::TYPE_THEME)->fromSource($package->getSlug())->build();
    }

    /**
     * Whether an upgrader is replacing SatisPress.
     * @param array $hook_extra Details of what's installed.
     * @param array $data Details of where it's installed.
     * @return bool
     */
    private function isUpgradingSelf(array $hook_extra, array $data): bool
    {
        $basename = $this->getPlugin()->getBasename();

        if (isset($hook_extra['plugin'])) {
            return $hook_extra['plugin'] === $basename;
        }

        return ($hook_extra['type'] ?? '') === Package::TYPE_PLUGIN &&
            ($data['destination_name'] ?? '') === dirname($basename);
    }
}
