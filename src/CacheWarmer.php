<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use TheFrosty\SatisPress\Exception\SatispressException;
use TheFrosty\SatisPress\Transformer\ComposerRepositoryTransformer;
use function count;

/**
 * Does the slow work for a package before Composer asks for it: archiving releases and hashing the archives.
 * @package TheFrosty\SatisPress
 */
final readonly class CacheWarmer
{
    /**
     * CacheWarmer constructor.
     * @param ReleaseManager $release_manager Release manager.
     * @param ComposerRepositoryTransformer $transformer Creates Composer's metadata, which needs the hashes.
     */
    public function __construct(
        private ReleaseManager $release_manager,
        private ComposerRepositoryTransformer $transformer
    ) {
    }

    /**
     * Archive an installed package's current release and its update, and hash all of the package's archives.
     * @param Package $package Package.
     * @param string[] $errors Set to the errors from archiving. The other releases can still be installed.
     * @return int Number of releases Composer can install.
     */
    public function warm(Package $package, array &$errors = []): int
    {
        $errors = [];
        $releases = $package->isInstalled() ? [$package->getInstalledRelease(), $package->getLatestRelease()] : [];

        foreach ($releases as $release) {
            try {
                $this->release_manager->archive($release);
            } catch (SatispressException $exception) {
                // Without an update, the latest release is the installed one.
                $errors[$release->getVersion()] = $exception->getMessage();
            }
        }

        return count($this->transformer->transformPackage($package));
    }
}
