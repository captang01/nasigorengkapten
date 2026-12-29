-- Skema Database Nasi Goreng Captain (MySQL 8 / TiDB Cloud Starter)
-- Jalankan di SQL Editor TiDB Cloud atau phpMyAdmin localhost.

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Buat hash bcrypt dari terminal (jangan simpan password teks polos):
-- php -r "echo password_hash('GantiPasswordKuat2026!', PASSWORD_DEFAULT) . PHP_EOL;"
-- Lalu jalankan query ini dengan mengganti TEMPEL_HASH_BCRYPT:
-- INSERT INTO admins (username, password) VALUES ('captain', 'TEMPEL_HASH_BCRYPT');

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('store_name', 'Nasi Goreng Captain'),
('tagline', 'Nasi Goreng Naik Kelas.'),
('hero_subtitle', 'Nasi goreng dengan bumbu racikan khas, bahan segar, dan aroma smoky dari wajan panas. Satu suap, langsung paham.'),
('address', ''),
('open_hours', ''),
('whatsapp', ''),
('delivery_fee', '8000'),
('free_delivery_min', '75000'),
('is_open', '1'),
('hero_image', 'public/food/hero.webp'),
('qris_note', 'Scan QRIS di kasir atau kirim bukti pembayaran setelah checkout.'),
('qris_image', '');

CREATE TABLE IF NOT EXISTS menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  category VARCHAR(50) NOT NULL DEFAULT 'Klasik',
  price INT NOT NULL DEFAULT 0,
  rating DECIMAL(2,1) NOT NULL DEFAULT 4.8,
  badge VARCHAR(40) NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  image MEDIUMTEXT NULL,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 10,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jika migrasi dari versi lama yang belum punya kolom rating/badge, jalankan:
-- ALTER TABLE menu_items ADD COLUMN rating DECIMAL(2,1) NOT NULL DEFAULT 4.8 AFTER price;
-- ALTER TABLE menu_items ADD COLUMN badge VARCHAR(40) NULL AFTER rating;

INSERT INTO menu_items (name, category, price, rating, badge, description, image, is_available, is_featured, sort_order)
SELECT 'Nasi Goreng Captain', 'Klasik', 28000, 4.9, 'BEST SELLER', 'Resep khas Captain dengan telur mata sapi, kerupuk renyah, dan bumbu racikan.', 'public/food/menu-1.webp', 1, 1, 10
WHERE NOT EXISTS (SELECT 1 FROM menu_items);

INSERT INTO menu_items (name, category, price, rating, badge, description, image, is_available, is_featured, sort_order)
SELECT * FROM (
  SELECT 'Nasi Goreng Ayam Mercon' AS name, 'Pedas' AS category, 32000 AS price, 4.8 AS rating, 'PEDAS FAVORIT' AS badge, 'Ayam suwir dan cabai merah yang ditumis hingga harum. Pedasnya bikin nagih.' AS description, 'public/food/menu-2.webp' AS image, 1 AS is_available, 1 AS is_featured, 20 AS sort_order
  UNION ALL SELECT 'Nasi Goreng Seafood', 'Seafood', 38000, 4.9, 'PILIHAN CAPTAIN', 'Udang gurih, daun bawang, dan nasi goreng dengan sentuhan aroma wok.', 'public/food/menu-3.webp', 1, 1, 30
  UNION ALL SELECT 'Nasi Goreng Sapi Asap', 'Spesial', 42000, 4.8, NULL, 'Nasi goreng berbumbu pekat dengan irisan sapi panggang dan telur.', 'public/food/menu-4.webp', 1, 0, 40
  UNION ALL SELECT 'Nasi Goreng Cabai Hijau', 'Pedas', 30000, 4.7, NULL, 'Cabai hijau, sayuran, dan bumbu segar dengan pedas yang harum.', 'public/food/menu-5.webp', 1, 0, 50
  UNION ALL SELECT 'Nasi Goreng Sate Ayam', 'Spesial', 36000, 4.8, NULL, 'Nasi goreng gurih ditemani sate ayam bakar dan saus kacang.', 'public/food/menu-6.webp', 1, 0, 60
) AS seed
WHERE (SELECT COUNT(*) FROM menu_items) = 1;

CREATE TABLE IF NOT EXISTS promos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  type VARCHAR(10) NOT NULL DEFAULT 'fixed',
  amount INT NOT NULL DEFAULT 0,
  min_subtotal INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO promos (code, type, amount, min_subtotal, is_active) VALUES
('CAPTAIN10', 'percent', 10, 40000, 1),
('ONGKIRFREE', 'fixed', 8000, 60000, 1);

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(30) NOT NULL UNIQUE,
  customer_name VARCHAR(100) NOT NULL,
  customer_phone VARCHAR(30) NOT NULL,
  service_type VARCHAR(20) NOT NULL DEFAULT 'takeaway',
  table_no VARCHAR(20) NULL,
  pickup_time VARCHAR(20) NULL,
  delivery_address TEXT NULL,
  payment_method VARCHAR(20) NOT NULL DEFAULT 'qris',
  promo_code VARCHAR(30) NULL,
  subtotal INT NOT NULL DEFAULT 0,
  discount_amount INT NOT NULL DEFAULT 0,
  delivery_fee INT NOT NULL DEFAULT 0,
  total_amount INT NOT NULL DEFAULT 0,
  items_json MEDIUMTEXT NOT NULL,
  note TEXT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'menunggu',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL,
  topic VARCHAR(60) NOT NULL DEFAULT 'Pertanyaan umum',
  message TEXT NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'baru',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_contact_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
