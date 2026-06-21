<?php
require_once 'config.php';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$cssVersion = filemtime(__DIR__ . '/style.css');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Plaza | Marketplace Jual Beli Kampus UMS</title>
    <link rel="stylesheet" href="style.css?v=<?= $cssVersion ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <nav class="navbar">
        <a href="index.php" class="logo-brand">
            <div class="logo-icon"><img src="assets/logo.png" alt="E-Plaza"></div>
            <div class="logo-text">Plaza<span>Kampus</span></div>
        </a>
        
        <form class="search-bar" action="index.php" method="GET">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="search" placeholder="Cari kipas, sepatu compass, helm..." value="<?= htmlspecialchars($search) ?>">
        </form>
        
        <div class="nav-actions">
            <?php if (!isset($_SESSION['user_id'])): ?>
                <div class="status-badge guest"><i class="fa-solid fa-user-secret"></i> Mode Tamu</div>
                <a href="login.php" class="btn-primary-sm">Login</a>
            <?php else: ?>
                <a href="chat_list.php" class="nav-link-icon"><i class="fa-solid fa-comment-dots"></i> Chat</a>
                <?php if ($_SESSION['role'] === 'pembeli'): ?>
                    <?php
                        $cartCount = $pdo->prepare("SELECT COUNT(*) AS total FROM cart_items WHERE user_id = ?");
                        $cartCount->execute([$_SESSION['user_id']]);
                        $cartTotal = $cartCount->fetch()['total'];
                    ?>
                    <a href="keranjang.php" class="nav-link-icon" style="position:relative;">
                        <i class="fa-solid fa-cart-shopping"></i> Keranjang
                        <?php if ($cartTotal > 0): ?>
                            <span style="background:#F43F5E; color:#fff; border-radius:50px; font-size:0.65rem; padding:0.05rem 0.4rem; margin-left:0.1rem;"><?= $cartTotal ?></span>
                        <?php endif; ?>
                    </a>
                <?php else: ?>
                    <a href="kelola_barang.php" class="nav-link-icon"><i class="fa-solid fa-store"></i> Kelola Barang</a>
                <?php endif; ?>
                <a href="pesanan.php" class="nav-link-icon"><i class="fa-solid fa-receipt"></i> Pesanan</a>
                <div class="status-badge member">
                    <span class="role-tag <?= $_SESSION['role'] === 'penjual' ? 'penjual' : '' ?>">
                        <?= $_SESSION['role'] === 'penjual' ? 'Kating Penjual' : 'Maba Pembeli' ?>
                    </span>
                    <span><?= htmlspecialchars($_SESSION['nama']) ?></span>
                </div>
                <a href="logout.php" class="btn-secondary-sm">Logout</a>
            <?php endif; ?>
        </div>
    </nav>
