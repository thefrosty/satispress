<?php
/**
 * Artifact validator interface.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.7.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Validator;

use TheFrosty\SatisPress\Release;

/**
 * Artifact validator interface.
 *
 * @since 0.7.0
 */
interface ArtifactValidator
{
    /**
     * Validate an artifact.
     *
     * @since 0.7.0
     *
     * @param string $filename Path to the file to validate.
     * @param Release $release Optional. Release instance.
     * @return bool
     */
    public function validate(string $filename, Release $release): bool;
}
