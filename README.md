# STOCKFLOW — Sistem Manajemen Inventaris Barang

Aplikasi web inventaris berbasis **HTML5, CSS3 Native, PHP Native, dan MySQL** untuk mencatat barang, kategori, stok masuk/keluar, serta status ketersediaan.

## Fitur
- Register, login, dan logout menggunakan PHP Session.
- Password disimpan menggunakan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Dashboard ringkasan jumlah jenis barang, total stok, stok menipis, stok habis, dan transaksi hari ini.
- CRUD data barang dan kategori.
- Pencatatan stok masuk dan stok keluar dengan validasi stok.
- Riwayat transaksi serta pencarian/filter.
- Upload foto barang (JPG, JPEG, PNG, WEBP; maksimal 2 MB).
- Status barang otomatis: Tersedia, Menipis, atau Habis.
- PDO Prepared Statements dan `htmlspecialchars()` untuk keamanan dasar.
- Tampilan responsif untuk desktop dan perangkat mobile.

## Teknologi
- HTML5 Semantik
- CSS3 Native (Flexbox, Grid, Media Queries)
- PHP Native (tanpa framework)
- MySQL
- PDO

## Struktur Direktori
```text
STOCKFLOW/
├── assets/
│   ├── css/
│   │   └── style.css
│   └── uploads/
├── config/
│   └── koneksi.php
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── pages/
│   ├── _header.php
│   ├── _footer.php
│   ├── dashboard.php
│   ├── barang.php
│   ├── tambah.php
│   ├── edit.php
│   ├── hapus.php
│   ├── kategori.php
│   ├── transaksi.php
│   └── riwayat.php
├── database.sql
├── index.php
└── README.md
```

## Instalasi di localhost (XAMPP/Laragon)
1. Pastikan Apache/Nginx dan MySQL aktif.
2. Salin folder `STOCKFLOW` ke direktori web server:
   - XAMPP: `C:\xampp\htdocs\`
   - Laragon: `C:\laragon\www\`
3. Buka phpMyAdmin, pilih menu **Import**, lalu impor file `database.sql`.
4. Periksa konfigurasi database pada `config/koneksi.php`:
   - Database: `stockflow_db`
   - Username default lokal: `root`
   - Password default lokal: kosong (`''`). Sesuaikan jika konfigurasi MySQL berbeda.
5. Pastikan folder `assets/uploads/` dapat ditulisi oleh PHP.
6. Buka `http://localhost/STOCKFLOW/` melalui browser.
7. Pilih **Daftar sekarang** untuk membuat akun pertama, lalu login.

## Akun Demo
Akun belum dibuat secara default. Buat akun melalui halaman Register setelah database berhasil diimpor. Akun pertama yang didaftarkan dapat digunakan sebagai akun demo saat presentasi.

## Catatan
- Stok awal diisi saat menambahkan barang.
- Perubahan stok berikutnya dilakukan melalui menu **Stok Masuk / Keluar**, bukan melalui edit barang.
- Barang yang sudah memiliki riwayat transaksi tidak dapat dihapus agar integritas riwayat tetap terjaga.
- Kategori yang masih digunakan oleh barang tidak dapat dihapus.
- Untuk penggunaan publik/produksi, tambahkan proteksi CSRF, pembatasan role/otorisasi, dan konfigurasi server yang lebih ketat.
