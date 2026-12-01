-- =====================================================
-- Sample Data / Seeder for ForKos Coffee
-- Target DBMS: MySQL / MariaDB (XAMPP)
-- Digunakan untuk testing 3 Fitur Utama SDD & Modul CRUD
-- =====================================================

USE forkos_coffee;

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
TRUNCATE TABLE kasir;
TRUNCATE TABLE pengguna;
TRUNCATE TABLE menu;

-- 1. Data Kasir
INSERT INTO kasir (id_kasir, nama) VALUES 
(1, 'Barista Patra'),
(2, 'Barista Faris');

-- 2. Data Pengguna (Nomor telepon dinormalisasi tanpa spasi, password hash SHA/Bcrypt/MD5 demo)
INSERT INTO pengguna (id_pengguna, nama, email, password, no_telepon) VALUES 
(1, 'Cikocut', 'ciko@example.com', MD5('password123'), '81234567890'),
(2, 'Yiesan Pelanggan', 'yiesan@example.com', MD5('password123'), '81298765432');

-- 3. Data Outlet (Sesuai Mockup UI-002 & UI-003 di SDD)
INSERT INTO outlet (id_outlet, slug, nama_outlet, lokasi, jarak, jam_buka, estimasi) VALUES 
(1, 'gc', 'ForKos Coffee GC', 'Jl. Grand City Balikpapan No.2', '0.4 km', 'Buka 24 JAM', 'Est. 8-12 menit'),
(2, 'batu_ampar', 'ForKos Coffee Batu Ampar', 'Jl. Bangka IX No. 24, Balikpapan', '0.8 km', 'Buka 24 JAM', 'Est. 10-15 menit');

-- 4. Data Produk (Katalog Menu Kopi & Non-Kopi SDD per Outlet)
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

-- 5. Data Add-on / Opsi Kustomisasi
INSERT INTO addon (id_addon, nama_addon, harga_tambahan) VALUES 
(1, 'Reguler • Gula Normal • Tanpa topping', 0),
(2, 'Less Ice • Less Sugar', 0),
(3, 'Extra Espresso Shot', 5000),
(4, 'Oat Milk Upgrade', 6000),
(5, 'Caramel Drizzle Topping', 4000);

-- 6. Data Voucher Promo (Untuk Strategy Pattern Diskon)
INSERT INTO voucher (id_voucher, id_kasir, kode_voucher, judul, deskripsi, tipe_diskon, nilai_diskon, min_belanja, status_aktif) VALUES 
(1, 1, 'yiesanlimaratusjadirefund', 'Diskon 30% Ambil Sendiri', 'Khusus pesanan pick-up mandiri di outlet ForKos Coffee', 'persen', 30, 0, 1),
(2, 1, 'FORKOSHEMAT', 'Potongan Rp5.000', 'Minimal belanja Rp25.000 untuk semua varian kopi', 'nominal', 5000, 25000, 1),
(3, 1, 'DISKON10K', 'Potongan Rp10.000', 'Minimal belanja Rp50.000 untuk semua menu', 'nominal', 10000, 50000, 1),
(4, 1, 'DISKONEXPIRED', 'Promo Kedaluwarsa', 'Voucher tidak aktif untuk pengujian validasi', 'nominal', 15000, 0, 0);

-- 7. Data Sample Transaksi Pesanan & Pelacakan (Untuk Pengguna 1)
INSERT INTO pesanan (id_pesanan, kode_pesanan, id_pengguna, id_outlet, id_voucher, id_kasir, subtotal, biaya_layanan, diskon, total_harga, status_pesanan, kode_pengambilan) VALUES 
(1, 'FKS-261201-0832', 1, 1, 2, 1, 33000, 2000, 5000, 30000, 'Sedang Dibuat', 'A 127');

INSERT INTO detail_pesanan (id_detail, id_pesanan, id_produk, id_addon, kuantitas, subtotal, kustomisasi) VALUES 
(1, 1, 1, 3, 1, 33000, 'Extra Espresso Shot');

INSERT INTO pembayaran (id_pembayaran, id_pesanan, metode_pembayaran, status_pembayaran) VALUES 
(1, 1, 'qris', 'Success');

-- 8. Data Legacy Menu (Kompatibilitas Modul 2)
INSERT INTO menu (name, category, price, stock) VALUES 
('Caramel Macchiato', 'Kopi', 28000, 50),
('Coffee Aren Latte', 'Kopi', 24000, 45),
('Caffe Latte', 'Kopi', 25000, 40),
('Americano', 'Kopi', 20000, 60),
('Matcha Oat Latte', 'Non-Kopi', 29000, 30),
('Croissant Butter', 'Snack', 22000, 20);

SET FOREIGN_KEY_CHECKS = 1;
