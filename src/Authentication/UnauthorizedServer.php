<?php
/**
 * Unauthorized authentication server.
 *
 * Prevents access if all authentication methods have failed.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication;

use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\HTTP\Request;

/**
 * Unauthorized authentication server class.
 *
 * @since 0.3.0
 */
class UnauthorizedServer implements Server
{
    /**
     * Check if the server should handle the current request.
     *
     * @since 0.4.0
     *
     * @param Request $request Request instance.
     * @return bool
     */
    public function check_scheme(Request $request): bool
    {
        return true;
    }

    /**
     * Handle authentication.
     *
     * @since 0.3.0
     *
     * @param Request $request Request instance.
     * @throws AuthenticationException If the user has not been authenticated at this point.
     */
    public function authenticate(Request $request): int
    {
        throw AuthenticationException::forAuthenticationRequired();
    }
}
