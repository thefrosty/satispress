<?php
/**
 * API Key.
 *
 * @package TheFrosty\SatisPress
 * @license GPL-2.0-or-later
 * @since 0.3.0
 */

declare(strict_types=1);

namespace TheFrosty\SatisPress\Authentication\ApiKey;

use ArrayAccess;
use DateTime;
use DateTimeZone;
use SensitiveParameter;
use WP_User;
use function get_option;
use function in_array;
use function method_exists;
use function str_replace;
use function ucwords;

/**
 * API Key class.
 *
 * @since 0.3.0
 */
final class ApiKey implements ArrayAccess
{
    /**
     * API key length.
     */
    public const int TOKEN_LENGTH = 32;

    /**
     * API key data.
     *
     * @var array
     */
    private array $data;

    /**
     * User associated with the API key.
     *
     * @var WP_User
     */
    private WP_User $user;

    /**
     * Initialize an API key.
     *
     * @since 0.3.0
     *
     * @param WP_User $user WordPress user.
     * @param string $token API key token.
     * @param array $data Optional. Additional data associated with the key.
     */
    public function __construct(
        WP_User $user,
        #[SensitiveParameter] private readonly string $token,
        ?array $data = null
    ) {
        $this->user = $user;
        $this->data = $data ?? [];
    }

    /**
     * Retrieve the data associated with the API key.
     *
     * @since 0.3.0
     *
     * @return array
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Retrieve and format a date field.
     *
     * @since 0.3.0
     *
     * @param string $name Field name.
     * @param string $format Optional. Date format.
     * @return mixed
     */
    public function getDate(string $name, ?string $format = null): mixed
    {
        if (empty($this->data[ $name ])) {
            return '';
        }

        return $this->formatDate($this->data[ $name ], $format);
    }

    /**
     * Retrieve the API Key name.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->data['name'] ?? '';
    }

    /**
     * Retrieve the API Key token.
     *
     * @since 0.3.0
     *
     * @return string
     */
    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * Retrieve the user associated with the API Key.
     *
     * @since 0.3.0
     *
     * @return WP_User
     */
    public function getUser(): WP_User
    {
        return $this->user;
    }

    /**
     * Convert the API Key to an array.
     *
     * @since 0.3.0
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'created' => $this->getDate('created'),
            'last_used' => $this->getDate('last_used'),
            'name' => $this->getName(),
            'token' => $this->getToken(),
            'user' => $this->getUser()->ID,
            'user_login' => $this->getUser()->user_login,
        ];
    }

    /**
     * Whether a field exists.
     *
     * @since 0.3.0
     *
     * @param string $name Field name.
     * @return bool
     */
    public function offsetExists($name): bool
    {
        return isset($this->data[ $name ]);
    }

    /**
     * Retrieve a field value.
     *
     * @since 0.3.0
     *
     * @param string $name Field name.
     * @return mixed
     */
    public function offsetGet($name): mixed
    {
        $method = 'get' . str_replace('_', '', ucwords($name, '_'));

        if (method_exists($this, $method)) {
            return $this->$method();
        }

        return $this->data[ $name ] ?? null;
    }

    /**
     * Set a field value.
     *
     * @since 0.3.0
     *
     * @param string $name Field name.
     * @param array $value Field value.
     */
    public function offsetSet($name, $value): void
    {
        if (!$this->isProtectedField($name)) {
            $this->data[ $name ] = $value;
        }
    }

    /**
     * Remove a field.
     *
     * @since 0.3.0
     *
     * @param string $name Field name.
     */
    public function offsetUnset($name): void
    {
        if (!$this->isProtectedField($name)) {
            unset($this->data[ $name ]);
        }
    }

    /**
     * Format a date.
     *
     * @since 0.3.0
     *
     * @param int $timestamp Unix timestamp.
     * @param string $format Optional. Date format.
     * @return string
     */
    private function formatDate(int $timestamp, ?string $format = null): string
    {
        $format = $format ?: get_option('date_format');
        $timezone_id = get_option('timezone_string');
        $datetime = new DateTime();

        // Handle manual offsets, like "UTC+2".
        if (empty($timezone_id)) {
            $offset = (int)get_option('gmt_offset', 0);
            if (0 <= $offset) {
                $formatted_offset = '+' . (string)$offset;
            } else {
                $formatted_offset = (string)$offset;
            }
            $timezone_id = str_replace(
                ['.25', '.5', '.75'],
                [':15', ':30', ':45'],
                $formatted_offset
            );
        }

        $datetime->setTimezone(new DateTimeZone($timezone_id));
        $datetime->setTimestamp($timestamp);

        return $datetime->format($format);
    }

    /**
     * Whether a field is protected.
     *
     * @since 0.3.0
     *
     * @param string $name Field name.
     * @return bool
     */
    private function isProtectedField(string $name): bool
    {
        $protected = ['created', 'created_by'];
        return in_array($name, $protected, true);
    }
}
