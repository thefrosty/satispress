<?php
/**
 * API Key repository.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication\ApiKey;

use SensitiveParameter;
use WP_User;
use WP_User_Query;
use function delete_user_meta;
use function get_user_meta;
use function maybe_unserialize;
use function str_starts_with;
use function strlen;
use function substr;
use function update_user_meta;
use function wp_slash;

/**
 * API Key repository class.
 *
 * @since 0.3.0
 */
class Repository implements ApiKeyRepository
{
    /**
     * Prefix for user meta keys.
     */
    final public const string META_PREFIX = 'satispress_api_key.';

    /**
     * API Key factory.
     *
     * @var Factory
     */
    protected Factory $factory;

    /**
     * Create the API Key repository.
     *
     * @since 0.3.0
     *
     * @param Factory $factory API Key factory.
     */
    public function __construct(Factory $factory)
    {
        $this->factory = $factory;
    }

    /**
     * Find an API Key by its token value.
     *
     * @since 0.3.0
     *
     * @param string $token API Key token.
     * @return ApiKey|null
     */
    public function find_by_token(#[SensitiveParameter] string $token): ?ApiKey
    {
        $meta_key = static::get_meta_key($token);

        $query = new WP_User_Query(
            [
                'number' => 1,
                'count_total' => false,
                'meta_query' => [
                    [
                        'key' => $meta_key,
                        'compare' => 'EXISTS',
                    ],
                ],
            ]
        );

        $users = $query->get_results();
        if (empty($users)) {
            return null;
        }

        $user = $users[0];
        $data = get_user_meta($user->ID, wp_slash($meta_key), true);

        return $this->factory->create($user, $data, $token);
    }

    /**
     * Retrieve all API keys for a given user.
     *
     * @since 0.3.0
     *
     * @param WP_User $user WordPress user.
     * @return ApiKey[] List of API keys.
     */
    public function find_for_user(WP_User $user): array
    {
        $meta = get_user_meta($user->ID);
        $keys = [];

        foreach ($meta as $meta_key => $values) {
            if (!str_starts_with((string)$meta_key, static::META_PREFIX)) {
                continue;
            }

            $token = substr((string)$meta_key, strlen(static::META_PREFIX));
            $data = maybe_unserialize($values[0]);
            $keys[] = $this->factory->create($user, $data, $token);
        }

        return $keys;
    }

    /**
     * Revoke an API Key.
     *
     * @since 0.3.0
     *
     * @param ApiKey $api_key API Key.
     */
    public function revoke(ApiKey $api_key): void
    {
        delete_user_meta(
            $api_key->get_user()->ID,
            static::get_meta_key($api_key->get_token())
        );
    }

    /**
     * Save an API Key.
     *
     * @since 0.3.0
     *
     * @param ApiKey $api_key API Key.
     * @return ApiKey API Key.
     */
    public function save(ApiKey $api_key): ApiKey
    {
        update_user_meta(
            $api_key->get_user()->ID,
            static::get_meta_key($api_key->get_token()),
            $api_key->get_data()
        );

        return $api_key;
    }

    /**
     * Retrieve the meta key for saving API key data.
     *
     * @since 0.3.0
     *
     * @param string $token API key token.
     * @return string
     */
    protected static function get_meta_key(#[SensitiveParameter] string $token): string
    {
        return static::META_PREFIX . $token;
    }
}
