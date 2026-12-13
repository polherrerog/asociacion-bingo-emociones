<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/auth.php';
require_once '/var/www/lib/db.php';
require_once '/var/www/lib/partidas.php';

exigir_metodo('GET');
$usuario = exigir_usuario();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    responder_error('ID_INVALIDO', 'Debes indicar un id de partida válido.', 404);
}

$pdo = conectar_bd();
$partida = obtener_partida_completa($pdo, $id, $usuario['id']);
if ($partida === null) {
    responder_error('NO_ENCONTRADA', 'La partida no existe o no pertenece a tu cuenta.', 404);
}

responder_json($partida, 200);
