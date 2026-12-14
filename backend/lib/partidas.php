<?php
/**
 * Funciones compartidas para leer y formatear partidas desde MariaDB.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/juego.php';
require_once __DIR__ . '/catalogo.php';

function obtener_partida_completa(PDO $pdo, int $partida_id, int $usuario_id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM partidas WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$partida_id, $usuario_id]);
    $partida = $stmt->fetch();

    if (!$partida) {
        return null;
    }

    $stmt_c = $pdo->prepare('SELECT * FROM partida_canciones WHERE partida_id = ? ORDER BY posicion ASC');
    $stmt_c->execute([$partida_id]);
    $casillas = $stmt_c->fetchAll();

    $sorteo = json_decode($partida['sorteo_json'], true) ?: [];
    $ronda = (int) $partida['ronda'];
    $ids_sorteados = array_slice($sorteo, 0, $ronda);

    // Buscamos la canción actual del sorteo para poder reproducirla (esté o no en el cartón)
    $cancion_actual = null;
    if ($ronda > 0 && isset($sorteo[$ronda - 1])) {
        $id_actual = (string) $sorteo[$ronda - 1];
        foreach ($casillas as $c) {
            if ((string) $c['cancion_id'] === $id_actual) {
                $cancion_actual = [
                    'id' => (string) $c['cancion_id'],
                    'title' => $c['titulo'],
                    'artist' => $c['artista'],
                    'audio_path' => $c['audio_path'],
                    'theme_slug' => $c['theme_slug'],
                    'emotion_slug' => $c['emotion_slug'],
                    'en_carton' => true,
                ];
                break;
            }
        }

        // Si es una de las canciones extra del sorteo que no está en el cartón, la buscamos en el catálogo
        if ($cancion_actual === null) {
            try {
                foreach (obtener_canciones_supabase() as $c) {
                    if ((string) $c['id'] === $id_actual) {
                        $cancion_actual = [
                            'id' => (string) $c['id'],
                            'title' => $c['title'],
                            'artist' => $c['artist'],
                            'audio_path' => $c['audio_path'],
                            'theme_slug' => $c['theme_slug'],
                            'emotion_slug' => $c['emotion_slug'],
                            'en_carton' => false,
                        ];
                        break;
                    }
                }
            } catch (Throwable $e) {
                // Si falla Supabase al consultar el detalle extra, no rompemos la lectura de la partida
            }
        }
    }

    $carton = [];
    foreach ($casillas as $c) {
        $carton[] = [
            'posicion' => (int) $c['posicion'],
            'cancion_id' => (string) $c['cancion_id'],
            'title' => $c['titulo'],
            'artist' => $c['artista'],
            'audio_path' => $c['audio_path'],
            'theme_slug' => $c['theme_slug'],
            'emotion_slug' => $c['emotion_slug'],
            'marcada' => (bool) $c['marcada'],
        ];
    }

    return [
        'id' => (int) $partida['id'],
        'request_id' => $partida['request_id'],
        'modo' => $partida['modo'],
        'emociones' => json_decode($partida['emociones_json'], true) ?: [],
        'temas' => json_decode($partida['temas_json'], true) ?: [],
        'estado' => $partida['estado'],
        'ronda' => $ronda,
        'total_sorteo' => count($sorteo),
        'ids_sorteados' => $ids_sorteados,
        'cancion_actual' => $cancion_actual,
        'linea' => (bool) $partida['linea'],
        'bingo' => (bool) $partida['bingo'],
        'version' => (int) $partida['version'],
        'creada_en' => $partida['creada_en'],
        'carton' => $carton,
    ];
}
