<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication\ApiKey;

use Override;
use SensitiveParameter;
use WP_User;
use wpdb;
use function add_user_meta;
use function count;
use function delete_user_meta;
use function get_user_meta;
use function get_users;
use function hash_equals;
use function is_array;
use function maybe_serialize;
use function maybe_unserialize;
use function str_starts_with;
use function strlen;
use function substr;
use function update_metadata_by_mid;
use function wp_cache_delete;

/**
 * Stores API keys as user meta.
 *
 * The meta key has the hash of the API key, so finding one is a single lookup, and the database never has the key
 * itself. SatisPress 4 stored the key as it is: `LEGACY_META_PREFIX` followed by the key.
 * @package TheFrosty\SatisPress\Authentication\ApiKey
 */
final readonly class Repository implements ApiKeyRepository
{
    /**
     * Start of the meta key for keys SatisPress 4 stored.
     */
    public const string LEGACY_META_PREFIX = 'satispress_api_key.';

    /**
     * Start of the meta key, followed by the API key's ID.
     *
     * It isn't the prefix SatisPress 4 uses, because 4.x would accept what follows it as an API key after a downgrade.
     */
    public const string META_PREFIX = 'satispress_api_key_hash.';

    /**
     * Repository constructor.
     * @param wpdb $database WordPress database.
     */
    public function __construct(private wpdb $database)
    {
    }

    #[Override]
    public function findByToken(#[SensitiveParameter] string $token): ?ApiKey
    {
        if ($token === '') {
            return null;
        }

        $id = ApiKey::createId($token);
        $user = $this->findUser($id);

        // Clients can send a request before the upgrade has run.
        if ($user === null && $this->hashLegacyKey($token)) {
            $user = $this->findUser($id);
        }

        return $user === null ? null : $this->findForUserById($user, $id);
    }

    #[Override]
    public function findForUserById(WP_User $user, string $id): ?ApiKey
    {
        $data = get_user_meta($user->ID, self::META_PREFIX . $id, true);

        return is_array($data) ? new ApiKey($user, $id, $data) : null;
    }

    #[Override]
    public function findForUser(WP_User $user): array
    {
        $api_keys = [];

        foreach ((array)get_user_meta($user->ID) as $meta_key => $values) {
            if (!str_starts_with((string)$meta_key, self::META_PREFIX)) {
                continue;
            }

            $data = maybe_unserialize($values[0]);
            $id = substr((string)$meta_key, strlen(self::META_PREFIX));
            $api_keys[] = new ApiKey($user, $id, is_array($data) ? $data : []);
        }

        return $api_keys;
    }

    #[Override]
    public function replace(ApiKey $api_key, ApiKey $replacement): ?ApiKey
    {
        $user_id = $api_key->getUser()->ID;

        // It's one query, so there's never a moment when both keys work, or neither of them. If two people replace the
        // same key at once, only one of them gets a new key.
        $replaced = $this->database->update(
            $this->database->usermeta,
            [
                'meta_key' => self::META_PREFIX . $replacement->getId(),
                'meta_value' => maybe_serialize($replacement->getData()),
            ],
            ['user_id' => $user_id, 'meta_key' => self::META_PREFIX . $api_key->getId()]
        );
        wp_cache_delete($user_id, 'user_meta');

        return $replaced ? $replacement : null;
    }

    #[Override]
    public function revoke(ApiKey $api_key): void
    {
        delete_user_meta($api_key->getUser()->ID, self::META_PREFIX . $api_key->getId());
    }

    #[Override]
    public function save(ApiKey $api_key): ApiKey
    {
        add_user_meta(
            $api_key->getUser()->ID,
            self::META_PREFIX . $api_key->getId(),
            $api_key->getData(),
            true
        );

        return $api_key;
    }

    #[Override]
    public function update(ApiKey $api_key): void
    {
        $user_id = $api_key->getUser()->ID;

        // update_user_meta() adds the row if it's gone, which would restore a key that was just revoked.
        $this->database->update(
            $this->database->usermeta,
            ['meta_value' => maybe_serialize($api_key->getData())],
            ['user_id' => $user_id, 'meta_key' => self::META_PREFIX . $api_key->getId()]
        );
        wp_cache_delete($user_id, 'user_meta');
    }

    /**
     * Replace every key SatisPress 4 stored with its hash. The keys keep working.
     * @return int Number of keys.
     */
    public function hashLegacyKeys(): int
    {
        $rows = $this->database->get_results(
            $this->database->prepare(
                "SELECT umeta_id, meta_key, meta_value FROM {$this->database->usermeta} WHERE meta_key LIKE %s",
                $this->database->esc_like(self::LEGACY_META_PREFIX) . '%'
            )
        );

        foreach ($rows as $row) {
            $this->hashLegacyRow($row);
        }

        return count($rows);
    }

    /**
     * Find the user an API key belongs to.
     * @param string $id API key ID.
     * @return WP_User|null
     */
    private function findUser(string $id): ?WP_User
    {
        $users = get_users([
            // Network administrators don't have to be a member of the current site.
            'blog_id' => 0,
            'count_total' => false,
            'meta_compare' => 'EXISTS',
            'meta_key' => self::META_PREFIX . $id,
            'number' => 1,
        ]);

        return $users[0] ?? null;
    }

    /**
     * Replace a key SatisPress 4 stored with its hash.
     * @param string $token Key.
     * @return bool Whether the key exists.
     */
    private function hashLegacyKey(#[SensitiveParameter] string $token): bool
    {
        $row = $this->database->get_row(
            $this->database->prepare(
                "SELECT umeta_id, meta_key, meta_value FROM {$this->database->usermeta} WHERE meta_key = %s LIMIT 1",
                self::LEGACY_META_PREFIX . $token
            )
        );

        // The database ignores case, but keys don't.
        if ($row === null || !hash_equals($this->getLegacyToken($row), $token)) {
            return false;
        }

        $this->hashLegacyRow($row);

        return true;
    }

    /**
     * Replace the key in a user meta row with its hash. It's one query, so the key never stops working.
     * @param object $row Row from the user meta table.
     */
    private function hashLegacyRow(object $row): void
    {
        $token = $this->getLegacyToken($row);
        $data = maybe_unserialize($row->meta_value);

        update_metadata_by_mid(
            'user',
            (int)$row->umeta_id,
            [ApiKey::DATA_LAST_FOUR => ApiKey::createLastFour($token)] + (is_array($data) ? $data : []),
            self::META_PREFIX . ApiKey::createId($token)
        );
    }

    /**
     * Get the key from a user meta row.
     * @param object $row Row from the user meta table.
     * @return string
     */
    private function getLegacyToken(object $row): string
    {
        return substr($row->meta_key, strlen(self::LEGACY_META_PREFIX));
    }
}
