<?php
require_once __DIR__ . '/../config.php';
require_admin();

$isVercel  = (getenv('VERCEL') === '1' || (bool)getenv('VERCEL_ENV'));
$baseAdmin = $isVercel ? '/admin/index.php' : 'index.php';
$homeUrl   = $isVercel ? '/' : '../';
$logoutUrl = $isVercel ? '/admin/logout.php' : 'logout.php';
$cssUrl    = ($isVercel ? '/admin/admin.css' : 'admin.css') . '?v=' . asset_v('admin/admin.css');
$favUrl    = ($isVercel ? '/public/favicon.svg' : '../public/favicon.svg') . '?v=' . asset_v('public/favicon.svg');

function flash_redirect(string $type, string $msg, string $tab): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
    $base = (getenv('VERCEL') === '1' || getenv('VERCEL_ENV')) ? '/admin/index.php' : 'index.php';
    header("Location: {$base}?tab=" . urlencode($tab));
    exit;
}

// Export JSON Backup
if (($_GET['action'] ?? '') === 'export_backup') {
    $messages = [];
    try {
        $messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 500")->fetchAll();
    } catch (Throwable $e) {
        $messages = [];
    }
    $payload = [
        'exported_at'      => date('c'),
        'settings'         => $pdo->query("SELECT * FROM settings")->fetchAll(),
        'menu_items'       => $pdo->query("SELECT * FROM menu_items ORDER BY sort_order ASC, id ASC")->fetchAll(),
        'promos'           => $pdo->query("SELECT * FROM promos ORDER BY id ASC")->fetchAll(),
        'orders'           => $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 500")->fetchAll(),
        'contact_messages' => $messages,
    ];
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="ngc-backup-' . date('Ymd-His') . '.json"');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$allowedTabs = ['dashboard', 'orders', 'menu', 'promos', 'messages', 'settings'];
$tab = is_string($_GET['tab'] ?? null) && in_array($_GET['tab'], $allowedTabs, true) ? $_GET['tab'] : 'dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    if ($action === 'update_order_status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        $valid = ['menunggu', 'diproses', 'siap', 'selesai', 'dibatalkan'];
        if ($id > 0 && in_array($status, $valid, true)) {
            $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $id]);
            flash_redirect('ok', 'Status pesanan diperbarui.', 'orders');
        }
        flash_redirect('err', 'Data status tidak valid.', 'orders');
    }

    if ($action === 'delete_order') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$id]);
        flash_redirect('ok', 'Pesanan dihapus.', 'orders');
    }

    if ($action === 'save_menu') {
        $id       = (int)($_POST['id'] ?? 0);
        $name     = trim((string)($_POST['name'] ?? ''));
        $category = trim((string)($_POST['category'] ?? 'Klasik'));
        $price    = max(0, (int)($_POST['price'] ?? 0));
        $rating   = max(0.0, min(5.0, (float)($_POST['rating'] ?? 4.8)));
        $badge    = trim((string)($_POST['badge'] ?? ''));
        $badgeVal = $badge !== '' ? cut_str($badge, 40) : null;
        $desc     = cut_str(trim((string)($_POST['description'] ?? '')), 500);
        $imgUrlIn = trim((string)($_POST['image_url'] ?? ''));
        $avail    = isset($_POST['is_available']) ? 1 : 0;
        $featured = isset($_POST['is_featured']) ? 1 : 0;
        $sort     = (int)($_POST['sort_order'] ?? 10);

        if ($name === '') flash_redirect('err', 'Nama menu wajib diisi.', 'menu');
        if ($imgUrlIn !== '' && !valid_img_src($imgUrlIn)) {
            flash_redirect('err', 'Path atau URL gambar tidak valid.', 'menu');
        }

        $oldImg = null;
        if ($id > 0) {
            $st = $pdo->prepare("SELECT image FROM menu_items WHERE id = ?");
            $st->execute([$id]);
            $val = $st->fetchColumn();
            $oldImg = is_string($val) ? $val : null;
        }

        $uploaded = handle_upload('image_file', 'menu', $oldImg);
        if (!empty($GLOBALS['last_upload_error'])) {
            flash_redirect('err', $GLOBALS['last_upload_error'], 'menu');
        }

        $hasNewUpload = isset($_FILES['image_file']) && ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
        $finalImg = $uploaded;
        if (isset($_POST['clear_image'])) {
            $finalImg = null;
            if ($oldImg) delete_upload($oldImg);
        } elseif ($hasNewUpload) {
            if ($oldImg && $uploaded !== $oldImg) delete_upload($oldImg);
        } elseif ($imgUrlIn !== '') {
            $finalImg = $imgUrlIn;
        }

        if ($id > 0) {
            $pdo->prepare("UPDATE menu_items SET name=?, category=?, price=?, rating=?, badge=?, description=?, image=?, is_available=?, is_featured=?, sort_order=? WHERE id=?")
                ->execute([$name, $category, $price, $rating, $badgeVal, $desc, $finalImg, $avail, $featured, $sort, $id]);
            flash_redirect('ok', 'Menu berhasil diperbarui.', 'menu');
        } else {
            $pdo->prepare("INSERT INTO menu_items (name, category, price, rating, badge, description, image, is_available, is_featured, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$name, $category, $price, $rating, $badgeVal, $desc, $finalImg, $avail, $featured, $sort]);
            flash_redirect('ok', 'Menu baru ditambahkan.', 'menu');
        }
    }

    if ($action === 'toggle_stock') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("UPDATE menu_items SET is_available = IF(is_available=1, 0, 1) WHERE id = ?")->execute([$id]);
            flash_redirect('ok', 'Status stok menu diperbarui.', 'menu');
        }
    }

    if ($action === 'delete_menu') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $st = $pdo->prepare("SELECT image FROM menu_items WHERE id = ?");
            $st->execute([$id]);
            $oldImg = $st->fetchColumn();
            if (is_string($oldImg)) delete_upload($oldImg);
            $pdo->prepare("DELETE FROM menu_items WHERE id = ?")->execute([$id]);
            flash_redirect('ok', 'Menu dihapus.', 'menu');
        }
    }

    if ($action === 'save_promo') {
        $id      = (int)($_POST['id'] ?? 0);
        $code    = strtoupper(preg_replace('/[^A-Z0-9_-]/i', '', (string)($_POST['code'] ?? '')));
        $type    = ($_POST['type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed';
        $amount  = max(1, (int)($_POST['amount'] ?? 0));
        $minSub  = max(0, (int)($_POST['min_subtotal'] ?? 0));
        $active  = isset($_POST['is_active']) ? 1 : 0;
        if ($type === 'percent' && $amount > 100) $amount = 100;
        if ($code === '') flash_redirect('err', 'Kode promo wajib diisi.', 'promos');

        try {
            if ($id > 0) {
                $pdo->prepare("UPDATE promos SET code=?, type=?, amount=?, min_subtotal=?, is_active=? WHERE id=?")
                    ->execute([$code, $type, $amount, $minSub, $active, $id]);
            } else {
                $pdo->prepare("INSERT INTO promos (code, type, amount, min_subtotal, is_active) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$code, $type, $amount, $minSub, $active]);
            }
            flash_redirect('ok', 'Promo disimpan.', 'promos');
        } catch (PDOException $e) {
            flash_redirect('err', 'Kode promo sudah digunakan atau tidak valid.', 'promos');
        }
    }

    if ($action === 'delete_promo') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) $pdo->prepare("DELETE FROM promos WHERE id = ?")->execute([$id]);
        flash_redirect('ok', 'Promo dihapus.', 'promos');
    }

    if ($action === 'update_message_status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        if ($id > 0 && in_array($status, ['baru', 'dibaca', 'selesai'], true)) {
            $pdo->prepare("UPDATE contact_messages SET status = ? WHERE id = ?")->execute([$status, $id]);
            flash_redirect('ok', 'Status pesan diperbarui.', 'messages');
        }
        flash_redirect('err', 'Status pesan tidak valid.', 'messages');
    }

    if ($action === 'delete_message') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$id]);
        flash_redirect('ok', 'Pesan dihapus.', 'messages');
    }

    if ($action === 'save_settings') {
        $heroIn = trim((string)($_POST['hero_image'] ?? ''));
        $qrisIn = trim((string)($_POST['qris_image'] ?? ''));
        if ($heroIn !== '' && !valid_img_src($heroIn)) {
            flash_redirect('err', 'Path atau URL foto Hero tidak valid.', 'settings');
        }
        if ($qrisIn !== '' && !valid_img_src($qrisIn)) {
            flash_redirect('err', 'Path atau URL gambar QRIS tidak valid.', 'settings');
        }
        $keys = ['store_name', 'tagline', 'hero_subtitle', 'address', 'open_hours', 'whatsapp', 'delivery_fee', 'free_delivery_min', 'hero_image', 'qris_note', 'qris_image'];
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($keys as $k) {
            $val = trim((string)($_POST[$k] ?? ''));
            if (in_array($k, ['delivery_fee', 'free_delivery_min'], true)) $val = (string)max(0, (int)$val);
            if ($k === 'whatsapp') $val = preg_replace('/[^0-9]/', '', $val);
            $stmt->execute([$k, $val]);
        }
        $stmt->execute(['is_open', isset($_POST['is_open']) ? '1' : '0']);
        flash_redirect('ok', 'Pengaturan toko disimpan.', 'settings');
    }

    if ($action === 'change_password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $cfm = (string)($_POST['confirm_password'] ?? '');
        if (strlen($new) < 12) flash_redirect('err', 'Password baru minimal 12 karakter.', 'settings');
        if ($new !== $cfm) flash_redirect('err', 'Konfirmasi password tidak cocok.', 'settings');
        $st = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
        $st->execute([(int)$_SESSION['admin_id']]);
        $hash = (string)$st->fetchColumn();
        if (!password_verify($cur, $hash)) flash_redirect('err', 'Password saat ini salah.', 'settings');
        $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?")
            ->execute([password_hash($new, PASSWORD_DEFAULT), (int)$_SESSION['admin_id']]);
        flash_redirect('ok', 'Password admin berhasil diperbarui.', 'settings');
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$settings = get_settings($pdo);
$menuItems = $pdo->query("SELECT * FROM menu_items ORDER BY sort_order ASC, id ASC")->fetchAll();
$promos    = $pdo->query("SELECT * FROM promos ORDER BY id DESC")->fetchAll();

$messages = [];
$unreadMessages = 0;
try {
    $messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 200")->fetchAll();
    $unreadMessages = count(array_filter($messages, fn($msg) => ($msg['status'] ?? '') === 'baru'));
} catch (Throwable $e) {
    $messages = [];
}

$statusFilter = is_string($_GET['status'] ?? null) ? $_GET['status'] : 'semua';
if (in_array($statusFilter, ['menunggu', 'diproses', 'siap', 'selesai', 'dibatalkan'], true)) {
    $st = $pdo->prepare("SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC LIMIT 100");
    $st->execute([$statusFilter]);
    $orders = $st->fetchAll();
} else {
    $orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 100")->fetchAll();
}

$todayRevenue = (int)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(created_at) = CURDATE() AND status <> 'dibatalkan'")->fetchColumn();
$todayOrders  = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$activeOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('menunggu','diproses','siap')")->fetchColumn();

$editMenu = null;
if ($tab === 'menu' && isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    foreach ($menuItems as $m) {
        if ((int)$m['id'] === $eid) { $editMenu = $m; break; }
    }
}

$statusLabels = [
    'menunggu'   => 'Menunggu',
    'diproses'   => 'Diproses',
    'siap'       => 'Siap',
    'selesai'    => 'Selesai',
    'dibatalkan' => 'Dibatalkan',
];
$msgStatusLabels = [
    'baru'    => 'Baru',
    'dibaca'  => 'Dibaca',
    'selesai' => 'Selesai',
];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Panel Admin | <?= e($settings['store_name'] ?? 'Nasi Goreng Captain') ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e($favUrl) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e($cssUrl) ?>">
</head>
<body>
<div class="admin-shell">
  <aside class="sidebar">
    <div class="sidebar-head">
      <div class="sidebar-brand">Captain<span>.</span> Admin</div>
      <button type="button" class="menu-toggle-btn" id="adminMenuToggle" aria-label="Buka menu admin" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
    <div class="sidebar-drawer" id="adminSidebarDrawer">
      <nav class="sidebar-nav">
        <a href="<?= e($baseAdmin) ?>?tab=dashboard" class="<?= $tab === 'dashboard' ? 'is-active' : '' ?>">Dashboard</a>
        <a href="<?= e($baseAdmin) ?>?tab=orders" class="<?= $tab === 'orders' ? 'is-active' : '' ?>">Pesanan (<?= $activeOrders ?>)</a>
        <a href="<?= e($baseAdmin) ?>?tab=menu" class="<?= $tab === 'menu' ? 'is-active' : '' ?>">Kelola menu</a>
        <a href="<?= e($baseAdmin) ?>?tab=promos" class="<?= $tab === 'promos' ? 'is-active' : '' ?>">Promo &amp; voucher</a>
        <a href="<?= e($baseAdmin) ?>?tab=messages" class="<?= $tab === 'messages' ? 'is-active' : '' ?>">Pesan masuk (<?= $unreadMessages ?>)</a>
        <a href="<?= e($baseAdmin) ?>?tab=settings" class="<?= $tab === 'settings' ? 'is-active' : '' ?>">Pengaturan toko</a>
      </nav>
      <div class="sidebar-foot">
        <a href="<?= e($homeUrl) ?>" target="_blank" rel="noopener" class="foot-link">Lihat halaman depan</a>
        <a href="<?= e($baseAdmin) ?>?action=export_backup" class="foot-link">Unduh backup JSON</a>
        <form method="post" action="<?= e($logoutUrl) ?>" style="margin:0;">
          <button type="submit" class="logout-btn">Keluar (<?= e($_SESSION['admin_user'] ?? 'admin') ?>)</button>
        </form>
      </div>
    </div>
  </aside>

  <main class="admin-main">
    <div class="topbar">
      <h1><?php
        echo match ($tab) {
            'orders'   => 'Antrean pesanan',
            'menu'     => 'Kelola menu & stok',
            'promos'   => 'Promo & voucher',
            'messages' => 'Pesan masuk kontak',
            'settings' => 'Pengaturan toko',
            default    => 'Ringkasan dashboard',
        };
      ?></h1>
      <div class="topbar-meta">Toko: <strong><?= ($settings['is_open'] ?? '1') === '1' ? 'Buka' : 'Tutup' ?></strong></div>
    </div>

    <div class="content">
      <?php if ($flash): ?>
        <div class="<?= $flash['type'] === 'ok' ? 'ok-box' : 'err-box' ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>

      <?php if ($tab === 'dashboard'): ?>
        <div class="stat-grid">
          <div class="stat-card"><span>Omzet hari ini</span><strong><?= rupiah($todayRevenue) ?></strong></div>
          <div class="stat-card"><span>Pesanan hari ini</span><strong><?= $todayOrders ?></strong></div>
          <div class="stat-card"><span>Pesanan aktif</span><strong><?= $activeOrders ?></strong></div>
          <div class="stat-card"><span>Pesan baru</span><strong><?= $unreadMessages ?></strong></div>
        </div>
        <div class="panel">
          <h2>Pesanan terbaru</h2>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Kode</th><th>Pelanggan</th><th>Layanan</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach (array_slice($orders, 0, 8) as $o): ?>
                <tr>
                  <td class="num"><strong><?= e($o['order_code']) ?></strong></td>
                  <td><?= e($o['customer_name']) ?><br><small style="color:var(--muted);"><?= e($o['customer_phone']) ?></small></td>
                  <td><?= e(ucfirst($o['service_type'])) ?><?= $o['table_no'] ? ' (Meja ' . e($o['table_no']) . ')' : '' ?></td>
                  <td class="num"><?= rupiah((int)$o['total_amount']) ?></td>
                  <td><?= e($statusLabels[$o['status']] ?? $o['status']) ?></td>
                  <td><a class="btn btn-muted btn-sm" href="<?= e($baseAdmin) ?>?tab=orders">Kelola</a></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$orders): ?><tr><td colspan="6" style="color:var(--muted);">Belum ada pesanan masuk.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($tab === 'orders'): ?>
        <div class="filter-bar">
          <?php foreach (['semua' => 'Semua', 'menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'siap' => 'Siap', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $k => $lbl): ?>
            <a href="<?= e($baseAdmin) ?>?tab=orders&status=<?= e($k) ?>" class="filter-tab<?= $statusFilter === $k ? ' is-active' : '' ?>"><?= e($lbl) ?></a>
          <?php endforeach; ?>
        </div>
        <div class="panel">
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Kode & waktu</th><th>Pelanggan & detail</th><th>Item pesanan</th><th>Total</th><th>Status & ubah</th></tr>
              </thead>
              <tbody>
                <?php foreach ($orders as $o):
                  $items = json_decode($o['items_json'], true) ?: [];
                ?>
                <tr>
                  <td class="num">
                    <strong><?= e($o['order_code']) ?></strong><br>
                    <small style="color:var(--muted);"><?= e($o['created_at']) ?></small>
                  </td>
                  <td>
                    <strong><?= e($o['customer_name']) ?></strong> (<?= e($o['customer_phone']) ?>)<br>
                    <small style="color:var(--muted);">
                      <?= e(ucfirst($o['service_type'])) ?>
                      <?= $o['table_no'] ? ' | Meja ' . e($o['table_no']) : '' ?>
                      <?= $o['pickup_time'] ? ' | Ambil: ' . e($o['pickup_time']) : '' ?>
                      <?= $o['delivery_address'] ? ' | ' . e($o['delivery_address']) : '' ?>
                      | <?= strtoupper(e($o['payment_method'])) ?>
                    </small>
                    <?php if (!empty($o['note'])): ?><br><small>Catatan: <?= e($o['note']) ?></small><?php endif; ?>
                  </td>
                  <td>
                    <?php foreach ($items as $it): ?>
                      <div>
                        <strong><?= (int)($it['qty'] ?? 1) ?>x</strong> <?= e($it['name'] ?? '') ?>
                        <small style="color:var(--muted);">(<?= e($it['portion'] ?? 'Reguler') ?>, <?= e($it['spice'] ?? 'Sedang') ?><?= !empty($it['toppings']) ? ', ' . e(implode(', ', $it['toppings'])) : '' ?>)</small>
                        <?php if (!empty($it['item_note'])): ?><br><small>Note: <?= e($it['item_note']) ?></small><?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </td>
                  <td class="num"><strong><?= rupiah((int)$o['total_amount']) ?></strong></td>
                  <td>
                    <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update_order_status">
                      <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                      <select name="status" style="padding:6px 8px;border:1px solid var(--line);border-radius:6px;">
                        <?php foreach ($statusLabels as $sk => $sl): ?>
                          <option value="<?= e($sk) ?>"<?= $o['status'] === $sk ? ' selected' : '' ?>><?= e($sl) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="btn btn-sm">Simpan</button>
                    </form>
                    <form method="post" onsubmit="return confirm('Hapus pesanan ini?');" style="margin-top:6px;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_order">
                      <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$orders): ?><tr><td colspan="5" style="color:var(--muted);">Belum ada pesanan di filter ini.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="btn-row no-print">
            <button type="button" class="btn btn-muted btn-sm" onclick="window.print()">Cetak daftar pesanan</button>
          </div>
        </div>

      <?php elseif ($tab === 'menu'): ?>
        <div class="panel">
          <h2><?= $editMenu ? 'Edit menu' : 'Tambah menu baru' ?></h2>
          <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_menu">
            <input type="hidden" name="id" value="<?= $editMenu ? (int)$editMenu['id'] : 0 ?>">
            <div class="form-grid">
              <div class="field"><label>Nama menu</label><input name="name" required value="<?= e($editMenu['name'] ?? '') ?>"></div>
              <div class="field"><label>Kategori</label><input name="category" required placeholder="Klasik / Pedas / Seafood / Spesial" value="<?= e($editMenu['category'] ?? 'Klasik') ?>"></div>
              <div class="field"><label>Harga (Rp)</label><input type="number" name="price" min="0" required value="<?= e($editMenu['price'] ?? 28000) ?>"></div>
              <div class="field"><label>Urutan tampil</label><input type="number" name="sort_order" value="<?= e($editMenu['sort_order'] ?? 10) ?>"></div>
              <div class="field"><label>Rating (0.0 – 5.0)</label><input type="number" name="rating" step="0.1" min="0" max="5" value="<?= e($editMenu['rating'] ?? '4.8') ?>"></div>
              <div class="field"><label>Label badge (opsional)</label><input name="badge" maxlength="40" placeholder="BEST SELLER / PEDAS FAVORIT" value="<?= e($editMenu['badge'] ?? '') ?>"></div>
              <div class="field full"><label>Deskripsi singkat</label><textarea name="description" rows="2" maxlength="500"><?= e($editMenu['description'] ?? '') ?></textarea></div>
              <div class="field">
                <label>Upload foto (JPG/PNG/WebP)</label>
                <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif">
                <?php if (!empty($editMenu['image'])): ?>
                  <img class="preview-img" src="<?= e(img_src($editMenu['image'], true)) ?>" alt="">
                  <label class="check-inline" style="margin-top:6px;"><input type="checkbox" name="clear_image" value="1"> Hapus foto saat ini</label>
                <?php endif; ?>
              </div>
              <div class="field">
                <label>Atau path / URL foto</label>
                <input name="image_url" placeholder="public/food/menu-1.webp atau https://..." value="<?= e(($editMenu['image'] ?? '') && strpos($editMenu['image'], 'data:image/') !== 0 ? $editMenu['image'] : '') ?>">
              </div>
              <div class="field full" style="flex-direction:row;gap:20px;flex-wrap:wrap;">
                <label class="check-inline"><input type="checkbox" name="is_available" value="1"<?= !$editMenu || (int)$editMenu['is_available'] === 1 ? ' checked' : '' ?>> Tersedia untuk dipesan</label>
                <label class="check-inline"><input type="checkbox" name="is_featured" value="1"<?= $editMenu && (int)$editMenu['is_featured'] === 1 ? ' checked' : '' ?>> Favorit (tampil di Home)</label>
              </div>
            </div>
            <div class="btn-row">
              <button type="submit" class="btn"><?= $editMenu ? 'Simpan perubahan' : 'Tambah menu' ?></button>
              <?php if ($editMenu): ?><a href="<?= e($baseAdmin) ?>?tab=menu" class="btn btn-muted">Batal</a><?php endif; ?>
            </div>
          </form>
        </div>

        <div class="panel">
          <h2>Daftar menu saat ini (<?= count($menuItems) ?>)</h2>
          <?php foreach ($menuItems as $m): ?>
            <div class="list-row">
              <img class="thumb" src="<?= e($m['image'] ? img_src($m['image'], true) : img_src('assets/img/menu-fallback.svg', true)) ?>" onerror="this.src='<?= e(img_src('assets/img/menu-fallback.svg', true)) ?>'" alt="">
              <div class="list-info">
                <strong><?= e($m['name']) ?><?php if (!empty($m['badge'])): ?><span class="tag-badge"><?= e($m['badge']) ?></span><?php endif; ?></strong>
                <span class="num"><?= e($m['category']) ?> | <?= rupiah((int)$m['price']) ?> | ★ <?= e(number_format((float)($m['rating'] ?? 4.8), 1)) ?> | <?= (int)$m['is_available'] === 1 ? 'Tersedia' : 'Habis' ?></span>
              </div>
              <div class="row-actions">
                <form method="post" style="margin:0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_stock">
                  <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                  <button type="submit" class="btn btn-muted btn-sm"><?= (int)$m['is_available'] === 1 ? 'Tandai habis' : 'Aktifkan' ?></button>
                </form>
                <a class="btn btn-muted btn-sm" href="<?= e($baseAdmin) ?>?tab=menu&edit=<?= (int)$m['id'] ?>">Edit</a>
                <form method="post" onsubmit="return confirm('Hapus menu ini?');" style="margin:0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_menu">
                  <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

      <?php elseif ($tab === 'promos'): ?>
        <div class="panel">
          <h2>Tambah kode promo</h2>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_promo">
            <div class="form-grid">
              <div class="field"><label>Kode promo</label><input name="code" required placeholder="CAPTAIN10"></div>
              <div class="field">
                <label>Tipe potongan</label>
                <select name="type">
                  <option value="fixed">Nominal tetap (Rp)</option>
                  <option value="percent">Persentase (%)</option>
                </select>
              </div>
              <div class="field"><label>Nilai potongan</label><input type="number" name="amount" min="1" required value="5000"></div>
              <div class="field"><label>Minimal belanja (Rp)</label><input type="number" name="min_subtotal" min="0" value="30000"></div>
              <div class="field full"><label class="check-inline"><input type="checkbox" name="is_active" value="1" checked> Aktif</label></div>
            </div>
            <div class="btn-row"><button type="submit" class="btn">Simpan promo</button></div>
          </form>
        </div>
        <div class="panel">
          <h2>Daftar promo aktif</h2>
          <?php foreach ($promos as $pr): ?>
            <div class="list-row">
              <div class="list-info">
                <strong><?= e($pr['code']) ?></strong>
                <span class="num">
                  <?= $pr['type'] === 'percent' ? e($pr['amount']) . '%' : rupiah((int)$pr['amount']) ?>
                  | Min. <?= rupiah((int)$pr['min_subtotal']) ?>
                  | <?= (int)$pr['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </div>
              <div class="row-actions">
                <form method="post" onsubmit="return confirm('Hapus promo ini?');" style="margin:0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_promo">
                  <input type="hidden" name="id" value="<?= (int)$pr['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if (!$promos): ?><p style="color:var(--muted);">Belum ada kode promo.</p><?php endif; ?>
        </div>

      <?php elseif ($tab === 'messages'): ?>
        <div class="panel">
          <h2>Kotak masuk form kontak (<?= count($messages) ?>)</h2>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Waktu</th><th>Pengirim</th><th>Topik</th><th>Isi pesan</th><th>Status & aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($messages as $msg): ?>
                <tr>
                  <td class="num"><small style="color:var(--muted);"><?= e($msg['created_at']) ?></small></td>
                  <td>
                    <strong><?= e($msg['name']) ?></strong><br>
                    <small style="color:var(--muted);"><?= e($msg['email']) ?></small>
                  </td>
                  <td><?= e($msg['topic']) ?></td>
                  <td style="white-space:pre-line;max-width:340px;"><?= e($msg['message']) ?></td>
                  <td>
                    <span class="status-pill is-<?= e($msg['status']) ?>" style="margin-bottom:6px;"><?= e($msgStatusLabels[$msg['status']] ?? $msg['status']) ?></span>
                    <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-top:4px;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update_message_status">
                      <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
                      <select name="status" style="padding:5px 8px;border:1px solid var(--line);border-radius:6px;">
                        <?php foreach ($msgStatusLabels as $sk => $sl): ?>
                          <option value="<?= e($sk) ?>"<?= $msg['status'] === $sk ? ' selected' : '' ?>><?= e($sl) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="btn btn-sm">Simpan</button>
                    </form>
                    <form method="post" onsubmit="return confirm('Hapus pesan ini?');" style="margin-top:6px;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_message">
                      <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$messages): ?><tr><td colspan="5" style="color:var(--muted);">Belum ada pesan masuk dari form kontak.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($tab === 'settings'): ?>
        <div class="panel">
          <h2>Pengaturan toko & pengiriman</h2>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_settings">
            <div class="form-grid">
              <div class="field"><label>Nama toko</label><input name="store_name" required value="<?= e($settings['store_name']) ?>"></div>
              <div class="field"><label>Nomor WhatsApp (awalan 62, kosongkan jika belum ada)</label><input name="whatsapp" placeholder="62812xxxxxxxx" value="<?= e($settings['whatsapp']) ?>"></div>
              <div class="field full"><label>Judul utama (Hero)</label><input name="tagline" value="<?= e($settings['tagline']) ?>"></div>
              <div class="field full"><label>Subjudul Hero</label><textarea name="hero_subtitle" rows="2"><?= e($settings['hero_subtitle']) ?></textarea></div>
              <div class="field full"><label>Alamat toko (kosongkan jika belum diumumkan)</label><input name="address" value="<?= e($settings['address']) ?>"></div>
              <div class="field"><label>Jam operasional (kosongkan jika belum diumumkan)</label><input name="open_hours" value="<?= e($settings['open_hours']) ?>"></div>
              <div class="field"><label>Path / URL foto Hero</label><input name="hero_image" value="<?= e($settings['hero_image']) ?>"></div>
              <div class="field"><label>Ongkir antar (Rp)</label><input type="number" name="delivery_fee" min="0" value="<?= e($settings['delivery_fee']) ?>"></div>
              <div class="field"><label>Gratis ongkir mulai (Rp, 0 = tidak ada)</label><input type="number" name="free_delivery_min" min="0" value="<?= e($settings['free_delivery_min']) ?>"></div>
              <div class="field"><label>URL / path gambar QRIS (opsional)</label><input name="qris_image" value="<?= e($settings['qris_image']) ?>"></div>
              <div class="field"><label>Instruksi QRIS</label><input name="qris_note" value="<?= e($settings['qris_note']) ?>"></div>
              <div class="field full"><label class="check-inline"><input type="checkbox" name="is_open" value="1"<?= ($settings['is_open'] ?? '1') === '1' ? ' checked' : '' ?>> Toko buka dan menerima pesanan online</label></div>
            </div>
            <div class="btn-row"><button type="submit" class="btn">Simpan pengaturan</button></div>
          </form>
        </div>

        <div class="panel">
          <h2>Ganti password admin</h2>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">
            <div class="form-grid">
              <div class="field full"><label>Password saat ini</label><input type="password" name="current_password" required></div>
              <div class="field"><label>Password baru (min. 12 karakter)</label><input type="password" name="new_password" required minlength="12"></div>
              <div class="field"><label>Ulangi password baru</label><input type="password" name="confirm_password" required minlength="12"></div>
            </div>
            <div class="btn-row"><button type="submit" class="btn">Ubah password</button></div>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </main>
</div>

<script>
  const toggleBtn = document.getElementById('adminMenuToggle');
  const drawer = document.getElementById('adminSidebarDrawer');
  toggleBtn?.addEventListener('click', () => {
    const open = drawer.classList.toggle('is-open');
    toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
</script>
</body>
</html>
