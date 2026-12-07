<?php
require_once __DIR__ . '/../includes/auth.php';

if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: dashboard.php');
    exit;
}
$invalidCode = isset($_GET['error']);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin | PROJECT 1001</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;font-family:Arial,sans-serif;background:linear-gradient(135deg,#8f001b,#e31837,#ff647d)}
        .card{width:min(400px,100%);padding:36px;background:#fff;border-radius:18px;box-shadow:0 14px 44px #53001655}.card h1{margin:0 0 8px;text-align:center;color:#c8102e}.card p{text-align:center;color:#777;margin:0 0 26px}.card label{display:block;margin:0 0 8px;font-weight:bold}.card input{width:100%;padding:14px;border:1px solid #ddd;border-radius:8px;font-size:16px}.card button{width:100%;margin-top:18px;padding:14px;border:0;border-radius:8px;background:#d71920;color:#fff;font-size:16px;font-weight:bold;cursor:pointer}.error{padding:11px;margin-bottom:16px;border-radius:8px;background:#ffe5e8;color:#a90020}.back{display:block;text-align:center;margin-top:18px;color:#a90020}
    </style>
</head>
<body>
    <main class="card">
        <h1>PROJECT 1001</h1>
        <p>Masukkan kode Admin untuk membuka dashboard</p>
        <?php if ($invalidCode): ?><div class="error" role="alert">Kode Admin salah. Silakan coba lagi.</div><?php endif; ?>
        <form action="code-login.php" method="post">
            <label for="admin-code">Kode Admin</label>
            <input id="admin-code" name="admin_code" type="password" placeholder="Masukkan kode Admin" autocomplete="current-password" required autofocus>
            <button type="submit">MASUK ADMIN</button>
        </form>
        <a class="back" href="../index.html">Kembali ke halaman utama</a>
    </main>
</body>
</html>
