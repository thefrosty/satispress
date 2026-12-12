<?php
/**
 * WordPress test suite configuration.
 *
 * Used by wp-phpunit/wp-phpunit through the WP_PHPUNIT__TESTS_CONFIG
 * environment variable set in phpunit.xml.dist.
 *
 * @package SatisPress
 */

declare ( strict_types = 1 );

// Path to the WordPress codebase installed by roots/wordpress.
define( 'ABSPATH', dirname( __DIR__, 2 ) . '/wordpress/' );

define( 'WP_DEFAULT_THEME', 'default' );
define( 'WP_DEBUG', true );

// WARNING: The tests DROP ALL TABLES in this database with the prefix below.
// Never use a production database or one that is shared with something else.
define( 'DB_NAME', getenv( 'WORDPRESS_DB_NAME' ) ?: 'wordpress_test' );
define( 'DB_USER', getenv( 'WORDPRESS_DB_USER' ) ?: 'root' );
define( 'DB_PASSWORD', getenv( 'WORDPRESS_DB_PASS' ) ?: 'root' );
define( 'DB_HOST', getenv( 'WORDPRESS_DB_HOST' ) ?: '127.0.0.1' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

// Test-only keys and salts.
define( 'AUTH_KEY', '[(*@.2kLYj?iRe7@zna~S1#aEgoatq2[@TRg!Hy?)5M@R<c/}Lqt^a:kZWXW|uO?' );
define( 'SECURE_AUTH_KEY', 'fk[/D})?CzKX,Kd}X}lA=+q9-LuZbm=7wyE9EMVH5Q?~+_GHeNA|7fZgu]jr|&fX' );
define( 'LOGGED_IN_KEY', ':uc,~^jUmb}=>|^K(7wnj=!a+.N#=2Y)3,BnQT)GuO/FktMMCLPs.J~VkBdvMfrU' );
define( 'NONCE_KEY', 'xQ]DEn9*9p6EVUJ4}bv,]r*&^eOu[z4KTI|f=~c5coZgMnU9}kz~7c+]?w4aqj(l' );
define( 'AUTH_SALT', 'WNcN+Q4;2[Rh=zNMue[H++~}+mN1/@F=pB;1zEvA=JxTh?{O|&}f=b&7&^=f[F9<' );
define( 'SECURE_AUTH_SALT', 'i!]TQuNvJzV9@8,dCKyo2k?cL>EcurVm&VR1(^w3l9cPb^^bG}e-i0<2DqXRJKPX' );
define( 'LOGGED_IN_SALT', 'aeY]F1*uJ7^vn=-CrPq#BO7wTDA+5CZ]HQb7+{B^g.{w!qaBzw!C{i~1P.S91xh*' );
define( 'NONCE_SALT', 'nBeK})FUcLvlX?BJBDEkVMCB/6XRPX.f(MMcWMI8PVN;|u_}7rG%Ig4Ux3&e=]x>' );

$table_prefix = 'wptests_'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Test Blog' );
define( 'WP_PHP_BINARY', 'php' );
define( 'WPLANG', '' );
