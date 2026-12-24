<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Unit\Provider;

use Brain\Monkey\Functions;
use Mockery;
use TheFrosty\SatisPress\Provider\RewriteRules;
use TheFrosty\Tests\SatisPress\Unit\TestCase;
use function define;
use function defined;
use function time;
use const HOUR_IN_SECONDS;

class RewriteRulesTest extends TestCase
{
    const OTHER_RULE = '^wp-json/?$';

    public function setUp(): void
    {
        parent::setUp();

        if (!defined('HOUR_IN_SECONDS')) {
            define('HOUR_IN_SECONDS', 3600);
        }

        Functions\when('is_network_admin')->justReturn(false);
        Functions\when('update_option')->justReturn(true);
    }

    public function testFlushesWhenFlagIsSet(): void
    {
        $this->mockOptions('yes', [RewriteRules::METADATA_RULE => 'index.php']);
        Functions\expect('flush_rewrite_rules')->once();

        new RewriteRules()->maybeFlushRewriteRules();
    }

    public function testDoesNotFlushWhenRulesArePresent(): void
    {
        $this->mockOptions('no', [RewriteRules::METADATA_RULE => 'index.php']);
        Functions\expect('flush_rewrite_rules')->never();

        new RewriteRules()->maybeFlushRewriteRules();
    }

    public function testFlushesOnceWhenMetadataRuleIsMissing(): void
    {
        $this->mockOptions('no', [self::OTHER_RULE => 'index.php?rest_route=/']);
        Functions\when('get_transient')->justReturn(false);
        Functions\expect('set_transient')->once()->with(RewriteRules::MISSING_RULES_TRANSIENT, Mockery::type('int'), HOUR_IN_SECONDS);
        Functions\expect('flush_rewrite_rules')->once();

        new RewriteRules()->maybeFlushRewriteRules();
    }

    public function testMissingRuleFlushIsThrottled(): void
    {
        $this->mockOptions('no', [self::OTHER_RULE => 'index.php?rest_route=/']);
        Functions\when('get_transient')->justReturn(time());
        Functions\expect('flush_rewrite_rules')->never();

        new RewriteRules()->maybeFlushRewriteRules();
    }

    public function testDoesNotFlushWithPlainPermalinks(): void
    {
        $this->mockOptions('no', '');
        Functions\expect('flush_rewrite_rules')->never();

        new RewriteRules()->maybeFlushRewriteRules();
    }

    protected function mockOptions(string $flag, mixed $rules): void
    {
        Functions\when('get_option')->alias(
            static fn(string $name) => match ($name) {
                'satispress_flush_rewrite_rules' => $flag,
                'rewrite_rules' => $rules,
                default => false,
            }
        );
    }
}
