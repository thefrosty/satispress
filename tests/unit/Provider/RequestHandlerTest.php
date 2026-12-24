<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use Closure;
use DI\Container;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LoggerInterface;
use RuntimeException;
use TheFrosty\SatisPress\Container\ServiceLocator;
use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\SatisPress\HTTP\Response;
use TheFrosty\SatisPress\Provider\RequestHandler;
use TheFrosty\SatisPress\Route\Route;
use TheFrosty\Tests\SatisPress\TestCase;
use TheFrosty\WpUtilities\Exceptions\TerminationException;
use TypeError;
use WP;
use WPDieException;
use function add_filter;
use function do_action_ref_array;
use function remove_all_actions;

/**
 * Tests answering requests through the `parse_request` hook.
 * @package TheFrosty\Tests\SatisPress\Provider
 */
class RequestHandlerTest extends TestCase
{
    public static function expectedErrorProvider(): array
    {
        return [
            'missing package' => [HttpException::forUnknownPackage('secret-plugin'), 'Resource not found.'],
            'forbidden' => [HttpException::forForbiddenResource(), 'Sorry, you cannot view this resource.'],
            'no credentials' => [
                AuthenticationException::forAuthenticationRequired(),
                'Authentication is required for this resource.',
            ],
        ];
    }

    public static function otherRequestProvider(): array
    {
        return [
            'another page' => [[]],
            'empty route' => [['satispress_route' => '']],
            'route is a list' => [['satispress_route' => ['test']]],
        ];
    }

    public function setUp(): void
    {
        parent::setUp();

        // Don't run the plugin's own handler as well.
        remove_all_actions('parse_request');
    }

    public function testSendsTheRoutesResponse(): void
    {
        $params = null;
        $this->addHandler(static function (Request $request) use (&$params): Response {
            $params = [$request['slug'], $request['version']];

            return Response::forJson(['ok' => true]);
        });

        $this->expectOutputString('{"ok":true}');

        try {
            $this->dispatch([
                'satispress_route' => 'test',
                // The version isn't a value a route can use.
                'satispress_params' => ['slug' => 'basic', 'version' => ['1.0']],
            ]);
            $this->fail('Expected WordPress to stop after the response.');
        } catch (TerminationException) {
            $this->assertSame(['basic', null], $params);
        }
    }

    #[DataProvider('otherRequestProvider')]
    public function testIgnoresOtherRequests(array $query_vars): void
    {
        $this->addHandler(fn(): Response => $this->fail('The route should not run.'));
        $this->dispatch($query_vars);

        $this->expectNotToPerformAssertions();
    }

    #[DataProvider('expectedErrorProvider')]
    public function testExpectedErrorsBecomeResponsesInDebugMode(HttpException $exception, string $message): void
    {
        add_filter(RequestHandler::FILTER_DEBUG_MODE, '__return_true');
        $this->addHandler(static fn(): Response => throw $exception);

        $this->expectException(WPDieException::class);
        $this->expectExceptionMessage($message);
        $this->dispatch(['satispress_route' => 'test']);
    }

    public function testUnknownRouteIsNotFound(): void
    {
        $this->addHandler(static fn(): Response => Response::forJson([]));

        $this->expectException(WPDieException::class);
        $this->expectExceptionMessage('Resource not found.');
        $this->dispatch(['satispress_route' => 'unknown']);
    }

    public function testUnexpectedErrorsAreThrownInDebugMode(): void
    {
        add_filter(RequestHandler::FILTER_DEBUG_MODE, '__return_true');
        $this->addHandler(static fn(): Response => throw new TypeError('Wrong type.'));

        $this->expectException(TypeError::class);
        $this->dispatch(['satispress_route' => 'test']);
    }

    public function testUnexpectedErrorsAreLoggedOutsideDebugMode(): void
    {
        $exception = new RuntimeException('Password: hunter2');
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->once())
            ->method('error')
            ->with($this->isString(), ['exception' => $exception, 'route' => 'test']);

        add_filter(RequestHandler::FILTER_DEBUG_MODE, '__return_false');
        $this->addHandler(static fn(): Response => throw $exception, $logger);

        $this->expectException(WPDieException::class);
        $this->expectExceptionMessage('Internal Server Error');
        $this->dispatch(['satispress_route' => 'test']);
    }

    private function addHandler(Closure $handle, ?LoggerInterface $logger = null): void
    {
        $container = new Container();
        $container->set('route', new class ($handle) implements Route {
            public function __construct(private readonly Closure $handle)
            {
            }

            #[Override]
            public function handle(Request $request): Response
            {
                return ($this->handle)($request);
            }
        });

        new RequestHandler(
            new Request(),
            new ServiceLocator($container, ['test' => 'route']),
            $logger ?? $this->createStub(LoggerInterface::class)
        )->addHooks();
    }

    private function dispatch(array $query_vars): void
    {
        $wp = new WP();
        $wp->query_vars = $query_vars;

        do_action_ref_array('parse_request', [&$wp]);
    }
}
