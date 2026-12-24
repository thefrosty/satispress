<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use LogicException;
use PclZip;
use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Exception\FileDownloadFailed;
use TheFrosty\SatisPress\Exception\FileNotFound;
use TheFrosty\SatisPress\Exception\FileOperationFailed;
use TheFrosty\SatisPress\Exception\InvalidPackageArtifact;
use TheFrosty\SatisPress\Exception\PackageNotInstalled;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\Validator\ArtifactValidator;
use Throwable;
use function apply_filters;
use function array_filter;
use function array_map;
use function array_values;
use function copy;
use function dirname;
use function download_url;
use function file;
use function is_file;
use function is_wp_error;
use function sprintf;
use function str_starts_with;
use function trim;
use function wp_delete_file;
use function wp_tempnam;
use const ABSPATH;
use const PCLZIP_OPT_REMOVE_PATH;

/**
 * Creates release archives in the system's temporary directory.
 *
 * Its methods return the archive's absolute path. The caller has to move or delete the archive.
 * @package TheFrosty\SatisPress
 */
class Archiver
{
    /**
     * Filters the names of the top-level files and directories to leave out of an archive. Receives the names and
     * the release.
     */
    public const string FILTER_EXCLUDES = 'satispress_archive_excludes';

    /**
     * Filters the URL a release is downloaded from. Receives the URL and the release.
     */
    public const string FILTER_DOWNLOAD_URL = 'satispress_package_download_url';

    /**
     * Files and directories to leave out of packages without a `.distignore` file.
     */
    private const array DEFAULT_EXCLUDES = ['.DS_Store', '.git'];

    /**
     * Checks for archives from somewhere else than an installed package.
     * @var iterable<ArtifactValidator>
     */
    private iterable $validators = [];

    /**
     * Archiver constructor.
     * @param LoggerInterface $logger Logger.
     */
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    /**
     * Set the checks for archives from somewhere else than an installed package.
     * @param iterable $validators Validators.
     * @return static
     */
    public function registerValidators(iterable $validators): static
    {
        $this->validators = $validators;

        return $this;
    }

    /**
     * Archive an installed package.
     * @param Package $package Package.
     * @param string $version Version.
     * @return string Absolute path of the archive.
     * @throws PackageNotInstalled If the package isn't installed.
     * @throws FileOperationFailed If the archive can't be created.
     */
    public function archiveFromSource(Package $package, string $version): string
    {
        if (!$package->isInstalled()) {
            throw PackageNotInstalled::unableToArchiveFromSource($package);
        }

        $release = $package->getRelease($version);
        $is_single_file = $package instanceof Plugin && $package->isSingleFile();
        $filename = $this->createTemporaryFile($release);

        // Archives have the package's directory at the top level, except for single-file plugins.
        $contents = new PclZip($filename)->create(
            $package->getFiles($this->getExcludedFiles($package, $release)),
            PCLZIP_OPT_REMOVE_PATH,
            $is_single_file ? $package->getDirectory() : dirname($package->getDirectory())
        );

        if ($contents === 0) {
            wp_delete_file($filename);

            throw FileOperationFailed::unableToCreateZipFile($filename);
        }

        $this->logger->info('Archived {package} {version} from source.', [
            'package' => $package->getName(),
            'version' => $version,
        ]);

        return $filename;
    }

    /**
     * Download a release.
     * @param Release $release Release.
     * @return string Absolute path of the archive.
     * @throws FileDownloadFailed If the archive can't be downloaded.
     * @throws Throwable If a validator rejects the archive.
     */
    public function archiveFromUrl(Release $release): string
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';

        $filename = download_url(
            (string)apply_filters(self::FILTER_DOWNLOAD_URL, $release->getSourceUrl(), $release)
        );

        if (is_wp_error($filename)) {
            $this->logger->error('Download failed.', [
                'error' => $filename,
                'url' => UrlRedactor::redact($release->getSourceUrl()),
            ]);

            throw FileDownloadFailed::forFileName($release->getFile());
        }

        $this->validateTemporaryFile($filename, $release);
        $this->logger->info('Archived {package} {version} from URL.', [
            'package' => $release->getPackage()->getName(),
            'version' => $release->getVersion(),
        ]);

        return $filename;
    }

    /**
     * Copy a zip file on this server.
     * @param Release $release Release.
     * @param string $source Absolute path of the zip file.
     * @return string Absolute path of the archive.
     * @throws FileNotFound If the zip file doesn't exist.
     * @throws FileOperationFailed If the zip file can't be copied.
     * @throws Throwable If a validator rejects the archive.
     */
    public function archiveFromFile(Release $release, string $source): string
    {
        if (!is_file($source)) {
            throw FileNotFound::forInvalidSource($source);
        }

        $filename = $this->createTemporaryFile($release);

        if (!copy($source, $filename)) {
            wp_delete_file($filename);

            throw FileOperationFailed::unableToCopyFile($source);
        }

        $this->validateTemporaryFile($filename, $release);
        $this->logger->info('Archived {package} {version} from a file.', [
            'package' => $release->getPackage()->getName(),
            'version' => $release->getVersion(),
        ]);

        return $filename;
    }

    /**
     * Check an archive, and delete it if it's not valid.
     * @param string $filename Absolute path of the archive.
     * @param Release $release Release.
     * @throws Throwable If a validator rejects the archive.
     */
    private function validateTemporaryFile(string $filename, Release $release): void
    {
        try {
            $this->validate($filename, $release);
        } catch (Throwable $exception) {
            wp_delete_file($filename);

            throw $exception;
        }
    }

    /**
     * Check an archive.
     * @param string $filename Absolute path of the archive.
     * @param Release $release Release.
     * @throws InvalidPackageArtifact If a validator rejects the archive.
     * @throws LogicException If a validator doesn't implement the interface.
     */
    private function validate(string $filename, Release $release): void
    {
        foreach ($this->validators as $validator) {
            if (!$validator instanceof ArtifactValidator) {
                throw new LogicException(
                    sprintf('Artifact validators must implement %s.', ArtifactValidator::class)
                );
            }

            if (!$validator->validate($filename, $release)) {
                throw InvalidPackageArtifact::rejected($release->getFile());
            }
        }
    }

    /**
     * Create an empty file with a unique name, so requests that archive the same release don't share it.
     * @param Release $release Release.
     * @return string Absolute path.
     * @throws FileOperationFailed If the temporary directory isn't writable.
     */
    private function createTemporaryFile(Release $release): string
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';

        $filename = wp_tempnam($release->getFile());

        return $filename === '' ?
            throw FileOperationFailed::unableToCreateTemporaryFile($release->getFile()) : $filename;
    }

    /**
     * Get the names of the top-level files and directories to leave out of an archive.
     * @param Package $package Package.
     * @param Release $release Release.
     * @return string[]
     */
    private function getExcludedFiles(Package $package, Release $release): array
    {
        $distignore = $package->getPath('.distignore');
        // The directory of a single-file plugin is the whole plugins directory.
        $is_single_file = $package instanceof Plugin && $package->isSingleFile();

        return (array)apply_filters(
            self::FILTER_EXCLUDES,
            !$is_single_file && is_file($distignore) ?
                $this->parseDistignore($distignore) : self::DEFAULT_EXCLUDES,
            $release
        );
    }

    /**
     * Get the names in a `.distignore` file.
     * @param string $filename Absolute path.
     * @return string[]
     */
    private function parseDistignore(string $filename): array
    {
        return array_values(
            array_filter(
                array_map(
                    // `/tests` and `tests/` are the same top-level directory as `tests`.
                    static fn(string $line): string => trim($line, "/ \t\r\n"),
                    (array)file($filename)
                ),
                static fn(string $name): bool => $name !== '' && !str_starts_with($name, '#')
            )
        );
    }
}
