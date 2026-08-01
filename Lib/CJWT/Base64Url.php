<?php

namespace Lib\CJWT;

class Base64Url
{
    /**
     * Codifica datos binarios a Base64URL.
     * @param string $data Los datos a codificar.
     * @return string Los datos codificados en Base64URL.
     */
    public static function encode(string $data): string
    {
        $base64 = base64_encode($data);
        $base64Url = strtr($base64, '+/', '-_');
        $base64Url = rtrim($base64Url, '=');

        return $base64Url;
    }

    /**
     * Decodifica una cadena Base64URL a datos binarios.
     * @param string $base64Url La cadena Base64URL a decodificar.
     * @return string Los datos decodificados.
     */
    public static function decode(string $base64Url): string
    {
        $base64 = strtr($base64Url, '-_', '+/');

        $padding = strlen($base64) % 4;
        if ($padding > 0) {
            $base64 .= str_repeat('=', 4 - $padding);
        }

        return base64_decode($base64);
    }
}
