<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

/**
 * Turns versions into a form Composer can compare.
 * @package TheFrosty\SatisPress
 */
interface VersionParser
{
    /**
     * Normalize a version.
     * @param string $version Version.
     * @param string|null $full_version Optional complete version, for error messages.
     * @return string
     * @throws \UnexpectedValueException If the version isn't valid.
     */
    public function normalize(string $version, ?string $full_version = null): string;
}
