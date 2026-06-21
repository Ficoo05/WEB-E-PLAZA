DROP DATABASE IF EXISTS eplaza_db;
CREATE DATABASE IF NOT EXISTS eplaza_db;
USE eplaza_db;

-- Tabel Users (Mahasiswa UMS)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) UNIQUE NOT NULL,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('pembeli', 'penjual') NOT NULL,
    prodi VARCHAR(50) DEFAULT 'Sistem Informasi'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Kategori Barang
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL,
    ikon VARCHAR(30) DEFAULT 'fa-box'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Produk (Barang Kos)
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    nama_produk VARCHAR(255) NOT NULL,
    deskripsi TEXT NOT NULL,
    harga_awal INT NOT NULL,
    harga_sekarang INT NOT NULL,
    tipe ENUM('biasa', 'lelang') NOT NULL DEFAULT 'biasa',
    gambar VARCHAR(255) NOT NULL DEFAULT 'default.jpg',
    status ENUM('tersedia', 'terjual') NOT NULL DEFAULT 'tersedia',
    auction_end DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Log Bid Lelang
CREATE TABLE bids (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    jumlah_bid INT NOT NULL,
    waktu_bid TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Ulasan dan Reputasi TOKO/PENJUAL (bukan per-barang, karena barang bekas hanya unik 1x)
CREATE TABLE seller_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    buyer_id INT NOT NULL,
    order_id INT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    ulasan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Pesanan / Transaksi RekBer (Escrow tidak langsung ala Shopee)
-- Alur status: menunggu_kirim -> dikirim -> selesai (dana cair ke penjual)
--              menunggu_kirim/dikirim -> retur_diajukan -> retur_disetujui (dana balik ke pembeli) / retur_ditolak (lanjut selesai)
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    buyer_id INT NOT NULL,
    seller_id INT NOT NULL,
    harga_total INT NOT NULL,
    status ENUM('menunggu_kirim','dikirim','selesai','retur_diajukan','retur_disetujui','retur_ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu_kirim',
    alasan_retur TEXT NULL,
    catatan_penjual TEXT NULL,
    dana_dicairkan TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Percakapan Chat antar User (Pembeli <-> Penjual per barang)
CREATE TABLE chats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    buyer_id INT NOT NULL,
    seller_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unik_chat (product_id, buyer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Pesan Chat
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chat_id INT NOT NULL,
    sender_id INT NOT NULL,
    isi TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chat_id) REFERENCES chats(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- SEEDING DATA SIMULASI (Password default semua akun: password123)
-- PENTING: hash di bawah ini sudah diverifikasi cocok dengan "password123"
INSERT INTO users (id, nim, nama, email, password, role, prodi) VALUES
(1, 'L300240005', 'Ihsan Rizky Sugiyo', 'ihsan@student.ums.ac.id', '$2y$10$Kt9tLvKW47eaKFvHQG/dDuSdkn5UaNAGVLylMFk/PM9yxvQ3AQ6li', 'penjual', 'Sistem Informasi'),
(2, 'L300240010', 'Arseta Oktafio K.', 'arseta@student.ums.ac.id', '$2y$10$Kt9tLvKW47eaKFvHQG/dDuSdkn5UaNAGVLylMFk/PM9yxvQ3AQ6li', 'penjual', 'Teknik Sipil'),
(3, 'L300240003', 'Muhammad Faris Naufal', 'faris@student.ums.ac.id', '$2y$10$Kt9tLvKW47eaKFvHQG/dDuSdkn5UaNAGVLylMFk/PM9yxvQ3AQ6li', 'pembeli', 'Sistem Informasi'),
(4, 'L300240045', 'Antonny Supriyanto', 'antonny@student.ums.ac.id', '$2y$10$Kt9tLvKW47eaKFvHQG/dDuSdkn5UaNAGVLylMFk/PM9yxvQ3AQ6li', 'pembeli', 'Teknik Elektro');

INSERT INTO categories (id, nama_kategori, ikon) VALUES
(1, 'Elektronik Kos', 'fa-plug'),
(2, 'Fashion & Sepatu', 'fa-shirt'),
(3, 'Buku Kuliah', 'fa-book'),
(4, 'Otomotif & Helm', 'fa-motorcycle');

INSERT INTO products (id, user_id, category_id, nama_produk, deskripsi, harga_awal, harga_sekarang, tipe, gambar, status, auction_end) VALUES
(1, 1, 1, 'Kipas Angin Miyako Stand Desk', 'Kipas kosan angin kencang badai, 3 tingkat kecepatan normal semua. Minus pemakaian kos 1 tahun, agak berdebu sedikit tinggal dilap.', 55000, 55000, 'lelang', 'kipas.jpg', 'tersedia', DATE_ADD(NOW(), INTERVAL 24 HOUR)),
(2, 2, 2, 'Sepatu Compass Gazelle Vintage Black White', 'Size 42 fits 42.5. Kondisi sangat terawat 95% mulus seperti baru. Kelengkapan fullset box dan sertifikat original bawaan pabrik.', 250000, 250000, 'biasa', 'sepatu.jpg', 'tersedia', NULL),
(3, 1, 1, 'Rice Cooker Cosmos 1.2L Mini', 'Rice cooker hemat listrik buat anak kos, masih nyala normal semua fungsi. Cocok buat masak nasi 2-3 porsi.', 95000, 95000, 'biasa', 'ricecooker.jpg', 'tersedia', NULL),
(4, 2, 1, 'Setrika Philips Mini Travel', 'Setrika kecil ringkas buat kos, sudah dipakai 6 bulan, masih panas maksimal, kabel masih aman.', 60000, 60000, 'biasa', 'setrika.jpg', 'tersedia', NULL),
(5, 1, 1, 'Lampu Belajar LED Lipat', 'Lampu meja LED 3 mode cahaya (putih/kuning/netral), USB charging, kondisi mulus 90%.', 40000, 40000, 'lelang', 'lampu.jpg', 'tersedia', DATE_ADD(NOW(), INTERVAL 24 HOUR)),
(6, 2, 2, 'Jaket Hoodie Uniqlo Abu Size L', 'Hoodie tebal hangat, jarang dipakai, tidak ada noda atau lubang, ukuran L fit badan sedang.', 120000, 120000, 'biasa', 'hoodie.jpg', 'tersedia', NULL),
(7, 1, 2, 'Kemeja Flanel Kotak Size M', 'Flanel kotak-kotak khas mahasiswa, bahan tebal nyaman, kondisi 85% masih bagus.', 45000, 45000, 'biasa', 'flanel.jpg', 'tersedia', NULL),
(8, 2, 3, 'Buku Algoritma & Pemrograman Edisi 5', 'Buku wajib mata kuliah Algoritma, ada highlight di beberapa halaman tapi masih jelas terbaca, cover sedikit terlipat.', 70000, 70000, 'biasa', 'buku_algo.jpg', 'tersedia', NULL),
(9, 1, 3, 'Buku Basis Data Konsep & Implementasi', 'Buku basis data relasional lengkap dengan contoh query SQL, kondisi bersih tanpa coretan.', 65000, 65000, 'lelang', 'buku_basdat.jpg', 'tersedia', DATE_ADD(NOW(), INTERVAL 24 HOUR)),
(10, 2, 3, 'Set Buku Kalkulus 1 & 2', 'Paket 2 buku kalkulus dasar dan lanjut, sampul agak kusam tapi isi lengkap tidak ada yang sobek.', 80000, 80000, 'biasa', 'buku_kalkulus.jpg', 'tersedia', NULL),
(11, 1, 4, 'Helm Half Face KYT Hitam Doff', 'Helm harian masih layak pakai, busa dalam masih nyaman, kaca helm bening tanpa baret parah.', 90000, 90000, 'biasa', 'helm_kyt.jpg', 'tersedia', NULL),
(12, 2, 4, 'Jas Hujan Motor 2in1', 'Jas hujan setelan atasan-bawahan, anti tembus air, dipakai 3x saja kondisi seperti baru.', 35000, 35000, 'lelang', 'jas_hujan.jpg', 'tersedia', DATE_ADD(NOW(), INTERVAL 24 HOUR)),
(13, 1, 4, 'Box Motor Givi Universal', 'Box motor kapasitas besar, kunci masih berfungsi normal, cat sedikit baret di bagian bawah.', 150000, 150000, 'biasa', 'box_motor.jpg', 'tersedia', NULL),
(14, 2, 1, 'Dispenser Mini Portable USB', 'Dispenser air mini cocok buat galon kos, pakai USB, daya rendah, masih berfungsi normal semua.', 35000, 35000, 'biasa', 'dispenser.jpg', 'tersedia', NULL);

INSERT INTO seller_reviews (seller_id, buyer_id, rating, ulasan) VALUES
(1, 3, 5, 'Kating Ihsan ramah banget, COD di depan FKI cepat dan barang sangat mulus sesuai deskripsi!'),
(1, 4, 5, 'Responnya cepat, barang dipacking rapi, recommended seller buat anak kos.'),
(2, 4, 4, 'Sepatunya wangi dan bersih, respon chat katingnya super kilat.'),
(2, 3, 4, 'Barang sesuai deskripsi, hanya saja pengiriman agak lama karena lagi UAS.');
-- =========================================================
-- TAMBAHAN: Fitur Keranjang Belanja (Cart)
-- Hanya untuk barang tipe 'biasa' (barang lelang checkout langsung di halaman detail)
-- =========================================================
CREATE TABLE IF NOT EXISTS cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unik_cart (user_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
