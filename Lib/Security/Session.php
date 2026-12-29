<?php

declare(strict_types=1);

namespace Lib\Security;

/**
 * Punto único de inicio de sesión.
 *
 * Centraliza session_start() para que la cookie de sesión se cree siempre
 * con los flags de seguridad correctos, sin importar qué componente la
 * inicie primero (middlewares, controladores, servicios, CSRF, etc.).
 *
 * Flags aplicados:
 * - httponly: la cookie no es accesible desde JavaScript (mitiga robo por XSS).
 * - secure:   solo se envía por HTTPS cuando el request actual es HTTPS
 *             (en desarrollo local por HTTP queda desactivado).
 * - samesite=Lax: la cookie no se envía en requests cross-site de terceros
 *             (mitiga CSRF), pero permite navegación normal desde enlaces.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) === 443)
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}
