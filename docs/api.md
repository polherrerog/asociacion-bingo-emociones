# Documentación breve de la API

Todas las respuestas siguen el contrato:
- Éxito: `{"ok": true, "data": ...}`
- Error: `{"ok": false, "error": {"code": "...", "message": "..."}}`

## Rutas principales
- `GET /api/catalogo.php`: Lista canciones activas desde Supabase (`200`).
- `POST /api/disponibilidad.php`: Valida modo, emociones y temas sin escribir en BD (`200` o `422`).
- `POST /api/register.php`: Registra usuario con `password_hash` (`201` o `422`).
- `POST /api/login.php`: Inicia sesión con `password_verify` (`200` o `401`).
- `GET /api/session.php`: Devuelve usuario actual y `csrf_token` (`200`).
- `POST /api/logout.php`: Cierra sesión y elimina cookie (`200`).
- `POST /api/partidas/crear.php`: Crea partida persistente en transacción (`201`, `422` o `401`).
- `GET /api/partidas/listar.php`: Lista partidas del usuario autenticado (`200` o `401`).
- `GET /api/partidas/leer.php?id=...`: Lee una partida propia (`200`, `401` o `404`).
- `POST /api/partidas/avanzar.php`: Avanza la ronda del sorteo (`200`, `409` o `422`).
- `POST /api/partidas/marcar.php`: Marca una casilla válida y calcula línea/bingo (`200`, `409` o `422`).
