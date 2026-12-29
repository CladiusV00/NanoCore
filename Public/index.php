<?php

// 1. Autoloader PRIMERO (necesario para que Bootstrap encuentre ExceptionManager)
require_once __DIR__ . '/../autoload.php';

// 2. Bootstrap global de excepciones (DEBE SER LO PRIMERO tras autoload)
require_once __DIR__ . '/../Lib/ExceptionManager/Bootstrap.php';
\Lib\ExceptionManager\Bootstrap::register();

// 3. Configuración de errores PHP (respetada por el bootstrap)
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/../Config/database.php';
require_once __DIR__ . '/../Routes/web.php';

?>
