<?php

namespace App\Support;

/**
 * URLs y dominios escritos a mano en un formulario.
 *
 * Arregla lo que no cambia el significado (espacios, falta `https://`, barra
 * final de un dominio, mayúsculas, puerto por defecto) para no devolver un
 * error por ello. Lo que no reconoce lo deja igual: decide la validación.
 */
final class TypedUrl
{
    private const LOCAL_HOST = '~^(?:localhost|127(?:\.\d{1,3}){3}|\[::1\])(?::\d+)?(?:[/?#]|$)~i';

    private const PUBLIC_HOST = '~^(?:[\pL\pN](?:[\pL\pN-]*[\pL\pN])?\.)+\pL{2,}(?::\d+)?(?:[/?#]|$)~u';

    /**
     * Añade el esquema si falta: `mi-juego.com/x` → `https://mi-juego.com/x`.
     */
    public static function complete(string $value): string
    {
        $value = trim($value);

        if (preg_match(self::LOCAL_HOST, $value) === 1) {
            return 'http://'.$value;
        }

        if (preg_match(self::PUBLIC_HOST, $value) === 1) {
            return 'https://'.$value;
        }

        return $value;
    }

    /**
     * Dominio tal y como lo manda el navegador en `event.origin`, que es con
     * lo que se compara: minúsculas, sin barra final ni puerto por defecto y
     * con las eñes y acentos en punycode (`peña.com` → `xn--pea-8ma.com`).
     * Si trae ruta se devuelve igual, para que la validación lo rechace.
     */
    public static function origin(string $value): string
    {
        $value = self::complete($value);

        return preg_match('~^https?://[^\s/?#@\\\\]+/?$~i', $value) === 1
            ? rtrim(self::canonicalHost($value), '/')
            : $value;
    }

    /**
     * Indica si la URL está dentro de alguno de los dominios.
     *
     * Compara el principio del texto y no lo que devuelve `parse_url`, que
     * no entiende `https://otro.com\@mi.com` igual que un navegador.
     *
     * @param  array<int, mixed>  $origins
     */
    public static function within(string $url, array $origins): bool
    {
        $url = self::canonicalHost($url);

        foreach ($origins as $origin) {
            if (! is_string($origin) || $origin === '') {
                continue;
            }

            $origin = self::origin($origin);

            if ($url === $origin || in_array(substr($url, 0, strlen($origin) + 1), [$origin.'/', $origin.'?', $origin.'#'], true)) {
                return true;
            }
        }

        return false;
    }

    private static function canonicalHost(string $url): string
    {
        return (string) preg_replace_callback(
            '~^(https?)://([^/?#\\\\]*)~i',
            static function (array $matches): string {
                $scheme = strtolower($matches[1]);
                $defaultPort = $scheme === 'https' ? ':443' : ':80';
                $host = self::asciiHost(mb_strtolower($matches[2]));

                return $scheme.'://'.(str_ends_with($host, $defaultPort)
                    ? substr($host, 0, -strlen($defaultPort))
                    : $host);
            },
            $url,
        );
    }

    private static function asciiHost(string $host): string
    {
        if (mb_check_encoding($host, 'ASCII')) {
            return $host;
        }

        [$name, $port] = [...explode(':', $host, 2), null];
        $ascii = idn_to_ascii($name, IDNA_NONTRANSITIONAL_TO_ASCII);

        return $ascii === false ? $host : $ascii.($port === null ? '' : ':'.$port);
    }
}
