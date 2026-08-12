# Sistem Informasi Pemasaran Produk Lokal BUMDes Berkah
### Desa Moncongloe Lappara — Berbasis Website (PHP Native + MySQL)

Dikembangkan sebagai bagian dari Tugas Akhir/Skripsi:
**"Penerapan Metode Agile Scrum untuk Meningkatkan Efektivitas Sistem Informasi Pemasaran Produk Lokal Berbasis Website pada BUMDes Berkah Desa Moncongloe Lappara"**

---

## 1. Teknologi yang Digunakan
- PHP native (PDO MySQL) — tanpa framework, mudah dipahami untuk laporan skripsi
- MySQL / MariaDB
- Bootstrap 5 + Font Awesome (via CDN)
- Arsitektur: 3 hak akses (role) — **Admin**, **Penjual (Mitra UMKM)**, **Pembeli**

## 2. Struktur Folder
```
bumdes_berkah/
├── admin/              -> Panel Admin (Pengurus BUMDes)
├── penjual/             -> Panel Penjual (Mitra UMKM)
├── pembeli/             -> Panel Pembeli
├── assets/css/          -> Styling (tema hijau & emas)
├── config/db.php        -> Konfigurasi koneksi database
├── includes/            -> header, footer, auth helper
├── database/bumdes_berkah.sql  -> Struktur & data awal database
├── index.php             -> Landing page publik
├── katalog.php            -> Katalog produk publik
├── produk_detail.php      -> Detail produk + form pesan
├── login.php / register.php / logout.php
└── pesan.php              -> Proses pemesanan (khusus pembeli)
```

## 3. Cara Instalasi (XAMPP / Laragon)

1. Ekstrak folder `bumdes_berkah` ke dalam `htdocs` (XAMPP) atau `www` (Laragon).
2. Buka **phpMyAdmin**, buat database baru atau langsung import:
   - Buka menu **Import**
   - Pilih file `database/bumdes_berkah.sql`
   - Klik **Go / Kirim** — database `db_bumdes_berkah` beserta tabel dan data contoh akan otomatis terbuat.
3. Cek konfigurasi koneksi di `config/db.php` (default sudah sesuai XAMPP: host `localhost`, user `root`, password kosong).
4. Jalankan Apache & MySQL dari XAMPP/Laragon Control Panel.
5. Akses melalui browser: `http://localhost/bumdes_berkah/`

## 4. Akun Demo (Password sama untuk semua: `password123`)

| Role     | Username           | Keterangan                         |
|----------|---------------------|-------------------------------------|
| Admin    | `admin`             | Pengurus BUMDes Berkah               |
| Penjual  | `umkm_jalangkote`   | Mitra UMKM — Jalangkote Bu Sari      |
| Penjual  | `umkm_pisangepe`    | Mitra UMKM — Pisang Epe & Bakso Bakar|
| Penjual  | `umkm_kripik`       | Mitra UMKM — Kripik Moncongloe       |
| Penjual  | `umkm_anyaman`      | Mitra UMKM — Anyaman Kreatif         |
| Pembeli  | `budi_pembeli`      | Contoh akun konsumen                 |

## 5. Fitur Utama per Role

### A. Publik (Tanpa Login)
- Landing page (profil BUMDes, visi-misi, peta lokasi Google Maps)
- Katalog produk dengan pencarian & filter kategori
- Detail produk lengkap (harga, status stok, info UMKM produsen)
- Registrasi akun (sebagai Pembeli atau Mitra UMKM/Penjual)

### B. Admin (Pengurus BUMDes)
- Dashboard: total penjualan, jumlah produk, jumlah UMKM aktif, pesanan menunggu
- Manajemen Data UMKM (CRUD lengkap + otomatis membuat akun penjual baru)
- Manajemen Katalog Produk (CRUD seluruh produk semua UMKM)
- Kelola status seluruh pesanan (Menunggu → Diproses → Selesai/Dibatalkan)
- Manajemen Pengguna (aktif/nonaktifkan akun)

### C. Penjual (Mitra UMKM)
- Dashboard toko: omzet, jumlah produk, jumlah pesanan
- Kelola profil UMKM sendiri
- CRUD produk milik sendiri (foto, harga, status stok Ready/Pre-Order/Habis)
- Kelola pesanan masuk khusus produknya sendiri

### D. Pembeli
- Melihat & mencari katalog produk
- Melakukan pemesanan produk (jumlah + catatan)
- Melihat riwayat & status pesanan sendiri
- Membatalkan pesanan yang masih berstatus "Menunggu"

## 6. Struktur Database (Ringkas)
- `users` — akun dengan role: admin / penjual / pembeli
- `kategori` — Kuliner Basah, Produk Kering/Oleh-oleh, Kerajinan/Kreatif
- `umkm` — profil pelaku usaha (relasi ke users sebagai penjual)
- `produk` — katalog produk (relasi ke umkm & kategori)
- `pesanan` — transaksi pemesanan (relasi ke pembeli & produk)

## 7. Catatan untuk Penyusunan Skripsi
Struktur folder dan pembagian fitur pada aplikasi ini selaras dengan pembagian
Sprint pada metodologi Agile Scrum yang diajukan:
- **Sprint 1** → `config/`, `includes/auth.php`, `login.php`, `index.php`
- **Sprint 2** → `admin/umkm*.php`, `admin/produk*.php`, `penjual/*`
- **Sprint 3** → `katalog.php`, `produk_detail.php`, `pesan.php`
- **Sprint 4** → Pengujian Black-box (form validasi, role-based access) & tampilan responsif Bootstrap 5

Silakan sesuaikan tangkapan layar (screenshot) tiap halaman untuk dilampirkan
pada laporan Sprint Review di Bab implementasi skripsi Anda.
