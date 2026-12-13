<?php
/**
 * Reglas puras del Bingo Musical por temas y emociones.
 * Todas las decisiones del juego se validan aquí en el servidor.
 */

function emociones_disponibles(): array
{
    return [
        'calma' => 'Calma',
        'energia' => 'Energía',
        'alegria' => 'Alegría',
        'nostalgia' => 'Nostalgia',
        'melancolia' => 'Melancolía',
        'euforia' => 'Euforia',
        'misterio' => 'Misterio',
        'ternura' => 'Ternura',
        'tension' => 'Tensión',
        'esperanza' => 'Esperanza',
        'rebeldia' => 'Rebeldía',
        'gratitud' => 'Gratitud',
    ];
}

function filtrar_canciones(array $canciones, array $emociones = [], array $temas = []): array
{
    $resultado = [];
    foreach ($canciones as $cancion) {
        if (isset($cancion['active']) && !$cancion['active']) {
            continue;
        }
        if (!empty($emociones) && !in_array($cancion['emotion_slug'] ?? '', $emociones, true)) {
            continue;
        }
        if (!empty($temas) && !in_array($cancion['theme_slug'] ?? '', $temas, true)) {
            continue;
        }
        $resultado[] = $cancion;
    }
    return $resultado;
}

function validar_disponibilidad(array $canciones, string $modo, array $emociones, array $temas = []): array
{
    $catalogo_emociones = emociones_disponibles();

    if ($modo !== 'simple' && $modo !== 'mix') {
        return ['valido' => false, 'mensaje' => 'El modo debe ser simple o mix.'];
    }

    foreach ($emociones as $emo) {
        if (!is_string($emo) || !array_key_exists($emo, $catalogo_emociones)) {
            return ['valido' => false, 'mensaje' => "Emoción desconocida: $emo."];
        }
    }

    if ($modo === 'simple') {
        if (count($emociones) !== 1) {
            return ['valido' => false, 'mensaje' => 'El modo simple requiere exactamente 1 emoción.'];
        }
        $elegibles = filtrar_canciones($canciones, [$emociones[0]], $temas);
        if (count($elegibles) < 9) {
            return [
                'valido' => false,
                'mensaje' => "Faltan canciones de {$emociones[0]} (hay " . count($elegibles) . ' y se necesitan 9).',
                'disponibles' => count($elegibles),
            ];
        }
        return [
            'valido' => true,
            'mensaje' => 'Disponibilidad correcta para modo simple.',
            'disponibles' => count($elegibles),
        ];
    }

    // Modo mix: 2 emociones diferentes, 5 de la primera + 4 de la segunda
    if (count($emociones) !== 2 || $emociones[0] === $emociones[1]) {
        return ['valido' => false, 'mensaje' => 'El modo mix requiere 2 emociones diferentes.'];
    }

    $primera = filtrar_canciones($canciones, [$emociones[0]], $temas);
    $segunda = filtrar_canciones($canciones, [$emociones[1]], $temas);

    if (count($primera) < 5) {
        return [
            'valido' => false,
            'mensaje' => "Faltan canciones de {$emociones[0]} (hay " . count($primera) . ' y se necesitan 5).',
        ];
    }
    if (count($segunda) < 4) {
        return [
            'valido' => false,
            'mensaje' => "Faltan canciones de {$emociones[1]} (hay " . count($segunda) . ' y se necesitan 4).',
        ];
    }

    return [
        'valido' => true,
        'mensaje' => 'Disponibilidad correcta para modo mix.',
        'disponibles' => count($primera) + count($segunda),
    ];
}

function construir_carton_y_sorteo(array $canciones, string $modo, array $emociones, array $temas = []): array
{
    $validacion = validar_disponibilidad($canciones, $modo, $emociones, $temas);
    if (!$validacion['valido']) {
        throw new InvalidArgumentException($validacion['mensaje']);
    }

    if ($modo === 'simple') {
        $elegibles = filtrar_canciones($canciones, [$emociones[0]], $temas);
        shuffle($elegibles);
        $carton = array_slice($elegibles, 0, 9);
        $pool_sorteo = $elegibles;
    } else {
        $primera = filtrar_canciones($canciones, [$emociones[0]], $temas);
        $segunda = filtrar_canciones($canciones, [$emociones[1]], $temas);
        shuffle($primera);
        shuffle($segunda);

        $parte1 = array_slice($primera, 0, 5);
        $parte2 = array_slice($segunda, 0, 4);
        $carton = array_merge($parte1, $parte2);
        shuffle($carton);

        $pool_sorteo = array_merge($primera, $segunda);
    }

    // Construimos el sorteo de entre 9 y 15 canciones sin duplicados,
    // asegurando que todas las del cartón estén incluidas.
    $ids_carton = array_map(fn($c) => (string) $c['id'], $carton);
    $extras = [];
    foreach ($pool_sorteo as $c) {
        $cid = (string) $c['id'];
        if (!in_array($cid, $ids_carton, true) && !in_array($cid, $extras, true)) {
            $extras[] = $cid;
        }
    }
    shuffle($extras);

    $max_extras = min(6, count($extras)); // 9 + 6 = 15 máximo
    $sorteo = array_merge($ids_carton, array_slice($extras, 0, $max_extras));
    shuffle($sorteo);

    return [
        'carton' => array_values($carton),
        'sorteo' => array_values($sorteo),
    ];
}

function puede_marcar_casilla(array $casillas, array $sorteo, int $ronda, int $posicion, string $estado): array
{
    if ($estado !== 'active') {
        return ['valido' => false, 'codigo' => 409, 'mensaje' => 'La partida ya ha finalizado.'];
    }

    if ($ronda <= 0) {
        return ['valido' => false, 'codigo' => 422, 'mensaje' => 'No se puede marcar antes de iniciar el sorteo.'];
    }

    if ($posicion < 0 || $posicion > 8 || !isset($casillas[$posicion])) {
        return ['valido' => false, 'codigo' => 422, 'mensaje' => 'Posición de casilla no válida.'];
    }

    $casilla = $casillas[$posicion];
    if (!empty($casilla['marcada'])) {
        return ['valido' => false, 'codigo' => 409, 'mensaje' => 'Esta casilla ya estaba marcada.'];
    }

    $canciones_sorteadas = array_slice($sorteo, 0, $ronda);
    if (!in_array((string) $casilla['cancion_id'], $canciones_sorteadas, true)) {
        return ['valido' => false, 'codigo' => 422, 'mensaje' => 'Esa canción todavía no ha salido en el sorteo.'];
    }

    return ['valido' => true, 'codigo' => 200, 'mensaje' => 'Marca válida.'];
}

function detectar_premios(array $marcadas): array
{
    // $marcadas es un array de 9 booleanos (índices 0..8)
    $filas_horizontales = [
        [0, 1, 2],
        [3, 4, 5],
        [6, 7, 8],
    ];

    $linea = false;
    foreach ($filas_horizontales as $fila) {
        if (!empty($marcadas[$fila[0]]) && !empty($marcadas[$fila[1]]) && !empty($marcadas[$fila[2]])) {
            $linea = true;
            break;
        }
    }

    $total_marcadas = 0;
    for ($i = 0; $i < 9; $i++) {
        if (!empty($marcadas[$i])) {
            $total_marcadas++;
        }
    }
    $bingo = ($total_marcadas === 9);

    return [
        'linea' => $linea,
        'bingo' => $bingo,
    ];
}
