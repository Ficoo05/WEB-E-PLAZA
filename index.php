<?php
require_once 'config.php';
include 'header.php';

// Ambil Kategori dari Database untuk filter tab slider
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

// Tangkap filter kategori & pencarian yang aktif
$catFilter = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Query relasi data barang dengan data identitas mahasiswa (penjual)
$sql = "SELECT p.*, u.nama AS nama_penjual, u.prodi, u.id AS seller_id FROM products p JOIN users u ON p.user_id = u.id WHERE p.status = 'tersedia'";
$params = [];

if ($catFilter > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $catFilter;
}
if (!empty($search)) {
    $sql .= " AND (p.nama_produk LIKE ? OR p.deskripsi LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

    <header class="hero">
        <div class="hero-container">
            <div class="hero-text">
                <div class="hero-tag">🚀 Solusi Praktis Kelompok 5 SI UMS</div>
                <h1>Beli Perlengkapan Kos <br><span class="gradient-text">Tanpa Drama Ongkir.</span></h1>
                <p>Platform marketplace tertutup khusus internal mahasiswa Universitas Muhammadiyah Surakarta. Kakak tingkat bisa jual cepat saat kelulusan, mahasiswa baru dapat barang murah dengan sistem RekBer aman.</p>
            </div>
            <div class="hero-visual">
                <div class="bento-card-mockup">
                    <img src="uploads/1782067940_6a3832e43baec.png" alt="Mockup">
                    <div class="mockup-details">
                        <span class="badge-lelang-live">🔥 Lelang Berakhir 24 Jam</span>
                        <h3>Kipas Angin Miyako</h3>
                        <h4>Bid Terkini : Rp 55.000</h4>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="container">
        <div class="content-header">
            <h2>🛒 Katalog Barang Kos</h2>
            <div class="filter-tabs">
                <a href="index.php" class="tab-btn <?= $catFilter === 0 ? 'active' : '' ?>">Semua Barang</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="index.php?cat=<?= $cat['id'] ?>" class="tab-btn <?= $catFilter === $cat['id'] ? 'active' : '' ?>">
                        <i class="fa-solid <?= $cat['ikon'] ?>"></i> <?= htmlspecialchars($cat['nama_kategori']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="product-grid">
            <?php if (count($products) === 0): ?>
                <p style="grid-column: 1/-1; text-align:center; color:#64748B; padding:40px; font-weight:600;">⚠️ Barang tidak ditemukan di katalog E-Plaza.</p>
            <?php endif; ?>

            <?php $delay = 0; ?>
            <?php foreach ($products as $prod): ?>
                <div class="card-product-cell" style="animation-delay: <?= $delay ?>s;">
                <a href="detail.php?id=<?= $prod['id'] ?>" class="card-product">
                    <?php 
                    $srcGambar = (strpos($prod['gambar'], 'http') === 0) ? $prod['gambar'] : 'uploads/' . $prod['gambar'];
                    ?>
                    <div class="card-img-wrap">
                        <img src="<?= htmlspecialchars($srcGambar) ?>" class="card-img" alt="Produk" onerror="this.onerror=null; this.src='https://placehold.co/400x400/F5F5F5/AAAAAA?text=Foto+Belum+Ada';">
                    </div>
                    <span class="tag-method <?= $prod['tipe'] === 'lelang' ? 'auction' : '' ?>">
                        <?= $prod['tipe'] === 'lelang' ? '🔥 Lelang 24 Jam' : 'Beli Pas' ?>
                    </span>
                    <h3><?= htmlspecialchars($prod['nama_produk']) ?></h3>
                    <div style="font-size: 0.85rem; color: #64748B; margin-top: 4px; font-weight:600;">👤 <?= htmlspecialchars($prod['nama_penjual']) ?></div>
                    <?php $rate = getSellerRating($pdo, $prod['seller_id']); ?>
                    <div class="seller-rating-mini" style="padding:0 0.8rem;">
                        <?php if ($rate['total'] > 0): ?>
                            <i class="fa-solid fa-star"></i> <?= number_format($rate['avg_rating'], 1) ?> (<?= $rate['total'] ?> ulasan toko)
                        <?php else: ?>
                            <i class="fa-regular fa-star"></i> Toko baru, belum ada ulasan
                        <?php endif; ?>
                    </div>
                    <?php if ($prod['tipe'] === 'lelang' && !empty(($prod['auction_end'] ?? null)) && !isLelangBerakhir(($prod['auction_end'] ?? null))): ?>
                        <div style="padding:0.3rem 0.8rem 0;">
                            <span class="countdown-badge"><i class="fa-regular fa-clock"></i> <span class="js-countdown" data-end="<?= htmlspecialchars(($prod['auction_end'] ?? '')) ?>">24 Jam</span></span>
                        </div>
                    <?php elseif ($prod['tipe'] === 'lelang' && isLelangBerakhir(($prod['auction_end'] ?? null))): ?>
                        <div style="padding:0.3rem 0.8rem 0;">
                            <span class="countdown-badge" style="background:#94A3B8;">Lelang Ditutup</span>
                        </div>
                    <?php endif; ?>
                    <div class="price-tag">
                        <span style="font-size:0.75rem; font-weight:normal; color:#64748B;">
                            <?= $prod['tipe'] === 'lelang' ? 'Bid Terkini: ' : '' ?>
                        </span>
                        <?= formatRupiah($prod['harga_sekarang']) ?>
                    </div>
                </a>
                <?php if ($prod['tipe'] === 'biasa' && isset($_SESSION['user_id']) && $_SESSION['role'] === 'pembeli'): ?>
                    <form action="cart_add.php" method="POST">
                        <input type="hidden" name="product_id" value="<?= $prod['id'] ?>">
                        <input type="hidden" name="redirect" value="index.php<?= $catFilter ? '?cat='.$catFilter : '' ?>">
                        <button type="submit" class="btn-outline-sm cart-quick-add" style="width:100%;"><i class="fa-solid fa-cart-plus"></i> Tambah ke Keranjang</button>
                    </form>
                <?php endif; ?>
                </div>
                <?php $delay += 0.1; ?>
            <?php endforeach; ?>
        </div>
    </main>

    <script>
    function tickCountdowns() {
        document.querySelectorAll('.js-countdown').forEach(function(el) {
            var end = new Date(el.dataset.end.replace(' ', 'T')).getTime();
            var now = new Date().getTime();
            var diff = end - now;
            if (diff <= 0) { el.textContent = 'Berakhir'; return; }
            var h = Math.floor(diff / 3600000);
            var m = Math.floor((diff % 3600000) / 60000);
            var s = Math.floor((diff % 60000) / 1000);
            el.textContent = (h<10?'0':'')+h + ':' + (m<10?'0':'')+m + ':' + (s<10?'0':'')+s;
        });
    }
    tickCountdowns();
    setInterval(tickCountdowns, 1000);
    </script>

<?php include 'footer.php'; ?>