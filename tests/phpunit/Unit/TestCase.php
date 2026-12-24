<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit;

use Brain\Monkey;
use Mockery;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

class TestCase extends PHPUnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    public function tearDown(): void
    {
        // Count Brain Monkey (Mockery) expectations as assertions; they're
        // verified in Monkey\tearDown(), so tests relying on them alone
        // aren't reported as risky.
        $this->addToAssertionCount(Mockery::getContainer()->mockery_getExpectationCount());

        Monkey\tearDown();
        parent::tearDown();
    }
}
