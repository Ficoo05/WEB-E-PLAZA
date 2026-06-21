<?php
require_once 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT p.*, u.nama AS nama_penjual, u.nim, u.prodi, u.id AS seller_id FROM products p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    die("Barang tidak ditemukan di sistem database!");
}

$revStmt = $pdo->prepare("SELECT r.*, u.nama AS nama_pembeli FROM seller_reviews r JOIN users u ON r.buyer_id = u.id WHERE r.seller_id = ? ORDER BY r.id DESC");
$revStmt->execute([$produk['seller_id']]);
$reviews = $revStmt->fetchAll();
$sellerRate = getSellerRating($pdo, $produk['seller_id']);

$lelangBerakhir = $produk['tipe'] === 'lelang' && isLelangBerakhir(($produk['auction_end'] ?? null));

$error_msg = '';
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] !== 'pembeli') {
        $error_msg = "Aksi Ditolak! Hanya akun Pembeli (Maba) yang berhak melakukan bidding atau checkout barang.";
    } else {
        // A. BIDDING LELANG (hanya jika belum 24 jam)
        if (isset($_POST['kirim_bid'])) {
            if ($lelangBerakhir) {
                $error_msg = "Lelang barang ini sudah ditutup karena sudah melewati batas waktu 24 jam.";
            } else {
                $nominal_bid = (int)$_POST['nominal_bid'];
                $minimal_bid_baru = $produk['harga_sekarang'] + 5000;

                if ($nominal_bid >= $minimal_bid_baru) {
                    $upBarang = $pdo->prepare("UPDATE products SET harga_sekarang = ? WHERE id = ?");
                    $upBarang->execute([$nominal_bid, $id]);

                    $inBidLog = $pdo->prepare("INSERT INTO bids (product_id, user_id, jumlah_bid) VALUES (?, ?, ?)");
                    $inBidLog->execute([$id, $_SESSION['user_id'], $nominal_bid]);

                    $success_msg = "🔥 Fantastis! Penawaran bid Anda sebesar " . formatRupiah($nominal_bid) . " berhasil dimasukkan sebagai rekor tertinggi sementara.";
                    $produk['harga_sekarang'] = $nominal_bid;
                } else {
                    $error_msg = "Tawaran Gagal! Minimal penawaran baru wajib lebih besar atau sama dengan: " . formatRupiah($minimal_bid_baru);
                }
            }
        }

        // B. CHECKOUT -> Dana dikunci RekBer (TIDAK langsung masuk ke penjual)
        if (isset($_POST['checkout_rekber'])) {
            if ($produk['status'] === 'terjual') {
                $error_msg = "Barang ini baru saja diambil pembeli lain.";
            } elseif ($produk['tipe'] === 'lelang' && !$lelangBerakhir) {
                $error_msg = "Barang lelang hanya bisa di-checkout setelah masa lelang 24 jam berakhir.";
            } else {
                $upStatus = $pdo->prepare("UPDATE products SET status = 'terjual' WHERE id = ?");
                $upStatus->execute([$id]);

                $inOrder = $pdo->prepare("INSERT INTO orders (product_id, buyer_id, seller_id, harga_total, status) VALUES (?, ?, ?, ?, 'menunggu_kirim')");
                $inOrder->execute([$id, $_SESSION['user_id'], $produk['seller_id'], $produk['harga_sekarang']]);

                $success_msg = "✅ DANA DIKUNCI AMAN DI REKBER E-PLAZA! Senilai " . formatRupiah($produk['harga_sekarang']) . ". Dana TIDAK langsung masuk ke penjual — akan otomatis cair setelah Anda konfirmasi barang diterima sesuai deskripsi. Pantau statusnya di menu Pesanan Saya.";
                $produk['status'] = 'terjual';
            }
        }
    }
}

// Buat / ambil thread chat dengan penjual
$chatId = null;
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'pembeli' && $_SESSION['user_id'] != $produk['seller_id']) {
    $cek = $pdo->prepare("SELECT id FROM chats WHERE product_id = ? AND buyer_id = ?");
    $cek->execute([$id, $_SESSION['user_id']]);
    $existing = $cek->fetch();
    if ($existing) {
        $chatId = $existing['id'];
    }
}

include 'header.php';
?>

    <main class="container" style="padding-top: 2rem;">
        <a href="index.php" style="display:inline-block; margin-bottom: 1.5rem; color: var(--primary); text-decoration: none; font-weight: 700;">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Etalase
        </a>

        <?php if (!empty($success_msg)): ?>
            <div style="background: #ECFDF5; color: #065F46; padding: 1.2rem; border-radius: 16px; margin-bottom: 1.5rem; font-weight: bold; border-left: 6px solid #10B981;">
                <?= $success_msg ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error_msg)): ?>
            <div style="background: #FFF1F2; color: #9F1239; padding: 1.2rem; border-radius: 16px; margin-bottom: 1.5rem; font-weight: bold; border-left: 6px solid #F43F5E;">
                <?= $error_msg ?>
            </div>
        <?php endif; ?>

        <div class="detail-grid">
            <div class="main-img-box">
                <?php $srcGambar = (strpos($produk['gambar'], 'http') === 0) ? $produk['gambar'] : 'uploads/' . $produk['gambar']; ?>
                <img src="<?= htmlspecialchars($srcGambar) ?>" alt="Foto Barang" onerror="this.onerror=null; this.src='https://placehold.co/600x600/F5F5F5/AAAAAA?text=Foto+Belum+Ada';">
            </div>
            
            <div class="detail-content">
                <div class="shop-badge-row" style="display:flex; align-items:center; gap:0.7rem; flex-wrap:wrap;">
                    <span class="shop-name">
                        <i class="fa-solid fa-user-graduate"></i> 
                        <strong><?= htmlspecialchars($produk['nama_penjual']) ?></strong> (NIM: <?= htmlspecialchars($produk['nim']) ?> - Prodi: <?= htmlspecialchars($produk['prodi']) ?>)
                    </span>
                    <span class="seller-rating-mini">
                        <?php if ($sellerRate['total'] > 0): ?>
                            <i class="fa-solid fa-star"></i> <?= number_format($sellerRate['avg_rating'], 1) ?>/5 dari <?= $sellerRate['total'] ?> ulasan toko
                        <?php else: ?>
                            <i class="fa-regular fa-star"></i> Toko baru
                        <?php endif; ?>
                    </span>
                    <?php if ($chatId): ?>
                        <a href="chat.php?id=<?= $chatId ?>" class="btn-outline-sm"><i class="fa-solid fa-comment-dots"></i> Chat Penjual</a>
                    <?php elseif (isset($_SESSION['user_id']) && $_SESSION['role'] === 'pembeli' && $_SESSION['user_id'] != $produk['seller_id']): ?>
                        <a href="chat.php?start_product=<?= $produk['id'] ?>" class="btn-outline-sm"><i class="fa-solid fa-comment-dots"></i> Chat Penjual</a>
                    <?php endif; ?>
                </div>
                <h2><?= htmlspecialchars($produk['nama_produk']) ?></h2>
                <p class="product-description"><?= htmlspecialchars($produk['deskripsi']) ?></p>
                
                <div class="price-container">
                    <span><?= $produk['tipe'] === 'lelang' ? 'Bid Tertinggi Saat Ini:' : 'Harga Pas RekBer:' ?></span>
                    <h3><?= formatRupiah($produk['harga_sekarang']) ?></h3>
                    <?php if ($produk['tipe'] === 'lelang'): ?>
                        <div style="margin-top:0.6rem;">
                            <?php if ($lelangBerakhir): ?>
                                <span class="countdown-badge" style="background:#94A3B8;">Lelang Telah Ditutup (24 Jam)</span>
                            <?php else: ?>
                                <span class="countdown-badge"><i class="fa-regular fa-clock"></i> Sisa waktu:
                                <span class="countdown-timer js-countdown-detail" data-end="<?= htmlspecialchars(($produk['auction_end'] ?? '')) ?>">24:00:00</span></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($produk['status'] === 'terjual'): ?>
                    <div class="warning-notice" style="background:#E2E8F0; color:#475569;">
                        <i class="fa-solid fa-circle-check"></i> Barang ini sudah diambil pembeli lain via transaksi RekBer E-Plaza.
                    </div>
                <?php elseif (!isset($_SESSION['user_id'])): ?>
                    <div class="warning-notice">
                        <i class="fa-solid fa-circle-exclamation"></i> 
                        <span>Anda dalam Mode Tamu. Silakan login menggunakan akun Pembeli untuk bertransaksi / bidding lelang.</span>
                    </div>
                <?php else: ?>
                    <?php if ($produk['tipe'] === 'lelang'): ?>
                        <?php if (!$lelangBerakhir): ?>
                            <div class="lelang-box">
                                <h4 style="margin-bottom: 8px;"><i class="fa-solid fa-gavel"></i> Masukkan Penawaran Anda</h4>
                                <p style="font-size:0.8rem; color:#64748B; margin-bottom:12px;">Minimal kelipatan kenaikan bid baru adalah +Rp 5.000. Lelang otomatis ditutup 24 jam sejak diunggah.</p>
                                <form action="" method="POST" style="display: flex; gap: 10px;">
                                    <input type="number" name="nominal_bid" placeholder="Min: <?= $produk['harga_sekarang'] + 5000 ?>" required>
                                    <button type="submit" name="kirim_bid" class="btn-indigo">Kirim Bid</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="lelang-ended-notice" style="margin-bottom:1rem;">
                                <i class="fa-solid fa-flag-checkered"></i> Lelang sudah berakhir. Penawar dengan bid tertinggi berhak checkout barang ini via RekBer.
                            </div>
                            <form action="" method="POST">
                                <button type="submit" name="checkout_rekber" class="btn-indigo-full">Checkout Pemenang Lelang via RekBer</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <form action="" method="POST" style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                            <button type="submit" name="checkout_rekber" class="btn-indigo-full" style="flex:1;">Beli via RekBer Tidak Langsung</button>
                        </form>
                        <?php if ($_SESSION['role'] === 'pembeli'): ?>
                            <form action="cart_add.php" method="POST" style="margin-top:0.6rem;">
                                <input type="hidden" name="product_id" value="<?= $produk['id'] ?>">
                                <input type="hidden" name="redirect" value="detail.php?id=<?= $produk['id'] ?>">
                                <button type="submit" class="btn-outline-sm" style="width:100%; padding:0.8rem;"><i class="fa-solid fa-cart-plus"></i> Simpan ke Keranjang (Beli Nanti)</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                    <div class="escrow-note">
                        <i class="fa-solid fa-shield-halved"></i> Dana pembayaranmu akan ditahan aman oleh sistem RekBer E-Plaza dan TIDAK langsung diteruskan ke penjual. Dana baru dicairkan setelah kamu konfirmasi "Barang Diterima Sesuai" di menu Pesanan Saya. Jika barang tidak sesuai deskripsi, kamu bisa mengajukan Retur sebelum konfirmasi.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="reviews-section">
            <h3 style="font-weight: 800; margin-bottom: 0.3rem;">⭐ Ulasan Toko Penjual: <?= htmlspecialchars($produk['nama_penjual']) ?></h3>
            <p style="font-size:0.82rem; color:#64748B; margin-bottom:1.5rem;">Ulasan diberikan untuk reputasi toko/penjual secara keseluruhan, karena setiap barang bekas yang dijual bersifat unik (hanya 1 stok).</p>
            <?php if (count($reviews) === 0): ?>
                <p style="color: #64748B; font-weight: 600;">Penjual ini belum memiliki riwayat ulasan dari pembeli.</p>
            <?php endif; ?>

            <?php foreach ($reviews as $rev): ?>
                <div class="review-card">
                    <div class="stars">
                        <?php for ($i = 1; $i <= $rev['rating']; $i++): ?>
                            <i class="fa-solid fa-star"></i>
                        <?php endfor; ?>
                    </div>
                    <p style="font-size: 0.95rem; font-weight: 600; color: var(--dark); margin-bottom: 0.3rem;">"<?= htmlspecialchars($rev['ulasan']) ?>"</p>
                    <small style="color: #94A3B8;">Oleh Pembeli: <strong><?= htmlspecialchars($rev['nama_pembeli']) ?></strong> — Pada tanggal: <?= $rev['created_at'] ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <script>
    function tickDetailCountdown() {
        var el = document.querySelector('.js-countdown-detail');
        if (!el) return;
        var end = new Date(el.dataset.end.replace(' ', 'T')).getTime();
        var diff = end - new Date().getTime();
        if (diff <= 0) { el.textContent = '00:00:00'; location.reload(); return; }
        var h = Math.floor(diff / 3600000);
        var m = Math.floor((diff % 3600000) / 60000);
        var s = Math.floor((diff % 60000) / 1000);
        el.textContent = (h<10?'0':'')+h + ':' + (m<10?'0':'')+m + ':' + (s<10?'0':'')+s;
    }
    tickDetailCountdown();
    setInterval(tickDetailCountdown, 1000);
    </script>

<?php include 'footer.php'; ?>
