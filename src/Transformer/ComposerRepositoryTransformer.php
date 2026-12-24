<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Transformer;

use DateTimeInterface;
use Override;
use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Exception\SatispressException;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Route\Metadata;
use TheFrosty\SatisPress\VersionParser;
use UnexpectedValueException;
use function array_filter;
use function array_map;
use function array_values;
use function esc_url_raw;
use function sort;

/**
 * Turns packages into the format of a Composer 2 repository.
 * @package TheFrosty\SatisPress\Transformer
 */
readonly class ComposerRepositoryTransformer implements PackageRepositoryTransformer
{
    /**
     * Composer versions that get a warning.
     */
    public const string COMPOSER_V1_VERSIONS = '<2.0';

    /**
     * Warning for Composer 1, which can't read this repository.
     */
    public const string COMPOSER_V1_WARNING = 'This SatisPress repository only supports Composer 2. '
        . 'Upgrade Composer to install its packages.';

    private const string CHECKSUM_ALGORITHM = 'sha1';

    /**
     * Packages that install plugins and themes in the right directory.
     */
    private const array REQUIREMENTS = ['composer/installers' => '^1.0 || ^2.0'];

    /**
     * ComposerRepositoryTransformer constructor.
     * @param PackageTransformer $composer_transformer Gives packages their Composer name and type.
     * @param ReleaseManager $release_manager Release manager.
     * @param VersionParser $version_parser Version parser.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(
        private PackageTransformer $composer_transformer,
        private ReleaseManager $release_manager,
        private VersionParser $version_parser,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Create the contents of `packages.json`.
     * @param PackageRepository $repository Repository.
     * @return array
     */
    #[Override]
    public function transform(PackageRepository $repository): array
    {
        $names = array_map(
            $this->getPackageName(...),
            array_filter(
                $repository->all(),
                // An installed package always has a release, so there's no need to look in storage.
                static fn(Package $package): bool => $package->isInstalled() || $package->hasReleases()
            )
        );
        sort($names);

        return [
            'packages' => [],
            'metadata-url' => Metadata::getUrlTemplate(),
            'available-packages' => $names,
            'warning' => self::COMPOSER_V1_WARNING,
            'warning-versions' => self::COMPOSER_V1_VERSIONS,
        ];
    }

    /**
     * Get a package's Composer name.
     * @param Package $package Package.
     * @return string
     */
    public function getPackageName(Package $package): string
    {
        return $this->composer_transformer->transform($package)->getName();
    }

    /**
     * Create the list of a package's versions, newest first.
     *
     * A release that can't be read is left out, so Composer can still install the others.
     * @param Package $package Package.
     * @return array<int, array>
     */
    public function transformPackage(Package $package): array
    {
        $package = $this->composer_transformer->transform($package);

        return array_values(
            array_filter(
                array_map(
                    fn(Release $release): ?array => $this->transformRelease($package, $release),
                    $package->getReleases()
                )
            )
        );
    }

    /**
     * Create the entry for a version.
     * @param Package $package Package with its Composer name and type.
     * @param Release $release Release.
     * @return array|null Null if the release can't be installed.
     */
    private function transformRelease(Package $package, Release $release): ?array
    {
        $version = $release->getVersion();
        $context = ['package' => $package->getName(), 'version' => $version];

        if ($package->isInstalledRelease($release)) {
            $this->archiveInstalledRelease($release, $context);
        }

        try {
            return [
                'name' => $package->getName(),
                'version' => $version,
                'version_normalized' => $this->version_parser->normalize($version),
                'dist' => [
                    'type' => 'zip',
                    'url' => $release->getDownloadUrl(),
                    'shasum' => $this->release_manager->checksum(self::CHECKSUM_ALGORITHM, $release),
                ],
                'require' => self::REQUIREMENTS,
                'type' => $package->getType(),
                'authors' => [
                    [
                        'name' => $package->getAuthor(),
                        'homepage' => esc_url_raw($package->getAuthorUrl()),
                    ],
                ],
                'description' => $package->getDescription(),
                'homepage' => $package->getHomepage(),
                'published-time' => $this->release_manager
                    ->publishedTime($release)
                    ->format(DateTimeInterface::RFC3339),
            ];
        } catch (FileNotFound $exception) {
            $this->logger->error(
                'Package artifact could not be found for {package}:{version}.',
                $context + ['exception' => $exception]
            );
        } catch (UnexpectedValueException $exception) {
            $this->logger->error(
                'Invalid version string for {package}:{version}.',
                $context + ['exception' => $exception]
            );
        }

        return null;
    }

    /**
     * Archive the installed release if it isn't yet, so Composer can download it.
     * @param Release $release Release.
     * @param array $context Context for the logger.
     */
    private function archiveInstalledRelease(Release $release, array $context): void
    {
        try {
            $this->release_manager->archive($release);
        } catch (SatispressException $exception) {
            $this->logger->error('Error archiving {package}.', $context + ['exception' => $exception]);
        }
    }
}
