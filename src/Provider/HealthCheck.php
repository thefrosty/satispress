<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Provider;

use TheFrosty\SatisPress\Authentication\ApiKey\Server;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Http;
use function __;
use function add_query_arg;
use function admin_url;
use function apply_filters;
use function base64_encode;
use function esc_html__;
use function esc_url;
use function get_option;
use function get_transient;
use function is_wp_error;
use function json_decode;
use function printf;
use function set_transient;
use function sprintf;
use function wp_kses;
use function wp_remote_get;
use function wp_remote_retrieve_body;
use function wp_send_json_error;
use function wp_send_json_success;
use const DAY_IN_SECONDS;

/**
 * Checks what Composer needs to connect: permalinks, and a server that passes Basic authentication on to PHP.
 * @package TheFrosty\SatisPress\Provider
 */
class HealthCheck extends AbstractHookProvider
{
    /**
     * Action of the request that checks the authorization header.
     */
    final public const string ACTION = 'satispress_check_authorization_header';

    /**
     * Transient that remembers a check that passed, so the settings screen doesn't send a request every time.
     */
    final public const string TRANSIENT = 'satispress_authorization_header_works';

    /**
     * Username of the request. The check doesn't use a real API key.
     */
    private const string USERNAME = '%api_key%';

    /**
     * Seconds to wait for a response.
     */
    private const int TIMEOUT = 10;

    /**
     * HealthCheck constructor.
     * @param Request $request Current request.
     */
    public function __construct(private readonly Request $request)
    {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('admin_post_nopriv_' . self::ACTION, [$this, 'handleRequest']);
    }

    /**
     * Show a notice for each check that fails.
     */
    public function displayNotices(): void
    {
        if (empty(get_option('permalink_structure'))) {
            $this->displayNotice(
                sprintf(
                    /* translators: %s: URL of the permalinks screen */
                    __('SatisPress needs pretty permalinks. <a href="%s">Turn on permalinks</a>.', 'satispress'),
                    esc_url(admin_url('options-permalink.php'))
                )
            );
        }

        $error = $this->getAuthorizationHeaderError();

        if ($error !== null) {
            $this->displayNotice($error);
        }
    }

    /**
     * Check whether the server passes the authorization header on to PHP, by sending a request to this site.
     * @return string|null Error message, or null if it does.
     */
    public function getAuthorizationHeaderError(): ?string
    {
        if (get_transient(self::TRANSIENT) !== false) {
            return null;
        }

        $response = wp_remote_get(add_query_arg('action', self::ACTION, admin_url('admin-post.php')), [
            'headers' => ['Authorization' => 'Basic ' . base64_encode(self::USERNAME . ':' . Server::PASSWORD)],
            // WordPress uses this filter for its requests to the same site.
            'sslverify' => apply_filters('https_local_ssl_verify', false),
            'timeout' => self::TIMEOUT,
        ]);

        if (is_wp_error($response)) {
            return sprintf(
                /* translators: %s: error message */
                __('The authorization header check got an unexpected error. %s', 'satispress'),
                $response->get_error_message()
            );
        }

        $result = json_decode((string)wp_remote_retrieve_body($response));

        if (!isset($result->success)) {
            return __('The authorization header check failed, because the response isn’t valid.', 'satispress');
        }

        if ($result->success !== true) {
            return (string)($result->data->message ?? '');
        }

        set_transient(self::TRANSIENT, true, DAY_IN_SECONDS);

        return null;
    }

    /**
     * Respond to the check with what the server passed on to PHP.
     */
    protected function handleRequest(): void
    {
        if (empty($this->request->get_header('authorization'))) {
            $this->sendError(
                'missing_header',
                sprintf(
                    /* translators: %s: URL of the documentation */
                    __(
                        'The authorization header check failed, because the header is missing. <a href="%s">Learn how to fix this</a>.',
                        'satispress'
                    ),
                    'https://github.com/thefrosty/satispress/blob/develop/docs/troubleshooting.md#basic-auth-not-working'
                )
            );
        }

        if (empty($this->request->get_header('PHP_AUTH_USER'))) {
            $this->sendError(
                'missing_user',
                __('The authorization header check failed, because the username is missing.', 'satispress')
            );
        }

        if ($this->request->get_header('PHP_AUTH_PW') !== Server::PASSWORD) {
            $this->sendError(
                'invalid_password',
                __('The authorization header check failed, because the password isn’t what was sent.', 'satispress')
            );
        }

        wp_send_json_success();
    }

    /**
     * Send an error and end the request.
     * @param string $code Error code.
     * @param string $message Error message.
     */
    private function sendError(string $code, string $message): void
    {
        wp_send_json_error(['code' => $code, 'message' => $message], WP_Http::UNAUTHORIZED);
    }

    /**
     * Display an error notice.
     * @param string $message Message, which can have links.
     */
    private function displayNotice(string $message): void
    {
        printf(
            '<div class="notice notice-error"><p><strong>%s:</strong> %s</p></div>',
            esc_html__('Health Check', 'satispress'),
            wp_kses($message, ['a' => ['href' => true]])
        );
    }
}
