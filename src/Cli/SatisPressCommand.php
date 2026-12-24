<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Cli;

use DateTimeInterface;
use TheFrosty\SatisPress\CacheWarmer;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Transformer\PackageTransformer;
use WP_CLI;
use function array_diff;
use function array_map;
use function count;
use function implode;
use function in_array;
use function sprintf;
use function WP_CLI\Utils\format_items;

/**
 * Manages the packages SatisPress serves.
 *
 * This only reads arguments and writes output. WP-CLI isn't loaded in the unit tests.
 * @codeCoverageIgnore
 * @package TheFrosty\SatisPress\Cli
 */
final readonly class SatisPressCommand
{
    public const string NAME = 'satispress';

    private const string FIELD_ARCHIVED = 'archived';

    private const string FIELD_INSTALLED = 'installed';

    private const string FIELD_LATEST = 'latest';

    private const string FIELD_MODIFIED = 'modified';

    private const string FIELD_PACKAGE = 'package';

    private const array FIELDS = [
        self::FIELD_PACKAGE,
        self::FIELD_INSTALLED,
        self::FIELD_LATEST,
        self::FIELD_ARCHIVED,
        self::FIELD_MODIFIED,
    ];

    /**
     * SatisPressCommand constructor.
     * @param PackageRepository $repository Managed packages.
     * @param ReleaseManager $release_manager Release manager.
     * @param PackageTransformer $transformer Gets a package's Composer name.
     * @param CacheWarmer $cache_warmer Archives releases and hashes the archives.
     */
    public function __construct(
        private PackageRepository $repository,
        private ReleaseManager $release_manager,
        private PackageTransformer $transformer,
        private CacheWarmer $cache_warmer
    ) {
    }

    /**
     * Lists the managed packages and their archives.
     *
     * ## OPTIONS
     *
     * [<slug>...]
     * : Slugs of the packages. All of them by default.
     *
     * [--type=<type>]
     * : Only list packages of this type.
     * ---
     * options:
     *   - plugin
     *   - theme
     * ---
     *
     * [--format=<format>]
     * : Output format.
     * ---
     * default: table
     * options:
     *   - table
     *   - csv
     *   - json
     *   - yaml
     * ---
     *
     * ## EXAMPLES
     *
     *     $ wp satispress status
     *
     * @param string[] $args Slugs.
     * @param array<string, string> $assoc_args Options.
     */
    public function status(array $args, array $assoc_args): void
    {
        format_items(
            $assoc_args['format'],
            array_map($this->getStatus(...), $this->getPackages($args, $assoc_args)),
            self::FIELDS
        );
    }

    /**
     * Archives releases and hashes the archives, so the first Composer install doesn't have to wait for it.
     *
     * Run it after a deployment, or after adding or updating many packages.
     *
     * ## OPTIONS
     *
     * [<slug>...]
     * : Slugs of the packages. All of them by default.
     *
     * [--type=<type>]
     * : Only warm packages of this type.
     * ---
     * options:
     *   - plugin
     *   - theme
     * ---
     *
     * ## EXAMPLES
     *
     *     $ wp satispress warm
     *     $ wp satispress warm my-plugin my-other-plugin
     *
     * @param string[] $args Slugs.
     * @param array<string, string> $assoc_args Options.
     */
    public function warm(array $args, array $assoc_args): void
    {
        $packages = $this->getPackages($args, $assoc_args);
        $failed = 0;

        foreach ($packages as $package) {
            $errors = [];
            $count = $this->cache_warmer->warm($package, $errors);
            WP_CLI::log(sprintf('%s: %d %s', $this->getName($package), $count, $count === 1 ? 'release' : 'releases'));

            foreach ($errors as $version => $error) {
                WP_CLI::warning("{$version}: {$error}");
            }

            $failed += $count === 0 || $errors !== [] ? 1 : 0;
        }

        if ($failed > 0) {
            WP_CLI::error(sprintf('%d of %d packages have a problem.', $failed, count($packages)));
        }

        WP_CLI::success(sprintf('Warmed %d packages.', count($packages)));
    }

    /**
     * Get the packages for the command's arguments.
     * @param string[] $slugs Slugs, or an empty array for every package.
     * @param array<string, string> $assoc_args Options.
     * @return Package[]
     */
    private function getPackages(array $slugs, array $assoc_args): array
    {
        $type = $assoc_args['type'] ?? null;

        $packages = $this->repository->withFilter(
            static fn(Package $package): bool => ($slugs === [] || in_array($package->getSlug(), $slugs, true)) &&
                ($type === null || $package->getType() === $type)
        )->all();

        $missing = array_diff($slugs, array_map(static fn(Package $package): string => $package->getSlug(), $packages));

        if ($missing !== []) {
            WP_CLI::error(sprintf('SatisPress does not manage these packages: %s', implode(', ', $missing)));
        }

        return $packages;
    }

    /**
     * Get a package's row in the status table.
     * @param Package $package Package.
     * @return array<string, int|string>
     */
    private function getStatus(Package $package): array
    {
        return [
            self::FIELD_PACKAGE => $this->getName($package),
            self::FIELD_INSTALLED => $package->isInstalled() ? $package->getInstalledVersion() : '',
            self::FIELD_LATEST => $package->hasReleases() ? $package->getLatestVersion() : '',
            self::FIELD_ARCHIVED => count($this->release_manager->all($package)),
            self::FIELD_MODIFIED => $this->release_manager->lastModified($package)
                ?->format(DateTimeInterface::RFC3339) ?? '',
        ];
    }

    /**
     * Get a package's Composer name.
     * @param Package $package Package.
     * @return string
     */
    private function getName(Package $package): string
    {
        return $this->transformer->transform($package)->getName();
    }
}
