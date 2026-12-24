<?php
/**
 * Route interface.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Route;

use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;

/**
 * Route interface.
 *
 * @package TheFrosty\SatisPress
 * @since 0.3.0
 */
interface Route
{
    /**
     * Handle a request.
     *
     * @since 0.3.0
     *
     * @param Request $request HTTP request.
     * @return Response
     */
    public function handle(Request $request): Response;
}
