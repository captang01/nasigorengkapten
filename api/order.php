<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';

$SPICE_LEVELS = ['Tidak pedas', 'Sedang', 'Pedas', 'Ekstra pedas'];
$PORTIONS = ['Reguler' => 0, 'Jumbo' => 6000];
$TOPPINGS = [
    'Telur ceplok' => 4000,
    'Telur dadar'  => 4000,
    'Ayam suwir'   => 6000,
    'Sosis'        => 5000,
    'Pete'         => 6000,
    'Keju parut'   => 5000,
];
$CONTACT_TOPICS = [
    'general'  => 'Pertanyaan umum',
    'menu'     => 'Informasi menu',
    'catering' => 'Paket nasi kotak',
];

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'GET' && $action === 'check_promo') {
    $code = strtoupper(trim((string)($_GET['code'] ?? '')));
    $subtotal = max(0, (int)($_GET['subtotal'] ?? 0));
    if ($code === '') json_out(['ok' => false, 'message' => 'Masukkan kode promo.'], 400);

    $st = $pdo->prepare("SELECT code, type, amount, min_subtotal, is_active FROM promos WHERE code = ? LIMIT 1");
    $st->execute([$code]);
    $promo = $st->fetch();
    if (!$promo || (int)$promo['is_active'] !== 1) {
        json_out(['ok' => false, 'message' => 'Kode promo tidak ditemukan atau tidak aktif.'], 404);
    }
    if ($subtotal < (int)$promo['min_subtotal']) {
        json_out(['ok' => false, 'message' => 'Minimal belanja ' . rupiah((int)$promo['min_subtotal']) . ' untuk kode ini.'], 400);
    }
    $discount = $promo['type'] === 'percent'
        ? (int)floor($subtotal * ((int)$promo['amount']) / 100)
        : (int)$promo['amount'];
    $discount = min($discount, $subtotal);
    json_out([
        'ok'           => true,
        'code'         => $promo['code'],
        'type'         => $promo['type'],
        'amount'       => (int)$promo['amount'],
        'min_subtotal' => (int)$promo['min_subtotal'],
        'discount'     => $discount,
        'message'      => 'Promo diterapkan: hemat ' . rupiah($discount)
    ]);
}

if ($method === 'GET' && $action === 'track') {
    $code = strtoupper(trim((string)($_GET['code'] ?? '')));
    if ($code === '') json_out(['ok' => false, 'message' => 'Masukkan kode pesanan.'], 400);

    $st = $pdo->prepare("SELECT order_code, customer_name, service_type, table_no, pickup_time, payment_method, subtotal, discount_amount, delivery_fee, total_amount, items_json, status, created_at FROM orders WHERE order_code = ? LIMIT 1");
    $st->execute([$code]);
    $order = $st->fetch();
    if (!$order) {
        json_out(['ok' => false, 'message' => 'Pesanan tidak ditemukan. Cek kembali kode pesananmu.'], 404);
    }
    $order['items'] = json_decode($order['items_json'], true) ?: [];
    unset($order['items_json']);
    json_out(['ok' => true, 'order' => $order]);
}

if ($method === 'POST' && $action === 'contact') {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw ?: '', true);
    if (!is_array($body)) json_out(['ok' => false, 'message' => 'Format data tidak valid.'], 400);

    // Honeypot anti-spam field
    if (trim((string)($body['website'] ?? '')) !== '') {
        json_out(['ok' => true, 'id' => 0, 'message' => 'Pesan diterima.', 'draft' => ''], 201);
    }

    $name     = trim((string)($body['name'] ?? ''));
    $email    = trim((string)($body['email'] ?? ''));
    $topicKey = (string)($body['topic'] ?? 'general');
    $message  = trim((string)($body['message'] ?? ''));

    if ($name === '' || strlen($name) > 100) {
        json_out(['ok' => false, 'message' => 'Nama wajib diisi (maks. 100 karakter).'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        json_out(['ok' => false, 'message' => 'Alamat email tidak valid.'], 400);
    }
    if (!isset($CONTACT_TOPICS[$topicKey])) {
        $topicKey = 'general';
    }
    $topicLabel = $CONTACT_TOPICS[$topicKey];
    if ($message === '' || strlen($message) > 1000) {
        json_out(['ok' => false, 'message' => 'Pesan wajib diisi (maks. 1000 karakter).'], 400);
    }

    $ins = $pdo->prepare("INSERT INTO contact_messages (name, email, topic, message, status) VALUES (?, ?, ?, ?, 'baru')");
    $ins->execute([
        cut_str($name, 100),
        cut_str($email, 120),
        $topicLabel,
        cut_str($message, 1000),
    ]);
    $msgId = (int)$pdo->lastInsertId();

    $settings = get_settings($pdo);
    $storeName = $settings['store_name'] ?? 'Nasi Goreng Captain';
    $draft = "Halo {$storeName},
Nama: {$name}
Email: {$email}
Topik: {$topicLabel}

{$message}";
    $waNum = preg_replace('/[^0-9]/', '', (string)($settings['whatsapp'] ?? ''));
    $waUrl = $waNum !== '' ? 'https://wa.me/' . $waNum . '?text=' . rawurlencode($draft) : '';

    json_out([
        'ok'      => true,
        'id'      => $msgId,
        'message' => 'Pesan berhasil disimpan ke kotak masuk admin.',
        'draft'   => $draft,
        'wa_url'  => $waUrl,
    ], 201);
}

if ($method === 'POST' && ($action === '' || $action === 'create_order')) {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw ?: '', true);
    if (!is_array($body)) json_out(['ok' => false, 'message' => 'Format data tidak valid.'], 400);

    $settings = get_settings($pdo);
    if (($settings['is_open'] ?? '1') !== '1') {
        json_out(['ok' => false, 'message' => 'Maaf, toko sedang tutup sementara.'], 400);
    }

    $name    = trim((string)($body['customer_name'] ?? ''));
    $phone   = preg_replace('/[^0-9+]/', '', (string)($body['customer_phone'] ?? ''));
    $service = (string)($body['service_type'] ?? 'takeaway');
    $payment = (string)($body['payment_method'] ?? 'qris');
    $tableNo = trim((string)($body['table_no'] ?? ''));
    $pickup  = trim((string)($body['pickup_time'] ?? ''));
    $address = trim((string)($body['delivery_address'] ?? ''));
    $note    = trim((string)($body['note'] ?? ''));
    $promoIn = strtoupper(trim((string)($body['promo_code'] ?? '')));
    $itemsIn = $body['items'] ?? [];

    if ($name === '' || strlen($name) > 100) json_out(['ok' => false, 'message' => 'Nama pemesan wajib diisi.'], 400);
    if (strlen($phone) < 8 || strlen($phone) > 20) json_out(['ok' => false, 'message' => 'Nomor WhatsApp tidak valid.'], 400);
    if (!in_array($service, ['dinein', 'takeaway', 'delivery'], true)) json_out(['ok' => false, 'message' => 'Opsi layanan tidak valid.'], 400);
    if (!in_array($payment, ['qris', 'cash'], true)) json_out(['ok' => false, 'message' => 'Metode pembayaran tidak valid.'], 400);
    if ($service === 'dinein' && $tableNo === '') json_out(['ok' => false, 'message' => 'Nomor meja wajib diisi untuk makan di tempat.'], 400);
    if ($service === 'delivery' && $address === '') json_out(['ok' => false, 'message' => 'Alamat antar wajib diisi untuk pesan antar.'], 400);
    if (!is_array($itemsIn) || count($itemsIn) === 0 || count($itemsIn) > 40) json_out(['ok' => false, 'message' => 'Keranjang masih kosong.'], 400);

    // Server-side price verification
    $ids = array_values(array_unique(array_map(fn($it) => (int)($it['id'] ?? 0), $itemsIn)));
    $ids = array_filter($ids, fn($id) => $id > 0);
    if (!$ids) json_out(['ok' => false, 'message' => 'Item tidak valid.'], 400);

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT id, name, price, is_available FROM menu_items WHERE id IN ({$placeholders})");
    $st->execute(array_values($ids));
    $dbMenu = [];
    foreach ($st->fetchAll() as $row) $dbMenu[(int)$row['id']] = $row;

    $cleanItems = [];
    $subtotal = 0;

    foreach ($itemsIn as $it) {
        $mid = (int)($it['id'] ?? 0);
        $qty = max(1, min(50, (int)($it['qty'] ?? 1)));
        if (!isset($dbMenu[$mid])) json_out(['ok' => false, 'message' => 'Ada menu yang tidak ditemukan.'], 400);
        $m = $dbMenu[$mid];
        if ((int)$m['is_available'] !== 1) json_out(['ok' => false, 'message' => 'Maaf, ' . $m['name'] . ' sedang habis.'], 400);

        $spice = in_array(($it['spice'] ?? ''), $SPICE_LEVELS, true) ? $it['spice'] : 'Sedang';
        $portion = array_key_exists(($it['portion'] ?? ''), $PORTIONS) ? $it['portion'] : 'Reguler';
        $portionExtra = $PORTIONS[$portion];

        $toppingNames = [];
        $toppingExtra = 0;
        if (!empty($it['toppings']) && is_array($it['toppings'])) {
            foreach ($it['toppings'] as $tp) {
                if (is_string($tp) && isset($TOPPINGS[$tp]) && !in_array($tp, $toppingNames, true)) {
                    $toppingNames[] = $tp;
                    $toppingExtra += $TOPPINGS[$tp];
                }
            }
        }

        $unitPrice = (int)$m['price'] + $portionExtra + $toppingExtra;
        $lineTotal = $unitPrice * $qty;
        $subtotal += $lineTotal;

        $cleanItems[] = [
            'id'         => $mid,
            'name'       => $m['name'],
            'qty'        => $qty,
            'spice'      => $spice,
            'portion'    => $portion,
            'toppings'   => $toppingNames,
            'item_note'  => cut_str(trim((string)($it['item_note'] ?? '')), 120),
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal,
        ];
    }

    $discount = 0;
    $appliedPromo = null;
    if ($promoIn !== '') {
        $st = $pdo->prepare("SELECT code, type, amount, min_subtotal, is_active FROM promos WHERE code = ? LIMIT 1");
        $st->execute([$promoIn]);
        $promo = $st->fetch();
        if ($promo && (int)$promo['is_active'] === 1 && $subtotal >= (int)$promo['min_subtotal']) {
            $discount = $promo['type'] === 'percent'
                ? (int)floor($subtotal * ((int)$promo['amount']) / 100)
                : (int)$promo['amount'];
            $discount = min($discount, $subtotal);
            $appliedPromo = $promo['code'];
        }
    }

    $baseFee = max(0, (int)($settings['delivery_fee'] ?? 8000));
    $freeMin = max(0, (int)($settings['free_delivery_min'] ?? 75000));
    $deliveryFee = ($service === 'delivery' && ($freeMin === 0 || $subtotal < $freeMin)) ? $baseFee : 0;
    $total = max(0, $subtotal - $discount + $deliveryFee);

    $orderCode = 'NGC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

    $ins = $pdo->prepare("INSERT INTO orders (order_code, customer_name, customer_phone, service_type, table_no, pickup_time, delivery_address, payment_method, promo_code, subtotal, discount_amount, delivery_fee, total_amount, items_json, note, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')");
    $ins->execute([
        $orderCode,
        cut_str($name, 100),
        cut_str($phone, 30),
        $service,
        $service === 'dinein' ? cut_str($tableNo, 20) : null,
        $service === 'takeaway' ? cut_str($pickup, 20) : null,
        $service === 'delivery' ? cut_str($address, 500) : null,
        $payment,
        $appliedPromo,
        $subtotal,
        $discount,
        $deliveryFee,
        $total,
        json_encode($cleanItems, JSON_UNESCAPED_UNICODE),
        cut_str($note, 300),
    ]);

    json_out([
        'ok'           => true,
        'order_code'   => $orderCode,
        'subtotal'     => $subtotal,
        'discount'     => $discount,
        'delivery_fee' => $deliveryFee,
        'total'        => $total,
        'items'        => $cleanItems,
    ], 201);
}

json_out(['ok' => false, 'message' => 'Aksi tidak didukung.'], 400);
