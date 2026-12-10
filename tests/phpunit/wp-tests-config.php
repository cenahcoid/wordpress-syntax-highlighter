<?php
/**
 * Config for the WordPress test suite (wp-phpunit). Used inside the Docker stack of tests/docker-compose.yml.
 * WARNING: the suite DROPS and recreates every table with the prefix below in DB_NAME. Never point it at a real site.
 */
define( 'ABSPATH', getenv( 'WP_CORE_DIR' ) ?: '/var/www/html/' );

define( 'DB_NAME', getenv( 'WP_TESTS_DB_NAME' ) ?: 'wp_test' );
define( 'DB_USER', getenv( 'WP_TESTS_DB_USER' ) ?: 'root' );
define( 'DB_PASSWORD', getenv( 'WP_TESTS_DB_PASSWORD' ) ?: 'root' );
define( 'DB_HOST', getenv( 'WP_TESTS_DB_HOST' ) ?: 'db' );
define( 'DB_CHARSET', 'utf8' );
define( 'DB_COLLATE', '' );

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'APH Prism Highlighter tests' );
define( 'WP_PHP_BINARY', 'php' );
define( 'WPLANG', '' );
define( 'WP_DEBUG', true );

$table_prefix = 'wptests_';
