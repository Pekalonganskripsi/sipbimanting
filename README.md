# SIP-BIMANTING (Sistem Informasi Pendampingan Pemberian Makanan)

## Deskripsi
SIP-BIMANTING adalah sistem informasi untuk mendata dan memonitor kegiatan pendampingan pemberian makanan pada balita di posyandu.

## Fitur Utama
- Input form pendampingan pemberian makanan
- Laporan untuk kader, koordinator posyandu, dan tim PKM
- Manajemen akun pengguna
- Sistem otentikasi dan otorisasi berdasarkan peran
- Export laporan ke format Excel (CSV)

## Struktur Pengguna
1. **Kader**: Hanya bisa mengisi form dan melihat laporan miliknya sendiri
2. **Koordinator Posyandu**: Bisa mengisi form dan melihat laporan di posyandunya
3. **Tim PKM**: Bisa mengisi form, melihat semua laporan, dan mengelola akun

## Teknologi
- PHP Native
- MySQL
- Bootstrap 5
- jQuery

## Instalasi
1. Upload semua file ke hosting
2. Import file `database.sql` ke database MySQL
3. Sesuaikan konfigurasi database di `includes/config.php`
4. Akses aplikasi melalui browser

## Konfigurasi Database
File: `includes/config.php`
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'username_mysql');
define('DB_PASS', 'password_mysql');
define('DB_NAME', 'nama_database');
```

## Default Akun
- **Admin PKM**: email: admin@pkm.com, password: password
- **Kader 1**: email: kader1@posyandu.com, password: password
- **Koordinator 1**: email: koor1@posyandu.com, password: password

## Hak Akses
- Kader: Mengisi form pendampingan, melihat laporan pribadi
- Koordinator: Mengisi form pendampingan, melihat laporan posyandu, manajemen data di posyandu
- Tim PKM: Semua fitur, termasuk manajemen akun dan laporan keseluruhan

## Struktur Folder
```
sip-bimanting/
├── admin/                 # Manajemen akun
├── assets/
│   └── css/             # File stylesheet
├── auth/                # Sistem autentikasi
├── forms/               # Form pendampingan
├── includes/            # File konfigurasi dan fungsi
├── reports/             # Laporan dan export
├── dashboard_kader.php   # Dashboard kader
├── dashboard_koordinator.php # Dashboard koordinator
├── dashboard_pkm.php     # Dashboard PKM
├── index.php            # File utama
├── database.sql         # Schema database
└── README.md            # Dokumentasi
```

## Catatan
- Aplikasi dibuat untuk kompatibilitas dengan hosting gratis seperti InfinityFree
- Export laporan dalam format CSV (kompatibel dengan Excel)
- Pastikan server mendukung PDO dan session PHP