<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/auth.php';
require_once '/var/www/lib/db.php';
require_once '/var/www/lib/catalogo.php';
require_once '/var/www/lib/juego.php';
require_once '/var/www/lib/partidas.php';

exigir_metodo('POST');
$usuario = exigir_usuario();
$entrada = leer_json_entrada();
verificar_csrf($entrada['csrf_token'] ?? null);

$modo = (string) ($entrada['modo'] ?? $entrada['mode'] ?? 'simple');
$emociones = $entrada['emociones'] ?? $entrada['emotions'] ?? [];
$temas = $entrada['temas'] ?? $entrada['themes'] ?? [];
$request_id = trim((string) ($entrada['request_id'] ?? ''));

if (!is_array($emociones)) $emociones = [];
if (!is_array($temas)) $temas = [];
if ($request_id === '') {
    $request_id = bin2hex(random_bytes(16));
}

$pdo = conectar_bd();

// Idempotencia: si el mismo request_id ya existe para este usuario, devolvemos esa partida sin duplicar
$stmt_dup = $pdo->prepare('SELECT id FROM partidas WHERE usuario_id = ? AND request_id = ?');
$stmt_dup->execute([$usuario['id'], $request_id]);
$existente = $stmt_dup->fetch();
if ($existente) {
    $partida = obtener_partida_completa($pdo, (int) $existente['id'], $usuario['id']);
    responder_json($partida, 200);
}

try {
    $canciones = obtener_canciones_supabase();
} catch (Throwable $e) {
    responder_error('ERROR_CATALOGO', 'No se pudo consultar el catálogo de canciones.', 502);
}

try {
    $generado = construir_carton_y_sorteo($canciones, $modo, $emociones, $temas);
} catch (InvalidArgumentException $e) {
    responder_error('REGLAS_INVALIDAS', $e->getMessage(), 422);
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'INSERT INTO partidas (usuario_id, request_id, modo, emociones_json, temas_json, sorteo_json, estado, ronda, version)
         VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1)'
    );
    $stmt->execute([
        $usuario['id'],
        $request_id,
        $modo,
        json_encode(array_values($emociones), JSON_UNESCAPED_UNICODE),
        json_encode(array_values($temas), JSON_UNESCAPED_UNICODE),
        json_encode($generado['sorteo'], JSON_UNESCAPED_UNICODE),
        'active',
    ]);
    $partida_id = (int) $pdo->lastInsertId();

    $stmt_pc = $pdo->prepare(
        'INSERT INTO partida_canciones (partida_id, posicion, cancion_id, titulo, artista, audio_path, theme_slug, emotion_slug, marcada)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)'
    );

    foreach ($generado['carton'] as $pos => $c) {
        $stmt_pc->execute([
            $partida_id,
            $pos,
            (string) $c['id'],
            $c['title'],
            $c['artist'],
            $c['audio_path'],
            $c['theme_slug'],
            $c['emotion_slug'],
        ]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    responder_error('ERROR_BD', 'No se pudo guardar la partida.', 500);
}

$partida = obtener_partida_completa($pdo, $partida_id, $usuario['id']);
responder_json($partida, 201);
