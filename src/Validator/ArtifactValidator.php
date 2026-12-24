<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Validator;

use TheFrosty\SatisPress\Release;

/**
 * Checks a downloaded archive before SatisPress stores it.
 * @package TheFrosty\SatisPress\Validator
 */
interface ArtifactValidator
{
    /**
     * Whether the archive is valid.
     * @param string $filename Absolute path of the archive.
     * @param Release $release Release.
     * @return bool
     * @throws \TheFrosty\SatisPress\Exception\InvalidPackageArtifact If it isn't, with the reason.
     */
    public function validate(string $filename, Release $release): bool;
}
