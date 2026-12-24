<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\HTTP\ResponseBody;

use Override;
use WP_Http;
use function esc_html;
use function wp_die;

/**
 * WordPress' error page.
 * @package TheFrosty\SatisPress\HTTP\ResponseBody
 */
final readonly class ErrorBody implements ResponseBody
{
    /**
     * ErrorBody constructor.
     * @param string $message Message.
     * @param int $status HTTP status code.
     */
    public function __construct(
        private string $message,
        private int $status = WP_Http::INTERNAL_SERVER_ERROR
    ) {
    }

    #[Override]
    public function emit(): void
    {
        wp_die(esc_html($this->message), $this->status);
    }
}
