-- =====================================================
-- Sample Data / Seeder for ForKos Coffee
-- Target DBMS: MySQL / MariaDB (XAMPP)
-- Digunakan untuk pengujian fitur utama sesuai dokumen SDD
-- =====================================================

USE forkos_coffee;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Bersihkan data lama
TRUNCATE TABLE pembayaran;
TRUNCATE TABLE detail_pesanan;
TRUNCATE TABLE pesanan;
TRUNCATE TABLE item_keranjang;
TRUNCATE TABLE keranjang;
TRUNCATE TABLE voucher;
TRUNCATE TABLE addon;
TRUNCATE TABLE produk;
TRUNCATE TABLE outlet;
TRUNCATE TABLE pengguna;

-- 1. Data Pengguna (Nomor telepon dinormalisasi format 628xxx sesuai login OTP WhatsApp)
INSERT INTO pengguna (id_pengguna, nama, no_telepon) VALUES 
(1, 'Cikocut', '6281234567890'),
(2, 'Yiesan Pelanggan', '6281298765432');

-- 2. Data Outlet (Sesuai Mockup UI-002 & UI-003 di SDD)
INSERT INTO outlet (id_outlet, slug, nama_outlet, lokasi, jarak, jam_buka, estimasi) VALUES 
(1, 'gc', 'ForKos Coffee GC', 'Jl. Grand City Balikpapan No.2', '0.4 km', 'Buka 24 JAM', 'Est. 8-12 menit'),
(2, 'batu_ampar', 'ForKos Coffee Batu Ampar', 'Jl. Bangka IX No. 24, Balikpapan', '0.8 km', 'Buka 24 JAM', 'Est. 10-15 menit');

-- 3. Data Produk (Katalog Menu Kopi & Non-Kopi SDD per Outlet)
INSERT INTO produk (id_produk, id_outlet, nama_produk, kategori, deskripsi, harga, stok) VALUES 
(1, 1, 'Caramel Macchiato', 'Kopi', 'Espresso, susu, dan karamel lembut', 28000, 50),
(2, 1, 'Coffee Aren Latte', 'Kopi', 'Kopi susu dengan gula aren asli', 24000, 50),
(3, 1, 'Caffe Latte', 'Kopi', 'Espresso dengan susu segar', 25000, 45),
(4, 1, 'Americano', 'Kopi', 'Espresso klasik dengan air mineral', 20000, 60),
(5, 1, 'Cappuccino', 'Kopi', 'Espresso dengan busa susu lembut', 26000, 40),
(6, 1, 'Matcha Oat Latte', 'Non-Kopi', 'Matcha premium dengan susu oat', 29000, 35),
(7, 1, 'Croissant Butter', 'Snack', 'Pastry renyah dengan mentega pilihan', 22000, 25),
(8, 2, 'Caramel Macchiato', 'Kopi', 'Espresso, susu, dan karamel lembut', 28000, 40),
(9, 2, 'Coffee Aren Latte', 'Kopi', 'Kopi susu dengan gula aren asli', 24000, 40),
(10, 2, 'Americano', 'Kopi', 'Espresso klasik dengan air mineral', 20000, 50),
(11, 2, 'Matcha Oat Latte', 'Non-Kopi', 'Matcha premium dengan susu oat', 29000, 30);

-- 4. Data Add-on / Opsi Kustomisasi
INSERT INTO addon (id_addon, nama_addon, harga_tambahan) VALUES 
(1, 'Reguler • Gula Normal • Tanpa topping', 0),
(2, 'Less Ice • Less Sugar', 0),
(3, 'Extra Espresso Shot', 5000),
(4, 'Oat Milk Upgrade', 6000),
(5, 'Caramel Drizzle Topping', 4000);

-- 5. Data Voucher Promo (Untuk Strategy Pattern Diskon)
INSERT INTO voucher (id_voucher, kode_voucher, judul, deskripsi, tipe_diskon, minimal_belanja, nilai_diskon, status_aktif) VALUES 
(1, 'yiesanlimaratusjadirefund', 'Diskon 30% Ambil Sendiri', 'Khusus pesanan pick-up mandiri di outlet ForKos Coffee', 'persen', 0, 30, 1),
(2, 'FORKOSHEMAT', 'Potongan Rp5.000', 'Minimal belanja Rp25.000 untuk semua varian kopi', 'nominal', 25000, 5000, 1),
(3, 'DISKON10K', 'Potongan Rp10.000', 'Minimal belanja Rp50.000 untuk semua menu', 'nominal', 50000, 10000, 1),
(4, 'DISKONEXPIRED', 'Promo Kedaluwarsa', 'Voucher tidak aktif untuk pengujian validasi', 'nominal', 0, 15000, 0);

-- 6. Data Sample Transaksi Pesanan & Pelacakan (Untuk Pengguna 1)
INSERT INTO pesanan (id_pesanan, kode_pesanan, id_pengguna, id_outlet, id_voucher, subtotal, biaya_layanan, diskon, total_harga, status_pesanan, kode_pengambilan) VALUES 
(1, 'FKS-261201-0832', 1, 1, 2, 33000, 0, 5000, 28000, 'Sedang Dibuat', 'A 127');

INSERT INTO detail_pesanan (id_detail, id_pesanan, id_produk, id_addon, kuantitas, subtotal, kustomisasi) VALUES 
(1, 1, 1, 3, 1, 33000, 'Extra Espresso Shot');

INSERT INTO pembayaran (id_pembayaran, id_pesanan, metode_pembayaran, status_pembayaran) VALUES 
(1, 1, 'qris', 'Success');

SET FOREIGN_KEY_CHECKS = 1;
