<?php
$isVercel = (getenv('VERCEL') === '1' || (bool)getenv('VERCEL_ENV'));
error_reporting(E_ALL);
ini_set('display_errors', $isVercel ? '0' : '1');
ini_set('log_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function env_val(string $key, string $default = '', bool $trim = true): string {
    $val = getenv($key);
    if ($val === false || $val === '') {
        $val = $_ENV[$key] ?? '';
    }
    if ($val === '') {
        $val = $_SERVER[$key] ?? '';
    }
    if (!is_string($val)) return $default;
    $result = $trim ? trim($val) : $val;
    return $result !== '' ? $result : $default;
}

$host = env_val('DB_HOST', 'sql106.infinityfree.com');
$port = env_val('DB_PORT', $isVercel ? '4000' : '3306');
$db   = env_val('DB_NAME', 'if0_42524749_nasigorengkapten');
$user = env_val('DB_USER', 'if0_42524749');
$pass = env_val('DB_PASS', '2XI9zeziVJNu', false);

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$sslMode = strtolower(env_val('DB_SSL', 'false'));
$isTidb  = stripos($host, 'tidbcloud.com') !== false;
if ($sslMode === 'true' || $sslMode === '1' || $isTidb) {
    $caCandidates = array_filter([
        env_val('DB_SSL_CA', ''),
        '/etc/ssl/certs/ca-certificates.crt',
        '/etc/pki/tls/certs/ca-bundle.crt',
        '/etc/ssl/certs/ca-bundle.crt',
        '/etc/ssl/cert.pem',
    ]);
    foreach ($caCandidates as $caPath) {
        if (is_file($caPath)) {
            $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
            break;
        }
    }
    $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = (strtolower(env_val('DB_SSL_VERIFY', 'true')) !== 'false');
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4",
        $user,
        $pass,
        $pdoOptions
    );
} catch (PDOException $e) {
    $diag = sprintf(
        'host_is_local=%s host_set=%s port=%s db=%s user_set=%s pass_set=%s ssl_env=%s ca=%s vercel_env=%s',
        in_array(strtolower($host), ['localhost', '127.0.0.1'], true) ? 'yes' : 'no',
        env_val('DB_HOST') !== '' ? 'yes' : 'no',
        $port,
        $db,
        env_val('DB_USER') !== '' ? 'yes' : 'no',
        $pass !== '' ? 'yes' : 'no',
        env_val('DB_SSL', 'unset'),
        isset($pdoOptions[PDO::MYSQL_ATTR_SSL_CA]) ? 'exists' : 'missing',
        env_val('VERCEL_ENV', 'unset')
    );
    error_log('Database connection error: ' . $e->getMessage() . ' | ' . $diag);
    http_response_code(503);
    if ($isVercel) {
        die('Layanan sedang tidak tersedia. Coba lagi beberapa saat lagi.');
    }
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '. Pastikan database sudah dibuat dan database.sql telah diimpor.');
}

function e($str): string {
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah(int $num): string {
    return 'Rp' . number_format($num, 0, ',', '.');
}

function cut_str(string $str, int $max): string {
    return function_exists('mb_substr') ? mb_substr($str, 0, $max, 'UTF-8') : substr($str, 0, $max);
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function asset_v(string $relPath): string {
    $full = __DIR__ . '/' . ltrim($relPath, '/');
    if (is_file($full)) {
        $hash = @hash_file('sha256', $full);
        if ($hash) return substr($hash, 0, 10);
    }
    return '1';
}

function valid_url($value): bool {
    if (!is_string($value)) return false;
    $value = trim($value);
    if ($value === '') return true;
    return filter_var($value, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string)parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
}

function valid_img_src($value): bool {
    if (!is_string($value)) return false;
    $value = trim($value);
    if ($value === '') return true;
    if (preg_match('#^data:image/(?:jpeg|jpg|png|webp|gif);base64,[A-Za-z0-9+/=]+$#i', $value)) return true;
    if (valid_url($value)) return true;
    if (strpos($value, '..') !== false) return false;
    return (bool)preg_match('#^(?:public/food|assets/img|assets/uploads)/[a-zA-Z0-9._-]+$#', $value);
}

function img_src(?string $path, bool $fromAdmin = false): string {
    if (!$path) return '';
    if (preg_match('#^(https?://|data:image/)#i', $path)) return $path;
    $clean = ltrim($path, '/');
    if ($fromAdmin) {
        return (getenv('VERCEL') === '1' || getenv('VERCEL_ENV')) ? '/' . $clean : '../' . $clean;
    }
    return $clean;
}

$GLOBALS['last_upload_error'] = '';

function handle_upload(string $fieldName, string $prefix = 'menu', ?string $oldPath = null): ?string {
    $GLOBALS['last_upload_error'] = '';
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return $oldPath;
    }
    if ((int)$_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        $GLOBALS['last_upload_error'] = 'Upload file gagal. Periksa ukuran file.';
        return $oldPath;
    }
    $tmpPath = $_FILES[$fieldName]['tmp_name'];
    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($tmpPath);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!is_string($mime) || !isset($allowed[$mime])) {
        $GLOBALS['last_upload_error'] = 'Format gambar harus JPG, PNG, WebP, atau GIF.';
        return $oldPath;
    }

    if (getenv('VERCEL') === '1' || getenv('VERCEL_ENV')) {
        $size = filesize($tmpPath);
        if ($size === false || $size > 900 * 1024) {
            $GLOBALS['last_upload_error'] = 'Ukuran gambar maksimal 900 KB di mode Vercel.';
            return $oldPath;
        }
        $raw = file_get_contents($tmpPath);
        if ($raw === false) {
            $GLOBALS['last_upload_error'] = 'Gagal membaca file gambar.';
            return $oldPath;
        }
        return 'data:' . $mime . ';base64,' . base64_encode($raw);
    }

    $uploadDir = __DIR__ . '/assets/uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (move_uploaded_file($tmpPath, $uploadDir . $filename)) {
        return 'assets/uploads/' . $filename;
    }
    $GLOBALS['last_upload_error'] = 'Gagal menyimpan file ke assets/uploads/.';
    return $oldPath;
}

function delete_upload($path): void {
    if (!is_string($path) || strpos($path, 'assets/uploads/') !== 0) return;
    $file = realpath(__DIR__ . '/' . $path);
    $dir  = realpath(__DIR__ . '/assets/uploads');
    if ($file && $dir && strpos($file, $dir . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
        @unlink($file);
    }
}

function get_settings(PDO $pdo): array {
    $defaults = [
        'store_name'        => 'Nasi Goreng Captain',
        'tagline'           => 'Nasi Goreng Naik Kelas.',
        'hero_subtitle'     => 'Nasi goreng dengan bumbu racikan khas, bahan segar, dan aroma smoky dari wajan panas. Satu suap, langsung paham.',
        'address'           => '',
        'open_hours'        => '',
        'whatsapp'          => '',
        'delivery_fee'      => '8000',
        'free_delivery_min' => '75000',
        'is_open'           => '1',
        'hero_image'        => 'public/food/hero.webp',
        'qris_note'         => 'Scan QRIS di kasir atau kirim bukti pembayaran setelah checkout.',
        'qris_image'        => '',
    ];
    try {
        $rows = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
        foreach ($rows as $r) {
            $defaults[$r['setting_key']] = $r['setting_value'];
        }
    } catch (Throwable $e) {
        error_log('Settings fetch warning: ' . $e->getMessage());
    }
    return $defaults;
}

function require_admin(): void {
    if (empty($_SESSION['admin_id'])) {
        $loginUrl = (getenv('VERCEL') === '1' || getenv('VERCEL_ENV')) ? '/admin/login.php' : 'login.php';
        header("Location: {$loginUrl}");
        exit;
    }
}