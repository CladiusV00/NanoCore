<?php

declare(strict_types=1);

namespace Lib\Security;

final class Csrf
{
    public static function token(): string
    {
        Session::start();

        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' .
            htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '" />';
    }

    /**
     * Invalida el token actual y genera uno nuevo.
     *
     * Debe llamarse tras el login (junto a session_regenerate_id) para que
     * el token de la sesión anónima no siga siendo válido en la sesión
     * autenticada (session fixation aplicado al CSRF).
     */
    public static function regenerate(): string
    {
        Session::start();

        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

        return $_SESSION['_csrf_token'];
    }
}