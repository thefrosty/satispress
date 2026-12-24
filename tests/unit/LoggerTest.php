<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LogLevel;
use RuntimeException;
use TheFrosty\SatisPress\Logger;
use WP_Error;
use function file_exists;
use function file_get_contents;
use function ini_set;

/**
 * Tests what's written to the error log.
 * @package TheFrosty\Tests\SatisPress
 */
class LoggerTest extends TestCase
{
    private string $log;

    private string|false $original_log;

    public static function levelProvider(): array
    {
        return [
            'same level' => [LogLevel::WARNING, LogLevel::WARNING, true],
            'more severe' => [LogLevel::WARNING, LogLevel::ERROR, true],
            'less severe' => [LogLevel::WARNING, LogLevel::NOTICE, false],
            'logging off' => ['', LogLevel::EMERGENCY, false],
            'unknown level' => [LogLevel::DEBUG, 'loud', false],
        ];
    }

    public static function contextProvider(): array
    {
        $stringable = new class {
            public function __toString(): string
            {
                return 'text';
            }
        };

        return [
            'text' => ['basic', 'basic'],
            'number' => [2, '2'],
            'object with __toString()' => [$stringable, 'text'],
            'WordPress error' => [new WP_Error('code', 'It failed.'), 'It failed.'],
            'array' => [['a/b'], '["a/b"]'],
        ];
    }

    public function setUp(): void
    {
        parent::setUp();

        $this->log = $this->createDirectory() . '/error.log';
        $this->original_log = ini_set('error_log', $this->log);
    }

    public function tearDown(): void
    {
        ini_set('error_log', (string)$this->original_log);
        parent::tearDown();
    }

    #[DataProvider('levelProvider')]
    public function testLogsFromTheMinimumLevel(string $minimum, string $level, bool $expected): void
    {
        new Logger($minimum)->log($level, 'Message');

        $this->assertSame($expected, file_exists($this->log));
    }

    #[DataProvider('contextProvider')]
    public function testFillsInPlaceholders(mixed $value, string $expected): void
    {
        new Logger(LogLevel::DEBUG)->error('Package: {value}.', ['value' => $value]);

        $this->assertStringContainsString("SATISPRESS.ERROR: Package: {$expected}.", $this->getLog());
    }

    public function testAddsTheRestOfTheContext(): void
    {
        new Logger(LogLevel::DEBUG)->error('Failed.', [
            'exception' => new RuntimeException('No space left.'),
            'version' => '1.0',
            'error' => new WP_Error('code', 'It failed.'),
        ]);

        $this->assertStringContainsString('Failed. {"version":"1.0","error":"It failed."} {"message":"No space left."', $this->getLog());
    }

    private function getLog(): string
    {
        return (string)file_get_contents($this->log);
    }
}
