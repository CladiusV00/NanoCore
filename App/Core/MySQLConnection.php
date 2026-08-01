<?php

namespace App\Core;

use mysqli;

/**
 * MySQLConnection - Singleton
 */
class MySQLConnection
{
    /** @var mysqli|null */
    private static ?mysqli $instance = null;
    
    /**
     * Privado para prevenir instanciación directa
     */
    private function __construct()
    {
        $this->connect();
    }
    
    private function connect(): void
    {
        if (defined('DB_HOST') && defined('DB_USER') && defined('DB_PASS') && defined('DB_NAME')) {
            $host = DB_HOST;
            $user = DB_USER;
            $pass = DB_PASS;
            $name = DB_NAME;
            $charset = 'utf8mb4';
        } else {
            $databaseConfig = function_exists('config') ? config('database', []) : [];
            $host = $databaseConfig['host'] ?? 'localhost';
            $user = $databaseConfig['user'] ?? 'root';
            $pass = $databaseConfig['pass'] ?? '';
            $name = $databaseConfig['name'] ?? '';
            $charset = $databaseConfig['charset'] ?? 'utf8mb4';
        }

        self::$instance = new mysqli($host, $user, $pass, $name);
        
        if (self::$instance->connect_error) {
            throw new \Exception("Error de conexión: " . self::$instance->connect_error);
        }
        
        self::$instance->set_charset($charset);
    }
    
    /**
     * Obtiene la instancia Singleton
     */
    public static function getInstance(): mysqli
    {
        if (self::$instance === null) {
            new self(); // Esto ejecuta el constructor privado
        }
        return self::$instance;
    }
    
    /**
     * Alias más corto
     */
    public static function get(): mysqli
    {
        return self::getInstance();
    }
}
