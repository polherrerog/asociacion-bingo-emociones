<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/auth.php';

exigir_metodo('GET');

$usuario = usuario_actual();
if ($usuario === null) {
    responder_json([
        'authenticated' => false,
        'user' => null,
        'csrf_token' => null,
    ], 200);
}

responder_json([
    'authenticated' => true,
    'user' => $usuario,
    'csrf_token' => generar_token_csrf(),
], 200);
