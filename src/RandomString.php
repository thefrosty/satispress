<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use Random\Randomizer;

/**
 * Generates random strings that are safe to use as secrets.
 * @package TheFrosty\SatisPress
 */
final class RandomString
{
    private const string CHARACTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';

    /**
     * Generate a string of letters and digits.
     * @param int $length Number of characters.
     * @return string
     */
    public static function generate(int $length): string
    {
        // Uses the system's secure random number generator by default.
        return new Randomizer()->getBytesFromString(self::CHARACTERS, $length);
    }
}
