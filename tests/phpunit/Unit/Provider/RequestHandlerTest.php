<?php
declare(strict_types=1);

namespace SatisPress\Test\Unit\Provider;

use Brain\Monkey\Filters;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use RuntimeException;
use SatisPress\Exception\AuthenticationException;
use SatisPress\Exception\HttpException;
use SatisPress\Provider\RequestHandler;
use SatisPress\Test\Unit\TestCase;
use Throwable;

class RequestHandlerTest extends TestCase
{
    public static function exception_provider(): array
    {
        return [
            'HTTP exception (e.g. unknown package)' => [ HttpException::class, false ],
            'authentication exception' => [ AuthenticationException::class, false ],
            'unexpected exception' => [ RuntimeException::class, true ],
        ];
    }

    #[DataProvider('exception_provider')]
    public function test_should_rethrow_in_debug_mode(string $class, bool $expected): void
    {
        Filters\expectApplied('satispress_debug_mode')->andReturn(true);

        $this->assertSame($expected, $this->should_rethrow($this->createMock($class)));
    }

    #[DataProvider('exception_provider')]
    public function test_never_rethrows_outside_debug_mode(string $class): void
    {
        Filters\expectApplied('satispress_debug_mode')->andReturn(false);

        $this->assertFalse($this->should_rethrow($this->createMock($class)));
    }

    protected function should_rethrow(Throwable $e): bool
    {
        // The constructor needs WordPress' REST classes, which aren't loaded
        // in the Unit suite, and should_rethrow() doesn't use its dependencies.
        $handler = new ReflectionClass(RequestHandler::class)->newInstanceWithoutConstructor();

        return ( fn(Throwable $e) => $this->should_rethrow($e) )->call($handler, $e);
    }
}
