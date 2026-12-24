<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\Provider\RequestHandler;
use TheFrosty\Tests\SatisPress\TestCase;
use Throwable;
use function add_filter;

class RequestHandlerTest extends TestCase
{
    public static function exceptionProvider(): array
    {
        return [
            'HTTP exception (e.g. unknown package)' => [ HttpException::class, false ],
            'authentication exception' => [ AuthenticationException::class, false ],
            'unexpected exception' => [ RuntimeException::class, true ],
        ];
    }

    #[DataProvider('exceptionProvider')]
    public function testShouldRethrowInDebugMode(string $class, bool $expected): void
    {
        add_filter('satispress_debug_mode', '__return_true');

        $this->assertSame($expected, $this->shouldRethrow($this->createMock($class)));
    }

    #[DataProvider('exceptionProvider')]
    public function testNeverRethrowsOutsideDebugMode(string $class): void
    {
        add_filter('satispress_debug_mode', '__return_false');

        $this->assertFalse($this->shouldRethrow($this->createMock($class)));
    }

    protected function shouldRethrow(Throwable $e): bool
    {
        $handler = $this->getContainer()->get(RequestHandler::class);

        return (fn(): bool => $this->shouldRethrow($e))->call($handler);
    }
}
