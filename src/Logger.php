<?php

declare(strict_types=1);

namespace TheFrosty\SatisPress;

use Override;
use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;
use Stringable;
use Throwable;
use function array_search;
use function error_log;
use function is_int;
use function is_scalar;
use function is_wp_error;
use function sprintf;
use function str_contains;
use function str_replace;
use function strtoupper;
use function wp_json_encode;
use const JSON_UNESCAPED_SLASHES;

/**
 * Writes messages to PHP's error log.
 * @package TheFrosty\SatisPress
 */
final class Logger extends AbstractLogger
{
    /**
     * Context key for an exception to add to the message.
     */
    private const string CONTEXT_EXCEPTION = 'exception';

    /**
     * Levels, from least to most severe.
     */
    private const array LEVELS = [
        LogLevel::DEBUG,
        LogLevel::INFO,
        LogLevel::NOTICE,
        LogLevel::WARNING,
        LogLevel::ERROR,
        LogLevel::CRITICAL,
        LogLevel::ALERT,
        LogLevel::EMERGENCY,
    ];

    /**
     * Logger constructor.
     * @param string $minimum_level Lowest level to log. An empty or unknown level turns logging off.
     */
    public function __construct(private readonly string $minimum_level)
    {
    }

    #[Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        if ($this->isLogged($level)) {
            error_log(
                sprintf('SATISPRESS.%s: %s', strtoupper((string)$level), $this->format((string)$message, $context))
            );
        }
    }

    /**
     * Whether a level is logged.
     * @param mixed $level Level.
     * @return bool
     */
    private function isLogged(mixed $level): bool
    {
        $minimum = array_search($this->minimum_level, self::LEVELS, true);
        $severity = array_search($level, self::LEVELS, true);

        return is_int($minimum) && is_int($severity) && $severity >= $minimum;
    }

    /**
     * Fill in a message's placeholders, and add the rest of the context after it.
     * @param string $message Message.
     * @param array $context Values for the message's `{placeholders}`, and other details.
     * @return string
     */
    private function format(string $message, array $context): string
    {
        $exception = $context[self::CONTEXT_EXCEPTION] ?? null;
        unset($context[self::CONTEXT_EXCEPTION]);

        foreach ($context as $key => $value) {
            $placeholder = '{' . $key . '}';

            if (str_contains($message, $placeholder)) {
                $message = str_replace($placeholder, $this->toString($value), $message);
                unset($context[$key]);
            } elseif (is_wp_error($value)) {
                $context[$key] = $value->get_error_message();
            }
        }

        if ($context !== []) {
            $message .= ' ' . $this->encode($context);
        }

        if ($exception instanceof Throwable) {
            $message .= ' ' . $this->encode([
                'message' => $exception->getMessage(),
                'code' => $exception->getCode(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
        }

        return $message;
    }

    /**
     * Turn a value into text.
     * @param mixed $value Value.
     * @return string
     */
    private function toString(mixed $value): string
    {
        return match (true) {
            is_wp_error($value) => $value->get_error_message(),
            is_scalar($value), $value instanceof Stringable => (string)$value,
            default => $this->encode($value),
        };
    }

    /**
     * Encode a value as JSON.
     * @param mixed $value Value.
     * @return string
     */
    private function encode(mixed $value): string
    {
        return (string)wp_json_encode($value, JSON_UNESCAPED_SLASHES);
    }
}
