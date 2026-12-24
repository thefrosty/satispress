<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use TheFrosty\SatisPress\Cli\SatisPressCommand;
use TheFrosty\SatisPress\Integration\EnvatoMarket;
use TheFrosty\SatisPress\Integration\Members;
use TheFrosty\SatisPress\Provider\Activation;
use TheFrosty\SatisPress\Provider\AdminAssets;
use TheFrosty\SatisPress\Provider\ArchiveCleanup;
use TheFrosty\SatisPress\Provider\Authentication;
use TheFrosty\SatisPress\Provider\Capabilities as CapabilitiesProvider;
use TheFrosty\SatisPress\Provider\CustomVendor;
use TheFrosty\SatisPress\Provider\Deactivation;
use TheFrosty\SatisPress\Provider\HealthCheck;
use TheFrosty\SatisPress\Provider\PackageArchiver;
use TheFrosty\SatisPress\Provider\RequestHandler;
use TheFrosty\SatisPress\Provider\REST;
use TheFrosty\SatisPress\Provider\RewriteRules;
use TheFrosty\SatisPress\Provider\UpdateChecker;
use TheFrosty\SatisPress\Provider\Upgrade;
use TheFrosty\SatisPress\Screen\EditUser;
use TheFrosty\SatisPress\Screen\Settings;
use TheFrosty\WpUtilities\Plugin\Plugin;
use TheFrosty\WpUtilities\Plugin\PluginFactory;
use TheFrosty\WpUtilities\Plugin\Provider\I18n;
use TheFrosty\WpUtilities\Utils\Composer;
use TheFrosty\WpUtilities\WpAdmin\AddPluginIcons;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginAutoUpdates;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginUpdateCheck;
use WP_CLI;
use function add_action;
use function defined;
use function do_action;
use function function_exists;
use function is_admin;
use function spl_autoload_register;
use const ABSPATH;
use const WP_CLI;

/**
 * Builds the plugin and registers its hook providers.
 * @package TheFrosty\SatisPress
 */
final class Bootstrap
{
    /**
     * Action that runs before the hook providers are created, so other plugins can replace container entries.
     * Receives the plugin and its container.
     */
    public const string ACTION_COMPOSE = 'satispress_compose';

    /**
     * Action that runs after the hook providers are registered. Receives the plugin and its container.
     */
    public const string ACTION_COMPOSED = 'satispress_composed';

    /**
     * Plugin slug. The plugin's container also has the plugin itself under this ID.
     */
    public const string SLUG = 'satispress';

    /**
     * Hook providers for admin requests.
     */
    private const array ADMIN_PROVIDERS = [
        AddPluginIcons::class,
        AdminAssets::class,
        EditUser::class,
        Settings::class,
    ];

    /**
     * Hook providers for Composer installs, which are updated with Composer and not by WordPress.
     */
    private const array COMPOSER_PROVIDERS = [
        DisablePluginAutoUpdates::class,
        DisablePluginUpdateCheck::class,
    ];

    /**
     * Hook providers for other plugins, keyed by a function that exists when the plugin is active.
     */
    private const array INTEGRATIONS = [
        'envato_market' => EnvatoMarket::class,
        'members_plugin' => Members::class,
    ];

    /**
     * Hook providers registered as soon as SatisPress loads. Users can be authenticated before `plugins_loaded`,
     * and WordPress runs activation hooks right after it includes the plugin.
     */
    private const array LOAD_PROVIDERS = [
        Activation::class,
        Deactivation::class,
        Authentication::class,
    ];

    /**
     * Hook providers for every request.
     */
    private const array PROVIDERS = [
        I18n::class,
        CapabilitiesProvider::class,
        Upgrade::class,
        RewriteRules::class,
        CustomVendor::class,
        HealthCheck::class,
        RequestHandler::class,
        REST::class,
        PackageArchiver::class,
        ArchiveCleanup::class,
        UpdateChecker::class,
    ];

    /**
     * Create the plugin and its container, and register the providers that can't wait for `plugins_loaded`.
     * @param string $file Main plugin file.
     * @return Plugin
     */
    public static function init(string $file): Plugin
    {
        // WordPress only loads its plugin functions in the admin.
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        spl_autoload_register(self::autoload(...));

        $plugin = PluginFactory::create(self::SLUG, $file);
        $plugin->addServiceProvider(new ServiceProvider());
        self::addProviders($plugin, self::LOAD_PROVIDERS);

        add_action('plugins_loaded', static function () use ($plugin): void {
            self::compose($plugin);
        }, 5);

        return $plugin;
    }

    /**
     * Register the hook providers.
     * @param Plugin $plugin Plugin.
     */
    public static function compose(Plugin $plugin): void
    {
        do_action(self::ACTION_COMPOSE, $plugin, $plugin->getContainer());

        self::addProviders($plugin, self::PROVIDERS);

        if (is_admin()) {
            self::addProviders($plugin, self::ADMIN_PROVIDERS);
        }

        if (Composer::isComposerInstall($plugin)) {
            self::addProviders($plugin, self::COMPOSER_PROVIDERS);
        }

        foreach (self::INTEGRATIONS as $function => $provider) {
            if (function_exists($function)) {
                self::addProviders($plugin, [$provider]);
            }
        }

        if (defined('WP_CLI') && WP_CLI) {
            WP_CLI::add_command(SatisPressCommand::NAME, $plugin->getContainer()->get(SatisPressCommand::class));
        }

        do_action(self::ACTION_COMPOSED, $plugin, $plugin->getContainer());
    }

    /**
     * Create hook providers with the container and register their hooks.
     * @param Plugin $plugin Plugin.
     * @param class-string[] $providers Hook provider classes.
     */
    private static function addProviders(Plugin $plugin, array $providers): void
    {
        foreach ($providers as $provider) {
            $plugin->add($plugin->getContainer()->get($provider));
        }

        $plugin->initialize();
    }

    /**
     * Load the WordPress classes that SatisPress uses and WordPress doesn't autoload.
     * @param string $class Class name.
     */
    private static function autoload(string $class): void
    {
        if ($class === 'PclZip') {
            require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
        }
    }
}
