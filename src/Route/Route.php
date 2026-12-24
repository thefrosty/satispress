<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Route;

use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;

/**
 * Answers requests to one of SatisPress' URLs.
 * @package TheFrosty\SatisPress\Route
 */
interface Route
{
    /**
     * Create the response to a request.
     * @param Request $request Request.
     * @return Response
     * @throws \TheFrosty\SatisPress\Exception\HttpException If the request can't be answered.
     */
    public function handle(Request $request): Response;
}
