<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication;

use Override;
use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\HTTP\Request;

/**
 * Asks for credentials when no other server supports the request.
 * @package TheFrosty\SatisPress\Authentication
 */
final class UnauthorizedServer implements Server
{
    #[Override]
    public function checkScheme(Request $request): bool
    {
        return true;
    }

    #[Override]
    public function authenticate(Request $request): int
    {
        throw AuthenticationException::forAuthenticationRequired();
    }
}
