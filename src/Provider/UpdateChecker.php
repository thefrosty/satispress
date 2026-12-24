<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use TheFrosty\WpUtilities\Utils\Composer;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginAutoUpdates;
use YahnisElsts\PluginUpdateChecker\v6\PucFactory;
use function __;
use function apply_filters;
use function array_any;
use function array_intersect_key;
use function class_exists;
use function file_exists;

/**
 * Gets updates from the GitHub releases when SatisPress was installed from a release's zip file.
 *
 * Composer installs, Git checkouts and sites with Git Updater get their updates that way instead.
 * @package TheFrosty\SatisPress\Provider
 */
class UpdateChecker extends AbstractHookProvider
{
    /**
     * Filter for whether to check for updates. Receives a boolean.
     */
    final public const string FILTER_ENABLED = 'satispress_enable_update_checker';

    /**
     * Classes that exist when Git Updater is active, under its current or its old name.
     */
    public const array GIT_UPDATER_CLASSES = [
        'Fragen\Git_Updater\Bootstrap',
        'Fragen\GitHub_Updater\Bootstrap',
    ];

    /**
     * Matches the release's file that has the plugin with its dependencies. The publish workflow uploads it.
     */
    final public const string RELEASE_ASSET_REGEX = '/^satispress\.zip$/';

    /**
     * GitHub repository with the releases.
     */
    final public const string REPOSITORY_URL = 'https://github.com/thefrosty/satispress/';

    /**
     * The update checker's filter for where it looks for a new version: the latest release, then the latest tag, then
     * the default branch.
     */
    private const string FILTER_STRATEGIES = 'vcs_update_detection_strategies';

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addFilter(DisablePluginAutoUpdates::TAG_SETTING_TEXT, [$this, 'filterAutoUpdatesText'], 10, 2);

        if (!$this->isEnabled()) {
            return;
        }

        $update_checker = PucFactory::buildUpdateChecker(
            self::REPOSITORY_URL,
            $this->getPlugin()->getFile(),
            $this->getPlugin()->getSlug()
        );

        // The zip file GitHub makes of the source doesn't have the dependencies, so never install that one. Requiring
        // the release's own file isn't enough: until it's there, the update checker would offer the source of the
        // release's tag. The class' name has its minor version, so read the constants from the object.
        $api = $update_checker->getVcsApi();
        $api->enableReleaseAssets(self::RELEASE_ASSET_REGEX, $api::REQUIRE_RELEASE_ASSETS);
        $update_checker->addFilter(
            self::FILTER_STRATEGIES,
            static fn(array $strategies): array => array_intersect_key(
                $strategies,
                [$api::STRATEGY_LATEST_RELEASE => true]
            )
        );
    }

    /**
     * Whether to check for updates.
     * @return bool
     */
    public function isEnabled(): bool
    {
        $is_enabled = !Composer::isComposerInstall($this->getPlugin()) &&
            !file_exists($this->getPlugin()->getPath('.git')) &&
            !array_any(static::GIT_UPDATER_CLASSES, static fn(string $class): bool => class_exists($class, false));

        return (bool)apply_filters(self::FILTER_ENABLED, $is_enabled);
    }

    /**
     * Explain why the Plugins screen has no auto-updates link for Composer installs.
     * @param mixed $text Text. Every plugin that uses wp-utilities runs this filter.
     * @param mixed $plugin Plugin the text is for.
     * @return mixed
     */
    protected function filterAutoUpdatesText(mixed $text, mixed $plugin = null): mixed
    {
        return $plugin === $this->getPlugin() ? __('Updates are managed with Composer.', 'satispress') : $text;
    }
}
