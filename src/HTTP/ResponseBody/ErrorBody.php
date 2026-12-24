<?php
/**
 * HTTP error message body.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\HTTP\ResponseBody;

use WP_Http as HTTP;
use function absint;
use function wp_die;
use function wp_kses_data;

/**
 * HTTP error message body class.
 *
 * @since 0.3.0
 */
class ErrorBody implements ResponseBody
{
    /**
     * Error message.
     *
     * @var string
     */
    protected string $message;

    /**
     * HTTP status code.
     *
     * @var int
     */
    protected int $status_code;

    /**
     * Create an error message body.
     *
     * @since 0.3.0
     *
     * @param string $message Error message.
     * @param int $status_code Optional. HTTP status code.
     */
    public function __construct(string $message, int $status_code = HTTP::INTERNAL_SERVER_ERROR)
    {
        $this->message = $message;
        $this->status_code = $status_code;
    }

    /**
     * Display the error message.
     *
     * @since 0.3.0
     */
    public function emit(): void
    {
        wp_die(
            wp_kses_data($this->message),
            absint($this->status_code)
        );
    }
}
