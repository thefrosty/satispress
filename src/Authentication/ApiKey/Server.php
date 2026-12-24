<?php
/**
 * API Key authentication server.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication\ApiKey;

use TheFrosty\SatisPress\Authentication\Server as ServerInterface;
use TheFrosty\SatisPress\Exception\AuthenticationException;
use TheFrosty\SatisPress\HTTP\Request;
use function is_wp_error;
use function stripos;
use function time;
use const MINUTE_IN_SECONDS;

/**
 * API Key authentication server class.
 *
 * @since 0.3.0
 */
class Server implements ServerInterface
{
    /**
     * API Key repository.
     *
     * @var ApiKeyRepository
     */
    protected ApiKeyRepository $repository;

    /**
     * Constructor method.
     *
     * @since 0.3.0
     *
     * @param ApiKeyRepository $repository API Key repository.
     */
    public function __construct(ApiKeyRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Check if the server should handle the current request.
     *
     * @since 0.4.0
     *
     * @param Request $request Request instance.
     * @return bool
     */
    public function check_scheme(Request $request): bool
    {
        $header = $request->get_header('authorization');

        // Bail if the authorization header doesn't exist.
        if ($header === null || stripos((string)$header, 'basic ') !== 0) {
            return false;
        }

        // The password field isn't used for API Key authentication.
        $realm = $request->get_header('PHP_AUTH_PW');

        // Bail if this isn't a SatisPress authentication request.
        return $realm === 'satispress';
    }

    /**
     * Handle authentication.
     *
     * @since 0.3.0
     *
     * @param Request $request Request instance.
     * @throws AuthenticationException If authentication fails.
     * @return int A user ID.
     */
    public function authenticate(Request $request): int
    {
        $api_key_id = $request->get_header('PHP_AUTH_USER');

        // Bail if an API Key wasn't provided.
        if ($api_key_id === null) {
            throw AuthenticationException::forMissingAuthorizationHeader();
        }

        $api_key = $this->repository->find_by_token($api_key_id);

        // Bail if the API Key doesn't exist.
        if ($api_key === null) {
            throw AuthenticationException::forInvalidCredentials();
        }

        $user = $api_key->get_user();

        // Bail if the user couldn't be determined.
        if (!$this->validate_user($user)) {
            throw AuthenticationException::forInvalidCredentials();
        }

        $this->maybe_update_last_used_time($api_key);

        return $user->ID;
    }

    /**
     * Update the last used time if it's been more than a minute.
     *
     * @since 0.3.0
     *
     * @param ApiKey $api_key API Key.
     */
    protected function maybe_update_last_used_time(ApiKey $api_key): void
    {
        $timestamp = time();
        $last_used = $api_key['last_used'] ?? 0;

        if ($timestamp - $last_used < MINUTE_IN_SECONDS) {
            return;
        }

        $api_key['last_used'] = $timestamp;
        $this->repository->save($api_key);
    }

    /**
     * Whether a user is valid.
     *
     * @since 0.3.0
     *
     * @param mixed $user WordPress user instance.
     * @return bool
     */
    protected function validate_user(mixed $user): bool
    {
        return !empty($user) && !is_wp_error($user) && $user->exists();
    }
}
