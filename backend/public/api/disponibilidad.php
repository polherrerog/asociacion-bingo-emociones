<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/catalogo.php';
require_once '/var/www/lib/juego.php';

exigir_metodo('POST');
$entrada = leer_json_entrada();

$modo = $entrada['mode'] ?? $entrada['modo'] ?? 'simple';
$temas = $entrada['themes'] ?? $entrada['temas'] ?? [];
if (!is_array($temas)) {
    $temas = [];
}

if (isset($entrada['emotions']) && is_array($entrada['emotions'])) {
    $emociones = $entrada['emotions'];
} elseif (isset($entrada['emociones']) && is_array($entrada['emociones'])) {
    $emociones = $entrada['emociones'];
} elseif (isset($entrada['emotion']) && is_string($entrada['emotion']) && $entrada['emotion'] !== '') {
    $emociones = [$entrada['emotion']];
} else {
    responder_error('VALIDACION', 'Debes indicar al menos una emoción.', 422);
}

try {
    $canciones = obtener_canciones_supabase();
} catch (Throwable $e) {
    responder_error('ERROR_CATALOGO', 'No se pudo consultar el catálogo.', 502);
}

$resultado = validar_disponibilidad($canciones, (string) $modo, $emociones, $temas);
if (!$resultado['valido']) {
    responder_error('NO_DISPONIBLE', $resultado['mensaje'], 422);
}

responder_json($resultado, 200);
