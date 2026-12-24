<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Provider;

use Brain\Monkey\Filters;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use RuntimeException;
use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\Exception\HttpException;
use TheFrosty\SatisPress\Provider\RequestHandler;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use Throwable;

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
        Filters\expectApplied('satispress_debug_mode')->andReturn(true);

        $this->assertSame($expected, $this->shouldRethrow($this->createMock($class)));
    }

    #[DataProvider('exceptionProvider')]
    public function testNeverRethrowsOutsideDebugMode(string $class): void
    {
        Filters\expectApplied('satispress_debug_mode')->andReturn(false);

        $this->assertFalse($this->shouldRethrow($this->createMock($class)));
    }

    protected function shouldRethrow(Throwable $e): bool
    {
        // The constructor needs WordPress' REST classes, which aren't loaded
        // in the Unit suite, and should_rethrow() doesn't use its dependencies.
        $handler = new ReflectionClass(RequestHandler::class)->newInstanceWithoutConstructor();

        return ( fn(Throwable $e) => $this->shouldRethrow($e) )->call($handler, $e);
    }
}
