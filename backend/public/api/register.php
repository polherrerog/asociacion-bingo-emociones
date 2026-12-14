<?php
require_once '/var/www/lib/http.php';
require_once '/var/www/lib/db.php';
require_once '/var/www/lib/auth.php';

exigir_metodo('POST');
$entrada = leer_json_entrada();

$nombre = trim((string) ($entrada['nombre'] ?? $entrada['name'] ?? ''));
$email = strtolower(trim((string) ($entrada['email'] ?? '')));
$password = (string) ($entrada['password'] ?? '');

if ($nombre === '' || strlen($nombre) < 2) {
    responder_error('VALIDACION', 'El nombre debe tener al menos 2 caracteres.', 422);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responder_error('VALIDACION', 'El correo electrónico no es válido.', 422);
}
if (strlen($password) < 4) {
    responder_error('VALIDACION', 'La contraseña debe tener al menos 4 caracteres.', 422);
}

$pdo = conectar_bd();
$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    responder_error('EMAIL_DUPLICADO', 'Ya existe una cuenta con ese correo.', 422);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$insert = $pdo->prepare('INSERT INTO usuarios (nombre, email, password_hash) VALUES (?, ?, ?)');
$insert->execute([$nombre, $email, $hash]);

$usuario = [
    'id' => (int) $pdo->lastInsertId(),
    'nombre' => $nombre,
    'email' => $email,
];

iniciar_sesion_segura();
session_regenerate_id(true);
$_SESSION['usuario'] = $usuario;
$csrf = generar_token_csrf();

responder_json([
    'user' => $usuario,
    'csrf_token' => $csrf,
], 201);
