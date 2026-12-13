# Pruebas del proyecto

## Casos de reglas del bingo (`backend/lib/juego.php`)
| Caso | Resultado esperado |
| --- | --- |
| Solo 8 canciones elegibles en modo simple | Rechazado (`422`), no crea partida. |
| Mix con 4 de calma + 10 de energía | Rechazado (`422`): faltan canciones de calma (requiere 5). |
| Marcar casilla antes del sorteo (`ronda = 0`) | Rechazado (`422`). |
| Marcar casillas 0, 1 y 2 | Detecta **Línea horizontal**. |
| Marcar casillas 0, 4 y 8 | No es línea (solo filas horizontales). |
| Marcar las 9 casillas válidas | Detecta **Bingo** y cambia estado a `finished`. |

## Comprobación de seguridad y persistencia
- Tras `POST /api/logout.php`, cualquier ruta privada (`/api/partidas/listar.php`) devuelve `401`.
- Un usuario no puede leer ni modificar partidas de otro usuario (`404`).
- Un `request_id` repetido en `/api/partidas/crear.php` no crea partidas duplicadas.
- Las canciones con `active=false` no aparecen en `/api/catalogo.php`.
