<?php
/**
 * Composer repository transformer.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Transformer;

use DateTimeInterface;
use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Exception\SatispressException;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\Route\Metadata;
use TheFrosty\SatisPress\VersionParser;
use UnexpectedValueException;
use function array_values;
use function esc_url;
use function sort;

/**
 * Composer repository transformer class.
 *
 * @since 0.3.0
 */
class ComposerRepositoryTransformer implements PackageRepositoryTransformer
{
    /**
     * Composer versions that can't read Composer v2 repository metadata.
     */
    public const string COMPOSER_V1_VERSIONS = '<2.0';

    /**
     * Warning shown to Composer v1 clients.
     */
    public const string COMPOSER_V1_WARNING = 'This SatisPress repository only supports Composer 2. '
        . 'Upgrade Composer to install its packages.';

    /**
     * Release manager.
     *
     * @var ReleaseManager
     */
    protected ReleaseManager $release_manager;

    /**
     * Composer package transformer.
     *
     * @var PackageTransformer
     */
    protected PackageTransformer $composer_transformer;

    /**
     * Logger.
     *
     * @var LoggerInterface
     */
    protected LoggerInterface $logger;

    /**
     * Version parser.
     *
     * @var VersionParser
     */
    protected VersionParser $version_parser;

    /**
     * Constructor.
     *
     * @since 0.3.0
     *
     * @param PackageTransformer $composer_transformer Composer package transformer.
     * @param ReleaseManager $release_manager Release manager.
     * @param VersionParser $version_parser Version parser.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(
        PackageTransformer $composer_transformer,
        ReleaseManager $release_manager,
        VersionParser $version_parser,
        LoggerInterface $logger
    ) {
        $this->composer_transformer = $composer_transformer;
        $this->release_manager = $release_manager;
        $this->version_parser = $version_parser;
        $this->logger = $logger;
    }

    /**
     * Transform a repository of packages into the packages.json root index.
     *
     * SatisPress serves Composer v2 metadata only. The root index lists the
     * available package names and a metadata URL template; Composer requests
     * each package's versions from that URL as needed.
     *
     * @since 0.3.0
     * @since 4.0.0 Returns the Composer v2 root index instead of inlining every package.
     *
     * @param PackageRepository $repository Package repository.
     * @return array
     */
    public function transform(PackageRepository $repository): array
    {
        $names = [];

        foreach ($repository->all() as $package) {
            /* @var Package $package Package. */
            if (!$package->has_releases()) {
                continue;
            }

            $names[] = $this->get_package_name($package);
        }

        sort($names);

        return [
            'packages' => [],
            'metadata-url' => Metadata::get_url_template(),
            'available-packages' => $names,
            'warning' => self::COMPOSER_V1_WARNING,
            'warning-versions' => self::COMPOSER_V1_VERSIONS,
        ];
    }

    /**
     * Retrieve the Composer package name for a package.
     *
     * @since 4.0.0
     *
     * @param Package $package Package instance.
     * @return string
     */
    public function get_package_name(Package $package): string
    {
        return $this->composer_transformer->transform($package)->get_name();
    }

    /**
     * Transform a package into the list of versions served from its metadata URL.
     *
     * @since 4.0.0
     *
     * @param Package $package Package instance.
     * @return array List of version data.
     */
    public function transform_package(Package $package): array
    {
        if (!$package->has_releases()) {
            return [];
        }

        return array_values($this->transform_item($this->composer_transformer->transform($package)));
    }

    /**
     * Transform an item.
     *
     * @param Package $package Package instance.
     * @return array
     */
    protected function transform_item(Package $package): array
    {
        $data = [];

        foreach ($package->get_releases() as $release) {
            // Cache the release in case an artifact doesn't already exist for
            // the installed version.
            if ($package->is_installed() && $package->is_installed_release($release)) {
                try {
                    $release = $this->release_manager->archive($release);
                } catch (SatispressException $e) {
                    $this->logger->error(
                        'Error archiving {package}.',
                        [
                            'exception' => $e,
                            'package' => $package->get_name(),
                        ]
                    );
                }
            }

            $version = $release->get_version();

            try {
                $data[ $version ] = [
                    'name' => $package->get_name(),
                    'version' => $version,
                    'version_normalized' => $this->version_parser->normalize($version),
                    'dist' => [
                        'type' => 'zip',
                        'url' => $release->get_download_url(),
                        'shasum' => $this->release_manager->checksum('sha1', $release),
                    ],
                    'require' => [
                        'composer/installers' => '^1.0 || ^2.0',
                    ],
                    'type' => $package->get_type(),
                    'authors' => [
                        [
                            'name' => $package->get_author(),
                            'homepage' => esc_url($package->get_author_url()),
                        ],
                    ],
                    'description' => $package->get_description(),
                    'homepage' => $package->get_homepage(),
                    'published-time' => $this->release_manager->published_time($release)->format(DateTimeInterface::RFC3339),
                ];
            } catch (FileNotFound $e) {
                $this->logger->error(
                    'Package artifact could not be found for {package}:{version}.',
                    [
                        'exception' => $e,
                        'package' => $package->get_name(),
                        'version' => $version,
                    ]
                );
            } catch (UnexpectedValueException $e) {
                $this->logger->error(
                    'Invalid version string for {package}:{version}.',
                    [
                        'exception' => $e,
                        'package' => $package->get_name(),
                        'version' => $version,
                    ]
                );
            }
        }

        return $data;
    }
}
