<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Jalankan auto-approve retur yang sudah lewat 2 jam tanpa respon penjual
autoApproveExpiredReturns($pdo);

$myId = $_SESSION['user_id'];
$myRole = $_SESSION['role'];
$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $ostmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $ostmt->execute([$orderId]);
    $order = $ostmt->fetch();

    if ($order) {
        // PEMBELI: konfirmasi terima barang -> dana cair ke penjual
        if (isset($_POST['konfirmasi_terima']) && $order['buyer_id'] == $myId && $order['status'] === 'dikirim') {
            $up = $pdo->prepare("UPDATE orders SET status = 'selesai', dana_dicairkan = 1 WHERE id = ?");
            $up->execute([$orderId]);
            $msg = "✅ Konfirmasi diterima. Dana RekBer otomatis dicairkan ke rekening penjual. Jangan lupa beri ulasan toko ya!";
        }

        // PEMBELI: konfirmasi langsung jika penjual belum update status (anggap COD/diterima langsung dari menunggu_kirim)
        if (isset($_POST['konfirmasi_terima']) && $order['buyer_id'] == $myId && $order['status'] === 'menunggu_kirim') {
            $up = $pdo->prepare("UPDATE orders SET status = 'selesai', dana_dicairkan = 1 WHERE id = ?");
            $up->execute([$orderId]);
            $msg = "✅ Konfirmasi diterima. Dana RekBer otomatis dicairkan ke rekening penjual. Jangan lupa beri ulasan toko ya!";
        }

        // PEMBELI: ajukan retur (sebelum atau sesudah dikirim, sebelum dana cair)
        if (isset($_POST['ajukan_retur']) && $order['buyer_id'] == $myId && in_array($order['status'], ['menunggu_kirim', 'dikirim'])) {
            $alasan = trim($_POST['alasan_retur'] ?? '');
            if ($alasan === '') {
                $msg = "Alasan retur wajib diisi."; $msgType = 'error';
            } else {
                $up = $pdo->prepare("UPDATE orders SET status = 'retur_diajukan', alasan_retur = ? WHERE id = ?");
                $up->execute([$alasan, $orderId]);
                $msg = "📦 Pengajuan retur dikirim ke penjual. Dana masih ditahan aman di RekBer sampai penjual merespons.";
            }
        }

        // PENJUAL: tandai barang sudah dikirim
        if (isset($_POST['tandai_dikirim']) && $order['seller_id'] == $myId && $order['status'] === 'menunggu_kirim') {
            $up = $pdo->prepare("UPDATE orders SET status = 'dikirim' WHERE id = ?");
            $up->execute([$orderId]);
            $msg = "📮 Status pesanan ditandai sudah dikirim / siap diambil pembeli.";
        }

        // PENJUAL: setujui retur -> dana balik ke pembeli (tidak dicairkan ke penjual), barang kembali tersedia
        if (isset($_POST['setujui_retur']) && $order['seller_id'] == $myId && $order['status'] === 'retur_diajukan') {
            $up = $pdo->prepare("UPDATE orders SET status = 'retur_disetujui' WHERE id = ?");
            $up->execute([$orderId]);
            $upProd = $pdo->prepare("UPDATE products SET status = 'tersedia' WHERE id = ?");
            $upProd->execute([$order['product_id']]);
            $msg = "🔄 Retur disetujui. Dana dikembalikan penuh ke pembeli, barang dikembalikan ke etalase.";
        }

        // PENJUAL: tolak retur dengan catatan
        if (isset($_POST['tolak_retur']) && $order['seller_id'] == $myId && $order['status'] === 'retur_diajukan') {
            $catatan = trim($_POST['catatan_penjual'] ?? '');
            $up = $pdo->prepare("UPDATE orders SET status = 'retur_ditolak', catatan_penjual = ? WHERE id = ?");
            $up->execute([$catatan, $orderId]);
            $msg = "Retur ditolak dengan catatan dari penjual. Dana tetap ditahan, dapat dikoordinasikan lebih lanjut via chat.";
        }

        // PEMBELI: kirim ulasan toko setelah selesai
        if (isset($_POST['kirim_ulasan']) && $order['buyer_id'] == $myId && $order['status'] === 'selesai') {
            $cekRev = $pdo->prepare("SELECT id FROM seller_reviews WHERE order_id = ?");
            $cekRev->execute([$orderId]);
            if (!$cekRev->fetch()) {
                $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
                $ulasan = trim($_POST['ulasan'] ?? '');
                if ($ulasan !== '') {
                    $insRev = $pdo->prepare("INSERT INTO seller_reviews (seller_id, buyer_id, order_id, rating, ulasan) VALUES (?, ?, ?, ?, ?)");
                    $insRev->execute([$order['seller_id'], $myId, $orderId, $rating, $ulasan]);
                    $msg = "⭐ Terima kasih! Ulasan toko berhasil dikirim.";
                }
            }
        }
    }
}

if ($myRole === 'pembeli') {
    $stmt = $pdo->prepare("SELECT o.*, p.nama_produk, p.gambar, u.nama AS nama_penjual,
        (SELECT COUNT(*) FROM seller_reviews WHERE order_id = o.id) AS sudah_review
        FROM orders o JOIN products p ON o.product_id = p.id JOIN users u ON o.seller_id = u.id
        WHERE o.buyer_id = ? ORDER BY o.id DESC");
    $stmt->execute([$myId]);
} else {
    $stmt = $pdo->prepare("SELECT o.*, p.nama_produk, p.gambar, u.nama AS nama_pembeli
        FROM orders o JOIN products p ON o.product_id = p.id JOIN users u ON o.buyer_id = u.id
        WHERE o.seller_id = ? ORDER BY o.id DESC");
    $stmt->execute([$myId]);
}
$orders = $stmt->fetchAll();

$statusLabel = [
    'menunggu_kirim' => 'Menunggu Dikirim',
    'dikirim' => 'Sedang Dikirim',
    'selesai' => 'Selesai - Dana Cair',
    'retur_diajukan' => 'Retur Diajukan',
    'retur_disetujui' => 'Retur Disetujui',
    'retur_ditolak' => 'Retur Ditolak',
    'dibatalkan' => 'Dibatalkan',
];

include 'header.php';
?>
    <main class="container" style="padding-top: 2rem; padding-bottom: 4rem; max-width: 800px;">
        <h2 style="font-weight:800; margin-bottom: 0.4rem;"><i class="fa-solid fa-receipt"></i> Pesanan Saya</h2>
        <p style="color:#64748B; font-size:0.85rem; margin-bottom:1.5rem;">
            <?= $myRole === 'pembeli' ? 'Daftar transaksi RekBer kamu sebagai pembeli.' : 'Daftar pesanan masuk dari pembeli atas barang dagangan kamu.' ?>
        </p>

        <?php if ($msg): ?>
            <div style="background: <?= $msgType==='error' ? '#FFF1F2' : '#ECFDF5' ?>; color: <?= $msgType==='error' ? '#9F1239' : '#065F46' ?>; padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; font-weight: bold;">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <?php if (count($orders) === 0): ?>
            <p style="color:#64748B; font-weight:600;">Belum ada transaksi.</p>
        <?php endif; ?>

        <?php foreach ($orders as $o): ?>
            <div class="order-card">
                <div class="order-card-top">
                    <div>
                        <h3 style="font-size:1rem; margin-bottom:0.3rem;"><?= htmlspecialchars($o['nama_produk']) ?></h3>
                        <small style="color:#64748B;">
                            <?= $myRole === 'pembeli' ? 'Penjual: ' . htmlspecialchars($o['nama_penjual']) : 'Pembeli: ' . htmlspecialchars($o['nama_pembeli']) ?>
                        </small>
                        <div style="font-weight:800; color:var(--primary); margin-top:0.4rem;"><?= formatRupiah($o['harga_total']) ?></div>
                    </div>
                    <span class="status-pill <?= $o['status'] ?>"><?= $statusLabel[$o['status']] ?></span>
                </div>

                <?php if ($o['status'] === 'retur_diajukan'): ?>
                    <div class="escrow-note" style="margin-top:0.8rem;"><i class="fa-solid fa-triangle-exclamation"></i> Alasan retur: "<?= htmlspecialchars($o['alasan_retur']) ?>"</div>
                    <?php
                        $batasWaktu = strtotime($o['updated_at']) + (2 * 3600);
                        $sisaDetik = $batasWaktu - time();
                    ?>
                    <?php if ($myRole === 'penjual' && $sisaDetik > 0): ?>
                        <div class="escrow-note" style="margin-top:0.5rem; background:#FFF7ED; border-color:#F59E0B;">
                            <i class="fa-solid fa-hourglass-half"></i> Segera respon! Jika tidak ditindaklanjuti dalam <span class="js-retur-countdown" data-deadline="<?= $batasWaktu * 1000 ?>"><?= gmdate("H:i:s", $sisaDetik) ?></span>, retur akan <strong>otomatis disetujui sistem</strong> dan dana balik ke pembeli.
                        </div>
                    <?php elseif ($myRole === 'pembeli'): ?>
                        <div class="escrow-note" style="margin-top:0.5rem;">
                            <i class="fa-solid fa-shield-halved"></i> Menunggu respon penjual. Jika dalam 2 jam penjual tidak menanggapi, retur otomatis disetujui sistem dan dana balik ke kamu.
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($o['status'] === 'retur_ditolak' && !empty($o['catatan_penjual'])): ?>
                    <div class="escrow-note" style="margin-top:0.8rem;"><i class="fa-solid fa-comment"></i> Catatan penjual: "<?= htmlspecialchars($o['catatan_penjual']) ?>"</div>
                <?php endif; ?>
                <?php if ($o['status'] === 'retur_disetujui' && strpos((string)$o['catatan_penjual'], 'otomatis oleh sistem') !== false): ?>
                    <div class="escrow-note" style="margin-top:0.8rem; background:#FFF7ED; border-color:#F59E0B;"><i class="fa-solid fa-robot"></i> <?= htmlspecialchars($o['catatan_penjual']) ?></div>
                <?php endif; ?>

                <div class="order-actions">
                    <?php if ($myRole === 'pembeli'): ?>
                        <?php if (in_array($o['status'], ['menunggu_kirim','dikirim'])): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <button type="submit" name="konfirmasi_terima" class="btn-outline-sm">✅ Konfirmasi Barang Diterima</button>
                            </form>
                            <button type="button" class="btn-danger-sm" onclick="document.getElementById('retur-<?= $o['id'] ?>').classList.toggle('hidden')">↩️ Ajukan Retur</button>
                        <?php endif; ?>
                        <?php if ($o['status'] === 'selesai' && !$o['sudah_review']): ?>
                            <button type="button" class="btn-outline-sm" onclick="document.getElementById('review-<?= $o['id'] ?>').classList.toggle('hidden')">⭐ Beri Ulasan Toko</button>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($o['status'] === 'menunggu_kirim'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <button type="submit" name="tandai_dikirim" class="btn-outline-sm">📮 Tandai Sudah Dikirim</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($o['status'] === 'retur_diajukan'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <button type="submit" name="setujui_retur" class="btn-outline-sm">✅ Setujui Retur</button>
                            </form>
                            <button type="button" class="btn-danger-sm" onclick="document.getElementById('tolak-<?= $o['id'] ?>').classList.toggle('hidden')">❌ Tolak Retur</button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if ($myRole === 'pembeli'): ?>
                <form method="POST" id="retur-<?= $o['id'] ?>" class="hidden mt-2">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <div class="input-wrapper">
                        <label>Jelaskan alasan barang tidak sesuai deskripsi</label>
                        <textarea name="alasan_retur" rows="2" required></textarea>
                    </div>
                    <button type="submit" name="ajukan_retur" class="btn-indigo">Kirim Pengajuan Retur</button>
                </form>
                <form method="POST" id="review-<?= $o['id'] ?>" class="hidden mt-2">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <div class="input-wrapper">
                        <label>Rating Toko (1-5)</label>
                        <select name="rating">
                            <option value="5">5 - Sangat Puas</option>
                            <option value="4">4 - Puas</option>
                            <option value="3">3 - Cukup</option>
                            <option value="2">2 - Kurang</option>
                            <option value="1">1 - Buruk</option>
                        </select>
                    </div>
                    <div class="input-wrapper">
                        <label>Ulasan</label>
                        <textarea name="ulasan" rows="2" required></textarea>
                    </div>
                    <button type="submit" name="kirim_ulasan" class="btn-indigo">Kirim Ulasan</button>
                </form>
                <?php else: ?>
                <form method="POST" id="tolak-<?= $o['id'] ?>" class="hidden mt-2">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <div class="input-wrapper">
                        <label>Catatan penolakan retur</label>
                        <textarea name="catatan_penjual" rows="2" required></textarea>
                    </div>
                    <button type="submit" name="tolak_retur" class="btn-indigo">Kirim Penolakan</button>
                </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </main>

    <script>
    function tickReturCountdown() {
        document.querySelectorAll('.js-retur-countdown').forEach(function(el) {
            var deadline = parseInt(el.dataset.deadline, 10);
            var diff = deadline - new Date().getTime();
            if (diff <= 0) { el.textContent = '00:00:00'; location.reload(); return; }
            var h = Math.floor(diff / 3600000);
            var m = Math.floor((diff % 3600000) / 60000);
            var s = Math.floor((diff % 60000) / 1000);
            el.textContent = (h<10?'0':'')+h + ':' + (m<10?'0':'')+m + ':' + (s<10?'0':'')+s;
        });
    }
    tickReturCountdown();
    setInterval(tickReturCountdown, 1000);
    </script>
<?php include 'footer.php'; ?>