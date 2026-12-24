<?php
/**
 * Version sanitizer.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 4.0.1
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use Composer\Semver\VersionParser;
use UnexpectedValueException;
use function preg_match;
use function trim;

/**
 * Version sanitizer class.
 *
 * Lives in a class rather than src/functions.php so code loaded during a
 * SatisPress upgrade can use it. See tests/phpunit/Unit/UpgradeSafetyTest.php.
 *
 * @since 4.0.1
 */
final class VersionSanitizer
{
    /**
     * Regex for the leading version number in a version string.
     */
    public const string LEADING_VERSION_REGEX = '/^v?\d+(?:\.\d+)*(?:-?(?:alpha|beta|rc|patch|pl|p)\.?\d*)?/i';

    /**
     * Sanitize a plugin or theme version for use as a Composer version.
     *
     * Some vendors put extra text in the version header, like
     * "2.7 | built on 11.12.2020 11:47". Composer can't parse those, so the
     * release would be left out of packages.json. Versions Composer accepts
     * are returned unchanged (trimmed); otherwise the leading version number
     * is used.
     *
     * @since 4.0.1
     *
     * @param string $version Version string.
     * @return string
     */
    public static function sanitize(string $version): string
    {
        $version = trim($version);

        if (
            !self::is_valid($version)
            && preg_match(self::LEADING_VERSION_REGEX, $version, $matches)
            && self::is_valid($matches[0])
        ) {
            return $matches[0];
        }

        return $version;
    }

    /**
     * Whether Composer can parse a version string.
     *
     * @since 4.0.1
     *
     * @param string $version Version string.
     * @return bool
     */
    public static function is_valid(string $version): bool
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
