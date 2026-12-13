<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/db.php';
require_once '/var/www/lib/auth.php';

exigir_metodo('POST');
$entrada = leer_json_entrada();

$email = strtolower(trim((string) ($entrada['email'] ?? '')));
$password = (string) ($entrada['password'] ?? '');

if ($email === '' || $password === '') {
    responder_error('CREDENCIALES_INVALIDAS', 'Correo o contraseña incorrectos.', 401);
}

$pdo = conectar_bd();
$stmt = $pdo->prepare('SELECT id, nombre, email, password_hash FROM usuarios WHERE email = ?');
$stmt->execute([$email]);
$fila = $stmt->fetch();

if (!$fila || !password_verify($password, $fila['password_hash'])) {
    responder_error('CREDENCIALES_INVALIDAS', 'Correo o contraseña incorrectos.', 401);
}

$usuario = [
    'id' => (int) $fila['id'],
    'nombre' => $fila['nombre'],
    'email' => $fila['email'],
];

iniciar_sesion_segura();
session_regenerate_id(true);
$_SESSION['usuario'] = $usuario;
$csrf = generar_token_csrf();

responder_json([
    'user' => $usuario,
    'csrf_token' => $csrf,
], 200);
