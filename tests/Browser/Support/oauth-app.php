<?php

/*
 * App OAuth de mentira para OAuthReturnToAppTest: se sirve con `php -S` en
 * otro puerto (otro origen) y, como una app real, no manda cabeceras CORS.
 */

if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) !== '/auth/callback') {
    http_response_code(404);

    return;
}

$result = empty($_GET['code']) ? 'sin code' : 'code recibido';

header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html lang="es"><title>App</title><p>App: '.$result.', state '.htmlspecialchars($_GET['state'] ?? '').'</p></html>';
