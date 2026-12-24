<?php
/**
 * Composer version parser.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use Composer\Semver\VersionParser as SemverVersionParser;

/**
 * Composer version parser class.
 *
 * @package TheFrosty\SatisPress
 * @since 0.3.0
 */
final readonly class ComposerVersionParser implements VersionParser
{
    /**
     * Initialize the version parser.
     *
     * @since 0.3.0
     *
     * @param SemverVersionParser $parser Version parser.
     */
    public function __construct(private SemverVersionParser $parser)
    {
    }

    /**
     * Normalizes a version string to be able to perform comparisons on it.
     *
     * @since 0.3.0
     *
     * @throws \UnexpectedValueException Thrown when given an invalid version string.
     *
     * @param string $version Version string.
     * @param string $full_version Optional complete version string to give more context.
     * @return string Normalized version string.
     */
    public function normalize(string $version, ?string $full_version = null): string
    {
        return $this->parser->normalize($version, $full_version);
    }
}
