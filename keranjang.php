<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION['role'] !== 'pembeli') {
    header("Location: index.php");
    exit;
}
$myId = $_SESSION['user_id'];
$msg = '';
$msgType = 'success';

// Hapus item dari keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_cart_id'])) {
    $cid = (int)$_POST['hapus_cart_id'];
    $del = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $del->execute([$cid, $myId]);
    $msg = "Barang dihapus dari keranjang.";
}

// Checkout barang yang dicentang -> kunci dana ke RekBer per barang (sama seperti checkout di halaman detail)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_keranjang'])) {
    $selected = $_POST['selected_ids'] ?? [];
    $selected = array_map('intval', $selected);
    $sukses = 0;
    $gagal = [];

    foreach ($selected as $cartId) {
        $stmt = $pdo->prepare("SELECT ci.id AS cart_id, p.* FROM cart_items ci JOIN products p ON ci.product_id = p.id WHERE ci.id = ? AND ci.user_id = ?");
        $stmt->execute([$cartId, $myId]);
        $item = $stmt->fetch();

        if (!$item) continue;

        if ($item['status'] === 'terjual') {
            $gagal[] = $item['nama_produk'] . " (sudah diambil pembeli lain)";
            continue;
        }
        if ($item['tipe'] === 'lelang') {
            $gagal[] = $item['nama_produk'] . " (barang lelang, checkout lewat halaman detail)";
            continue;
        }

        $pdo->beginTransaction();
        $upStatus = $pdo->prepare("UPDATE products SET status = 'terjual' WHERE id = ? AND status = 'tersedia'");
        $upStatus->execute([$item['id']]);

        if ($upStatus->rowCount() > 0) {
            $inOrder = $pdo->prepare("INSERT INTO orders (product_id, buyer_id, seller_id, harga_total, status) VALUES (?, ?, ?, ?, 'menunggu_kirim')");
            $inOrder->execute([$item['id'], $myId, $item['user_id'], $item['harga_sekarang']]);
            $delCart = $pdo->prepare("DELETE FROM cart_items WHERE id = ?");
            $delCart->execute([$cartId]);
            $pdo->commit();
            $sukses++;
        } else {
            $pdo->rollBack();
            $gagal[] = $item['nama_produk'] . " (sudah diambil pembeli lain)";
        }
    }

    if ($sukses > 0) {
        $msg = "✅ $sukses barang berhasil di-checkout, dana dikunci aman di RekBer E-Plaza per item. Pantau di menu Pesanan Saya.";
    }
    if (count($gagal) > 0) {
        $msg .= ($msg ? ' ' : '') . "⚠️ Gagal checkout: " . implode(', ', $gagal) . ".";
        $msgType = $sukses > 0 ? 'success' : 'error';
    }
    if ($sukses === 0 && count($gagal) === 0) {
        $msg = "Pilih minimal satu barang untuk di-checkout.";
        $msgType = 'error';
    }
}

$stmt = $pdo->prepare("SELECT ci.id AS cart_id, p.*, u.nama AS nama_penjual
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE ci.user_id = ?
    ORDER BY ci.id DESC");
$stmt->execute([$myId]);
$items = $stmt->fetchAll();
$totalHarga = 0;
foreach ($items as $it) { $totalHarga += $it['harga_sekarang']; }

include 'header.php';
?>
    <main class="container" style="padding-top: 2rem; padding-bottom: 4rem; max-width: 800px;">
        <h2 style="font-weight:800; margin-bottom: 0.4rem;"><i class="fa-solid fa-cart-shopping"></i> Keranjang Saya</h2>
        <p style="color:#64748B; font-size:0.85rem; margin-bottom:1.5rem;">Barang yang kamu simpan untuk dibeli nanti. Centang barang lalu checkout, dana tetap aman ditahan RekBer per item.</p>

        <?php if ($msg): ?>
            <div style="background: <?= $msgType==='error' ? '#FFF1F2' : '#ECFDF5' ?>; color: <?= $msgType==='error' ? '#9F1239' : '#065F46' ?>; padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; font-weight: bold;">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <?php if (count($items) === 0): ?>
            <p style="color:#64748B; font-weight:600;">Keranjang masih kosong. Yuk jelajahi katalog barang kos di E-Plaza!</p>
            <a href="index.php" class="btn-indigo" style="display:inline-block; margin-top:0.6rem;">Lihat Katalog</a>
        <?php else: ?>
        <form method="POST">
            <?php foreach ($items as $it): ?>
                <?php $srcGambar = (strpos($it['gambar'], 'http') === 0) ? $it['gambar'] : 'uploads/' . $it['gambar']; ?>
                <div class="order-card" style="display:flex; gap:1rem; align-items:center; flex-wrap:wrap;">
                    <input type="checkbox" name="selected_ids[]" value="<?= $it['cart_id'] ?>" style="width:18px; height:18px;" <?= ($it['status']==='terjual' || $it['tipe']==='lelang') ? 'disabled' : 'checked' ?>>
                    <img src="<?= htmlspecialchars($srcGambar) ?>" alt="" style="width:64px; height:64px; object-fit:cover; border-radius:10px; border:1px solid var(--border);" onerror="this.onerror=null; this.src='https://placehold.co/100x100/F5F5F5/AAAAAA?text=No+Img';">
                    <div style="flex:1; min-width:180px;">
                        <a href="detail.php?id=<?= $it['id'] ?>" style="text-decoration:none; color:var(--dark);"><h3 style="font-size:0.95rem; margin-bottom:0.25rem;"><?= htmlspecialchars($it['nama_produk']) ?></h3></a>
                        <small style="color:#64748B;">Penjual: <?= htmlspecialchars($it['nama_penjual']) ?></small>
                        <div style="font-weight:800; color:var(--primary); margin-top:0.3rem;"><?= formatRupiah($it['harga_sekarang']) ?></div>
                        <?php if ($it['status'] === 'terjual'): ?>
                            <small style="color:#F43F5E; font-weight:700;">Sudah terjual, tidak bisa di-checkout</small>
                        <?php elseif ($it['tipe'] === 'lelang'): ?>
                            <small style="color:#F59E0B; font-weight:700;">Barang lelang, checkout via halaman detail</small>
                        <?php endif; ?>
                    </div>
                    <button type="submit" name="hapus_cart_id" value="<?= $it['cart_id'] ?>" formnovalidate class="btn-danger-sm"><i class="fa-solid fa-trash"></i> Hapus</button>
                </div>
            <?php endforeach; ?>

            <div class="order-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                <div>
                    <small style="color:#64748B;">Estimasi Total (barang tercentang dapat berbeda)</small>
                    <div style="font-weight:800; font-size:1.2rem; color:var(--primary);"><?= formatRupiah($totalHarga) ?></div>
                </div>
                <button type="submit" name="checkout_keranjang" class="btn-indigo-full" style="width:auto; padding:0.9rem 2rem;"><i class="fa-solid fa-lock"></i> Checkout via RekBer</button>
            </div>
        </form>
        <?php endif; ?>
    </main>
<?php include 'footer.php'; ?>
