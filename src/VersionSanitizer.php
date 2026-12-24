<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use Composer\Semver\VersionParser;
use UnexpectedValueException;
use function preg_match;
use function trim;

/**
 * Cleans up versions that Composer can't parse.
 * @package TheFrosty\SatisPress
 */
final class VersionSanitizer
{
    /**
     * Matches a version at the start of a string, such as "2.7" in "2.7 | built on 11.12.2020 11:47".
     */
    public const string LEADING_VERSION_REGEX = '/^v?\d+(?:\.\d+)*(?:-?(?:alpha|beta|rc|patch|pl|p)\.?\d*)?/i';

    /**
     * Get the valid part of a version.
     * @param string $version Version.
     * @return string The version at the start of the string if only that is valid, otherwise the trimmed string.
     */
    public static function sanitize(string $version): string
    {
        $version = trim($version);

        if (
            !self::isValid($version) &&
            preg_match(self::LEADING_VERSION_REGEX, $version, $matches) === 1 &&
            self::isValid($matches[0])
        ) {
            return $matches[0];
        }

        return $version;
    }

    /**
     * Whether Composer can parse a version.
     * @param string $version Version.
     * @return bool
     */
    public static function isValid(string $version): bool
    {
        if ($version === '') {
            return false;
        }

        try {
            new VersionParser()->normalize($version);
        } catch (UnexpectedValueException) {
            return false;
        }

        return true;
    }
}
