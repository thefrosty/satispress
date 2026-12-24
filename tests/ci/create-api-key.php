<?php

/**
 * Creates an API key for the administrator, and prints it.
 *
 * Usage: wp eval-file tests/ci/create-api-key.php
 */

use TheFrosty\SatisPress\Bootstrap;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\WpUtilities\Plugin\PluginFactory;
use function SatisPress\plugin;

$user = get_user_by('login', 'admin');

if (function_exists('SatisPress\plugin')) {
    // SatisPress 4.
    $container = plugin()->get_container();
    $api_key = $container['api_key.factory']->create($user, ['name' => 'CI']);
    $container['api_key.repository']->save($api_key);
    echo $api_key->get_token();

    return;
}

$container = PluginFactory::getInstance(Bootstrap::SLUG)->getContainer();
$api_key = $container->get(ServiceProvider::API_KEY_FACTORY)->create($user, ['name' => 'CI']);
$container->get(ServiceProvider::API_KEY_REPOSITORY)->save($api_key);
echo $api_key->getToken();
