<?php
require_once '/var/www/lib/auth.php';
require_once '/var/www/lib/db.php';
require_once '/var/www/lib/catalogo.php';
require_once '/var/www/lib/juego.php';
require_once '/var/www/lib/partidas.php';

function h(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

iniciar_sesion_segura();
$pdo = conectar_bd();
$usuario = usuario_actual();
$csrf = generar_token_csrf();
$mensaje = '';
$error = '';

// Procesar formularios POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if (!hash_equals($csrf, (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Token de seguridad CSRF inválido.';
    } elseif ($accion === 'registro') {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (strlen($nombre) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $error = 'Datos de registro inválidos (nombre >= 2, email válido, clave >= 6).';
        } else {
            $st = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
            $st->execute([$email]);
            if ($st->fetch()) {
                $error = 'Ese correo ya está registrado.';
            } else {
                $ins = $pdo->prepare('INSERT INTO usuarios (nombre, email, password_hash) VALUES (?, ?, ?)');
                $ins->execute([$nombre, $email, password_hash($password, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                $_SESSION['usuario'] = ['id' => (int) $pdo->lastInsertId(), 'nombre' => $nombre, 'email' => $email];
                $usuario = $_SESSION['usuario'];
                $mensaje = 'Cuenta creada e inicio de sesión correcto.';
            }
        }
    } elseif ($accion === 'login') {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $st = $pdo->prepare('SELECT id, nombre, email, password_hash FROM usuarios WHERE email = ?');
        $st->execute([$email]);
        $fila = $st->fetch();
        if (!$fila || !password_verify($password, $fila['password_hash'])) {
            $error = 'Correo o contraseña incorrectos.';
        } else {
            session_regenerate_id(true);
            $_SESSION['usuario'] = ['id' => (int) $fila['id'], 'nombre' => $fila['nombre'], 'email' => $fila['email']];
            $usuario = $_SESSION['usuario'];
            $mensaje = 'Sesión iniciada.';
        }
    } elseif ($accion === 'logout') {
        cerrar_sesion_segura();
        header('Location: /php/juego.php');
        exit;
    } elseif ($usuario !== null && $accion === 'crear') {
        $modo = $_POST['modo'] ?? 'simple';
        $emo1 = $_POST['emocion1'] ?? '';
        $emo2 = $_POST['emocion2'] ?? '';
        $emociones = ($modo === 'mix') ? [$emo1, $emo2] : [$emo1];
        $tema = trim((string) ($_POST['tema'] ?? ''));
        $temas = ($tema !== '') ? [$tema] : [];

        try {
            $canciones = obtener_canciones_supabase();
            $generado = construir_carton_y_sorteo($canciones, $modo, $emociones, $temas);
            $pdo->beginTransaction();
            $st = $pdo->prepare(
                'INSERT INTO partidas (usuario_id, request_id, modo, emociones_json, temas_json, sorteo_json, estado, ronda, version)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1)'
            );
            $st->execute([
                $usuario['id'],
                bin2hex(random_bytes(16)),
                $modo,
                json_encode($emociones, JSON_UNESCAPED_UNICODE),
                json_encode($temas, JSON_UNESCAPED_UNICODE),
                json_encode($generado['sorteo'], JSON_UNESCAPED_UNICODE),
                'active',
            ]);
            $nueva_id = (int) $pdo->lastInsertId();
            $st_pc = $pdo->prepare(
                'INSERT INTO partida_canciones (partida_id, posicion, cancion_id, titulo, artista, audio_path, theme_slug, emotion_slug, marcada)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)'
            );
            foreach ($generado['carton'] as $pos => $c) {
                $st_pc->execute([$nueva_id, $pos, (string) $c['id'], $c['title'], $c['artist'], $c['audio_path'], $c['theme_slug'], $c['emotion_slug']]);
            }
            $pdo->commit();
            header("Location: /php/juego.php?id=$nueva_id");
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        }
    } elseif ($usuario !== null && $accion === 'avanzar') {
        $pid = (int) ($_POST['partida_id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM partidas WHERE id = ? AND usuario_id = ?');
        $st->execute([$pid, $usuario['id']]);
        $p = $st->fetch();
        if ($p && $p['estado'] === 'active') {
            $sorteo = json_decode($p['sorteo_json'], true) ?: [];
            if ((int) $p['ronda'] < count($sorteo)) {
                $pdo->prepare('UPDATE partidas SET ronda = ronda + 1, version = version + 1 WHERE id = ?')->execute([$pid]);
            }
        }
        header("Location: /php/juego.php?id=$pid");
        exit;
    } elseif ($usuario !== null && $accion === 'marcar') {
        $pid = (int) ($_POST['partida_id'] ?? 0);
        $pos = (int) ($_POST['posicion'] ?? -1);
        $st = $pdo->prepare('SELECT * FROM partidas WHERE id = ? AND usuario_id = ?');
        $st->execute([$pid, $usuario['id']]);
        $p = $st->fetch();
        if ($p) {
            $st_c = $pdo->prepare('SELECT * FROM partida_canciones WHERE partida_id = ? ORDER BY posicion ASC');
            $st_c->execute([$pid]);
            $casillas = $st_c->fetchAll();
            $sorteo = json_decode($p['sorteo_json'], true) ?: [];
            $val = puede_marcar_casilla($casillas, $sorteo, (int) $p['ronda'], $pos, $p['estado']);
            if ($val['valido']) {
                $pdo->prepare('UPDATE partida_canciones SET marcada = 1 WHERE partida_id = ? AND posicion = ?')->execute([$pid, $pos]);
                $marcadas = [];
                foreach ($casillas as $i => $c) {
                    $marcadas[$i] = ($i === $pos) ? true : (bool) $c['marcada'];
                }
                $premios = detectar_premios($marcadas);
                $estado = $premios['bingo'] ? 'finished' : 'active';
                $pdo->prepare('UPDATE partidas SET linea = ?, bingo = ?, estado = ?, version = version + 1 WHERE id = ?')
                    ->execute([$premios['linea'] ? 1 : 0, $premios['bingo'] ? 1 : 0, $estado, $pid]);
            } else {
                $error = $val['mensaje'];
            }
        }
    }
}

$partida_actual = null;
$historial = [];
if ($usuario !== null) {
    $st_h = $pdo->prepare('SELECT id, modo, estado, ronda, linea, bingo FROM partidas WHERE usuario_id = ? ORDER BY id DESC');
    $st_h->execute([$usuario['id']]);
    $historial = $st_h->fetchAll();

    $pid = isset($_GET['id']) ? (int) $_GET['id'] : ($historial[0]['id'] ?? 0);
    if ($pid > 0) {
        $partida_actual = obtener_partida_completa($pdo, $pid, $usuario['id']);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bingo Musical · Vista PHP/HTML</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 900px; margin: 1.5rem auto; padding: 0 1rem; background: #f8fafc; color: #0f172a; }
        .panel { background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 1rem; margin-bottom: 1rem; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.75rem; margin-top: 0.75rem; }
        .casilla { border: 2px solid #cbd5e1; border-radius: 8px; padding: 0.75rem; background: #fff; }
        .casilla.marcada { border-color: #16a34a; background: #dcfce7; }
        .error { background: #fee2e2; color: #991b1b; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem; }
        .ok { background: #dcfce7; color: #166534; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem; }
        button { cursor: pointer; padding: 0.45rem 0.85rem; border-radius: 6px; border: 1px solid #94a3b8; background: #1d4ed8; color: #fff; }
        button.sec { background: #475569; }
    </style>
</head>
<body>
    <h1>Bingo Musical · Vista PHP/HTML</h1>
    <p><a href="/">Inicio</a> · <a href="/php/carton.php">Cartón de prueba</a></p>

    <?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
    <?php if ($mensaje): ?><div class="ok"><?= h($mensaje) ?></div><?php endif; ?>

    <?php if ($usuario === null): ?>
        <div class="panel">
            <h2>Iniciar sesión</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="accion" value="login">
                <input type="email" name="email" placeholder="Correo" required>
                <input type="password" name="password" placeholder="Contraseña" required>
                <button type="submit">Entrar</button>
            </form>
            <h3>O crear cuenta</h3>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="accion" value="registro">
                <input type="text" name="nombre" placeholder="Nombre" required>
                <input type="email" name="email" placeholder="Correo" required>
                <input type="password" name="password" placeholder="Contraseña (mín. 6)" required>
                <button type="submit" class="sec">Registrarme</button>
            </form>
        </div>
    <?php else: ?>
        <div class="panel">
            <strong>Usuario:</strong> <?= h($usuario['nombre']) ?> (<?= h($usuario['email']) ?>)
            <form method="post" style="display:inline; margin-left: 1rem;">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="accion" value="logout">
                <button type="submit" class="sec">Cerrar sesión</button>
            </form>
        </div>

        <div class="panel">
            <h2>Nueva partida</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="accion" value="crear">
                <select name="modo">
                    <option value="simple">Modo simple (1 emoción)</option>
                    <option value="mix">Modo mix (2 emociones: 5 + 4)</option>
                </select>
                <select name="emocion1">
                    <?php foreach (emociones_disponibles() as $slug => $nombre): ?>
                        <option value="<?= h($slug) ?>"><?= h($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="emocion2">
                    <?php foreach (emociones_disponibles() as $slug => $nombre): ?>
                        <option value="<?= h($slug) ?>"><?= h($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="tema" placeholder="Tema opcional (ej: ambient)">
                <button type="submit">Crear partida</button>
            </form>
        </div>

        <?php if ($partida_actual): ?>
            <div class="panel">
                <h2>Partida #<?= $partida_actual['id'] ?> (<?= h($partida_actual['modo']) ?>)</h2>
                <p>
                    Estado: <strong><?= h($partida_actual['estado']) ?></strong> |
                    Ronda: <strong><?= $partida_actual['ronda'] ?> / <?= $partida_actual['total_sorteo'] ?></strong> |
                    Línea: <strong><?= $partida_actual['linea'] ? 'SÍ' : 'NO' ?></strong> |
                    Bingo: <strong><?= $partida_actual['bingo'] ? 'SÍ' : 'NO' ?></strong>
                </p>

                <?php if ($partida_actual['cancion_actual']): ?>
                    <p>
                        <strong>Sonando ahora:</strong> <?= h($partida_actual['cancion_actual']['title']) ?> — <?= h($partida_actual['cancion_actual']['artist']) ?>
                    </p>
                    <audio controls src="<?= h($partida_actual['cancion_actual']['audio_path']) ?>"></audio>
                <?php endif; ?>

                <?php if ($partida_actual['estado'] === 'active'): ?>
                    <form method="post" style="margin-top: 0.75rem;">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                        <input type="hidden" name="accion" value="avanzar">
                        <input type="hidden" name="partida_id" value="<?= $partida_actual['id'] ?>">
                        <button type="submit">Avanzar sorteo</button>
                    </form>
                <?php endif; ?>

                <div class="grid">
                    <?php foreach ($partida_actual['carton'] as $casilla): ?>
                        <div class="casilla <?= $casilla['marcada'] ? 'marcada' : '' ?>">
                            <div><strong><?= h($casilla['title']) ?></strong></div>
                            <div><?= h($casilla['artist']) ?></div>
                            <div><small><?= h($casilla['emotion_slug']) ?> · <?= h($casilla['theme_slug']) ?></small></div>
                            <div style="margin-top:0.5rem;">
                                <?php if ($casilla['marcada']): ?>
                                    <span>Marcada</span>
                                <?php elseif ($partida_actual['estado'] === 'active'): ?>
                                    <form method="post">
                                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                        <input type="hidden" name="accion" value="marcar">
                                        <input type="hidden" name="partida_id" value="<?= $partida_actual['id'] ?>">
                                        <input type="hidden" name="posicion" value="<?= $casilla['posicion'] ?>">
                                        <button type="submit">Marcar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="panel">
            <h2>Historial de partidas</h2>
            <ul>
                <?php foreach ($historial as $h_item): ?>
                    <li>
                        <a href="/php/juego.php?id=<?= (int) $h_item['id'] ?>">
                            Partida #<?= (int) $h_item['id'] ?> (<?= h($h_item['modo']) ?>) — <?= h($h_item['estado']) ?> · Ronda <?= (int) $h_item['ronda'] ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</body>
</html>
