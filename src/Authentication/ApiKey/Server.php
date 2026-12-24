<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication\ApiKey;

use Override;
use TheFrosty\SatisPress\Authentication\Server as ServerInterface;
use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\HTTP\Request;
use function stripos;
use function time;
use const MINUTE_IN_SECONDS;

/**
 * Authenticates requests that have an API key as the username of Basic authentication, and `satispress` as the
 * password.
 * @package TheFrosty\SatisPress\Authentication\ApiKey
 */
final readonly class Server implements ServerInterface
{
    /**
     * Password that tells SatisPress the username is an API key.
     */
    public const string PASSWORD = 'satispress';

    /**
     * Server constructor.
     * @param ApiKeyRepository $repository API key repository.
     */
    public function __construct(private ApiKeyRepository $repository)
    {
    }

    #[Override]
    public function checkScheme(Request $request): bool
    {
        return stripos((string)$request->get_header('authorization'), 'basic ') === 0 &&
            $request->get_header('PHP_AUTH_PW') === self::PASSWORD;
    }

    #[Override]
    public function authenticate(Request $request): int
    {
        $token = $request->get_header('PHP_AUTH_USER');

        if ($token === null) {
            throw AuthenticationException::forMissingAuthorizationHeader();
        }

        $api_key = $this->repository->findByToken($token);

        if ($api_key === null || !$api_key->getUser()->exists()) {
            throw AuthenticationException::forInvalidCredentials();
        }

        $now = time();

        // Composer sends many requests at once, so don't write to the database for each one.
        if ($now - $api_key->getLastUsed() >= MINUTE_IN_SECONDS) {
            $this->repository->update($api_key->withLastUsed($now));
        }

        return $api_key->getUser()->ID;
    }
}
