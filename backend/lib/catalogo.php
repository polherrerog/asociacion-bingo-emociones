<?php
/**
 * Consulta del catálogo de canciones activas desde Supabase por HTTPS.
 */

function obtener_canciones_supabase(): array
{
    $url_base = rtrim((string) getenv('SUPABASE_URL'), '/');
    $clave = (string) getenv('SUPABASE_PUBLISHABLE_KEY');

    if ($url_base === '' || $clave === '') {
        throw new RuntimeException('Falta la configuración de Supabase en el servidor.');
    }

    $endpoint = $url_base . '/rest/v1/canciones?active=eq.true&select=id,title,artist,audio_path,theme_slug,emotion_slug,active&order=id.asc';

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $clave,
            'Authorization: Bearer ' . $clave,
            'Accept: application/json',
        ],
    ]);

    $respuesta = curl_exec($ch);
    $codigo_http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error_curl = curl_error($ch);
    curl_close($ch);

    if ($respuesta === false || $error_curl !== '') {
        throw new RuntimeException('No se pudo conectar con el catálogo de canciones.');
    }

    if ($codigo_http < 200 || $codigo_http >= 300) {
        throw new RuntimeException('El catálogo de canciones devolvió un error inesperado.');
    }

    $datos = json_decode($respuesta, true);
    if (!is_array($datos)) {
        throw new RuntimeException('La respuesta del catálogo no tiene un formato válido.');
    }

    // Aseguramos que solo pasen canciones activas
    $activas = [];
    foreach ($datos as $cancion) {
        if (!empty($cancion['active'])) {
            $activas[] = [
                'id' => (string) $cancion['id'],
                'title' => (string) ($cancion['title'] ?? ''),
                'artist' => (string) ($cancion['artist'] ?? ''),
                'audio_path' => (string) ($cancion['audio_path'] ?? ''),
                'theme_slug' => (string) ($cancion['theme_slug'] ?? ''),
                'emotion_slug' => (string) ($cancion['emotion_slug'] ?? ''),
                'active' => true,
            ];
        }
    }

    return $activas;
}
