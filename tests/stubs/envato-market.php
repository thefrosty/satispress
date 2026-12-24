<?php

declare(strict_types=1);

/**
 * A stand-in for the Envato Market plugin's main function.
 * @return object
 */
function envato_market(): object
{
    return new class () {
        public function api(): object
        {
            return new class () {
                public function download(string $id, array $args = []): string|false
                {
                    $token = str_replace('Bearer ', '', $args['headers']['Authorization'] ?? '');

                    return match (true) {
                        $id === '404' => false,
                        $token !== '' => "https://envato.test/{$id}.zip?token={$token}",
                        default => "https://envato.test/{$id}.zip",
                    };
                }
            };
        }

        public function get_option(string $name, mixed $default = null): mixed
        {
            return $name === 'items' ? [['id' => 2, 'token' => 'secret']] : $default;
        }
    };
}
