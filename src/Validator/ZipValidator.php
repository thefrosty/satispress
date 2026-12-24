<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Validator;

use Override;
use PclZip;
use TheFrosty\SatisPress\Exception\InvalidPackageArtifact;
use TheFrosty\SatisPress\Release;

/**
 * Rejects files that aren't zip archives, such as an HTML error page.
 * @package TheFrosty\SatisPress\Validator
 */
final class ZipValidator implements ArtifactValidator
{
    #[Override]
    public function validate(string $filename, Release $release): bool
    {
        // PclZip returns 0 when it can't read the archive.
        return new PclZip($filename)->properties() === 0 ?
            throw InvalidPackageArtifact::unreadableZip($filename) : true;
    }
}
