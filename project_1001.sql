
CREATE DATABASE IF NOT EXISTS project_1001
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE project_1001;

-- Session storage used by the Laravel application
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload LONGTEXT NOT NULL,
    last_activity INT NOT NULL,
    INDEX sessions_user_id_index (user_id),
    INDEX sessions_last_activity_index (last_activity)
);

-- Pengaturan permainan dan bank pertanyaan kuis
CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NOT NULL
);

INSERT IGNORE INTO app_settings (setting_key, setting_value)
VALUES ('game_code', '2347659');
INSERT IGNORE INTO app_settings (setting_key, setting_value)
VALUES ('game_status', 'waiting');

CREATE TABLE IF NOT EXISTS quiz_bank (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question TEXT NOT NULL,
    option_a VARCHAR(500) NOT NULL,
    option_b VARCHAR(500) NOT NULL,
    option_c VARCHAR(500) NOT NULL,
    option_d VARCHAR(500) NOT NULL,
    correct_option ENUM('A', 'B', 'C', 'D') NOT NULL DEFAULT 'A',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS game_rooms (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_code VARCHAR(30) NOT NULL UNIQUE,
    status ENUM('waiting', 'started', 'completed') NOT NULL DEFAULT 'waiting',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    started_at DATETIME NULL,
    finished_at DATETIME NULL
);

CREATE TABLE IF NOT EXISTS lobby_players (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id BIGINT UNSIGNED NULL,
    participant_token CHAR(64) NOT NULL UNIQUE,
    participant_name VARCHAR(100) NOT NULL,
    score INT UNSIGNED NOT NULL DEFAULT 0,
    finished TINYINT(1) NOT NULL DEFAULT 0,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lobby_players_room (room_id),
    CONSTRAINT fk_lobby_player_room FOREIGN KEY (room_id) REFERENCES game_rooms(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS lobby_answers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    participant_id BIGINT UNSIGNED NOT NULL,
    question_id BIGINT UNSIGNED NOT NULL,
    selected_option ENUM('A','B','C','D') NOT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY participant_question (participant_id, question_id),
    CONSTRAINT fk_lobby_answer_player FOREIGN KEY (participant_id) REFERENCES lobby_players(id) ON DELETE CASCADE,
    CONSTRAINT fk_lobby_answer_question FOREIGN KEY (question_id) REFERENCES quiz_bank(id) ON DELETE CASCADE
);

-- Tabel admin
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'editor') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Profil perusahaan
CREATE TABLE company_profile (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(150) NOT NULL,
    tagline VARCHAR(255),
    description TEXT,
    address TEXT,
    phone VARCHAR(30),
    email VARCHAR(100),
    website VARCHAR(255),
    logo VARCHAR(255),
    hero_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Topologi jaringan
CREATE TABLE network_topologies (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Jenis fiber optik
CREATE TABLE fiber_optic_types (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(100),
    description TEXT,
    characteristics TEXT,
    usage_area TEXT,
    image VARCHAR(255)
);

-- Perangkat jaringan
CREATE TABLE network_devices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    device_name VARCHAR(100) NOT NULL,
    device_type VARCHAR(100),
    function TEXT,
    description TEXT,
    image VARCHAR(255)
);

-- Materi pembelajaran
CREATE TABLE learning_materials (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    category VARCHAR(100),
    description TEXT,
    content LONGTEXT,
    video_url VARCHAR(255),
    thumbnail VARCHAR(255),
    duration VARCHAR(50),
    status ENUM('draft', 'published') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Data awal perusahaan
INSERT INTO company_profile (
    company_name,
    tagline,
    description,
    address
) VALUES (
    'PT Telkom Akses',
    'Connecting Indonesia Through Fiber Optic',
    'PT Telkom Akses bergerak dalam pembangunan, pengelolaan, dan pemeliharaan infrastruktur jaringan akses telekomunikasi.',
    'Indonesia'
);
