<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication\ApiKey;

use SensitiveParameter;
use WP_User;
use function array_replace;
use function get_option;
use function hash;
use function substr;
use function wp_date;

/**
 * An API key.
 *
 * Only a hash of the key is stored, so the key itself is known when it's created and never again.
 * @package TheFrosty\SatisPress\Authentication\ApiKey
 */
final readonly class ApiKey
{
    public const string DATA_CREATED = 'created';

    public const string DATA_CREATED_BY = 'created_by';

    public const string DATA_LAST_FOUR = 'last_four';

    public const string DATA_LAST_USED = 'last_used';

    public const string DATA_NAME = 'name';

    /**
     * Matches an ID.
     */
    public const string ID_PATTERN = '[a-f0-9]{64}';

    /**
     * Number of characters in a key.
     */
    public const int TOKEN_LENGTH = 32;

    private const string HASH_ALGORITHM = 'sha256';

    private const int LAST_FOUR_LENGTH = 4;

    /**
     * ApiKey constructor.
     * @param WP_User $user User the key belongs to.
     * @param string $id Hash of the key, which identifies it without revealing it.
     * @param array $data Details stored with the key. See this class' `DATA_*` constants.
     * @param string|null $token The key itself, if it was just created.
     */
    public function __construct(
        private WP_User $user,
        private string $id,
        private array $data = [],
        #[SensitiveParameter] private ?string $token = null
    ) {
    }

    /**
     * Get the ID of a key.
     *
     * A fast hash is enough, because keys are long random strings that can't be guessed.
     * @param string $token Key.
     * @return string
     */
    public static function createId(#[SensitiveParameter] string $token): string
    {
        return hash(self::HASH_ALGORITHM, $token);
    }

    /**
     * Get the end of a key, which helps people recognize it.
     * @param string $token Key.
     * @return string
     */
    public static function createLastFour(#[SensitiveParameter] string $token): string
    {
        return substr($token, -self::LAST_FOUR_LENGTH);
    }

    /**
     * Get the ID.
     * @return string
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * Get the user the key belongs to.
     * @return WP_User
     */
    public function getUser(): WP_User
    {
        return $this->user;
    }

    /**
     * Get the key itself.
     * @return string|null Null unless the key was just created.
     */
    public function getToken(): ?string
    {
        return $this->token;
    }

    /**
     * Get the details stored with the key.
     * @return array
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Get the name.
     * @return string
     */
    public function getName(): string
    {
        return (string)($this->data[self::DATA_NAME] ?? '');
    }

    /**
     * Get the last four characters of the key.
     * @return string
     */
    public function getLastFour(): string
    {
        return (string)($this->data[self::DATA_LAST_FOUR] ?? '');
    }

    /**
     * Get the time the key was created.
     * @return int Unix timestamp, or 0 if it's unknown.
     */
    public function getCreated(): int
    {
        return (int)($this->data[self::DATA_CREATED] ?? 0);
    }

    /**
     * Get the time the key was last used.
     * @return int Unix timestamp, or 0 if it was never used.
     */
    public function getLastUsed(): int
    {
        return (int)($this->data[self::DATA_LAST_USED] ?? 0);
    }

    /**
     * Get a copy of the key with another last used time.
     * @param int $timestamp Unix timestamp.
     * @return self
     */
    public function withLastUsed(int $timestamp): self
    {
        return new self(
            $this->user,
            $this->id,
            array_replace($this->data, [self::DATA_LAST_USED => $timestamp]),
            $this->token
        );
    }

    /**
     * Get the details to show, with dates in the site's format and time zone.
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        $details = [
            'id' => $this->id,
            'name' => $this->getName(),
            'last_four' => $this->getLastFour(),
            'created' => $this->formatDate($this->getCreated()),
            'last_used' => $this->formatDate($this->getLastUsed()),
            'user' => $this->user->ID,
            'user_login' => $this->user->user_login,
        ];

        return $this->token === null ? $details : $details + ['token' => $this->token];
    }

    /**
     * Format a date.
     * @param int $timestamp Unix timestamp.
     * @return string Empty if there's no date.
     */
    private function formatDate(int $timestamp): string
    {
        return $timestamp === 0 ? '' : (string)wp_date(get_option('date_format'), $timestamp);
    }
}
