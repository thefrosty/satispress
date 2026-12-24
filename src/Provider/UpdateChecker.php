<?php
/**
 * Plugin update checker.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 4.0.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use TheFrosty\WpUtilities\Utils\Composer;
use YahnisElsts\PluginUpdateChecker\v6\PucFactory;
use function apply_filters;
use function class_exists;
use function file_exists;

/**
 * Plugin update checker class.
 *
 * Checks the fork's GitHub releases for updates when SatisPress was installed
 * from a release zip. Composer installs, Git checkouts and sites using Git
 * Updater get updates through those instead.
 *
 * @since 4.0.0
 */
class UpdateChecker extends AbstractHookProvider
{
    /**
     * Git Updater bootstrap classes (current and legacy GitHub Updater).
     */
    public const array GIT_UPDATER_CLASSES = [
        'Fragen\Git_Updater\Bootstrap',
        'Fragen\GitHub_Updater\Bootstrap',
    ];

    /**
     * Release asset that contains the built plugin, including vendor/.
     *
     * Matches the asset uploaded by .github/workflows/publish.yml.
     */
    final public const string RELEASE_ASSET_REGEX = '/^satispress\.zip$/';

    /**
     * GitHub repository releases are checked against.
     */
    final public const string REPOSITORY_URL = 'https://github.com/thefrosty/satispress/';

    /**
     * Register hooks.
     *
     * @since 4.0.0
     */
    public function addHooks(): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        $update_checker = PucFactory::buildUpdateChecker(
            self::REPOSITORY_URL,
            $this->getPlugin()->getFile(),
            $this->getPlugin()->getSlug()
        );

        // Only install the built release asset. The source zipball GitHub
        // generates for a release doesn't include vendor/. The constant is read
        // from the instance because PUC namespaces its classes by minor version.
        $vcs_api = $update_checker->getVcsApi();
        $vcs_api->enableReleaseAssets(self::RELEASE_ASSET_REGEX, $vcs_api::REQUIRE_RELEASE_ASSETS);
    }

    /**
     * Whether SatisPress should check GitHub releases for updates.
     *
     * Enabled for release zip installs, detected by a bundled vendor/ directory.
     * Disabled for Composer installs (dependencies live in the project's
     * vendor/), Git checkouts, and when Git Updater is active.
     *
     * @since 4.0.0
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        $is_enabled = !Composer::isComposerInstall($this->getPlugin())
            && !file_exists($this->getPlugin()->getPath('.git'))
            && !$this->isGitUpdaterActive();

        /**
         * Filter whether SatisPress checks GitHub releases for updates.
         *
         * @since 4.0.0
         *
         * @param bool $is_enabled Whether the update checker is enabled.
         */
        return (bool)apply_filters('satispress_enable_update_checker', $is_enabled);
    }

    /**
     * Whether Git Updater is handling updates.
     *
     * @since 4.0.0
     *
     * @return bool
     */
    protected function isGitUpdaterActive(): bool
    {
        foreach (static::GIT_UPDATER_CLASSES as $class) {
            if (class_exists($class, false)) {
                return true;
            }
        }

        return false;
    }
}
