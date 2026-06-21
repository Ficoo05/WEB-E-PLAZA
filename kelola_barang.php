<?php
require_once 'config.php';

// Hanya penjual yang boleh mengakses panel kelola barang
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penjual') {
    header("Location: index.php");
    exit;
}
$myId = $_SESSION['user_id'];
$msg = '';
$msgType = 'success';

// Hapus barang (hanya jika belum pernah ada transaksi sama sekali, demi keamanan data RekBer)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_id'])) {
    $hapusId = (int)$_POST['hapus_id'];
    $cek = $pdo->prepare("SELECT * FROM products WHERE id = ? AND user_id = ?");
    $cek->execute([$hapusId, $myId]);
    $prod = $cek->fetch();

    if ($prod) {
        $cekOrder = $pdo->prepare("SELECT COUNT(*) AS total FROM orders WHERE product_id = ?");
        $cekOrder->execute([$hapusId]);
        if ($cekOrder->fetch()['total'] > 0) {
            $msg = "Barang tidak bisa dihapus karena sudah memiliki riwayat transaksi/pesanan.";
            $msgType = 'error';
        } else {
            $del = $pdo->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
            $del->execute([$hapusId, $myId]);
            if (!empty($prod['gambar']) && $prod['gambar'] !== 'default.jpg' && file_exists('uploads/' . $prod['gambar'])) {
                @unlink('uploads/' . $prod['gambar']);
            }
            $msg = "🗑️ Barang \"" . htmlspecialchars($prod['nama_produk']) . "\" berhasil dihapus dari etalase.";
        }
    }
}

$stmt = $pdo->prepare("SELECT p.*, c.nama_kategori,
    (SELECT COUNT(*) FROM orders o WHERE o.product_id = p.id) AS total_order
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.user_id = ?
    ORDER BY p.id DESC");
$stmt->execute([$myId]);
$products = $stmt->fetchAll();

include 'header.php';
?>
    <main class="container" style="padding-top: 2rem; padding-bottom: 4rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom: 0.4rem;">
            <h2 style="font-weight:800; margin:0;"><i class="fa-solid fa-store"></i> Kelola Barang Lapakku</h2>
            <a href="tambah_barang.php" class="btn-indigo" style="padding:0.7rem 1.2rem;"><i class="fa-solid fa-plus"></i> Tambah Barang Baru</a>
        </div>
        <p style="color:#64748B; font-size:0.85rem; margin-bottom:1.5rem;">Edit foto, harga, deskripsi, atau hapus barang dagangan kamu di sini.</p>

        <?php if ($msg): ?>
            <div style="background: <?= $msgType==='error' ? '#FFF1F2' : '#ECFDF5' ?>; color: <?= $msgType==='error' ? '#9F1239' : '#065F46' ?>; padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; font-weight: bold;">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <?php if (count($products) === 0): ?>
            <p style="color:#64748B; font-weight:600;">Kamu belum punya barang yang dijual. Yuk buka lapak pertamamu!</p>
        <?php endif; ?>

        <?php foreach ($products as $p): ?>
            <?php $srcGambar = (strpos($p['gambar'], 'http') === 0) ? $p['gambar'] : 'uploads/' . $p['gambar']; ?>
            <div class="order-card" style="display:flex; gap:1rem; align-items:center; flex-wrap:wrap;">
                <img src="<?= htmlspecialchars($srcGambar) ?>" alt="" style="width:72px; height:72px; object-fit:cover; border-radius:10px; border:1px solid var(--border);" onerror="this.onerror=null; this.src='https://placehold.co/100x100/F5F5F5/AAAAAA?text=No+Img';">
                <div style="flex:1; min-width:200px;">
                    <h3 style="font-size:1rem; margin-bottom:0.25rem;"><?= htmlspecialchars($p['nama_produk']) ?></h3>
                    <small style="color:#64748B;">
                        <?= htmlspecialchars($p['nama_kategori']) ?> &middot;
                        <?= $p['tipe'] === 'lelang' ? 'Sistem Lelang' : 'Beli Langsung' ?> &middot;
                        <span class="status-pill <?= $p['status'] === 'terjual' ? 'selesai' : 'menunggu_kirim' ?>"><?= $p['status'] === 'terjual' ? 'Terjual' : 'Tersedia' ?></span>
                    </small>
                    <div style="font-weight:800; color:var(--primary); margin-top:0.3rem;"><?= formatRupiah($p['harga_sekarang']) ?></div>
                </div>
                <div class="order-actions" style="display:flex; gap:0.5rem;">
                    <a href="edit_barang.php?id=<?= $p['id'] ?>" class="btn-outline-sm"><i class="fa-solid fa-pen"></i> Edit</a>
                    <?php if ($p['total_order'] == 0): ?>
                        <button type="button" class="btn-danger-sm" onclick="document.getElementById('hapus-<?= $p['id'] ?>').classList.toggle('hidden')"><i class="fa-solid fa-trash"></i> Hapus</button>
                    <?php else: ?>
                        <span class="btn-danger-sm" style="opacity:0.45; cursor:not-allowed;" title="Tidak bisa dihapus, sudah ada transaksi">Hapus</span>
                    <?php endif; ?>
                </div>
                <?php if ($p['total_order'] == 0): ?>
                <form method="POST" id="hapus-<?= $p['id'] ?>" class="hidden" style="width:100%; margin-top:0.6rem;">
                    <input type="hidden" name="hapus_id" value="<?= $p['id'] ?>">
                    <div class="escrow-note" style="border-color:#F43F5E; background:#FFF1F2; color:#9F1239;">
                        Yakin ingin menghapus barang ini secara permanen?
                        <button type="submit" class="btn-danger-sm" style="margin-left:0.6rem;">Ya, Hapus Permanen</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </main>
<?php include 'footer.php'; ?>
