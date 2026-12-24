<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPress\Authentication\ApiKey;

use TheFrosty\SatisPress\Authentication\ApiKey\ApiKey;
use TheFrosty\SatisPress\Authentication\ApiKey\Factory;
use TheFrosty\SatisPress\Authentication\ApiKey\Repository;
use TheFrosty\Tests\SatisPress\TestCase;
use WP_User;
use function add_user_meta;
use function array_filter;
use function array_keys;
use function array_map;
use function count;
use function get_user_meta;
use function maybe_serialize;
use function str_contains;
use function strtoupper;
use function time;
use const ARRAY_A;
use const DAY_IN_SECONDS;

/**
 * @package TheFrosty\Tests\SatisPress\Authentication\ApiKey
 */
class RepositoryTest extends TestCase
{
    private const string LEGACY_TOKEN = 'aBcdEfghIjklMnopQrstUvwxYz012345';

    private Repository $repository;

    private WP_User $user;

    public function setUp(): void
    {
        parent::setUp();

        $this->repository = new Repository($GLOBALS['wpdb']);
        $this->user = self::factory()->user->create_and_get();
    }

    public function testKeyIsFoundByItsToken(): void
    {
        $api_key = $this->repository->save(new Factory()->create($this->user, [ApiKey::DATA_NAME => 'Laptop']));
        $found = $this->repository->findByToken((string)$api_key->getToken());

        $this->assertNotNull($found);
        $this->assertSame($api_key->getId(), $found->getId());
        $this->assertSame('Laptop', $found->getName());
        $this->assertSame($this->user->ID, $found->getUser()->ID);
        $this->assertNull($found->getToken());
    }

    public function testDatabaseNeverHasTheToken(): void
    {
        $api_key = $this->repository->save(new Factory()->create($this->user));

        $this->assertSame(0, $this->countRowsWith((string)$api_key->getToken()));
        $this->assertSame(1, $this->countRowsWith($api_key->getId()));
    }

    public function testIdDoesNotWorkAsAToken(): void
    {
        $api_key = $this->repository->save(new Factory()->create($this->user));

        $this->assertNull($this->repository->findByToken($api_key->getId()));
        $this->assertNull($this->repository->findByToken(''));
        $this->assertNull($this->repository->findByToken('%'));
    }

    public function testListingKeysOnlyReturnsTheUsersKeys(): void
    {
        $other_user = self::factory()->user->create_and_get();
        $factory = new Factory();
        $first = $this->repository->save($factory->create($this->user));
        $second = $this->repository->save($factory->create($this->user));
        $other = $this->repository->save($factory->create($other_user));

        $this->assertEqualsCanonicalizing(
            [$first->getId(), $second->getId()],
            array_map(static fn(ApiKey $api_key): string => $api_key->getId(), $this->repository->findForUser($this->user))
        );
        $this->assertNull($this->repository->findForUserById($this->user, $other->getId()));
    }

    public function testRevokedKeyStopsWorking(): void
    {
        $factory = new Factory();
        $revoked = $this->repository->save($factory->create($this->user));
        $kept = $this->repository->save($factory->create($this->user));

        $this->repository->revoke($revoked);

        $this->assertNull($this->repository->findByToken((string)$revoked->getToken()));
        $this->assertNotNull($this->repository->findByToken((string)$kept->getToken()));
    }

    public function testReplacementTakesOverFromTheOldKey(): void
    {
        $factory = new Factory();
        $old = $this->repository->save($factory->create($this->user));
        $kept = $this->repository->save($factory->create($this->user));
        $new = $factory->create($this->user, [ApiKey::DATA_NAME => 'Laptop']);
        // Fills the caches.
        $this->assertNotNull($this->repository->findByToken((string)$old->getToken()));

        $this->assertSame($new, $this->repository->replace($old, $new));

        $this->assertNull($this->repository->findByToken((string)$old->getToken()));
        $this->assertSame('Laptop', $this->repository->findByToken((string)$new->getToken())?->getName());
        $this->assertNotNull($this->repository->findByToken((string)$kept->getToken()));
        $this->assertCount(2, $this->repository->findForUser($this->user));
    }

    public function testKeyIsOnlyReplacedOnce(): void
    {
        $factory = new Factory();
        $old = $this->repository->save($factory->create($this->user));
        $first = $factory->create($this->user);
        $second = $factory->create($this->user);

        $this->assertSame($first, $this->repository->replace($old, $first));
        $this->assertNull($this->repository->replace($old, $second));
        $this->assertNotNull($this->repository->findByToken((string)$first->getToken()));
        $this->assertNull($this->repository->findByToken((string)$second->getToken()));
    }

    public function testUpdateChangesTheDetails(): void
    {
        $api_key = $this->repository->save(new Factory()->create($this->user, [ApiKey::DATA_NAME => 'Laptop']));
        $timestamp = time();
        $this->repository->update($api_key->withLastUsed($timestamp));
        $found = $this->repository->findByToken((string)$api_key->getToken());

        $this->assertSame($timestamp, $found?->getLastUsed());
        $this->assertSame('Laptop', $found?->getName());
    }

    public function testUpdateDoesNotRestoreARevokedKey(): void
    {
        $api_key = $this->repository->save(new Factory()->create($this->user));

        // The key is revoked while a request that uses it is running.
        $this->repository->revoke($api_key);
        $this->repository->update($api_key->withLastUsed(time()));

        $this->assertNull($this->repository->findByToken((string)$api_key->getToken()));
        $this->assertSame([], $this->repository->findForUser($this->user));
    }

    public function testLegacyKeysKeepWorkingAfterTheyAreHashed(): void
    {
        $created = time() - DAY_IN_SECONDS;
        $this->addLegacyKey(self::LEGACY_TOKEN, ['name' => 'Server', 'created' => $created, 'created_by' => 1]);
        $this->addLegacyKey('second', ['name' => 'Second']);

        $this->assertSame(2, $this->repository->hashLegacyKeys());
        $this->assertSame(0, $this->repository->hashLegacyKeys());
        $this->assertSame(0, $this->countRowsWith(self::LEGACY_TOKEN));

        $api_key = $this->repository->findByToken(self::LEGACY_TOKEN);

        $this->assertSame('Server', $api_key?->getName());
        $this->assertSame($created, $api_key?->getCreated());
        $this->assertSame('2345', $api_key?->getLastFour());
        $this->assertSame($this->user->ID, $api_key?->getUser()->ID);
        $this->assertNotNull($this->repository->findByToken('second'));
    }

    public function testLegacyKeyWorksBeforeTheUpgradeRuns(): void
    {
        $this->addLegacyKey(self::LEGACY_TOKEN, ['name' => 'Server']);

        $this->assertSame('Server', $this->repository->findByToken(self::LEGACY_TOKEN)?->getName());
        $this->assertSame(0, $this->countRowsWith(self::LEGACY_TOKEN));
    }

    public function testLegacyKeysAreCaseSensitive(): void
    {
        $this->addLegacyKey(self::LEGACY_TOKEN, ['name' => 'Server']);

        $this->assertNull($this->repository->findByToken(strtoupper(self::LEGACY_TOKEN)));
        $this->assertNotNull($this->repository->findByToken(self::LEGACY_TOKEN));
    }

    /**
     * SatisPress 4 accepts whatever follows its prefix as a key, so a hash must not be stored like that.
     */
    public function testHashIsNotAKeyInSatisPress4(): void
    {
        $this->addLegacyKey(self::LEGACY_TOKEN, ['name' => 'Server']);
        $this->repository->hashLegacyKeys();
        $this->repository->save(new Factory()->create($this->user));

        foreach (array_keys(get_user_meta($this->user->ID)) as $meta_key) {
            $this->assertStringStartsNotWith(Repository::LEGACY_META_PREFIX, $meta_key);
        }

        $this->assertCount(2, $this->repository->findForUser($this->user));
    }

    private function addLegacyKey(string $token, array $data): void
    {
        add_user_meta($this->user->ID, Repository::LEGACY_META_PREFIX . $token, $data);
    }

    /**
     * Count the user meta rows that have some text in their key or value.
     */
    private function countRowsWith(string $text): int
    {
        global $wpdb;

        $rows = $wpdb->get_results("SELECT meta_key, meta_value FROM {$wpdb->usermeta}", ARRAY_A);

        return count(array_filter($rows, static fn(array $row): bool => str_contains(maybe_serialize($row), $text)));
    }
}
