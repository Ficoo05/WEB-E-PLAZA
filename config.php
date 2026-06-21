<?php
// Mencegah error redirect / login stuck
ob_start(); 

$host = "localhost";
$user = "root";
$pass = "root"; // Password Laragon kamu
$db   = "eplaza_db";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
} catch (PDOException $e) {
    die("Koneksi database Gagal: " . $e->getMessage());
}

// Fungsi global format mata uang
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Fungsi rating rata-rata toko/penjual (berbasis akun, bukan per-barang)
function getSellerRating($pdo, $sellerId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total, AVG(rating) AS avg_rating FROM seller_reviews WHERE seller_id = ?");
    $stmt->execute([$sellerId]);
    return $stmt->fetch();
}

// Cek apakah lelang sudah lewat 24 jam (otomatis tutup, barang ditutup utk bid baru)
function isLelangBerakhir($auctionEnd) {
    if (empty($auctionEnd)) return false;
    return strtotime($auctionEnd) <= time();
}

// Auto-approve retur jika penjual tidak merespon dalam 2 jam sejak retur diajukan
// (updated_at berubah otomatis tiap kali status order di-update, termasuk saat retur_diajukan diset)
function autoApproveExpiredReturns($pdo) {
    $stmt = $pdo->prepare("SELECT id, product_id FROM orders WHERE status = 'retur_diajukan' AND updated_at <= (NOW() - INTERVAL 2 HOUR)");
    $stmt->execute();
    $expired = $stmt->fetchAll();

    foreach ($expired as $row) {
        $up = $pdo->prepare("UPDATE orders SET status = 'retur_disetujui', catatan_penjual = 'Disetujui otomatis oleh sistem karena penjual tidak merespon dalam 2 jam.' WHERE id = ?");
        $up->execute([$row['id']]);

        $upProd = $pdo->prepare("UPDATE products SET status = 'tersedia' WHERE id = ?");
        $upProd->execute([$row['product_id']]);
    }
}
?>