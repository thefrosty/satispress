<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\HTTP\ResponseBody;

use Override;

/**
 * An empty body.
 * @package TheFrosty\SatisPress\HTTP\ResponseBody
 */
final class NullBody implements ResponseBody
{
    #[Override]
    public function emit(): void
    {
        // Nothing to send.
    }
}
