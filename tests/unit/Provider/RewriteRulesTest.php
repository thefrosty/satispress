<?php
declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Provider;

use TheFrosty\SatisPress\Provider\RewriteRules;
use TheFrosty\Tests\SatisPress\TestCase;
use function delete_transient;
use function get_option;
use function get_transient;
use function set_transient;
use function time;
use function update_option;
use const HOUR_IN_SECONDS;

class RewriteRulesTest extends TestCase
{
    private const string OTHER_RULE = '^wp-json/?$';

    public function setUp(): void
    {
        parent::setUp();

        // WP_Rewrite adds SatisPress' rules when it writes the rules, so they're back after a flush.
        $this->set_permalink_structure('/%postname%/');
        new RewriteRules()->registerRewriteRules();
        delete_transient(RewriteRules::MISSING_RULES_TRANSIENT);
    }

    public function testFlushesWhenFlagIsSet(): void
    {
        $this->assertTrue($this->isFlushed('yes', [RewriteRules::METADATA_RULE => 'index.php']));
        $this->assertSame('no', get_option('satispress_flush_rewrite_rules'));
    }

    public function testDoesNotFlushWhenRulesArePresent(): void
    {
        $this->assertFalse($this->isFlushed('no', [RewriteRules::METADATA_RULE => 'index.php']));
    }

    public function testFlushesOnceWhenMetadataRuleIsMissing(): void
    {
        $this->assertTrue($this->isFlushed('no', [self::OTHER_RULE => 'index.php?rest_route=/']));
        $this->assertArrayHasKey(RewriteRules::METADATA_RULE, get_option('rewrite_rules'));
        $this->assertNotFalse(get_transient(RewriteRules::MISSING_RULES_TRANSIENT));
    }

    public function testMissingRuleFlushIsThrottled(): void
    {
        set_transient(RewriteRules::MISSING_RULES_TRANSIENT, time(), HOUR_IN_SECONDS);

        $this->assertFalse($this->isFlushed('no', [self::OTHER_RULE => 'index.php?rest_route=/']));
    }

    public function testDoesNotFlushWithPlainPermalinks(): void
    {
        $this->assertFalse($this->isFlushed('no', ''));
    }

    /**
     * Run the check and report whether it flushed the rewrite rules.
     * @param string $flag Value of the `satispress_flush_rewrite_rules` option.
     * @param array|string $rules Value of the `rewrite_rules` option.
     * @return bool
     */
    private function isFlushed(string $flag, array|string $rules): bool
    {
        update_option('satispress_flush_rewrite_rules', $flag);
        update_option('rewrite_rules', $rules);

        new RewriteRules()->maybeFlushRewriteRules();

        return get_option('rewrite_rules') !== $rules;
    }
}
