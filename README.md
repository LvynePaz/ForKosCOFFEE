# Aplikasi ForKos Coffee

## Deskripsi
Aplikasi web pemesanan kopi *self pick-up* di outlet **ForKos Coffee** tanpa antre, dirancang mengikuti dokumen **SDD Kelompok P3K** dengan arsitektur **Pure MVC** (*Single Front Controller*), **Strategy Pattern** (perhitungan diskon voucher), dan **Singleton Pattern** (koneksi PDO MySQL).

## Fitur Utama (Sesuai SDD)
- **Autentikasi Pelanggan (`UI-001`)**: Login berbasis nomor WhatsApp (`+62`) dan verifikasi kode OTP 6 digit via API Fonnte.
- **Beranda & Pemilihan Outlet (`UI-002`)**: Daftar cabang outlet terdekat dan promo aktif.
- **Katalog Menu & Kustomisasi Add-on (`UI-003`)**: Pencarian menu, filter kategori, modal kustomisasi add-on, dan *floating cart bar*.
- **Keranjang & Checkout (`UI-004`)**: Pengaturan kuantitas item, ubah item, penerapan voucher diskon, pemilihan metode pembayaran (`QRIS`, `E-Wallet`, `Transfer`), serta simulasi verifikasi pembayaran otomatis di server.
- **Pelacakan & Riwayat Pesanan (`UI-005`)**: Daftar pesanan, detail pelacakan status otomatis (`Sedang Dibuat` → `Siap Diambil` → `Selesai`), serta *Pick-up Code* & QR Code.
- **Kupon & Voucher (`UI-006`)**: Daftar promo aktif dengan perhitungan diskon berbasis *Strategy Pattern* (`persen` / `nominal` + validasi `minimal_belanja`).

## Teknologi
- **Backend**: PHP 8.2+ (PDO MySQL, Pure MVC)
- **Database**: MySQL / MariaDB (10 tabel sesuai SDD Bab 4.3)
- **Frontend**: HTML5, CSS3, Bootstrap 5 & Bootstrap Icons
- **Integrasi OTP**: Fonnte WhatsApp API

## Struktur Folder
```text
ForKosCOFFEE/
├── app/
│   ├── core/
│   │   ├── Controller.php        # Base controller (session & view renderer)
│   │   └── Database.php          # Singleton PDO wrapper
│   ├── controllers/
│   │   ├── AuthController.php
│   │   ├── CheckoutController.php
│   │   ├── HomeController.php
│   │   ├── KatalogController.php
│   │   ├── OrderController.php
│   │   └── VoucherController.php
│   ├── models/
│   │   ├── Addon.php
│   │   ├── Cart.php
│   │   ├── Order.php
│   │   ├── Outlet.php
│   │   ├── Product.php
│   │   ├── User.php
│   │   └── Voucher.php
│   ├── strategies/
│   │   └── DiskonStrategy.php    # Strategy Pattern diskon (persen & nominal)
│   └── views/
│       ├── partials/
│       │   ├── profile_menu.php
│       │   └── tracking_stepper.php
│       ├── checkout.php
│       ├── home.php
│       ├── katalog.php
│       ├── login.php
│       ├── pelacakan.php
│       ├── pesanan.php
│       └── voucher.php
├── assets/
│   └── css/
│       └── style.css
├── config/
│   ├── database.example.php      # Template konfigurasi database
│   ├── database.php              # Kredensial lokal (diabaikan Git)
│   ├── fonnte.example.php        # Template token API Fonnte
│   └── fonnte.php                # Token lokal (diabaikan Git)
├── database/
│   ├── schema.sql                # 10 tabel inti SDD
│   └── sample_data.sql           # Data awal outlet, menu, add-on, voucher
├── docs/
│   └── SDD/
│       └── SDD KELOMPOK P3K.pdf
├── index.php                     # Single Front Controller
├── .gitignore
└── README.md
```

## Persiapan & Menjalankan Aplikasi (XAMPP)
1. **Clone repository** ke dalam direktori `htdocs` XAMPP:
   ```bash
   git clone https://github.com/LvynePaz/ForKosCOFFEE.git
   ```
2. **Impor database** (pastikan Apache & MySQL di XAMPP aktif):
   - Impor `database/schema.sql` terlebih dahulu, lalu `database/sample_data.sql` melalui phpMyAdmin atau terminal MySQL (`--default-character-set=utf8mb4`).
3. **Siapkan konfigurasi lokal**:
   - Salin `config/database.example.php` menjadi `config/database.php` lalu sesuaikan kredensial MySQL lokal.
   - Salin `config/fonnte.example.php` menjadi `config/fonnte.php` lalu isi token API Fonnte untuk pengiriman OTP WhatsApp.
4. **Jalankan di browser**:
   - Buka `http://localhost/ForKosCOFFEE/index.php`.
