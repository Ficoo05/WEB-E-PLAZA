-- Jalankan file ini saja jika database eplaza_db SUDAH ada sebelumnya
-- dan kamu hanya ingin menambahkan fitur Keranjang tanpa reset ulang data.
USE eplaza_db;

CREATE TABLE IF NOT EXISTS cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unik_cart (user_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
