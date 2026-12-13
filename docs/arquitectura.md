# Arquitectura del Proyecto

## Estructura
- `backend/lib/`: lógica privada de negocio, conexión PDO (`db.php`), cliente HTTPS de Supabase (`catalogo.php`), autenticación/CSRF (`auth.php`) y reglas del bingo (`juego.php`). No es accesible directamente por HTTP.
- `backend/public/`: raíz pública de Apache (`index.php`, vistas `php/`, endpoints `api/` y audios `audio/`).
- `sql/mariadb/01-esquema.sql`: tablas `usuarios`, `partidas` y `partida_canciones`.
- `sql/catalogo/canciones.csv`: catálogo inicial para importar en Supabase.
- `frontend/`: aplicación React + Vite con proxy hacia `http://localhost:8093` para `/api` y `/audio`.

## Flujo de datos
1. **Catálogo**: PHP consulta `public.canciones` en Supabase por HTTPS (`active=eq.true`) usando la clave pública/publishable.
2. **Reglas y estado**: Toda validación (disponibilidad, cartón 3×3, sorteo de 9–15 canciones, marcas, línea horizontal y bingo) se ejecuta en `backend/lib/juego.php`.
3. **Persistencia**: Usuarios, partidas y copias de las canciones de cada cartón se guardan en MariaDB con transacciones y control de versión (`version`).
