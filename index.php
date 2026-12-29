<?php
require_once __DIR__ . '/config.php';

$isVercel = (getenv('VERCEL') === '1' || (bool)getenv('VERCEL_ENV'));
$settings = get_settings($pdo);
$menuRows = $pdo->query("SELECT id, name, category, price, rating, badge, description, image, is_available, is_featured FROM menu_items ORDER BY sort_order ASC, id ASC")->fetchAll();

$categories = ['Semua'];
$menuData = [];
$featuredItems = [];
$galleryItems = [];

foreach ($menuRows as $m) {
    $cat = trim((string)$m['category']) ?: 'Klasik';
    if (!in_array($cat, $categories, true)) $categories[] = $cat;
    $resolvedImg = $m['image'] ? img_src($m['image'], false) : 'assets/img/menu-fallback.svg';
    $itemObj = [
        'id'           => (int)$m['id'],
        'name'         => $m['name'],
        'category'     => $cat,
        'price'        => (int)$m['price'],
        'rating'       => number_format((float)($m['rating'] ?? 4.8), 1),
        'badge'        => trim((string)($m['badge'] ?? '')),
        'description'  => $m['description'],
        'image'        => $resolvedImg,
        'is_available' => (int)$m['is_available'] === 1,
        'is_featured'  => (int)$m['is_featured'] === 1,
    ];
    $menuData[] = $itemObj;
    if ($itemObj['is_featured']) $featuredItems[] = $itemObj;
    if (!empty($m['image'])) $galleryItems[] = $itemObj;
}
if (!$featuredItems) {
    $featuredItems = array_slice($menuData, 0, 3);
} else {
    $featuredItems = array_slice($featuredItems, 0, 3);
}

$storeName = $settings['store_name'] ?: 'Nasi Goreng Captain';
$heroImg = img_src($settings['hero_image'] ?: 'public/food/hero.webp', false);
$address = trim((string)($settings['address'] ?? ''));
$openHours = trim((string)($settings['open_hours'] ?? ''));
$whatsappRaw = preg_replace('/[^0-9]/', '', (string)($settings['whatsapp'] ?? ''));
$isOpen = ($settings['is_open'] ?? '1') === '1';
$tableFromQr = is_string($_GET['meja'] ?? null) ? cut_str(trim($_GET['meja']), 20) : '';
$qrisImg = !empty($settings['qris_image']) ? img_src($settings['qris_image'], false) : '';

$canonical = rtrim(getenv('SITE_URL') ?: '', '/');
$cssHref = 'assets/css/style.css?v=' . asset_v('assets/css/style.css');
$jsHref = 'assets/js/app.js?v=' . asset_v('assets/js/app.js');
$faviconHref = ($isVercel ? '/public/favicon.svg' : 'public/favicon.svg') . '?v=' . asset_v('public/favicon.svg');
$appleIconHref = $isVercel ? '/public/icons/apple-touch-icon.png' : 'public/icons/apple-touch-icon.png';
$manifestHref = $isVercel ? '/manifest.json' : 'manifest.json';

// Split tagline for Captain visual accent on final two words when default
$taglineRaw = trim((string)($settings['tagline'] ?: 'Nasi Goreng Naik Kelas.'));
$heroLine1 = 'Nasi Goreng';
$heroLine2 = 'Naik Kelas.';
$words = preg_split('/\s+/', $taglineRaw);
if (count($words) >= 3) {
    $heroLine1 = implode(' ', array_slice($words, 0, -2));
    $heroLine2 = implode(' ', array_slice($words, -2));
} elseif (count($words) === 2) {
    $heroLine1 = $words[0];
    $heroLine2 = $words[1];
} else {
    $heroLine1 = $taglineRaw;
    $heroLine2 = '';
}

$packages = [
    [
        'name'        => 'Paket Captain Klasik',
        'label'       => 'Rapat & Arisan',
        'sides'       => 'Telur mata sapi, kerupuk, acar',
        'description' => 'Pilihan rasa yang akrab untuk makan siang bersama.',
        'price'       => 28000,
        'image'       => 'public/food/menu-1.webp',
    ],
    [
        'name'        => 'Paket Captain Mercon',
        'label'       => 'Kumpul & Acara Keluarga',
        'sides'       => 'Ayam suwir pedas, kerupuk, acar',
        'description' => 'Pilihan nasi kotak buat penggemar rasa pedas.',
        'price'       => 32000,
        'image'       => 'public/food/menu-2.webp',
    ],
];

$schema = [
    '@context' => 'https://schema.org',
    '@type'    => 'Restaurant',
    'name'     => $storeName,
    'servesCuisine' => 'Indonesian',
    'priceRange'    => 'Rp',
];
if ($canonical !== '') $schema['url'] = $canonical . '/';
if ($address !== '') $schema['address'] = $address;
if ($openHours !== '') $schema['openingHours'] = $openHours;
if ($whatsappRaw !== '') $schema['telephone'] = '+' . $whatsappRaw;

$clientData = [
    'menu'            => $menuData,
    'deliveryFee'     => max(0, (int)($settings['delivery_fee'] ?? 8000)),
    'freeDeliveryMin' => max(0, (int)($settings['free_delivery_min'] ?? 75000)),
    'isOpen'          => $isOpen,
    'whatsapp'        => $whatsappRaw,
    'storeName'       => $storeName,
    'tableFromQr'     => $tableFromQr,
    'qrisImage'       => $qrisImg,
    'qrisNote'        => $settings['qris_note'] ?? '',
    'isVercel'        => $isVercel,
];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($storeName) ?> — <?= e($taglineRaw) ?></title>
  <meta name="description" content="<?= e($settings['hero_subtitle']) ?>">
  <meta name="theme-color" content="#171513">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= e($storeName) ?>">
  <meta property="og:description" content="<?= e($settings['hero_subtitle']) ?>">
  <meta property="og:site_name" content="<?= e($storeName) ?>">
  <?php if ($canonical !== ''): ?>
    <link rel="canonical" href="<?= e($canonical) ?>/">
    <meta property="og:url" content="<?= e($canonical) ?>/">
  <?php endif; ?>
  <link rel="icon" type="image/svg+xml" href="<?= e($faviconHref) ?>">
  <link rel="apple-touch-icon" href="<?= e($appleIconHref) ?>">
  <link rel="manifest" href="<?= e($manifestHref) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,700;0,800;1,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e($cssHref) ?>">
  <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</head>
<body>
  <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="position:absolute;width:0;height:0;overflow:hidden;">
    <symbol id="icon-flame" viewBox="0 0 24 24"><path d="M12 22c-4 0-7-2.8-7-6.5 0-3.3 2-5.6 4-7.5 0 2 1 3 2 3 2-2 3-5 2-9 3 2 6 6 6 10.5 0 5.6-2.7 9.5-7 9.5Zm0 0c-1.8 0-3-1.3-3-3 0-1.5 1.2-2.9 3-4 1.8 1.1 3 2.5 3 4 0 1.7-1.2 3-3 3Z"/></symbol>
    <symbol id="icon-arrow" viewBox="0 0 24 24"><path d="M4 12h15m-6-6 6 6-6 6"/></symbol>
    <symbol id="icon-leaf" viewBox="0 0 24 24"><path d="M20.5 3.5C15 3 6 5 5 11a6.2 6.2 0 0 0 6 7.5c6 0 9-7 9.5-15ZM3 21 15 9"/></symbol>
    <symbol id="icon-award" viewBox="0 0 24 24"><circle cx="12" cy="9" r="5"/><path d="m8 13-2 8 6-3 6 3-2-8"/></symbol>
    <symbol id="icon-star" viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/></symbol>
    <symbol id="icon-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
    <symbol id="icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
    <symbol id="icon-expand" viewBox="0 0 24 24"><path d="M8 4H4v4m12-4h4v4M4 16v4h4m12-4v4h-4"/></symbol>
    <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
    <symbol id="icon-pin" viewBox="0 0 24 24"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 0 1 14 0Z"/><circle cx="12" cy="10" r="2.3"/></symbol>
    <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 5 5"/></symbol>
    <symbol id="icon-up" viewBox="0 0 24 24"><path d="M12 20V4m-6 6 6-6 6 6"/></symbol>
    <symbol id="icon-chat" viewBox="0 0 24 24"><path d="M20 11.5a8 8 0 0 1-8 8 8.7 8.7 0 0 1-3.6-.8L4 20l1.4-4.2a8 8 0 1 1 14.6-4.3Z"/><path d="M8 11.5h8m-8 3h5"/></symbol>
    <symbol id="icon-bag" viewBox="0 0 24 24"><path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></symbol>
  </svg>

  <a href="#mainContent" class="sr-only skip-link">Lewati ke konten</a>

  <header class="site-header" id="siteHeader">
    <div class="wrap nav-bar">
      <a href="#home" class="brand" aria-label="<?= e($storeName) ?> — Home">
        <span class="brand-mark"><svg class="icon" aria-hidden="true"><use href="#icon-flame"/></svg></span>
        <span class="brand-text">
          <span class="brand-top">Nasi Goreng</span>
          <span class="brand-bottom">Captain<span class="brand-dot">.</span></span>
        </span>
      </a>

      <nav class="nav-links" id="navLinks" aria-label="Navigasi utama">
        <a class="nav-link" href="#home">Home</a>
        <a class="nav-link" href="#tentang-kami">Tentang Kami</a>
        <a class="nav-link" href="#menu">Menu</a>
        <a class="nav-link" href="#layanan">Layanan</a>
        <a class="nav-link" href="#galeri">Galeri</a>
        <a class="nav-link" href="#lacak">Lacak</a>
        <a class="nav-link" href="#kontak">Kontak</a>
      </nav>

      <div class="nav-actions">
        <button type="button" id="installAppBtn" class="icon-btn" title="Pasang aplikasi" aria-label="Pasang aplikasi" hidden>
          <svg class="icon" aria-hidden="true"><use href="#icon-up"/></svg>
        </button>
        <a href="#menu" id="searchNavBtn" class="icon-btn" aria-label="Cari menu">
          <svg class="icon" aria-hidden="true"><use href="#icon-search"/></svg>
        </a>
        <button type="button" id="openCartBtn" class="btn-primary cart-btn" aria-label="Buka keranjang belanja">
          <svg class="icon" aria-hidden="true"><use href="#icon-bag"/></svg>
          <span class="cart-label-text">Keranjang</span>
          <span class="cart-count num" id="cartCount">0</span>
        </button>
        <button type="button" id="menuToggleBtn" class="icon-btn menu-toggle-btn" aria-label="Buka navigasi" aria-expanded="false" aria-controls="navLinks">
          <svg class="icon" aria-hidden="true"><use href="#icon-menu"/></svg>
        </button>
      </div>
    </div>
  </header>

  <main id="mainContent">
    <!-- HERO -->
    <section id="home" class="hero-sec">
      <div class="hero-inner">
        <div class="hero-media-desktop">
          <img src="<?= e($heroImg) ?>" onerror="this.src='assets/img/hero-fallback.svg'" alt="Nasi goreng dengan telur mata sapi, acar, dan kerupuk">
        </div>
        <div class="wrap hero-copy">
          <?php if (!$isOpen): ?>
            <div class="hero-status-note is-closed">Toko sedang tutup sementara — pesanan online belum dibuka.</div>
          <?php elseif ($tableFromQr !== ''): ?>
            <div class="hero-status-note">Scan QR terdeteksi: <strong>Meja <?= e($tableFromQr) ?></strong> (otomatis terisi saat checkout).</div>
          <?php endif; ?>
          <div class="hero-badge"><svg class="icon" aria-hidden="true"><use href="#icon-flame"/></svg> Rasa Lokal, Jiwa Kapten</div>
          <h1 class="hero-title"><?= e($heroLine1) ?><?php if ($heroLine2 !== ''): ?><em><?= e($heroLine2) ?></em><?php endif; ?></h1>
          <p class="hero-desc"><?= e($settings['hero_subtitle']) ?></p>
          <div class="hero-ctas">
            <a href="#menu" class="btn-primary">Jelajahi Menu <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></a>
            <a href="#tentang-kami" class="btn-outline-light">Kenali Kami</a>
          </div>
        </div>
        <div class="hero-media-mobile">
          <img src="<?= e($heroImg) ?>" onerror="this.src='assets/img/hero-fallback.svg'" alt="Nasi goreng dengan telur mata sapi, acar, dan kerupuk">
        </div>
        <div class="hero-index-tag"><span>01 / Signature Captain</span></div>
      </div>
    </section>

    <!-- KEUNGGULAN -->
    <section class="feature-strip" aria-label="Keunggulan Captain">
      <div class="wrap feature-grid">
        <div class="feature-item">
          <span class="feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-flame"/></svg></span>
          <div><h3>Dimasak dengan Api Besar</h3><p>Aroma smoky khas wok di tiap suapan.</p></div>
        </div>
        <div class="feature-item">
          <span class="feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-leaf"/></svg></span>
          <div><h3>Bahan Segar Pilihan</h3><p>Bumbu dan bahan yang kaya rasa.</p></div>
        </div>
        <div class="feature-item">
          <span class="feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-award"/></svg></span>
          <div><h3>Resep Khas Captain</h3><p>Cita rasa lokal, karakter yang beda.</p></div>
        </div>
      </div>
    </section>

    <!-- FAVORIT PARA KAPTEN -->
    <section class="wrap section-pad">
      <div class="section-head">
        <div>
          <p class="eyebrow">Menu Andalan</p>
          <h2 class="sec-title">Favorit Para Kapten<span class="dot">.</span></h2>
          <p class="lead">Tiga favorit untuk memulai petualangan rasa kamu.</p>
        </div>
        <a href="#menu" class="btn-outline">Lihat Semua Menu <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></a>
      </div>
      <div class="dish-grid">
        <?php foreach ($featuredItems as $it): ?>
          <article class="dish-card<?= !$it['is_available'] ? ' is-sold-out' : '' ?>">
            <div class="dish-media" data-open-lightbox data-item-id="<?= $it['id'] ?>" data-title="<?= e($it['name']) ?>" data-desc="<?= e($it['description']) ?>" data-image="<?= e($it['image']) ?>" data-price="<?= $it['price'] ?>" data-rating="<?= e($it['rating']) ?>">
              <img src="<?= e($it['image']) ?>" onerror="this.src='assets/img/menu-fallback.svg'" alt="<?= e($it['name']) ?>" loading="lazy">
              <?php if (!$it['is_available']): ?>
                <span class="dish-badge is-sold">Habis</span>
              <?php elseif ($it['badge'] !== ''): ?>
                <span class="dish-badge"><?= e($it['badge']) ?></span>
              <?php endif; ?>
              <button type="button" class="dish-expand" aria-label="Perbesar foto <?= e($it['name']) ?>"><svg class="icon" aria-hidden="true"><use href="#icon-expand"/></svg></button>
            </div>
            <div class="dish-body">
              <div class="dish-meta-row">
                <span class="dish-cat"><?= e($it['category']) ?></span>
                <span class="dish-rating num"><svg class="icon" aria-hidden="true"><use href="#icon-star"/></svg><?= e($it['rating']) ?></span>
              </div>
              <h3 class="dish-title"><?= e($it['name']) ?></h3>
              <p class="dish-desc"><?= e($it['description']) ?></p>
              <div class="dish-foot">
                <span class="dish-price num"><?= rupiah($it['price']) ?></span>
                <button type="button" class="btn-primary btn-sm" data-open-item="<?= $it['id'] ?>"<?= !$it['is_available'] ? ' disabled' : '' ?>><?= $it['is_available'] ? 'Pesan' : 'Habis' ?></button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- BANNER ACARA -->
    <section class="sand-band">
      <div class="wrap band-row">
        <div>
          <p class="eyebrow">Buat Acara &amp; Kumpul Bareng</p>
          <h2 class="sec-title">Nasi goreng buat rame-rame<span class="dot">.</span></h2>
          <p class="muted" style="margin:10px 0 0;max-width:560px;">Lihat contoh paket nasi kotak untuk rapat, arisan, atau acara keluarga.</p>
        </div>
        <a href="#layanan" class="btn-primary">Lihat Paket <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></a>
      </div>
    </section>

    <!-- TENTANG KAMI -->
    <section id="tentang-kami">
      <div class="page-banner">
        <div class="wrap page-banner-inner">
          <svg class="page-banner-icon icon" aria-hidden="true"><use href="#icon-flame"/></svg>
          <p class="eyebrow eyebrow-light">Tentang Kami</p>
          <h2>Cerita Captain<span>.</span></h2>
          <p class="page-banner-desc">Berawal dari satu ide sederhana: nasi goreng yang akrab di lidah tetap bisa punya karakter sendiri.</p>
        </div>
      </div>

      <div class="wrap section-pad">
        <div class="about-grid">
          <img src="<?= e($heroImg) ?>" onerror="this.src='assets/img/hero-fallback.svg'" alt="Sepiring nasi goreng khas Captain" loading="lazy" class="about-photo">
          <div class="about-copy">
            <p class="eyebrow">Di Balik Wajan</p>
            <h2 class="sec-title">Api besar.<br>Bumbu berani<span class="dot">.</span></h2>
            <p>Bagi Captain, yang spesial justru ada pada detailnya: butir nasi yang terpisah, telur dengan pinggiran garing, dan aroma asap yang muncul begitu nasi bertemu wajan panas.</p>
            <p>Dari bumbu klasik sampai cabai hijau, tiap piring punya karakter berbeda tanpa kehilangan rasa nasi goreng yang kita kenal.</p>
            <a href="#menu" class="btn-primary" style="margin-top:22px;">Kenali Menu Kami <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></a>
          </div>
        </div>

        <div style="margin-top:44px;">
          <p class="eyebrow">Mengenal Captain</p>
          <h3 class="sec-title" style="font-size:clamp(2rem,4vw,3rem);">Yang kami pegang<span class="dot">.</span></h3>
          <div id="aboutTabs" role="tablist" aria-label="Profil Captain" class="about-tabs">
            <button type="button" id="tab-vision" role="tab" aria-selected="true" aria-controls="panel-vision" class="filter-btn is-active">Visi</button>
            <button type="button" id="tab-mission" role="tab" aria-selected="false" aria-controls="panel-mission" tabindex="-1" class="filter-btn">Misi</button>
            <button type="button" id="tab-story" role="tab" aria-selected="false" aria-controls="panel-story" tabindex="-1" class="filter-btn">Latar Belakang</button>
          </div>
          <div id="panel-vision" role="tabpanel" aria-labelledby="tab-vision" class="about-panel">Menjadikan nasi goreng lokal sebagai hidangan andalan untuk makan sehari-hari dan kumpul bersama.</div>
          <div id="panel-mission" role="tabpanel" aria-labelledby="tab-mission" class="about-panel" hidden>Meracik bumbu yang konsisten, menggunakan bahan segar, dan menjelaskan isi serta harga setiap menu dengan jelas.</div>
          <div id="panel-story" role="tabpanel" aria-labelledby="tab-story" class="about-panel" hidden>Konsep Captain berangkat dari nasi goreng yang akrab di lidah: bumbu lokal, masak dengan api besar, dan lauk yang cocok untuk selera berbeda.</div>
        </div>
      </div>
    </section>

    <!-- MENU LENGKAP -->
    <section id="menu">
      <div class="page-banner">
        <div class="wrap page-banner-inner">
          <svg class="page-banner-icon icon" aria-hidden="true"><use href="#icon-flame"/></svg>
          <p class="eyebrow eyebrow-light">Dari Wajan Captain</p>
          <h2>Menu Captain<span>.</span></h2>
          <p class="page-banner-desc">Dari nasi goreng klasik sampai yang bikin berkeringat. Pilih porsi, level pedas, dan topping sesuai selera kamu.</p>
        </div>
      </div>

      <div class="wrap section-pad">
        <label for="menuSearch" style="display:block;font-size:14px;font-weight:700;margin-bottom:8px;">Cari menu</label>
        <div class="search-wrap">
          <svg class="icon" aria-hidden="true"><use href="#icon-search"/></svg>
          <input id="menuSearch" type="search" class="field search-input" placeholder="Contoh: ayam, udang, cabai hijau">
        </div>

        <div class="filter-toolbar">
          <div id="categoryTabs" role="group" aria-label="Kategori menu" class="filter-group">
            <?php foreach ($categories as $idx => $cat): ?>
              <button type="button" class="filter-btn<?= $idx === 0 ? ' is-active' : '' ?>" data-category="<?= e($cat) ?>" aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>"><?= e($cat) ?></button>
            <?php endforeach; ?>
          </div>
          <p id="menuCount" aria-live="polite" class="muted" style="margin:0;font-size:14px;font-weight:600;"></p>
        </div>

        <div id="menuGrid" class="dish-grid">
          <?php foreach ($menuData as $it): ?>
            <article class="dish-card menu-item<?= !$it['is_available'] ? ' is-sold-out' : '' ?>" data-category="<?= e($it['category']) ?>" data-name="<?= e(strtolower($it['name'] . ' ' . $it['description'] . ' ' . $it['category'])) ?>">
              <div class="dish-media" data-open-lightbox data-item-id="<?= $it['id'] ?>" data-title="<?= e($it['name']) ?>" data-desc="<?= e($it['description']) ?>" data-image="<?= e($it['image']) ?>" data-price="<?= $it['price'] ?>" data-rating="<?= e($it['rating']) ?>">
                <img src="<?= e($it['image']) ?>" onerror="this.src='assets/img/menu-fallback.svg'" alt="<?= e($it['name']) ?>" loading="lazy">
                <?php if (!$it['is_available']): ?>
                  <span class="dish-badge is-sold">Habis</span>
                <?php elseif ($it['badge'] !== ''): ?>
                  <span class="dish-badge"><?= e($it['badge']) ?></span>
                <?php endif; ?>
                <button type="button" class="dish-expand" aria-label="Perbesar foto <?= e($it['name']) ?>"><svg class="icon" aria-hidden="true"><use href="#icon-expand"/></svg></button>
              </div>
              <div class="dish-body">
                <div class="dish-meta-row">
                  <span class="dish-cat"><?= e($it['category']) ?></span>
                  <span class="dish-rating num"><svg class="icon" aria-hidden="true"><use href="#icon-star"/></svg><?= e($it['rating']) ?></span>
                </div>
                <h3 class="dish-title"><?= e($it['name']) ?></h3>
                <p class="dish-desc"><?= e($it['description']) ?></p>
                <div class="dish-foot">
                  <span class="dish-price num"><?= rupiah($it['price']) ?></span>
                  <button type="button" class="btn-primary btn-sm" data-open-item="<?= $it['id'] ?>"<?= !$it['is_available'] ? ' disabled' : '' ?>><?= $it['is_available'] ? 'Pesan' : 'Habis' ?></button>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <div id="emptySearch" class="empty-box" hidden>
          <h3>Menu tidak ditemukan</h3>
          <p>Coba kata kunci lain atau tampilkan semua kategori.</p>
          <button type="button" id="clearMenuSearch" class="filter-btn">Tampilkan Semua Menu</button>
        </div>
      </div>
    </section>

    <!-- LAYANAN PAKET NASI KOTAK -->
    <section id="layanan">
      <div class="page-banner">
        <div class="wrap page-banner-inner">
          <svg class="page-banner-icon icon" aria-hidden="true"><use href="#icon-flame"/></svg>
          <p class="eyebrow eyebrow-light">Layanan Captain</p>
          <h2>Paket Nasi Kotak<span>.</span></h2>
          <p class="page-banner-desc">Butuh hidangan untuk rapat kantor, arisan, atau acara keluarga? Mulai dari contoh paket di bawah, lalu siapkan pertanyaan sesuai kebutuhan acaramu.</p>
        </div>
      </div>

      <div class="wrap section-pad">
        <p class="eyebrow">Pilihan Paket</p>
        <h2 class="sec-title">Pilih isi kotaknya<span class="dot">.</span></h2>
        <p class="muted" style="margin:10px 0 0;font-size:14.5px;">Isi paket dan harga di bawah ini adalah contoh dan dapat dikonfirmasi melalui formulir kontak.</p>
        <div class="package-grid">
          <?php foreach ($packages as $pkg): ?>
            <article class="package-card">
              <img src="<?= e($pkg['image']) ?>" onerror="this.src='assets/img/menu-fallback.svg'" alt="<?= e($pkg['name']) ?>" loading="lazy">
              <div class="package-body">
                <span class="package-label"><?= e($pkg['label']) ?></span>
                <h3><?= e($pkg['name']) ?></h3>
                <p><?= e($pkg['description']) ?></p>
                <div class="package-sides">Isi: <?= e($pkg['sides']) ?></div>
                <div class="package-foot">
                  <span class="dish-price num"><?= rupiah($pkg['price']) ?> <small class="muted" style="font-size:12px;font-weight:600;">/ kotak</small></span>
                  <button type="button" class="btn-outline" data-package-topic="<?= e($pkg['name']) ?>">Tanyakan Paket</button>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="sand-band">
        <div class="wrap section-pad faq-grid">
          <div>
            <p class="eyebrow">Sebelum Menghubungi</p>
            <h2 class="sec-title" style="font-size:clamp(2rem,4vw,2.8rem);">Yang sering ditanyakan<span class="dot">.</span></h2>
          </div>
          <div class="faq-list">
            <details class="faq-item"><summary>Apa saja yang perlu disiapkan?</summary><p>Cantumkan jumlah porsi, tanggal dan jam acara, lokasi, serta paket yang kamu inginkan.</p></details>
            <details class="faq-item"><summary>Apakah harga dan pengiriman sudah pasti?</summary><p>Belum. Harga akhir, minimum porsi, dan jangkauan pengiriman perlu dikonfirmasi sebelum pemesanan.</p></details>
            <details class="faq-item"><summary>Bisa minta pilihan lauk atau tingkat pedas?</summary><p>Tulis pilihan lauk, tingkat pedas, dan kebutuhan alergi di catatan agar bisa dibahas sebelum memesan.</p></details>
          </div>
        </div>
      </div>
    </section>

    <!-- GALERI -->
    <section id="galeri">
      <div class="page-banner">
        <div class="wrap page-banner-inner">
          <svg class="page-banner-icon icon" aria-hidden="true"><use href="#icon-flame"/></svg>
          <p class="eyebrow eyebrow-light">Galeri Captain</p>
          <h2>Rasa dalam Foto<span>.</span></h2>
          <p class="page-banner-desc">Intip lebih dekat warna, tekstur, dan detail yang bikin lapar. Pilih foto untuk memperbesarnya.</p>
        </div>
      </div>

      <div class="wrap section-pad">
        <div class="gallery-grid">
          <?php foreach ($galleryItems as $it): ?>
            <button type="button" class="gallery-card" data-open-lightbox data-item-id="<?= $it['id'] ?>" data-title="<?= e($it['name']) ?>" data-desc="<?= e($it['description']) ?>" data-image="<?= e($it['image']) ?>" data-price="<?= $it['price'] ?>" data-rating="<?= e($it['rating']) ?>">
              <img src="<?= e($it['image']) ?>" onerror="this.src='assets/img/menu-fallback.svg'" alt="<?= e($it['name']) ?>" loading="lazy">
              <span class="gallery-caption"><?= e($it['name']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- LACAK PESANAN -->
    <section id="lacak" class="sand-band">
      <div class="wrap section-pad">
        <div class="track-card">
          <p class="eyebrow">Status Dapur</p>
          <h2 class="sec-title" style="font-size:clamp(2rem,4vw,2.8rem);">Lacak Pesanan<span class="dot">.</span></h2>
          <p class="muted" style="margin:8px 0 0;font-size:14.5px;">Masukkan kode pesanan (contoh: <strong class="num">NGC-261229-A1B2</strong>) untuk memantau progres masakan.</p>
          <form id="trackForm" class="track-form">
            <input type="text" id="trackCodeInput" class="field" placeholder="Kode pesanan NGC-..." required>
            <button type="submit" class="btn-primary">Cek Status</button>
          </form>
          <div id="trackResult" class="track-result" hidden></div>
        </div>
      </div>
    </section>

    <!-- KONTAK -->
    <section id="kontak">
      <div class="page-banner">
        <div class="wrap page-banner-inner">
          <svg class="page-banner-icon icon" aria-hidden="true"><use href="#icon-flame"/></svg>
          <p class="eyebrow eyebrow-light">Kontak Captain</p>
          <h2>Halo, Kapten<span>.</span></h2>
          <p class="page-banner-desc">Cari tahu di mana Captain berlabuh dan ke mana kamu bisa menghubungi kami.</p>
        </div>
      </div>

      <div class="wrap section-pad">
        <p class="eyebrow">Informasi Gerai</p>
        <h2 class="sec-title">Temui Captain<span class="dot">.</span></h2>

        <div class="contact-info-grid">
          <article class="contact-card">
            <span class="feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-pin"/></svg></span>
            <h3>Lokasi</h3>
            <p><?= $address !== '' ? e($address) : 'Alamat gerai belum diumumkan.' ?></p>
          </article>
          <article class="contact-card">
            <span class="feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-clock"/></svg></span>
            <h3>Jam Operasional</h3>
            <p><?= $openHours !== '' ? e($openHours) : 'Jadwal buka belum diumumkan.' ?></p>
          </article>
          <article class="contact-card">
            <span class="feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-chat"/></svg></span>
            <h3>WhatsApp</h3>
            <?php if ($whatsappRaw !== ''): ?>
              <p class="num">+<?= e($whatsappRaw) ?></p>
              <a class="contact-link" href="https://wa.me/<?= e($whatsappRaw) ?>" target="_blank" rel="noopener noreferrer">Buka WhatsApp</a>
            <?php else: ?>
              <p>Nomor resmi Captain belum tersedia.</p>
            <?php endif; ?>
          </article>
        </div>

        <div class="contact-layout">
          <form id="contactForm" class="contact-form-card" aria-labelledby="contactTitle">
            <p class="eyebrow">Formulir Kontak</p>
            <h2 id="contactTitle" class="sec-title" style="font-size:clamp(2rem,4vw,2.7rem);">Kirim pesanmu<span class="dot">.</span></h2>
            <p class="muted" style="margin:8px 0 0;font-size:14px;">Nama, email, dan pesan disimpan ke kotak masuk admin untuk menanggapi pertanyaanmu. Jangan masukkan informasi sensitif.</p>
            <fieldset id="contactFields" class="contact-fields">
              <label class="field-label">Nama
                <input class="field" name="name" autocomplete="name" required maxlength="100">
              </label>
              <label class="field-label">Email
                <input class="field" name="email" type="email" autocomplete="email" required maxlength="120">
              </label>
              <label class="field-label full">Topik
                <select id="contactTopic" class="field" name="topic">
                  <option value="general">Pertanyaan umum</option>
                  <option value="menu">Informasi menu</option>
                  <option value="catering">Paket nasi kotak</option>
                </select>
              </label>
              <label class="field-label full">Pesan
                <textarea id="contactMessage" class="field" name="message" rows="4" required maxlength="1000" placeholder="Untuk acara, tuliskan tanggal, jumlah porsi, dan lokasi."></textarea>
              </label>
              <div hidden><input name="website" autocomplete="off" tabindex="-1" aria-hidden="true"></div>
            </fieldset>
            <button id="contactSubmitBtn" type="submit" class="btn-primary" style="margin-top:18px;">Kirim Pesan <svg class="icon" aria-hidden="true"><use href="#icon-arrow"/></svg></button>
          </form>

          <aside class="draft-card" aria-labelledby="draftTitle">
            <h3 id="draftTitle">Status Pesan</h3>
            <p id="draftPlaceholder" class="muted" style="margin:8px 0 0;font-size:14px;">Konfirmasi dan salinan pesan akan muncul di sini setelah pesan berhasil dikirim.</p>
            <div id="draftPreview" style="margin-top:12px;" hidden>
              <textarea id="draftText" rows="7" readonly aria-label="Salinan isi pesan" class="field"></textarea>
              <div style="margin-top:12px;display:flex;flex-wrap:wrap;gap:10px;">
                <button type="button" id="copyDraftBtn" class="filter-btn">Salin Pesan</button>
                <a id="whatsappDraftLink" class="btn-primary btn-sm" target="_blank" rel="noopener noreferrer" hidden>Lanjut ke WhatsApp</a>
              </div>
            </div>
            <p id="draftStatus" class="draft-status" role="status"></p>
          </aside>
        </div>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="wrap footer-inner">
      <a href="#home" class="brand footer-brand" aria-label="<?= e($storeName) ?>">
        <span class="brand-mark"><svg class="icon" aria-hidden="true"><use href="#icon-flame"/></svg></span>
        <span class="brand-text">
          <span class="brand-top">Nasi Goreng</span>
          <span class="brand-bottom">Captain<span class="brand-dot">.</span></span>
        </span>
      </a>
      <nav class="footer-nav" aria-label="Navigasi footer">
        <a class="footer-link" href="#home">Home</a>
        <a class="footer-link" href="#tentang-kami">Tentang Kami</a>
        <a class="footer-link" href="#menu">Menu</a>
        <a class="footer-link" href="#layanan">Layanan</a>
        <a class="footer-link" href="#galeri">Galeri</a>
        <a class="footer-link" href="#kontak">Kontak</a>
      </nav>
      <p class="footer-copy">© <?= date('Y') ?> <?= e($storeName) ?>.</p>
      <button id="backToTop" type="button" class="footer-link"><svg class="icon" aria-hidden="true"><use href="#icon-up"/></svg> Kembali ke Atas</button>
    </div>
  </footer>

  <!-- Mobile Floating Cart Bar -->
  <div id="mobileCartBar" class="mobile-cart-bar" hidden>
    <div>
      <div id="mobileCartSummary" style="font-size:12px;color:#eee5db;">0 item</div>
      <strong id="mobileCartTotal" class="num" style="font-size:16px;">Rp0</strong>
    </div>
    <button type="button" id="mobileOpenCartBtn" class="btn-primary btn-sm">Lihat Keranjang</button>
  </div>

  <!-- Lightbox Modal -->
  <div id="lightboxModal" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="lightboxTitle">
      <button type="button" id="closeLightboxBtn" class="modal-close" aria-label="Tutup pratinjau"><svg class="icon" aria-hidden="true"><use href="#icon-close"/></svg></button>
      <img id="lightboxImg" src="assets/img/menu-fallback.svg" alt="" class="modal-hero-img">
      <div class="lightbox-body">
        <h3 id="lightboxTitle" style="margin:0;font-family:var(--font-display);font-size:2rem;"></h3>
        <p id="lightboxDesc" class="muted" style="margin:8px 0 0;font-size:14.5px;"></p>
        <div class="lightbox-foot">
          <div style="display:flex;align-items:center;gap:12px;">
            <strong id="lightboxPrice" class="dish-price num"></strong>
            <span id="lightboxRating" class="dish-rating num"></span>
          </div>
          <button type="button" id="lightboxOrderBtn" class="btn-primary btn-sm" hidden>Pesan Menu Ini</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Item Customization Modal -->
  <div id="itemModal" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="itemModalTitle">
      <button type="button" id="closeItemModal" class="modal-close" aria-label="Tutup detail"><svg class="icon" aria-hidden="true"><use href="#icon-close"/></svg></button>
      <img id="itemModalImg" src="assets/img/menu-fallback.svg" alt="" class="modal-hero-img">
      <div class="modal-body">
        <h3 id="itemModalTitle"></h3>
        <div style="margin-top:6px;"><strong id="itemModalBasePrice" class="dish-price num"></strong></div>
        <p id="itemModalDesc" class="muted" style="margin:8px 0 0;font-size:14px;"></p>

        <fieldset class="option-block" style="border:0;padding:0;">
          <legend>Tingkat pedas</legend>
          <div class="option-grid">
            <?php foreach (['Tidak pedas', 'Sedang', 'Pedas', 'Ekstra pedas'] as $sp): ?>
              <label class="chip-option"><input type="radio" name="spice" value="<?= e($sp) ?>"<?= $sp === 'Sedang' ? ' checked' : '' ?>> <?= e($sp) ?></label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <fieldset class="option-block" style="border:0;padding:0;">
          <legend>Ukuran porsi</legend>
          <div class="option-grid">
            <label class="chip-option"><input type="radio" name="portion" value="Reguler" checked> Reguler</label>
            <label class="chip-option"><input type="radio" name="portion" value="Jumbo"> Jumbo (+Rp6.000)</label>
          </div>
        </fieldset>

        <fieldset class="option-block" style="border:0;padding:0;" id="toppingOptions">
          <legend>Topping tambahan (opsional)</legend>
          <div class="option-grid">
            <label class="chip-option"><input type="checkbox" value="Telur ceplok"> Telur ceplok (+Rp4.000)</label>
            <label class="chip-option"><input type="checkbox" value="Telur dadar"> Telur dadar (+Rp4.000)</label>
            <label class="chip-option"><input type="checkbox" value="Ayam suwir"> Ayam suwir (+Rp6.000)</label>
            <label class="chip-option"><input type="checkbox" value="Sosis"> Sosis (+Rp5.000)</label>
            <label class="chip-option"><input type="checkbox" value="Pete"> Pete (+Rp6.000)</label>
            <label class="chip-option"><input type="checkbox" value="Keju parut"> Keju parut (+Rp5.000)</label>
          </div>
        </fieldset>

        <div class="option-block">
          <label class="option-label" for="itemNoteInput">Catatan dapur (opsional)</label>
          <input id="itemNoteInput" type="text" class="field" maxlength="120" placeholder="Misal: tanpa acar, kecap sedikit">
        </div>

        <div class="qty-row">
          <div class="qty-stepper">
            <button type="button" id="itemQtyMinus" aria-label="Kurangi jumlah">−</button>
            <span id="itemQtyVal" class="num">1</span>
            <button type="button" id="itemQtyPlus" aria-label="Tambah jumlah">+</button>
          </div>
          <button type="button" id="addToCartConfirm" class="btn-primary" style="flex:1;">Tambah ke keranjang</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Cart Drawer -->
  <div id="cartDrawer" class="drawer-backdrop" hidden>
    <div class="drawer-panel" role="dialog" aria-modal="true" aria-label="Keranjang belanja">
      <div class="drawer-head">
        <h3>Keranjang Kamu</h3>
        <button type="button" id="closeCartDrawer" class="modal-close" aria-label="Tutup keranjang"><svg class="icon" aria-hidden="true"><use href="#icon-close"/></svg></button>
      </div>
      <div class="drawer-body">
        <div id="orderSuccessBox" hidden></div>
        <p id="emptyCartMsg" class="muted" style="text-align:center;padding:36px 0;">Keranjang masih kosong. Pilih menu favoritmu dulu yuk.</p>
        <div id="cartItemsList"></div>

        <div id="checkoutSection" hidden>
          <div class="promo-row">
            <input type="text" id="promoInput" class="field" placeholder="Kode promo (misal: CAPTAIN10)" style="text-transform:uppercase;">
            <button type="button" id="applyPromoBtn" class="btn-outline">Pakai</button>
          </div>
          <p id="promoFeedback" class="promo-feedback" hidden></p>

          <div class="totals-box">
            <div class="total-line"><span>Subtotal</span><span id="sumSubtotal" class="num">Rp0</span></div>
            <div class="total-line" id="sumDiscountRow" hidden><span>Diskon promo</span><span id="sumDiscount" class="num" style="color:var(--forest);font-weight:700;">-Rp0</span></div>
            <div class="total-line" id="sumDeliveryRow" hidden><span>Ongkir antar</span><span id="sumDelivery" class="num">Rp0</span></div>
            <div class="total-line grand"><strong>Total</strong><strong id="sumTotal" class="num">Rp0</strong></div>
          </div>

          <form id="checkoutForm" class="checkout-form">
            <p id="checkoutError" class="checkout-error" hidden></p>
            <label class="field-label">Nama pemesan
              <input id="custName" class="field" required maxlength="100" placeholder="Nama lengkap">
            </label>
            <label class="field-label">Nomor WhatsApp aktif
              <input id="custPhone" class="field" required maxlength="20" placeholder="0812xxxxxxxx">
            </label>
            <fieldset style="border:0;padding:0;margin:0;">
              <legend class="option-label">Layanan</legend>
              <div class="option-grid">
                <label class="chip-option"><input type="radio" name="service_type" value="dinein"> Makan di tempat</label>
                <label class="chip-option"><input type="radio" name="service_type" value="takeaway" checked> Ambil sendiri</label>
                <label class="chip-option"><input type="radio" name="service_type" value="delivery"> Pesan antar</label>
              </div>
            </fieldset>
            <label class="field-label" id="tableNoWrap" hidden>Nomor meja
              <input id="tableNo" class="field" maxlength="20" placeholder="Misal: 05" value="<?= e($tableFromQr) ?>">
            </label>
            <label class="field-label" id="pickupTimeWrap">Perkiraan jam ambil (opsional)
              <input id="pickupTime" class="field" maxlength="20" placeholder="Misal: 19.30">
            </label>
            <label class="field-label" id="deliveryAddrWrap" hidden>Alamat lengkap pengantaran
              <textarea id="deliveryAddr" class="field" rows="2" maxlength="500" placeholder="Jalan, patokan rumah..."></textarea>
            </label>
            <fieldset style="border:0;padding:0;margin:0;">
              <legend class="option-label">Pembayaran</legend>
              <div class="option-grid">
                <label class="chip-option"><input type="radio" name="payment_method" value="qris" checked> QRIS</label>
                <label class="chip-option"><input type="radio" name="payment_method" value="cash"> Tunai</label>
              </div>
            </fieldset>
            <label class="field-label">Catatan pesanan (opsional)
              <input id="orderNote" class="field" maxlength="300" placeholder="Sendok, sambal dipisah, dll.">
            </label>
            <button type="submit" id="submitOrderBtn" class="btn-primary full"<?= !$isOpen ? ' disabled' : '' ?>><?= $isOpen ? 'Buat pesanan' : 'Toko sedang tutup' ?></button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>window.NGC_DATA = <?= json_encode($clientData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="<?= e($jsHref) ?>" defer></script>
</body>
</html>
