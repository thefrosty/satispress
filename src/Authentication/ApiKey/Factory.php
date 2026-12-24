<?php
/**
 * API Key factory.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication\ApiKey;

use SensitiveParameter;
use WP_User;
use function TheFrosty\SatisPress\generate_random_string;
use function time;

/**
 * API Key factory class.
 *
 * @since 0.3.0
 */
final class Factory
{
    /**
     * Create a new API key for a user.
     *
     * @since 0.3.0
     *
     * @param WP_User $user WordPress user.
     * @param array|null $data Optional. Additional data associated with the API key.
     * @param string|null $token Optional. API Key token.
     * @return ApiKey
     */
    public function create(
        WP_User $user,
        ?array $data = null,
        #[SensitiveParameter] ?string $token = null
    ): ApiKey {
        $data ??= [];

        if (!isset($data['created'])) {
            $data['created'] = time();
        }

        if (empty($token)) {
            $token = self::generate_token();
        }

        return new ApiKey($user, $token, $data);
    }

    /**
     * Generate an API key token.
     *
     * @since 0.3.0
     *
     * @return string
     */
    private static function generate_token(): string
    {
        return generate_random_string(ApiKey::TOKEN_LENGTH);
    }
}
