<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\Provider\HealthCheck;
use TheFrosty\Tests\SatisPress\TestCase;
use WP_Error;
use WPDieException;
use function add_filter;
use function do_action;
use function json_decode;
use function json_encode;
use function ob_get_clean;
use function ob_start;
use function remove_all_actions;
use function update_option;
use function wp_json_encode;

/**
 * @package TheFrosty\Tests\SatisPress\Provider
 */
class HealthCheckTest extends TestCase
{
    /**
     * Number of requests the check sent.
     */
    private int $requests = 0;

    public static function dataFailures(): array
    {
        $error = ['success' => false, 'data' => ['message' => 'It <a href="https://example.org">failed</a>.<script>']];

        return [
            'error from the site' => [
                'It <a href="https://example.org">failed</a>.</p>',
                ['body' => (string)json_encode($error)],
            ],
            'request error' => ['Timed out', new WP_Error('http_request_failed', 'Timed out')],
            'something else than JSON' => ['isn’t valid', ['body' => '<html></html>']],
            'other JSON' => ['isn’t valid', ['body' => '[]']],
        ];
    }

    public static function dataHeaders(): array
    {
        $user = ['PHP_AUTH_USER' => 'key'];
        $password = ['PHP_AUTH_PW' => 'satispress'];
        $authorization = ['Authorization' => 'Basic abc'];

        return [
            'everything' => [null, $authorization + $user + $password],
            'nothing' => ['missing_header', []],
            'no username' => ['missing_user', $authorization + $password],
            'no password' => ['invalid_password', $authorization + $user],
            'another password' => ['invalid_password', $authorization + $user + ['PHP_AUTH_PW' => 'other']],
        ];
    }

    public function setUp(): void
    {
        parent::setUp();
        update_option('permalink_structure', '/%postname%/');
    }

    public function testNoNoticesWhenEverythingWorks(): void
    {
        $this->setResponse(['body' => wp_json_encode(['success' => true])]);

        $this->assertSame('', $this->getNotices());
        $this->assertSame('', $this->getNotices());
        // The second time, it remembers that the check passed.
        $this->assertSame(1, $this->requests);
    }

    public function testPlainPermalinksAreANotice(): void
    {
        $this->setResponse(['body' => wp_json_encode(['success' => true])]);
        update_option('permalink_structure', '');

        $this->assertStringContainsString('options-permalink.php', $this->getNotices());
    }

    #[DataProvider('dataFailures')]
    public function testFailedCheckIsANoticeEveryTime(string $expected, array|WP_Error $response): void
    {
        $this->setResponse($response);

        $this->assertStringContainsString($expected, $this->getNotices());
        $this->assertStringContainsString($expected, $this->getNotices());
        $this->assertSame(2, $this->requests);
    }

    #[DataProvider('dataHeaders')]
    public function testResponseTellsWhatTheServerPassedOn(?string $expected, array $headers): void
    {
        $request = new Request();

        foreach ($headers as $name => $value) {
            $request->set_header($name, $value);
        }

        // Leave out the plugin's own health check.
        remove_all_actions('admin_post_nopriv_' . HealthCheck::ACTION);
        new HealthCheck($request)->addHooks();
        add_filter('wp_doing_ajax', '__return_true');
        add_filter('wp_die_ajax_handler', static fn(): callable => static function (): never {
            throw new WPDieException();
        });

        ob_start();

        try {
            do_action('admin_post_nopriv_' . HealthCheck::ACTION);
        } catch (WPDieException) {
        } finally {
            $response = json_decode((string)ob_get_clean(), true);
        }

        $this->assertSame($expected === null, $response['success']);
        $this->assertSame($expected, $response['data']['code'] ?? null);
    }

    private function getNotices(): string
    {
        ob_start();
        new HealthCheck(new Request())->displayNotices();

        return (string)ob_get_clean();
    }

    private function setResponse(array|WP_Error $response): void
    {
        add_filter('pre_http_request', function () use ($response): array|WP_Error {
            $this->requests++;

            return $response;
        });
    }
}
