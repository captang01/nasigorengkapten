# Nasi Goreng Captain — Opsi B (Hybrid PHP + MySQL/TiDB Cloud + PWA)

Paket siap pakai yang menggabungkan:
- **Identitas visual & halaman lengkap Nasi Goreng Captain** (`#fcfaf5`, `#c42f25`, `#305338`, `#171513`, `Barlow Condensed` + `Plus Jakarta Sans`, 7 foto WebP asli `hero.webp` & `menu-1..6.webp`, ikon PNG hasil render `public/favicon.svg`, tab Tentang Kami, Layanan Paket Nasi Kotak + FAQ, Galeri Lightbox, dan Form Kontak).
- **Backend dinamis PHP + MySQL/TiDB Cloud**: keranjang & kustomisasi pedas/porsi/topping, validasi harga di server, kode promo (`CAPTAIN10`, `ONGKIRFREE`), QR meja (`?meja=05`), pelacakan pesanan (`NGC-...`), panel admin lengkap (Dashboard, Pesanan, Kelola Menu + Rating & Badge + Upload Foto, Promo, **Pesan Masuk**, Pengaturan Toko, Backup JSON), serta PWA siap pasang.

## 1. Struktur Folder
- `index.php` — Halaman utama pelanggan
- `config.php` — Koneksi PDO (XAMPP/Laragon & Vercel + TiDB Cloud SSL), CSRF, helper upload & validasi
- `database.sql` — Skema + seed 6 menu asli, promo, pengaturan, tabel pesanan & pesan kontak
- `api/index.php` — Router Vercel (`vercel-php@0.7.3`)
- `api/order.php` — API pesanan, cek promo, lacak pesanan, & form kontak (`?action=contact`)
- `admin/` — Panel admin (`login.php`, `logout.php`, `index.php`, `admin.css`)
- `assets/css/style.css`, `assets/js/app.js`, `assets/img/`, `assets/uploads/`
- `public/food/` — 7 foto asli `.webp` (`hero.webp`, `menu-1.webp`–`menu-6.webp`)
- `public/favicon.svg`, `public/icons/` — Favicon SVG & ikon PWA PNG (`180`, `192`, `512`, `maskable-512`)
- `manifest.json`, `sw.js`, `offline.html`, `robots.txt`, `sitemap.xml`, `vercel.json`, `.vercelignore`, `capacitor.config.json`

## 2. Siapkan Database (MySQL / TiDB Cloud)
1. Buat database baru (misalnya `nasigorengcaptain`).
2. Jalankan isi **`database.sql`** di phpMyAdmin atau SQL Editor TiDB Cloud.
3. Buat hash bcrypt password admin dari terminal:
   ```bash
   php -r "echo password_hash('GantiPasswordKuat2026!', PASSWORD_DEFAULT) . PHP_EOL;"
   ```
4. Masukkan akun admin pertama:
   ```sql
   INSERT INTO admins (username, password) VALUES ('captain', 'TEMPEL_HASH_BCRYPT');
   ```
*(Alamat, jam operasional, dan nomor WhatsApp sengaja dibiarkan kosong sesuai versi Captain — isi langsung kapan saja di `/admin/index.php?tab=settings`.)*

## 3. Jalankan di Localhost (XAMPP / Laragon)
1. Ekstrak folder ini ke `htdocs/nasigorengcaptain` (XAMPP) atau `www/nasigorengcaptain` (Laragon).
2. Pastikan database `nasigorengcaptain` sudah dibuat dan `database.sql` sudah diimpor.
3. Buka `http://localhost/nasigorengcaptain/` dan panel admin di `http://localhost/nasigorengcaptain/admin/login.php`.

## 4. Deploy ke Vercel + TiDB Cloud
1. Push isi folder ini ke repositori GitHub lalu impor di Vercel.
2. Tambahkan Environment Variables di Vercel:
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`
   - `DB_SSL=true`
   - `SITE_URL=https://domain-kamu.vercel.app`
3. Ganti `DOMAIN-KAMU.vercel.app` pada `robots.txt`, `sitemap.xml`, dan `capacitor.config.json`.
4. `database.sql`, `.htaccess`, `README.md`, dan `capacitor.config.json` sudah otomatis dikecualikan lewat `.vercelignore`.

## 5. Verifikasi Cepat Setelah Deploy
- Pastikan `/public/food/hero.webp` dan `/public/food/menu-1.webp` s.d. `menu-6.webp` mengembalikan HTTP 200.
- Pastikan `/manifest.json`, `/sw.js`, dan `/public/icons/icon-192.png` dapat diakses.
- Coba kirim pesan di `#kontak` lalu cek masuk ke `/admin/index.php?tab=messages`.
- Coba buat pesanan uji di keranjang, lalu cek di `/admin/index.php?tab=orders` dan fitur **Lacak pesanan**.
