-- Esquema de base de datos para Bingo Musical (MariaDB)

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS partidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    request_id VARCHAR(100) NOT NULL,
    modo ENUM('simple', 'mix') NOT NULL,
    emociones_json JSON NOT NULL,
    temas_json JSON NOT NULL,
    sorteo_json JSON NOT NULL,
    estado ENUM('active', 'finished') NOT NULL DEFAULT 'active',
    ronda INT NOT NULL DEFAULT 0,
    linea TINYINT(1) NOT NULL DEFAULT 0,
    bingo TINYINT(1) NOT NULL DEFAULT 0,
    version INT NOT NULL DEFAULT 1,
    creada_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizada_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_partidas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    UNIQUE KEY uq_usuario_request (usuario_id, request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS partida_canciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    partida_id INT NOT NULL,
    posicion TINYINT NOT NULL,
    cancion_id VARCHAR(64) NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    artista VARCHAR(255) NOT NULL,
    audio_path VARCHAR(500) NOT NULL,
    theme_slug VARCHAR(100) NOT NULL,
    emotion_slug VARCHAR(100) NOT NULL,
    marcada TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_pc_partida FOREIGN KEY (partida_id) REFERENCES partidas(id) ON DELETE CASCADE,
    UNIQUE KEY uq_partida_posicion (partida_id, posicion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
