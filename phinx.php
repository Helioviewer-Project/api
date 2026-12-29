<?php
/**
 * Phinx configuration: db/migrations and db/seeds.
 *
 * The database settings come from src/Config.php: the defaults, overridden by
 * .env at the repository root or by the environment (the CI and one-off checks
 * against a throwaway database set HV_DB_HOST and the others there).
 */
require_once __DIR__ . '/src/Config.php';
new Config();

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
            'host'    => HV_DB_HOST,
            'name'    => HV_DB_NAME,
            'user'    => HV_DB_USER,
            'pass'    => HV_DB_PASS,
            'port'    => 3306,
            'charset' => 'utf8',
        ],
    ],
    'version_order' => 'creation',
];
