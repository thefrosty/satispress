<?php
/**
 * Hidden directory validator.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.7.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Validator;

use PclZip;
use TheFrosty\SatisPress\Exception\InvalidPackageArtifact;
use TheFrosty\SatisPress\Release;
use function is_array;
use function str_starts_with;

/**
 * Hidden directory validator class.
 *
 * @since 0.7.0
 */
class HiddenDirectoryValidator implements ArtifactValidator
{
    /**
     * Check for top level hidden directories in a package artifact.
     *
     * @since 0.7.0
     *
     * @param string $filename Path to the file to validate.
     * @param Release $release Release instance.
     * @throws InvalidPackageArtifact If an artifact contains a top level hidden directory.
     * @return bool
     */
    public function validate(string $filename, Release $release): bool
    {
        $zip = new PclZip($filename);

        $contents = $zip->listContent();

        // PclZip returns 0 when it can't read the archive.
        if (!is_array($contents)) {
            throw InvalidPackageArtifact::unreadableZip($filename);
        }

        if ($this->has_top_level_macosx_directory($contents)) {
            throw InvalidPackageArtifact::containsMacOsxDirectory($filename);
        }

        return true;
    }

    /**
     * Whether a zip archive's contents include a top-level __MACOSX directory.
     *
     * @since 0.7.0
     * @since 4.0.0 Accepts the archive's contents instead of the archive.
     *
     * @param array $contents Archive contents from PclZip::listContent().
     * @return bool
     */
    protected function has_top_level_macosx_directory(array $contents): bool
    {
        foreach ($contents as $file) {
            if (str_starts_with((string)$file['filename'], '__MACOSX/')) {
                return true;
            }
        }

        return false;
    }
}
