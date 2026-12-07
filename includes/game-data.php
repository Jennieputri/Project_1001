<?php
require_once __DIR__ . '/../config/database.php';

function ensureGameTables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
        setting_key VARCHAR(80) PRIMARY KEY,
        setting_value TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Gunakan nama tabel khusus agar kompatibel dengan skema lama proyek,
    // yang memiliki quiz_questions/quiz_options dengan format berbeda.
    $pdo->exec("CREATE TABLE IF NOT EXISTS quiz_bank (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        question TEXT NOT NULL,
        option_a VARCHAR(500) NOT NULL,
        option_b VARCHAR(500) NOT NULL,
        option_c VARCHAR(500) NOT NULL,
        option_d VARCHAR(500) NOT NULL,
        correct_option ENUM('A','B','C','D') NOT NULL DEFAULT 'A',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS lobby_players (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        participant_token CHAR(64) NOT NULL UNIQUE,
        participant_name VARCHAR(100) NOT NULL,
        score INT UNSIGNED NOT NULL DEFAULT 0,
        finished TINYINT(1) NOT NULL DEFAULT 0,
        joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS game_rooms (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        room_code VARCHAR(30) NOT NULL UNIQUE,
        status ENUM('waiting','started','completed') NOT NULL DEFAULT 'waiting',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        started_at DATETIME NULL,
        finished_at DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $roomColumn = $pdo->query("SHOW COLUMNS FROM lobby_players LIKE 'room_id'")->fetch();
    if (!$roomColumn) {
        $pdo->exec('ALTER TABLE lobby_players ADD COLUMN room_id BIGINT UNSIGNED NULL AFTER id');
        $pdo->exec('ALTER TABLE lobby_players ADD INDEX idx_lobby_players_room (room_id)');
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS lobby_answers (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        participant_id BIGINT UNSIGNED NOT NULL,
        question_id BIGINT UNSIGNED NOT NULL,
        selected_option ENUM('A','B','C','D') NOT NULL,
        is_correct TINYINT(1) NOT NULL DEFAULT 0,
        answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY participant_question (participant_id, question_id),
        CONSTRAINT fk_lobby_answer_player FOREIGN KEY (participant_id) REFERENCES lobby_players(id) ON DELETE CASCADE,
        CONSTRAINT fk_lobby_answer_question FOREIGN KEY (question_id) REFERENCES quiz_bank(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmt = $pdo->prepare("INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES ('game_code', '2347659')");
    $stmt->execute();
    $pdo->exec("INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES ('game_status', 'waiting')");

    $legacyRoom = $pdo->query('SELECT id FROM game_rooms ORDER BY id LIMIT 1')->fetchColumn();
    $migrationMarker = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key='active_room_id'")->fetchColumn();
    if (!$legacyRoom && $migrationMarker === false) {
        $legacyCode = (string) $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key='game_code'")->fetchColumn();
        $legacyStatus = (string) $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key='game_status'")->fetchColumn();
        $status = $legacyStatus === 'started' ? 'started' : 'waiting';
        $insertRoom = $pdo->prepare('INSERT INTO game_rooms (room_code, status, started_at) VALUES (?, ?, ?)');
        $insertRoom->execute([$legacyCode !== '' ? $legacyCode : generateRoomCode($pdo), $status, $status === 'started' ? date('Y-m-d H:i:s') : null]);
        $legacyRoom = (int) $pdo->lastInsertId();
        $assign = $pdo->prepare('UPDATE lobby_players SET room_id=? WHERE room_id IS NULL');
        $assign->execute([$legacyRoom]);
    }
    $activeId = (int) $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key='active_room_id'")->fetchColumn();
    $activeExists = $pdo->prepare('SELECT id FROM game_rooms WHERE id=?');
    $activeExists->execute([$activeId]);
    if (!$activeExists->fetchColumn()) {
        $activeId = (int) $legacyRoom;
        $saveActive = $pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES ('active_room_id', ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $saveActive->execute([(string) $activeId]);
    }

    $existingQuestionCount = (int) $pdo->query('SELECT COUNT(*) FROM quiz_bank')->fetchColumn();
    if ($existingQuestionCount < 20) {
        $seed = [
            ['Apa fungsi utama serat optik?', 'Mengirimkan data menggunakan cahaya', 'Menyimpan energi listrik', 'Mengubah suara menjadi panas', 'Memperkuat sinyal radio', 'A'],
            ['Bagian serat optik tempat cahaya merambat disebut ...', 'Jacket', 'Core', 'Strength member', 'Tray', 'B'],
            ['Lapisan yang memantulkan cahaya kembali ke core adalah ...', 'Cladding', 'Buffer', 'Outer jacket', 'Messenger wire', 'A'],
            ['Apa keunggulan utama fiber optik dibanding kabel tembaga?', 'Lebih kebal terhadap interferensi elektromagnetik', 'Selalu lebih mudah disambung', 'Tidak membutuhkan perangkat aktif', 'Tidak dapat mengalami redaman', 'A'],
            ['Jenis serat yang umum digunakan untuk jarak jauh dan kapasitas tinggi adalah ...', 'Single-mode', 'Multi-mode step index', 'Kabel coaxial', 'UTP', 'A'],
            ['Alat yang digunakan untuk menyambung dua serat optik secara permanen adalah ...', 'Fusion splicer', 'Crimping tool', 'Punch down tool', 'Tone generator', 'A'],
            ['OTDR digunakan untuk ...', 'Mengukur dan menemukan gangguan pada link fiber', 'Memotong kabel tembaga', 'Mengukur suhu ODP', 'Mendaftarkan pelanggan', 'A'],
            ['Apa arti redaman (attenuation) pada jaringan optik?', 'Berkurangnya daya sinyal sepanjang jalur', 'Penambahan jumlah pelanggan', 'Perubahan alamat IP', 'Penguatan cahaya tanpa batas', 'A'],
            ['Perangkat di sisi pelanggan yang mengubah sinyal optik menjadi layanan jaringan disebut ...', 'ONT/ONU', 'ODC', 'ODF', 'Closure', 'A'],
            ['ONT pada FTTH umumnya dipasang di ...', 'Lokasi pelanggan', 'Sentral utama saja', 'Dalam tiang distribusi', 'Ruang server nasional', 'A'],
            ['FTTH merupakan singkatan dari ...', 'Fiber To The Home', 'Fast Transmission Through Hub', 'Fiber Trunk To Highway', 'Frequency Through The Host', 'A'],
            ['Pada topologi FTTH GPON, perangkat yang membagi sinyal optik pasif adalah ...', 'Splitter optik', 'Router inti', 'Repeater listrik', 'Switch PoE', 'A'],
            ['Perangkat OLT biasanya berada di ...', 'Sentral/POP penyedia layanan', 'Rumah pelanggan', 'Dalam konektor SC', 'Ujung patch cord pelanggan', 'A'],
            ['Urutan jalur FTTH yang paling tepat adalah ...', 'OLT–ODC–ODP–ONT', 'ONT–ODP–OLT–ODC', 'ODP–ONT–ODC–OLT', 'ODC–OLT–ONT–ODP', 'A'],
            ['Apa fungsi ODP dalam jaringan akses FTTH?', 'Titik distribusi/terminasi kabel menuju pelanggan', 'Mengubah listrik AC ke DC', 'Menyimpan data pelanggan', 'Mengatur tagihan pelanggan', 'A'],
            ['Mengapa splitter pada GPON disebut pasif?', 'Membagi sinyal tanpa catu daya listrik', 'Memiliki baterai cadangan', 'Menguatkan semua sinyal secara aktif', 'Terhubung ke genset', 'A'],
            ['Mengapa kabel drop fiber perlu ditangani dengan hati-hati?', 'Serat kaca dapat patah dan radius tekuk memengaruhi redaman', 'Kabel selalu mengandung tegangan tinggi', 'Warna kabel mudah hilang', 'Kabel tidak bisa terkena udara', 'A'],
            ['Kegiatan utama PT Telkom Akses berkaitan dengan jaringan telekomunikasi adalah ...', 'Membangun, mengelola, dan memelihara infrastruktur akses', 'Memproduksi ponsel pelanggan', 'Membuat aplikasi media sosial', 'Mengatur siaran televisi', 'A'],
            ['Mengapa kualitas instalasi fiber penting bagi layanan Telkom Akses?', 'Kualitas sambungan dan jalur memengaruhi kestabilan layanan pelanggan', 'Agar warna ODP seragam', 'Supaya pelanggan tidak membutuhkan ONT', 'Untuk menghilangkan kebutuhan pengukuran', 'A'],
            ['Sebelum aktivasi layanan FTTH, teknisi sebaiknya memastikan ...', 'Konektor bersih, jalur tersambung, dan level optik sesuai', 'Semua splitter dilepas', 'ONT dibiarkan mati', 'Kabel drop ditekuk tajam', 'A'],
        ];
        $insert = $pdo->prepare('INSERT INTO quiz_bank (question, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?)');
        foreach (array_slice($seed, 0, 20 - $existingQuestionCount) as $index => $question) {
            $choices = array_slice($question, 1, 4);
            $correctText = array_shift($choices);
            $correctPosition = $index % 4;
            array_splice($choices, $correctPosition, 0, [$correctText]);
            $insert->execute([
                $question[0], $choices[0], $choices[1], $choices[2], $choices[3],
                ['A', 'B', 'C', 'D'][$correctPosition]
            ]);
        }
    }
}

function generateRoomCode(PDO $pdo): string
{
    do {
        $code = (string) random_int(100000, 999999);
        $check = $pdo->prepare('SELECT id FROM game_rooms WHERE room_code=?');
        $check->execute([$code]);
    } while ($check->fetchColumn());
    return $code;
}

function activeRoomId(PDO $pdo): int
{
    ensureGameTables($pdo);
    return (int) $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key='active_room_id'")->fetchColumn();
}

function roomById(PDO $pdo, int $roomId): ?array
{
    ensureGameTables($pdo);
    $stmt = $pdo->prepare('SELECT * FROM game_rooms WHERE id=?');
    $stmt->execute([$roomId]);
    $room = $stmt->fetch();
    return $room ?: null;
}

function gameStatus(PDO $pdo): string
{
    ensureGameTables($pdo);
    $roomId = !empty($_SESSION['participant_id']) ? (int) ($_SESSION['room_id'] ?? 0) : activeRoomId($pdo);
    if ($roomId > 0) {
        $stmt = $pdo->prepare('SELECT status FROM game_rooms WHERE id=?');
        $stmt->execute([$roomId]);
        $roomStatus = $stmt->fetchColumn();
        if ($roomStatus !== false) return (string) $roomStatus;
    }
    $status = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key='game_status'")->fetchColumn();
    return $status === false ? 'waiting' : (string) $status;
}

function getGameCode(PDO $pdo): string
{
    ensureGameTables($pdo);
    $roomId = !empty($_SESSION['participant_id']) ? (int) ($_SESSION['room_id'] ?? 0) : activeRoomId($pdo);
    if ($roomId > 0) {
        $stmt = $pdo->prepare('SELECT room_code FROM game_rooms WHERE id=?');
        $stmt->execute([$roomId]);
        $roomCode = $stmt->fetchColumn();
        if ($roomCode !== false) return (string) $roomCode;
    }
    return (string) $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key='game_code'")->fetchColumn();
}
