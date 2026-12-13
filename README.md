# Bingo Musical por Temas y Emociones

Práctica de **Desenvolupament Web en Entorn Servidor (RA4)** con servidor PHP + MariaDB en Docker, catálogo de canciones en Supabase y dos interfaces conectadas a las mismas reglas del servidor: una vista **PHP/HTML** y una interfaz **React + Vite**.

## Requisitos previos
- Docker Desktop / Docker Compose
- Node.js 18+ y npm

## Instalación y arranque

1. Copia `.env.example` a `.env` y rellena tus credenciales de MariaDB y Supabase.
2. Levanta PHP + Apache + MariaDB:
   ```powershell
   docker compose up -d --build
   ```
   - Vista PHP/HTML: `http://localhost:8093/php/juego.php`
   - Cartón de prueba: `http://localhost:8093/php/carton.php`
3. Instala y arranca el frontend React:
   ```powershell
   cd frontend
   npm install
   npm run dev -- --port 5174
   ```
   - Interfaz React: `http://localhost:5174`
