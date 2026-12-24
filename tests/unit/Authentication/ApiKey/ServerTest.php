<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Authentication\ApiKey;

use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPress\Authentication\ApiKey\ApiKey;
use TheFrosty\SatisPress\Authentication\ApiKey\Factory;
use TheFrosty\SatisPress\Authentication\ApiKey\Repository;
use TheFrosty\SatisPress\Authentication\ApiKey\Server;
use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\HTTP\Request;
use TheFrosty\Tests\SatisPress\TestCase;
use function base64_encode;
use function time;
use const MINUTE_IN_SECONDS;

/**
 * @package TheFrosty\Tests\SatisPress\Authentication\ApiKey
 */
class ServerTest extends TestCase
{
    private Repository $repository;

    private Server $server;

    public static function dataSchemes(): array
    {
        return [
            'API key' => [true, 'Basic', Server::PASSWORD],
            'lowercase scheme' => [true, 'basic', Server::PASSWORD],
            'another password' => [false, 'Basic', 'license'],
            'another scheme' => [false, 'Bearer', Server::PASSWORD],
        ];
    }

    public function setUp(): void
    {
        parent::setUp();

        $this->repository = new Repository($GLOBALS['wpdb']);
        $this->server = new Server($this->repository);
    }

    #[DataProvider('dataSchemes')]
    public function testOnlyHandlesBasicAuthenticationWithItsPassword(bool $expected, string $scheme, string $password): void
    {
        $this->assertSame($expected, $this->server->checkScheme($this->createRequest('key', $password, $scheme)));
    }

    public function testAuthenticatesAsTheKeysUser(): void
    {
        $user = self::factory()->user->create_and_get();
        $api_key = $this->repository->save(new Factory()->create($user));

        $this->assertSame($user->ID, $this->server->authenticate($this->createRequest((string)$api_key->getToken())));
    }

    public function testUnknownKeyIsRejected(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->server->authenticate($this->createRequest('unknown'));
    }

    public function testLastUsedTimeIsUpdatedAtMostOnceAMinute(): void
    {
        $user = self::factory()->user->create_and_get();
        $now = time();
        $recent = $now - MINUTE_IN_SECONDS / 2;
        $old = $now - MINUTE_IN_SECONDS * 2;

        foreach ([$recent => false, $old => true] as $last_used => $is_updated) {
            $api_key = $this->repository->save(
                new Factory()->create($user, [ApiKey::DATA_LAST_USED => $last_used])
            );
            $this->server->authenticate($this->createRequest((string)$api_key->getToken()));
            $saved = $this->repository->findForUserById($user, $api_key->getId())?->getLastUsed();

            $this->assertSame($is_updated, $saved !== $last_used);
            $this->assertGreaterThanOrEqual($last_used, $saved);
        }
    }

    private function createRequest(
        string $username,
        string $password = Server::PASSWORD,
        string $scheme = 'Basic'
    ): Request {
        $request = new Request();
        $request->set_header('Authorization', $scheme . ' ' . base64_encode("{$username}:{$password}"));
        $request->set_header('PHP_AUTH_USER', $username);
        $request->set_header('PHP_AUTH_PW', $password);

        return $request;
    }
}
