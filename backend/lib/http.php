<?php
/**
 * Funciones de ayuda para respuestas JSON y lectura de peticiones HTTP.
 */

function responder_json(mixed $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => true,
        'data' => $datos,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function responder_error(string $codigo_error, string $mensaje, int $codigo_http = 400): never
{
    http_response_code($codigo_http);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => [
            'code' => $codigo_error,
            'message' => $mensaje,
        ],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function exigir_metodo(string $metodo_permitido): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo_permitido) {
        responder_error('METODO_NO_PERMITIDO', "Solo se permite el método $metodo_permitido.", 405);
    }
}

function leer_json_entrada(): array
{
    $cuerpo = file_get_contents('php://input');
    if ($cuerpo === false || trim($cuerpo) === '') {
        return [];
    }

    $datos = json_decode($cuerpo, true);
    if (!is_array($datos)) {
        responder_error('JSON_INVALIDO', 'El cuerpo de la petición no es un JSON válido.', 400);
    }

    return $datos;
}
