<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/auth.php';
require_once '/var/www/lib/db.php';

exigir_metodo('GET');
$usuario = exigir_usuario();

$pdo = conectar_bd();
$stmt = $pdo->prepare(
    'SELECT id, modo, emociones_json, temas_json, estado, ronda, linea, bingo, version, creada_en
     FROM partidas
     WHERE usuario_id = ?
     ORDER BY id DESC'
);
$stmt->execute([$usuario['id']]);
$filas = $stmt->fetchAll();

$lista = [];
foreach ($filas as $f) {
    $lista[] = [
        'id' => (int) $f['id'],
        'modo' => $f['modo'],
        'emociones' => json_decode($f['emociones_json'], true) ?: [],
        'temas' => json_decode($f['temas_json'], true) ?: [],
        'estado' => $f['estado'],
        'ronda' => (int) $f['ronda'],
        'linea' => (bool) $f['linea'],
        'bingo' => (bool) $f['bingo'],
        'version' => (int) $f['version'],
        'creada_en' => $f['creada_en'],
    ];
}

responder_json($lista, 200);
