<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Exception;

use InvalidArgumentException;

/**
 * A file name is not safe to use.
 * @package TheFrosty\SatisPress\Exception
 */
final class InvalidFileName extends InvalidArgumentException implements SatispressException
{
    /**
     * Create an exception from the result of `validate_file()`.
     * @param string $filename File name.
     * @param int $validation_code Result of `validate_file()`.
     * @return self
     */
    public static function withValidationCode(string $filename, int $validation_code): self
    {
        $reason = match ($validation_code) {
            1 => 'contains directory traversal',
            2 => 'contains a Windows drive path',
            3 => 'is not in the allowed files list',
            default => 'is not valid',
        };

        return new self("File name '{$filename}' {$reason}.");
    }
}
