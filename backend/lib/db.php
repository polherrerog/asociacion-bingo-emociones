<?php
/**
 * Conexión a MariaDB mediante PDO usando variables de entorno.
 */

function conectar_bd(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'mariadb';
    $nombre_bd = getenv('DB_NAME') ?: 'bingo';
    $usuario = getenv('DB_USER') ?: 'bingo_app';
    $password = getenv('DB_PASSWORD') ?: '';

    $dsn = "mysql:host=$host;dbname=$nombre_bd;charset=utf8mb4";

    $pdo = new PDO($dsn, $usuario, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
