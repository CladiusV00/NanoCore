<?php
/**
 * corex - Configuración del CLI
 * 
 * Para renombrar el CLI en el futuro, solo cambia 'name' aquí.
 * Toda la consola usará este nombre dinámicamente.
 */

return [
    // Nombre del CLI (cambia aquí para renombrar todo el sistema)
    'name'        => 'corex',

    // Versión actual
    'version'     => '1.0.0',

    // Descripción corta
    'signature'   => 'NanoCore CLI',

    // Namespace donde viven los comandos del proyecto
    'namespace'   => 'App\\Console\\Commands',

    // Directorio donde se buscan las clases de comandos
    'commands_path' => __DIR__ . '/../commands',

    // Registro de comandos disponibles
    // Formato: 'comando:accion' => ClaseCommand::class
    'commands'    => [
        'App\\Console\\Commands\\ListCommand',
        'App\\Console\\Commands\\HelpCommand',
        'App\\Console\\Commands\\CacheClearCommand',
        'App\\Console\\Commands\\CacheListCommand',
        'App\\Console\\Commands\\MakeControllerCommand',
        'App\\Console\\Commands\\MakeModelCommand',
        'App\\Console\\Commands\\MakeMiddlewareCommand',
        'App\\Console\\Commands\\MakeViewCommand',
        'App\\Console\\Commands\\MakeMigrationCommand',
        'App\\Console\\Commands\\MigrateCommand',
        'App\\Console\\Commands\\RollbackCommand',
        'App\\Console\\Commands\\StatusCommand',
        'App\\Console\\Commands\\FreshCommand',
        'App\\Console\\Commands\\DbSeedCommand',
        'App\\Console\\Commands\\DropTablesCommand',
        'App\\Console\\Commands\\RemoveMigrationCommand',
    ],
];
