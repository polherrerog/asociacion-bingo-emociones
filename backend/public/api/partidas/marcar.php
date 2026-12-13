<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/auth.php';
require_once '/var/www/lib/db.php';
require_once '/var/www/lib/juego.php';
require_once '/var/www/lib/partidas.php';

exigir_metodo('POST');
$usuario = exigir_usuario();
$entrada = leer_json_entrada();
verificar_csrf($entrada['csrf_token'] ?? null);

$partida_id = (int) ($entrada['partida_id'] ?? $entrada['id'] ?? 0);
$posicion = isset($entrada['posicion']) ? (int) $entrada['posicion'] : -1;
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

$stmt_c = $pdo->prepare('SELECT * FROM partida_canciones WHERE partida_id = ? ORDER BY posicion ASC');
$stmt_c->execute([$partida_id]);
$casillas = $stmt_c->fetchAll();

$sorteo = json_decode($partida['sorteo_json'], true) ?: [];
$validacion = puede_marcar_casilla($casillas, $sorteo, (int) $partida['ronda'], $posicion, $partida['estado']);

if (!$validacion['valido']) {
    responder_error('MARCA_INVALIDA', $validacion['mensaje'], $validacion['codigo']);
}

$pdo->beginTransaction();
try {
    $upd_c = $pdo->prepare('UPDATE partida_canciones SET marcada = 1 WHERE partida_id = ? AND posicion = ?');
    $upd_c->execute([$partida_id, $posicion]);

    $marcadas = [];
    foreach ($casillas as $i => $c) {
        $marcadas[$i] = ($i === $posicion) ? true : (bool) $c['marcada'];
    }

    $premios = detectar_premios($marcadas);
    $nuevo_estado = $premios['bingo'] ? 'finished' : 'active';

    $upd_p = $pdo->prepare(
        'UPDATE partidas SET linea = ?, bingo = ?, estado = ?, version = version + 1 WHERE id = ? AND version = ?'
    );
    $upd_p->execute([
        $premios['linea'] ? 1 : 0,
        $premios['bingo'] ? 1 : 0,
        $nuevo_estado,
        $partida_id,
        $version_esperada,
    ]);

    if ($upd_p->rowCount() === 0) {
        $pdo->rollBack();
        responder_error('CONFLICTO_VERSION', 'Conflicto de concurrencia al marcar casilla.', 409);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    responder_error('ERROR_BD', 'No se pudo guardar la marca.', 500);
}

$actualizada = obtener_partida_completa($pdo, $partida_id, $usuario['id']);
responder_json($actualizada, 200);
