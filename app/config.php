<?php
declare(strict_types=1);

/**
 * RouteTech Database Configuration
 * 
 * Configures database connections for XAMPP MySQL (phpMyAdmin) and SQLite.
 * Access phpMyAdmin at: http://localhost/phpmyadmin/ (Database: routetech_db)
 */
$defaultDataDir = is_dir('/Applications/XAMPP/xamppfiles/var/route-tech')
    ? '/Applications/XAMPP/xamppfiles/var/route-tech'
    : (isset($_SERVER['DOCUMENT_ROOT']) && is_dir(dirname($_SERVER['DOCUMENT_ROOT'])) && dirname($_SERVER['DOCUMENT_ROOT']) !== '/'
        ? dirname($_SERVER['DOCUMENT_ROOT']) . '/route-tech-data'
        : sys_get_temp_dir() . '/route-tech-data');

return [
    // Default to 'mysql' for web requests; if ROUTETECH_DATA_DIR is set (e.g. test isolation), fallback to 'sqlite'
    'driver' => getenv('ROUTETECH_DB_DRIVER') ?: (getenv('ROUTETECH_DATA_DIR') ? 'sqlite' : 'mysql'),
    'mysql' => [
        'host' => getenv('ROUTETECH_DB_HOST') ?: '127.0.0.1',
        'port' => (int)(getenv('ROUTETECH_DB_PORT') ?: 3306),
        'database' => getenv('ROUTETECH_DB_NAME') ?: 'routetech_db',
        'username' => getenv('ROUTETECH_DB_USER') ?: 'root',
        'password' => getenv('ROUTETECH_DB_PASS') !== false ? (string)getenv('ROUTETECH_DB_PASS') : '',
        'socket' => getenv('ROUTETECH_DB_SOCKET') ?: (file_exists('/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock') ? '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock' : null),
    ],
    'sqlite' => [
        'data_dir' => getenv('ROUTETECH_DATA_DIR') ?: $defaultDataDir,
    ],
];
