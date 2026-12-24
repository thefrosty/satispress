<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\HTTP\ResponseBody;

/**
 * The body of a response.
 * @package TheFrosty\SatisPress\HTTP\ResponseBody
 */
interface ResponseBody
{
    /**
     * Send the body to the client.
     */
    public function emit(): void;
}
