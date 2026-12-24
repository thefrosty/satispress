<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication;

use TheFrosty\SatisPress\HTTP\Request;

/**
 * Authenticates requests to SatisPress' routes.
 *
 * Add one with the `satispress_authentication_servers` filter. SatisPress uses the first server that supports a
 * request's credentials.
 * @package TheFrosty\SatisPress\Authentication
 */
interface Server
{
    /**
     * Whether this server supports the request's credentials. It doesn't check whether they're valid.
     * @param Request $request Request.
     * @return bool
     */
    public function checkScheme(Request $request): bool;

    /**
     * Get the ID of the user the credentials belong to.
     * @param Request $request Request.
     * @return int
     * @throws \TheFrosty\SatisPress\Exception\AuthenticationException If the credentials aren't valid.
     */
    public function authenticate(Request $request): int;
}
