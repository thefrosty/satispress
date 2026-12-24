<?php
/**
 * Plugin service definitions.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use Cedaro\WP\Plugin\Provider\I18n;
use Composer\Semver\VersionParser;
use Pimple\Container as PimpleContainer;
use Pimple\Psr11\ServiceLocator;
use Pimple\ServiceIterator;
use Pimple\ServiceProviderInterface;
use Psr\Log\LogLevel;
use TheFrosty\SatisPress\Authentication\ApiKey;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\PackageType\Theme;
use TheFrosty\SatisPress\Transformer\ComposerPackageTransformer;
use TheFrosty\SatisPress\Transformer\ComposerRepositoryTransformer;
use function apply_filters;
use function defined;
use function delete_option;
use function dirname;
use function filemtime;
use function get_option;
use function in_array;
use function path_join;
use function sanitize_text_field;
use function sprintf;
use function trailingslashit;
use function update_option;
use function wp_unslash;
use function wp_upload_dir;
use const MONTH_IN_SECONDS;
use const SATISPRESS_WORKING_DIRECTORY;
use const WP_DEBUG;

/**
 * Plugin service provider class.
 *
 * @since 0.3.0
 */
class ServiceProvider implements ServiceProviderInterface
{
    /**
     * Register services.
     *
     * @param PimpleContainer $container Container instance.
     */
    public function register(PimpleContainer $container): void
    {
        $container['api_key.factory'] = static fn() => new ApiKey\Factory();

        $container['api_key.repository'] = static fn($container) => new ApiKey\Repository(
            $container['api_key.factory']
        );

        $container['archiver'] = static fn($container) => new Archiver($container['logger'])
                ->register_validators($container['validators.artifact']);

        $container['authentication.servers'] = static function ($container) {
            $servers = apply_filters(
                'satispress_authentication_servers',
                [
                    20 => 'authentication.api_key',
                    100 => 'authentication.unauthorized',
                ]
            );

            return new ServiceIterator($container, $servers);
        };

        $container['authentication.api_key'] = static fn($container) => new ApiKey\Server(
            $container['api_key.repository']
        );

        $container['authentication.unauthorized'] = static fn() => new Authentication\UnauthorizedServer();

        $container['hooks.activation'] = static fn() => new Provider\Activation();

        $container['hooks.add_plugin_icons'] = static fn() => new Provider\AddPluginIcons(
            [
                Provider\AddPluginIcons::ICON_SVG => plugin()->get_url('images/icon.svg'),
                Provider\AddPluginIcons::ICON_1X => plugin()->get_url('images/icon-128x128.png'),
                Provider\AddPluginIcons::ICON_2X => plugin()->get_url('images/icon-256x256.png'),
            ]
        );

        $container['hooks.admin_assets'] = static fn() => new Provider\AdminAssets();

        $container['hooks.archive_cleanup'] = static fn($container) => new Provider\ArchiveCleanup(
            $container['storage.local'],
            $container['logger']
        );

        // The provider is created while SatisPress loads, so resolve the servers
        // when a request is authenticated. Plugins that load after SatisPress
        // can then still add servers with `satispress_authentication_servers`.
        $container['hooks.authentication'] = static fn($container) => new Provider\Authentication(
            static fn() => $container['authentication.servers'],
            $container['http.request']
        );

        $container['hooks.capabilities'] = static fn() => new Provider\Capabilities();

        $container['hooks.custom_vendor'] = static fn() => new Provider\CustomVendor();

        $container['hooks.deactivation'] = static fn() => new Provider\Deactivation();

        $container['hooks.health_check'] = static fn($container) => new Provider\HealthCheck(
            $container['http.request']
        );

        $container['hooks.i18n'] = static fn() => new I18n();

        $container['hooks.package_archiver'] = ( static fn($container) => new Provider\PackageArchiver(
            $container['repository.installed'],
            $container['repository.managed'],
            $container['release.manager'],
            $container['logger']
        ) );

        $container['hooks.request_handler'] = static fn($container) => new Provider\RequestHandler(
            $container['http.request'],
            $container['route.controllers']
        );

        $container['hooks.rest'] = static fn($container) => new Provider\REST($container['rest.controllers']);

        $container['hooks.rewrite_rules'] = static fn() => new Provider\RewriteRules();

        $container['hooks.update_checker'] = static fn() => new Provider\UpdateChecker();

        $container['hooks.upgrade'] = ( static fn($container) => new Provider\Upgrade(
            $container['repository.managed'],
            $container['release.manager'],
            $container['storage.local'],
            $container['htaccess.handler'],
            $container['logger']
        ) );

        $container['htaccess.handler'] = static fn($container) => new Htaccess($container['storage.working_directory']);

        $container['http.request'] = static function () {
            $request = new Request($_SERVER['REQUEST_METHOD'] ?? '');

            $request->set_query_params(wp_unslash($_GET));
            $request->set_header('Authorization', get_authorization_header());

            if (isset($_SERVER['PHP_AUTH_USER'])) {
                $request->set_header('PHP_AUTH_USER', $_SERVER['PHP_AUTH_USER']);
                $request->set_header('PHP_AUTH_PW', $_SERVER['PHP_AUTH_PW'] ?? null);
            }

            if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE'])) {
                $request->set_header('If-Modified-Since', sanitize_text_field(wp_unslash($_SERVER['HTTP_IF_MODIFIED_SINCE'])));
            }

            return $request;
        };

        $container['logger'] = static fn($container) => new Logger($container['logger.level']);

        $container['logger.level'] = static function () {
            // Log warnings and above when WP_DEBUG is enabled.
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $level = LogLevel::WARNING;
            }

            return $level ?? '';
        };

        $container['package.factory'] = static fn($container) => new PackageFactory(
            $container['release.manager']
        );

        $container['plugin.envato_market'] = static fn() => new Integration\EnvatoMarket();

        $container['plugin.members'] = static fn() => new Integration\Members();

        $container['release.manager'] = static fn($container) => new ReleaseManager(
            $container['storage.packages'],
            $container['archiver']
        );

        $container['repository.installed'] = static fn($container) => new Repository\MultiRepository(
            [
                $container['repository.plugins'],
                $container['repository.themes'],
            ]
        );

        $container['repository.managed'] = static function ($container) {
            /**
             * Filter the list of allowed plugins.
             *
             * Plugins should be added to the allowlist by appending a plugin's
             * basename to the array. The basename is the main plugin file's
             * relative path from the root plugin directory.
             *
             * Example: plugin-name/plugin-name.php
             *
             * @since 0.3.0
             *
             * @param array $plugins Array of plugin basenames.
             */
            $plugins = apply_filters('satispress_plugins', (array)get_option('satispress_plugins', []));

            /**
             * Filter the list of allowed themes.
             *
             * @since 0.3.0
             *
             * @param array $themes Array of theme slugs.
             */
            $themes = apply_filters('satispress_themes', (array)get_option('satispress_themes', []));

            $repository = $container['repository.installed']
                ->with_filter(
                    static function ($package) use ($plugins) {
                        if (!$package instanceof Plugin) {
                            return true;
                        }

                        return in_array($package->get_basename(), $plugins, true);
                    }
                )
                ->with_filter(
                    static function ($package) use ($themes) {
                        if (!$package instanceof Theme) {
                            return true;
                        }

                        return in_array($package->get_slug(), $themes, true);
                    }
                );

            return new Repository\ManagedPackages(
                $repository,
                $container['package.factory']
            );
        };

        $container['repository.plugins'] = ( static fn($container) => new Repository\CachedRepository(
            new Repository\InstalledPlugins(
                $container['package.factory']
            )
        ) );

        $container['repository.themes'] = ( static fn($container) => new Repository\CachedRepository(
            new Repository\InstalledThemes(
                $container['package.factory']
            )
        ) );

        $container['rest.controller.api_keys'] = ( static fn($container) => new REST\ApiKeysController(
            'satispress/v1',
            'apikeys',
            $container['api_key.factory'],
            $container['api_key.repository']
        ) );

        $container['rest.controller.packages'] = ( static fn($container) => new REST\PackagesController(
            'satispress/v1',
            'packages',
            $container['repository.managed'],
            $container['repository.installed'],
            $container['transformer.composer_package'],
            $container['package.factory']
        ) );

        $container['rest.controller.plugins'] = ( static fn($container) => new REST\InstalledPackagesController(
            'satispress/v1',
            'plugins',
            $container['repository.plugins']
        ) );

        $container['rest.controller.themes'] = ( static fn($container) => new REST\InstalledPackagesController(
            'satispress/v1',
            'themes',
            $container['repository.themes']
        ) );

        $container['rest.controllers'] = ( static fn($container) => new ServiceIterator(
            $container,
            [
                'api_keys' => 'rest.controller.api_keys',
                'packages' => 'rest.controller.packages',
                'plugins' => 'rest.controller.plugins',
                'themes' => 'rest.controller.themes',
            ]
        ) );

        $container['route.composer'] = ( static fn($container) => new Route\Composer(
            $container['repository.managed'],
            $container['transformer.composer_repository']
        ) );

        $container['route.metadata'] = ( static fn($container) => new Route\Metadata(
            $container['repository.managed'],
            $container['transformer.composer_repository'],
            $container['release.manager'],
            // Report SatisPress updates as metadata changes so Composer
            // refreshes cached metadata when the output format changes.
            (int)filemtime(dirname(__DIR__) . '/satispress.php')
        ) );

        $container['route.download'] = ( static fn($container) => new Route\Download(
            $container['repository.managed'],
            $container['release.manager']
        ) );

        $container['route.controllers'] = ( static fn($container) => new ServiceLocator(
            $container,
            [
                'composer' => 'route.composer',
                'download' => 'route.download',
                'metadata' => 'route.metadata',
            ]
        ) );

        $container['screen.edit_user'] = ( static fn($container) => new Screen\EditUser(
            $container['api_key.repository']
        ) );

        $container['screen.settings'] = ( static fn($container) => new Screen\Settings($container['api_key.repository']) );

        $container['storage.local'] = static function ($container) {
            $path = path_join($container['storage.working_directory'], 'packages/');
            return new Storage\Local($path);
        };

        $container['storage.packages'] = static function ($container) {
            /**
             * Filter the time to live for cached checksums.
             *
             * @since 3.0.0
             *
             * @param int $cache_ttl Time to live in seconds.
             */
            $cache_ttl = (int)apply_filters('satispress_checksum_cache_ttl', MONTH_IN_SECONDS);

            return new Storage\CachedStorage($container['storage.local'], $cache_ttl);
        };

        $container['storage.working_directory'] = static function ($container) {
            if (defined('SATISPRESS_WORKING_DIRECTORY')) {
                return SATISPRESS_WORKING_DIRECTORY;
            }

            $upload_config = wp_upload_dir();
            $path = path_join($upload_config['basedir'], $container['storage.working_directory_name']);

            return (string)trailingslashit(apply_filters('satispress_working_directory', $path));
        };

        $container['storage.working_directory_name'] = static function () {
            $directory = get_option('satispress_working_directory');

            if (!empty($directory)) {
                return $directory;
            }

            // Use old option name if it exists.
            $directory = get_option('satispress_cache_directory');
            delete_option('satispress_cache_directory');

            if (empty($directory)) {
                // Append a random string to help hide it from nosey visitors.
                $directory = sprintf('satispress-%s', generate_random_string());
            }

            update_option('satispress_working_directory', $directory);

            return $directory;
        };

        $container['transformer.composer_package'] = static fn($container) => new ComposerPackageTransformer($container['package.factory']);

        $container['transformer.composer_repository'] = static fn($container) => new ComposerRepositoryTransformer(
            $container['transformer.composer_package'],
            $container['release.manager'],
            $container['version.parser'],
            $container['logger']
        );

        $container['validator.hidden_directory'] = static fn() => new Validator\HiddenDirectoryValidator();

        $container['validator.zip'] = static fn() => new Validator\ZipValidator();

        $container['validators.artifact'] = static function ($container) {
            $servers = apply_filters(
                'satispress_artifact_validators',
                [
                    10 => 'validator.zip',
                    20 => 'validator.hidden_directory',
                ]
            );

            return new ServiceIterator($container, $servers);
        };

        $container['version.parser'] = static fn() => new ComposerVersionParser(new VersionParser());
    }
}
