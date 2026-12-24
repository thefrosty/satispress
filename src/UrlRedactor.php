<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use SensitiveParameter;
use function wp_parse_url;

/**
 * Makes URLs safe to log.
 * @package TheFrosty\SatisPress
 */
final class UrlRedactor
{
    /**
     * Remove the parts of a URL that can have credentials or license keys: the user, query string and fragment.
     * @param string $url URL.
     * @return string Scheme, host, port and path, or an empty string if it isn't a URL.
     */
    public static function redact(#[SensitiveParameter] string $url): string
    {
        $parts = wp_parse_url($url);

        if (empty($parts['host'])) {
            return '';
        }

        $port = empty($parts['port']) ? '' : ':' . $parts['port'];

        return ($parts['scheme'] ?? 'https') . '://' . $parts['host'] . $port . ($parts['path'] ?? '');
    }
}
