<?php
/**
 * URL redactor.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 4.0.1
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use function wp_parse_url;

/**
 * URL redactor class.
 *
 * @since 4.0.1
 */
final class UrlRedactor
{
    /**
     * Retrieve a version of a URL that's safe to write to logs.
     *
     * Package download URLs often carry license keys, signed tokens or
     * credentials in the query string or user info, so only the scheme, host,
     * port and path are kept.
     *
     * @since 4.0.1
     *
     * @param string $url URL.
     * @return string
     */
    public static function redact(string $url): string
    {
        $parts = wp_parse_url($url);

        if (empty($parts['host'])) {
            return '';
        }

        $redacted = ( $parts['scheme'] ?? 'https' ) . '://' . $parts['host'];

        if (!empty($parts['port'])) {
            $redacted .= ':' . $parts['port'];
        }

        return $redacted . ( $parts['path'] ?? '' );
    }
}
