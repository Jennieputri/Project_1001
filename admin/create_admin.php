
<?php

require_once __DIR__ . '/../config/database.php';

session_start();

$message = '';
$success = false;

// Periksa apakah akun Admin sudah tersedia
$checkAdmin = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
);

$adminExists = (int) $checkAdmin->fetchColumn() > 0;

// Membuat token keamanan formulir
if (empty($_SESSION['admin_setup_token'])) {
    $_SESSION['admin_setup_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$adminExists) {

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['token'] ?? '';

    if (!hash_equals($_SESSION['admin_setup_token'], $token)) {

        $message = 'Permintaan tidak valid. Silakan muat ulang halaman.';

    } elseif ($name === '' || $username === '' || $password === '') {

        $message = 'Semua kolom wajib diisi.';

    } elseif (strlen($password) < 8) {

        $message = 'Password minimal harus 8 karakter.';

    } else {

        $checkUsername = $pdo->prepare(
            "SELECT id FROM users WHERE username = :username LIMIT 1"
        );

        $checkUsername->execute([
            'username' => $username
        ]);

        if ($checkUsername->fetch()) {

            $message = 'Username sudah digunakan. Silakan pilih username lain.';

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $insert = $pdo->prepare(
                "INSERT INTO users (name, username, password, role)
                 VALUES (:name, :username, :password, 'admin')"
            );

            $insert->execute([
                'name' => $name,
                'username' => $username,
                'password' => $hashedPassword
            ]);

            $success = true;
            $adminExists = true;
            $message = 'Akun Admin berhasil dibuat!';

            unset($_SESSION['admin_setup_token']);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Buat Admin | PROJECT 1001</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background: linear-gradient(135deg, #8f001b, #e31837, #ff647d);
        }

        .container {
            width: 100%;
            max-width: 430px;
            background: white;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 10px 35px rgba(0,0,0,0.2);
        }

        h1 {
            color: #c8102e;
            text-align: center;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 13px;
            margin-bottom: 18px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
        }

        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: #d71920;
            color: white;
            font-weight: bold;
            font-size: 15px;
            cursor: pointer;
        }

        button:hover {
            background: #a90020;
        }

        .message {
            padding: 13px;
            margin-bottom: 18px;
            border-radius: 8px;
            background: #ffe5e8;
            color: #a90020;
        }

        .success {
            background: #e3f8e8;
            color: #176b32;
        }

        .link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #c8102e;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>PROJECT 1001</h1>
    <p class="subtitle">Pembuatan Akun Admin</p>

    <?php if ($message !== ''): ?>
        <div class="message <?= $success ? 'success' : '' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if (!$adminExists): ?>

        <form method="POST">

            <input
                type="hidden"
                name="token"
                value="<?= htmlspecialchars($_SESSION['admin_setup_token']) ?>"
            >

            <label>Nama Admin</label>
            <input
                type="text"
                name="name"
                placeholder="Masukkan nama lengkap"
                required
            >

            <label>Username</label>
            <input
                type="text"
                name="username"
                placeholder="Buat username"
                required
            >

            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="Minimal 8 karakter"
                minlength="8"
                required
            >

            <button type="submit">BUAT AKUN ADMIN</button>

        </form>

    <?php else: ?>

        <p style="text-align:center; color:#176b32;">
            Akun Admin sudah tersedia. Pembuatan akun baru melalui halaman ini telah ditutup.
        </p>

        <a class="link" href="login.php">Menuju Login Admin</a>

    <?php endif; ?>

</div>

</body>
</html>
