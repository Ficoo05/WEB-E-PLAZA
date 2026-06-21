<?php
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pembeli') {
    header("Location: login.php");
    exit;
}

$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : (isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0);
$redirectTo = $_POST['redirect'] ?? ($_GET['redirect'] ?? 'index.php');

if ($productId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $produk = $stmt->fetch();

    if ($produk && $produk['tipe'] === 'biasa' && $produk['status'] === 'tersedia') {
        $ins = $pdo->prepare("INSERT IGNORE INTO cart_items (user_id, product_id) VALUES (?, ?)");
        $ins->execute([$_SESSION['user_id'], $productId]);
    }
}

header("Location: " . $redirectTo);
exit;
