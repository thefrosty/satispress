<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use Composer\Semver\VersionParser as SemverVersionParser;
use Override;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use TheFrosty\SatisPress\Authentication\ApiKey;
use TheFrosty\SatisPress\Authentication\UnauthorizedServer;
use TheFrosty\SatisPress\Container\ServiceLocator;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Transformer\ComposerPackageTransformer;
use TheFrosty\SatisPress\Transformer\ComposerRepositoryTransformer;
use TheFrosty\WpUtilities\Plugin\DefaultServiceProvider;
use TheFrosty\WpUtilities\WpAdmin\AddPluginIcons;
use wpdb;
use function apply_filters;
use function array_merge;
use function constant;
use function defined;
use function dirname;
use function filemtime;
use function get_option;
use function ksort;
use function path_join;
use function sprintf;
use function trailingslashit;
use function update_option;
use function wp_upload_dir;
use const MONTH_IN_SECONDS;
use const WP_DEBUG;

/**
 * Container entries.
 *
 * Entries are created once, when they're first used. To replace one, set it on the container in a
 * `satispress_compose` callback. Classes that only depend on entries with a class or interface name don't need a
 * definition here: PHP-DI creates them from their constructor.
 * @package TheFrosty\SatisPress
 */
class ServiceProvider extends DefaultServiceProvider
{
    public const string API_KEY_FACTORY = 'api_key.factory';

    public const string API_KEY_REPOSITORY = 'api_key.repository';

    public const string ARCHIVER = 'archiver';

    public const string AUTHENTICATION_API_KEY = 'authentication.api_key';

    public const string AUTHENTICATION_SERVERS = 'authentication.servers';

    public const string AUTHENTICATION_UNAUTHORIZED = 'authentication.unauthorized';

    public const string DATABASE = 'database';

    /**
     * Filter for the checks an archive has to pass. Receives container IDs of `Validator\ArtifactValidator` objects,
     * keyed by priority.
     */
    public const string FILTER_ARTIFACT_VALIDATORS = 'satispress_artifact_validators';

    /**
     * Filter for the ways to authenticate. Receives container IDs of `Authentication\Server` objects, keyed by
     * priority. The first one that supports a request's credentials is used.
     */
    public const string FILTER_AUTHENTICATION_SERVERS = 'satispress_authentication_servers';

    /**
     * Filter for the number of seconds to remember checksums.
     */
    public const string FILTER_CHECKSUM_CACHE_TTL = 'satispress_checksum_cache_ttl';

    /**
     * Filter for where archives are stored. Receives and returns a `Storage\Storage`.
     */
    public const string FILTER_STORAGE = 'satispress_storage';

    /**
     * Filter for the absolute path of the directory with the archives and temporary files.
     */
    public const string FILTER_WORKING_DIRECTORY = 'satispress_working_directory';

    public const string HTACCESS = 'htaccess.handler';

    public const string HTTP_REQUEST = 'http.request';

    public const string LOGGER = 'logger';

    public const string LOGGER_LEVEL = 'logger.level';

    public const string PACKAGE_FACTORY = 'package.factory';

    public const string RELEASE_MANAGER = 'release.manager';

    public const string REPOSITORY_INSTALLED = 'repository.installed';

    public const string REPOSITORY_MANAGED = 'repository.managed';

    public const string REPOSITORY_PLUGINS = 'repository.plugins';

    public const string REPOSITORY_THEMES = 'repository.themes';

    public const string REST_CONTROLLERS = 'rest.controllers';

    public const string REST_CONTROLLER_API_KEYS = 'rest.controller.api_keys';

    public const string REST_CONTROLLER_PACKAGES = 'rest.controller.packages';

    public const string REST_CONTROLLER_PLUGINS = 'rest.controller.plugins';

    public const string REST_CONTROLLER_THEMES = 'rest.controller.themes';

    public const string REST_NAMESPACE = 'satispress/v1';

    public const string ROUTE_COMPOSER = 'route.composer';

    public const string ROUTE_CONTROLLERS = 'route.controllers';

    public const string ROUTE_DOWNLOAD = 'route.download';

    public const string ROUTE_METADATA = 'route.metadata';

    public const string STORAGE_LOCAL = 'storage.local';

    public const string STORAGE_PACKAGES = 'storage.packages';

    public const string STORAGE_WORKING_DIRECTORY = 'storage.working_directory';

    public const string STORAGE_WORKING_DIRECTORY_NAME = 'storage.working_directory_name';

    public const string TRANSFORMER_COMPOSER_PACKAGE = 'transformer.composer_package';

    public const string TRANSFORMER_COMPOSER_REPOSITORY = 'transformer.composer_repository';

    public const string VALIDATORS_ARTIFACT = 'validators.artifact';

    public const string VALIDATOR_HIDDEN_DIRECTORY = 'validator.hidden_directory';

    public const string VALIDATOR_ZIP = 'validator.zip';

    public const string VERSION_PARSER = 'version.parser';

    /**
     * Option with the name of the working directory in the uploads directory.
     */
    public const string WORKING_DIRECTORY_OPTION_NAME = 'satispress_working_directory';

    /**
     * AddPluginIcons' keys. Its own constants are new in wp-utilities 4.8.4, and another plugin can load an older version
     * of that class.
     */
    private const string ICON_1X = '1x';
    private const string ICON_2X = '2x';
    private const string ICON_SVG = 'svg';

    /**
     * Length of the random part of the working directory's name.
     */
    private const int WORKING_DIRECTORY_SUFFIX_LENGTH = 12;

    /**
     * Get the container entries, keyed by ID.
     * @return array<string, mixed>
     */
    #[Override]
    public function getDefinitions(): array
    {
        return array_merge(
            parent::getDefinitions(),
            $this->getAuthenticationDefinitions(),
            $this->getHookProviderDefinitions(),
            $this->getLoggerDefinitions(),
            $this->getPackageDefinitions(),
            $this->getRestDefinitions(),
            $this->getRouteDefinitions(),
            $this->getStorageDefinitions(),
        );
    }

    /**
     * Directories the shared View loads templates from.
     * @return string[]
     */
    #[Override]
    protected function getViewPaths(): array
    {
        return [dirname(__DIR__) . '/views/'];
    }

    /**
     * API keys and authentication servers.
     * @return array<string, mixed>
     */
    private function getAuthenticationDefinitions(): array
    {
        return [
            self::API_KEY_FACTORY => static fn(): ApiKey\Factory => new ApiKey\Factory(),
            self::API_KEY_REPOSITORY => static fn(
                ContainerInterface $container
            ): ApiKey\ApiKeyRepository => new ApiKey\Repository($container->get(self::DATABASE)),
            self::AUTHENTICATION_API_KEY => static fn(ContainerInterface $container): ApiKey\Server => new ApiKey\Server(
                $container->get(self::API_KEY_REPOSITORY)
            ),
            self::AUTHENTICATION_SERVERS => static function (ContainerInterface $container): ServiceLocator {
                $servers = (array)apply_filters(self::FILTER_AUTHENTICATION_SERVERS, [
                    20 => self::AUTHENTICATION_API_KEY,
                    100 => self::AUTHENTICATION_UNAUTHORIZED,
                ]);
                ksort($servers);

                return new ServiceLocator($container, $servers);
            },
            self::AUTHENTICATION_UNAUTHORIZED => static fn(): UnauthorizedServer => new UnauthorizedServer(),
        ];
    }

    /**
     * Hook providers, keyed by class name. Providers without constructor arguments don't need an entry.
     * @return array<string, mixed>
     */
    private function getHookProviderDefinitions(): array
    {
        return [
            AddPluginIcons::class => static function (ContainerInterface $container): AddPluginIcons {
                $plugin = $container->get(Bootstrap::SLUG);

                return new AddPluginIcons([
                    self::ICON_SVG => $plugin->getUrl('images/icon.svg'),
                    self::ICON_1X => $plugin->getUrl('images/icon-128x128.png'),
                    self::ICON_2X => $plugin->getUrl('images/icon-256x256.png'),
                ]);
            },
            Provider\ArchiveCleanup::class => static fn(
                ContainerInterface $container
            ): Provider\ArchiveCleanup => new Provider\ArchiveCleanup(
                $container->get(self::STORAGE_PACKAGES),
                $container->get(Repository\Allowlist::class),
                $container->get(self::REPOSITORY_MANAGED),
                $container->get(self::LOGGER)
            ),
            // This provider is created while SatisPress loads, so get the servers when a request is authenticated.
            // Plugins that load after SatisPress can then still add servers.
            Provider\Authentication::class => static fn(
                ContainerInterface $container
            ): Provider\Authentication => new Provider\Authentication(
                static fn(): ServiceLocator => $container->get(self::AUTHENTICATION_SERVERS),
                $container->get(self::HTTP_REQUEST)
            ),
            Provider\HealthCheck::class => static fn(
                ContainerInterface $container
            ): Provider\HealthCheck => new Provider\HealthCheck($container->get(self::HTTP_REQUEST)),
            Provider\PackageArchiver::class => static fn(
                ContainerInterface $container
            ): Provider\PackageArchiver => new Provider\PackageArchiver(
                $container->get(self::REPOSITORY_INSTALLED),
                $container->get(Repository\Allowlist::class),
                $container->get(self::PACKAGE_FACTORY),
                $container->get(self::RELEASE_MANAGER),
                $container->get(self::LOGGER)
            ),
            Provider\RequestHandler::class => static fn(
                ContainerInterface $container
            ): Provider\RequestHandler => new Provider\RequestHandler(
                $container->get(self::HTTP_REQUEST),
                $container->get(self::ROUTE_CONTROLLERS),
                $container->get(self::LOGGER)
            ),
            Provider\REST::class => static fn(ContainerInterface $container): Provider\REST => new Provider\REST(
                $container->get(self::REST_CONTROLLERS)
            ),
            Provider\Upgrade::class => static fn(
                ContainerInterface $container
            ): Provider\Upgrade => new Provider\Upgrade(
                $container->get(self::REPOSITORY_MANAGED),
                $container->get(self::RELEASE_MANAGER),
                $container->get(self::STORAGE_LOCAL),
                $container->get(self::HTACCESS),
                $container->get(self::API_KEY_REPOSITORY),
                $container->get(self::LOGGER)
            ),
            Screen\EditUser::class => static fn(ContainerInterface $container): Screen\EditUser => new Screen\EditUser(
                $container->get(self::HTTP_REQUEST)
            ),
            Screen\Settings::class => static fn(ContainerInterface $container): Screen\Settings => new Screen\Settings(
                $container->get(Provider\HealthCheck::class),
                $container->get(self::VIEW)
            ),
        ];
    }

    /**
     * The logger, which records warnings and above while `WP_DEBUG` is on.
     * @return array<string, mixed>
     */
    private function getLoggerDefinitions(): array
    {
        return [
            self::LOGGER => static fn(ContainerInterface $container): LoggerInterface => new Logger(
                $container->get(self::LOGGER_LEVEL)
            ),
            self::LOGGER_LEVEL => static fn(): string => defined('WP_DEBUG') && WP_DEBUG ? LogLevel::WARNING : '',
        ];
    }

    /**
     * Package repositories, releases and transformers.
     * @return array<string, mixed>
     */
    private function getPackageDefinitions(): array
    {
        return [
            self::ARCHIVER => static fn(ContainerInterface $container): Archiver => new Archiver(
                $container->get(self::LOGGER)
            )->registerValidators($container->get(self::VALIDATORS_ARTIFACT)),
            self::PACKAGE_FACTORY => static fn(ContainerInterface $container): PackageFactory => new PackageFactory(
                $container->get(self::RELEASE_MANAGER)
            ),
            self::RELEASE_MANAGER => static fn(ContainerInterface $container): ReleaseManager => new ReleaseManager(
                $container->get(self::STORAGE_PACKAGES),
                $container->get(self::ARCHIVER)
            ),
            self::REPOSITORY_INSTALLED => static fn(
                ContainerInterface $container
            ): PackageRepository => new Repository\MultiRepository([
                $container->get(self::REPOSITORY_PLUGINS),
                $container->get(self::REPOSITORY_THEMES),
            ]),
            self::REPOSITORY_MANAGED => static fn(
                ContainerInterface $container
            ): PackageRepository => new Repository\ManagedPackages(
                $container->get(self::REPOSITORY_INSTALLED)->withFilter(
                    $container->get(Repository\Allowlist::class)->contains(...)
                ),
                $container->get(self::PACKAGE_FACTORY)
            ),
            self::REPOSITORY_PLUGINS => static fn(
                ContainerInterface $container
            ): PackageRepository => new Repository\CachedRepository(
                new Repository\InstalledPlugins($container->get(self::PACKAGE_FACTORY))
            ),
            self::REPOSITORY_THEMES => static fn(
                ContainerInterface $container
            ): PackageRepository => new Repository\CachedRepository(
                new Repository\InstalledThemes($container->get(self::PACKAGE_FACTORY))
            ),
            self::TRANSFORMER_COMPOSER_PACKAGE => static fn(
                ContainerInterface $container
            ): ComposerPackageTransformer => new ComposerPackageTransformer($container->get(self::PACKAGE_FACTORY)),
            self::TRANSFORMER_COMPOSER_REPOSITORY => static fn(
                ContainerInterface $container
            ): ComposerRepositoryTransformer => new ComposerRepositoryTransformer(
                $container->get(self::TRANSFORMER_COMPOSER_PACKAGE),
                $container->get(self::RELEASE_MANAGER),
                $container->get(self::VERSION_PARSER),
                $container->get(self::LOGGER)
            ),
            CacheWarmer::class => static fn(ContainerInterface $container): CacheWarmer => new CacheWarmer(
                $container->get(self::RELEASE_MANAGER),
                $container->get(self::TRANSFORMER_COMPOSER_REPOSITORY)
            ),
            Cli\SatisPressCommand::class => static fn(
                ContainerInterface $container
            ): Cli\SatisPressCommand => new Cli\SatisPressCommand(
                $container->get(self::REPOSITORY_MANAGED),
                $container->get(self::RELEASE_MANAGER),
                $container->get(self::TRANSFORMER_COMPOSER_PACKAGE),
                $container->get(CacheWarmer::class)
            ),
            self::VALIDATORS_ARTIFACT => static function (ContainerInterface $container): ServiceLocator {
                $validators = (array)apply_filters(self::FILTER_ARTIFACT_VALIDATORS, [
                    10 => self::VALIDATOR_ZIP,
                    20 => self::VALIDATOR_HIDDEN_DIRECTORY,
                ]);
                ksort($validators);

                return new ServiceLocator($container, $validators);
            },
            self::VALIDATOR_HIDDEN_DIRECTORY => static fn(): Validator\ArtifactValidator => new Validator\HiddenDirectoryValidator(),
            self::VALIDATOR_ZIP => static fn(): Validator\ArtifactValidator => new Validator\ZipValidator(),
            self::VERSION_PARSER => static fn(): VersionParser => new ComposerVersionParser(new SemverVersionParser()),
        ];
    }

    /**
     * REST API controllers.
     * @return array<string, mixed>
     */
    private function getRestDefinitions(): array
    {
        return [
            self::REST_CONTROLLERS => static fn(ContainerInterface $container): ServiceLocator => new ServiceLocator(
                $container,
                [
                    'api_keys' => self::REST_CONTROLLER_API_KEYS,
                    'packages' => self::REST_CONTROLLER_PACKAGES,
                    'plugins' => self::REST_CONTROLLER_PLUGINS,
                    'themes' => self::REST_CONTROLLER_THEMES,
                ]
            ),
            self::REST_CONTROLLER_API_KEYS => static fn(
                ContainerInterface $container
            ): REST\ApiKeysController => new REST\ApiKeysController(
                self::REST_NAMESPACE,
                'apikeys',
                $container->get(self::API_KEY_FACTORY),
                $container->get(self::API_KEY_REPOSITORY)
            ),
            self::REST_CONTROLLER_PACKAGES => static fn(
                ContainerInterface $container
            ): REST\PackagesController => new REST\PackagesController(
                self::REST_NAMESPACE,
                'packages',
                $container->get(self::REPOSITORY_MANAGED),
                $container->get(self::REPOSITORY_INSTALLED),
                $container->get(Repository\Allowlist::class),
                $container->get(self::TRANSFORMER_COMPOSER_PACKAGE),
                $container->get(self::PACKAGE_FACTORY)
            ),
            self::REST_CONTROLLER_PLUGINS => static fn(
                ContainerInterface $container
            ): REST\InstalledPackagesController => new REST\InstalledPackagesController(
                self::REST_NAMESPACE,
                'plugins',
                $container->get(self::REPOSITORY_PLUGINS)
            ),
            self::REST_CONTROLLER_THEMES => static fn(
                ContainerInterface $container
            ): REST\InstalledPackagesController => new REST\InstalledPackagesController(
                self::REST_NAMESPACE,
                'themes',
                $container->get(self::REPOSITORY_THEMES)
            ),
        ];
    }

    /**
     * The request and the routes Composer uses.
     * @return array<string, mixed>
     */
    private function getRouteDefinitions(): array
    {
        return [
            self::HTTP_REQUEST => static fn(ContainerInterface $container): Request => Request::fromHttpFoundation(
                $container->get(self::REQUEST)
            ),
            self::ROUTE_COMPOSER => static fn(ContainerInterface $container): Route\Route => new Route\Composer(
                $container->get(self::REPOSITORY_MANAGED),
                $container->get(self::TRANSFORMER_COMPOSER_REPOSITORY)
            ),
            self::ROUTE_CONTROLLERS => static fn(ContainerInterface $container): ServiceLocator => new ServiceLocator(
                $container,
                [
                    'composer' => self::ROUTE_COMPOSER,
                    'download' => self::ROUTE_DOWNLOAD,
                    'metadata' => self::ROUTE_METADATA,
                ]
            ),
            self::ROUTE_DOWNLOAD => static fn(ContainerInterface $container): Route\Route => new Route\Download(
                $container->get(self::REPOSITORY_MANAGED),
                $container->get(self::RELEASE_MANAGER)
            ),
            self::ROUTE_METADATA => static fn(ContainerInterface $container): Route\Route => new Route\Metadata(
                $container->get(self::REPOSITORY_MANAGED),
                $container->get(self::TRANSFORMER_COMPOSER_REPOSITORY),
                $container->get(self::RELEASE_MANAGER),
                // Report SatisPress updates as metadata changes, so Composer refreshes its cached metadata when the
                // output format changes.
                (int)filemtime(dirname(__DIR__) . '/satispress.php')
            ),
        ];
    }

    /**
     * Where archives are stored.
     * @return array<string, mixed>
     */
    private function getStorageDefinitions(): array
    {
        return [
            self::DATABASE => static function (): wpdb {
                global $wpdb;

                return $wpdb;
            },
            self::HTACCESS => static fn(ContainerInterface $container): Htaccess => new Htaccess(
                $container->get(self::STORAGE_WORKING_DIRECTORY)
            ),
            self::STORAGE_LOCAL => static fn(ContainerInterface $container): Storage\Local => new Storage\Local(
                path_join($container->get(self::STORAGE_WORKING_DIRECTORY), 'packages/')
            ),
            self::STORAGE_PACKAGES => static fn(ContainerInterface $container): Storage\Storage => new Storage\CachedStorage(
                apply_filters(self::FILTER_STORAGE, $container->get(self::STORAGE_LOCAL)),
                (int)apply_filters(self::FILTER_CHECKSUM_CACHE_TTL, MONTH_IN_SECONDS)
            ),
            self::STORAGE_WORKING_DIRECTORY => static function (ContainerInterface $container): string {
                if (defined('SATISPRESS_WORKING_DIRECTORY')) {
                    return (string)constant('SATISPRESS_WORKING_DIRECTORY');
                }

                $path = path_join(
                    wp_upload_dir()['basedir'],
                    $container->get(self::STORAGE_WORKING_DIRECTORY_NAME)
                );

                return trailingslashit((string)apply_filters(self::FILTER_WORKING_DIRECTORY, $path));
            },
            self::STORAGE_WORKING_DIRECTORY_NAME => static function (): string {
                $directory = (string)get_option(self::WORKING_DIRECTORY_OPTION_NAME);

                if ($directory === '') {
                    // A random name makes the directory hard to guess.
                    $directory = sprintf('satispress-%s', RandomString::generate(self::WORKING_DIRECTORY_SUFFIX_LENGTH));
                    update_option(self::WORKING_DIRECTORY_OPTION_NAME, $directory);
                }

                return $directory;
            },
        ];
    }
}
