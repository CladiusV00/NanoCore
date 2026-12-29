<?php

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_USER', getenv('DB_USER') ?: 'your_database_user');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'your_database_name');
define('DB_SOCKET', getenv('DB_SOCKET') ?: '');

return [
    'host'    => DB_HOST,
    'user'    => DB_USER,
    'pass'    => DB_PASS,
    'name'    => DB_NAME,
    'socket'  => DB_SOCKET,
    'engine'  => 'InnoDB',
    'charset' => 'utf8mb4',
];
