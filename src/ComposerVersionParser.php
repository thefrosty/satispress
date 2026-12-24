<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use Composer\Semver\VersionParser as SemverVersionParser;
use Override;

/**
 * Normalizes versions the way Composer does.
 * @package TheFrosty\SatisPress
 */
final readonly class ComposerVersionParser implements VersionParser
{
    /**
     * ComposerVersionParser constructor.
     * @param SemverVersionParser $parser Composer's version parser.
     */
    public function __construct(private SemverVersionParser $parser)
    {
    }

    #[Override]
    public function normalize(string $version, ?string $full_version = null): string
    {
        return $this->parser->normalize($version, $full_version);
    }
}
