<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/auth.php';
require_once '/var/www/lib/db.php';
require_once '/var/www/lib/partidas.php';

exigir_metodo('POST');
$usuario = exigir_usuario();
$entrada = leer_json_entrada();
verificar_csrf($entrada['csrf_token'] ?? null);

$partida_id = (int) ($entrada['partida_id'] ?? $entrada['id'] ?? 0);
$version_esperada = (int) ($entrada['version'] ?? 0);

if ($partida_id <= 0 || $version_esperada <= 0) {
    responder_error('VALIDACION', 'Faltan partida_id o version.', 422);
}

$pdo = conectar_bd();
$stmt = $pdo->prepare('SELECT * FROM partidas WHERE id = ? AND usuario_id = ?');
$stmt->execute([$partida_id, $usuario['id']]);
$partida = $stmt->fetch();

if (!$partida) {
    responder_error('NO_ENCONTRADA', 'La partida no existe o no pertenece a tu cuenta.', 404);
}

if ((int) $partida['version'] !== $version_esperada) {
    responder_error('CONFLICTO_VERSION', 'La partida cambió en otro lugar. Recargando estado.', 409);
}

if ($partida['estado'] !== 'active') {
    responder_error('PARTIDA_FINALIZADA', 'La partida ya ha finalizado.', 409);
}

$sorteo = json_decode($partida['sorteo_json'], true) ?: [];
$ronda_actual = (int) $partida['ronda'];

if ($ronda_actual >= count($sorteo)) {
    responder_error('SORTEO_COMPLETO', 'Ya han salido todas las canciones del sorteo.', 422);
}

$nueva_ronda = $ronda_actual + 1;
$upd = $pdo->prepare('UPDATE partidas SET ronda = ?, version = version + 1 WHERE id = ? AND version = ?');
$upd->execute([$nueva_ronda, $partida_id, $version_esperada]);

if ($upd->rowCount() === 0) {
    responder_error('CONFLICTO_VERSION', 'Conflicto de concurrencia al avanzar el sorteo.', 409);
}

$actualizada = obtener_partida_completa($pdo, $partida_id, $usuario['id']);
responder_json($actualizada, 200);
