<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Validator;

use Override;
use PclZip;
use TheFrosty\SatisPress\Exception\InvalidPackageArtifact;
use TheFrosty\SatisPress\Release;
use function array_any;
use function is_array;
use function str_starts_with;

/**
 * Rejects archives with the `__MACOSX` directory macOS adds, since WordPress would install it as the package.
 * @package TheFrosty\SatisPress\Validator
 */
final class HiddenDirectoryValidator implements ArtifactValidator
{
    private const string HIDDEN_DIRECTORY = '__MACOSX/';

    #[Override]
    public function validate(string $filename, Release $release): bool
    {
        $contents = new PclZip($filename)->listContent();

        // PclZip returns 0 when it can't read the archive.
        if (!is_array($contents)) {
            throw InvalidPackageArtifact::unreadableZip($filename);
        }

        $has_hidden_directory = array_any(
            $contents,
            static fn(array $file): bool => str_starts_with((string)$file['filename'], self::HIDDEN_DIRECTORY)
        );

        return $has_hidden_directory ? throw InvalidPackageArtifact::containsMacOsxDirectory($filename) : true;
    }
}
