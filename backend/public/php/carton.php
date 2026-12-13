<?php
require_once '/var/www/lib/canciones_prueba.php';

function limpiar_texto(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

$canciones = obtener_canciones_prueba();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cartón 3×3 de Prueba</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.75rem; margin-top: 1rem; }
        .casilla { border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.85rem; background: #f8fafc; }
        .titulo { font-weight: 700; margin-bottom: 0.25rem; }
        .meta { font-size: 0.85rem; color: #475569; }
    </style>
</head>
<body>
    <h1>Cartón 3×3 (Datos de prueba PHP)</h1>
    <p><a href="/">Volver al inicio</a> · <a href="/php/juego.php">Ir al juego completo</a></p>

    <div class="grid">
        <?php foreach ($canciones as $indice => $cancion): ?>
            <div class="casilla">
                <div class="titulo"><?= ($indice + 1) . '. ' . limpiar_texto($cancion['title']) ?></div>
                <div class="meta"><?= limpiar_texto($cancion['artist']) ?></div>
                <div class="meta"><?= limpiar_texto($cancion['emotion_slug']) ?> · <?= limpiar_texto($cancion['theme_slug']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
