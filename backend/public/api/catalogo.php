<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/catalogo.php';

exigir_metodo('GET');

try {
    $canciones = obtener_canciones_supabase();
    responder_json($canciones, 200);
} catch (Throwable $e) {
    responder_error('ERROR_CATALOGO', 'No se pudo cargar el catálogo de canciones.', 502);
}
