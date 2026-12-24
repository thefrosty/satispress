<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication\ApiKey;

use SensitiveParameter;
use WP_User;

/**
 * Stores API keys.
 * @package TheFrosty\SatisPress\Authentication\ApiKey
 */
interface ApiKeyRepository
{
    /**
     * Find an API key by the key a client sent.
     * @param string $token Key.
     * @return ApiKey|null
     */
    public function findByToken(#[SensitiveParameter] string $token): ?ApiKey;

    /**
     * Find one of a user's API keys by its ID.
     * @param WP_User $user User.
     * @param string $id ID.
     * @return ApiKey|null
     */
    public function findForUserById(WP_User $user, string $id): ?ApiKey;

    /**
     * Find a user's API keys.
     * @param WP_User $user User.
     * @return ApiKey[]
     */
    public function findForUser(WP_User $user): array;

    /**
     * Store a new API key in place of another one, which stops working at the same time.
     * @param ApiKey $api_key API key to replace.
     * @param ApiKey $replacement New API key for the same user.
     * @return ApiKey|null The new API key, or null if the other one was already revoked.
     */
    public function replace(ApiKey $api_key, ApiKey $replacement): ?ApiKey;

    /**
     * Delete an API key.
     * @param ApiKey $api_key API key.
     */
    public function revoke(ApiKey $api_key): void;

    /**
     * Store a new API key.
     * @param ApiKey $api_key API key.
     * @return ApiKey
     */
    public function save(ApiKey $api_key): ApiKey;

    /**
     * Update the details of an API key, unless it was revoked.
     * @param ApiKey $api_key API key.
     */
    public function update(ApiKey $api_key): void;
}
