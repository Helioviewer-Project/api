<?php
/**
 * Phinx configuration: db/migrations and db/seeds.
 *
 * The database settings are the constants of settings/Private.php; an environment
 * variable with the same name wins when set (the CI and one-off checks against a
 * throwaway database use that).
 */
require_once __DIR__ . '/settings/Private.php';

$setting = fn(string $name) => getenv($name) !== false ? getenv($name) : constant($name);

return [
    'paths' => [
        'migrations' => __DIR__ . '/db/migrations',
        'seeds'      => __DIR__ . '/db/seeds',
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'main',
        'main' => [
            'adapter' => 'mysql',
            'host'    => $setting('HV_DB_HOST'),
            'name'    => $setting('HV_DB_NAME'),
            'user'    => $setting('HV_DB_USER'),
            'pass'    => $setting('HV_DB_PASS'),
            'port'    => 3306,
            'charset' => 'utf8',
        ],
    ],
    'version_order' => 'creation',
];
