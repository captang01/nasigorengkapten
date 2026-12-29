<?php
require_once __DIR__ . '/../config.php';

$isVercel = (getenv('VERCEL') === '1' || (bool)getenv('VERCEL_ENV'));
$adminUrl = $isVercel ? '/admin/index.php' : 'index.php';
$homeUrl  = $isVercel ? '/' : '../';
$cssUrl   = ($isVercel ? '/admin/admin.css' : 'admin.css') . '?v=' . asset_v('admin/admin.css');
$favUrl   = ($isVercel ? '/public/favicon.svg' : '../public/favicon.svg') . '?v=' . asset_v('public/favicon.svg');

if (!empty($_SESSION['admin_id'])) {
    header("Location: {$adminUrl}");
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'started' => time()];
    if (!is_array($attempts) || time() - (int)($attempts['started'] ?? 0) > 900) {
        $attempts = ['count' => 0, 'started' => time()];
    }

    if ((int)$attempts['count'] >= 5) {
        $err = 'Terlalu banyak percobaan login. Coba lagi dalam 15 menit.';
    } else {
        $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        $st = $pdo->prepare("SELECT id, username, password FROM admins WHERE username = ? LIMIT 1");
        $st->execute([$username]);
        $row = $st->fetch();

        if ($row && password_verify($password, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$row['id'];
            $_SESSION['admin_user'] = $row['username'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            unset($_SESSION['login_attempts']);
            header("Location: {$adminUrl}");
            exit;
        }
        $attempts['count'] = (int)$attempts['count'] + 1;
        $_SESSION['login_attempts'] = $attempts;
        $err = 'Username atau password salah.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Login Admin | Nasi Goreng Captain</title>
  <link rel="icon" type="image/svg+xml" href="<?= e($favUrl) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e($cssUrl) ?>">
</head>
<body class="login-page">
  <div class="login-card">
    <div class="login-brand">Nasi Goreng Captain<span>.</span></div>
    <h1>Masuk panel admin</h1>
    <?php if ($err): ?><div class="err-box"><?= e($err) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field">
        <label for="u">Username</label>
        <input id="u" name="username" autocomplete="username" required>
      </div>
      <div class="field" style="margin-top:12px;">
        <label for="p">Password</label>
        <input id="p" type="password" name="password" autocomplete="current-password" required>
      </div>
      <div class="btn-row">
        <button type="submit" class="btn" style="width:100%;">Masuk</button>
      </div>
    </form>
    <p style="margin:18px 0 0;font-size:13px;color:var(--muted);text-align:center;">
      <a href="<?= e($homeUrl) ?>">Kembali ke halaman menu</a>
    </p>
  </div>
</body>
</html>
