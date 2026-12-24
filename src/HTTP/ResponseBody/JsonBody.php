<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\HTTP\ResponseBody;

use Override;
use function wp_json_encode;

/**
 * A JSON body.
 * @package TheFrosty\SatisPress\HTTP\ResponseBody
 */
final readonly class JsonBody implements ResponseBody
{
    /**
     * JsonBody constructor.
     * @param mixed $data Data to encode.
     */
    public function __construct(private mixed $data)
    {
    }

    #[Override]
    public function emit(): void
    {
        echo \wp_json_encode($this->data);
    }
}
