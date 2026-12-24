<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Authentication\ApiKey;

use TheFrosty\SatisPress\Authentication\ApiKey\ApiKey;
use TheFrosty\SatisPress\Authentication\ApiKey\Factory;
use TheFrosty\Tests\SatisPress\TestCase;
use function add_filter;
use function gmmktime;
use function hash;
use function strlen;
use function substr;
use function update_option;

/**
 * @package TheFrosty\Tests\SatisPress\Authentication\ApiKey
 */
class ApiKeyTest extends TestCase
{
    public function testNewKeyHasATokenAndItsDetails(): void
    {
        $user = self::factory()->user->create_and_get();
        $api_key = new Factory()->create($user, [ApiKey::DATA_NAME => 'Laptop']);
        $token = (string)$api_key->getToken();

        $this->assertSame(ApiKey::TOKEN_LENGTH, strlen($token));
        $this->assertSame(hash('sha256', $token), $api_key->getId());
        $this->assertMatchesRegularExpression('/^' . ApiKey::ID_PATTERN . '$/', $api_key->getId());
        $this->assertSame(substr($token, -4), $api_key->getLastFour());
        $this->assertArrayNotHasKey('token', $api_key->getData());
        $this->assertSame($token, $api_key->toArray()['token']);
        $this->assertNotSame($token, new Factory()->create($user)->getToken());
    }

    public function testStoredKeyHasNoToken(): void
    {
        $api_key = new ApiKey(self::factory()->user->create_and_get(), ApiKey::createId('token'));

        $this->assertNull($api_key->getToken());
        $this->assertArrayNotHasKey('token', $api_key->toArray());
        $this->assertSame('', $api_key->getName());
        $this->assertSame('', $api_key->toArray()['created']);
        $this->assertSame('', $api_key->toArray()['last_used']);
    }

    public function testDatesUseTheSitesTimeZone(): void
    {
        update_option('date_format', 'Y-m-d');
        // The test suite's configuration sets a time zone with this filter too.
        add_filter('pre_option_timezone_string', static fn(): string => 'Asia/Tokyo', 20);
        $api_key = new ApiKey(self::factory()->user->create_and_get(), 'id', [
            ApiKey::DATA_CREATED => gmmktime(20, 0, 0, 1, 1, 2026),
        ]);

        $this->assertSame('2026-01-02', $api_key->toArray()['created']);
    }
}
