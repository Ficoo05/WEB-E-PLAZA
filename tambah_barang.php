<?php
require_once 'config.php';

// Validasi Proteksi Keamanan Berkas: Wajib ber-role penjual
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penjual') {
    header("Location: index.php");
    exit;
}

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$error_file = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_produk']);
    $category_id = (int)$_POST['category_id'];
    $harga = (int)$_POST['harga'];
    $tipe = $_POST['tipe'];
    $deskripsi = trim($_POST['deskripsi']);
    
    // Logika Pemrosesan Upload Gambar Fisik Barang Dagangan
    $namaGambarFinal = 'default.jpg';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $fileName = $_FILES['gambar']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        if (in_array($fileExt, $allowedExt)) {
            $namaGambarFinal = time() . '_' . uniqid() . '.' . $fileExt;
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            move_uploaded_file($_FILES['gambar']['tmp_name'], 'uploads/' . $namaGambarFinal);
        } else {
            $error_file = "Format file gambar tidak valid! Gunakan ekstensi JPG, JPEG, atau PNG.";
        }
    }

    if (empty($error_file)) {
        $stmt = $pdo->prepare("INSERT INTO products (user_id, category_id, nama_produk, deskripsi, harga_awal, harga_sekarang, tipe, gambar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $category_id, $nama, $deskripsi, $harga, $harga, $tipe, $namaGambarFinal]);
        
        header("Location: index.php");
        exit;
    }
}

include 'header.php';
?>

    <main class="container" style="max-width: 600px; padding-top: 3rem; padding-bottom: 5rem;">
        <div style="background: white; padding: 2.5rem; border-radius: var(--br); box-shadow: var(--shadow-sm); border: 1px solid #E2E8F0;">
            <h2>Buka Lapak Baru 📦</h2>
            <p style="font-size:0.85rem; color:#64748B; margin-bottom:20px;">Isi kelengkapan data perlengkapan kos yang ingin dijual cepat.</p>
            
            <?php if (!empty($error_file)): ?>
                <div style="color: #9F1239; background: #FFF1F2; padding: 10px; border-radius: 8px; font-weight: bold; margin-bottom: 15px;"><?= $error_file ?></div>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data">
                <div class="input-wrapper">
                    <label>Nama Barang Dagangan</label>
                    <input type="text" name="nama_produk" placeholder="Contoh: Rice Cooker Cosmos 1.2L" required>
                </div>
                <div class="input-wrapper">
                    <label>Kategori</label>
                    <select name="category_id" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="input-wrapper">
                    <label>Harga Jual / Nilai Awal Bid (Rp)</label>
                    <input type="number" name="harga" placeholder="Masukkan angka nominal saja..." required>
                </div>
                <div class="input-wrapper">
                    <label>Metode Penjualan</label>
                    <select name="tipe" required>
                        <option value="biasa">Beli Langsung (Harga Pas via RekBer)</option>
                        <option value="lelang">Sistem Lelang (Bidding Kontestan)</option>
                    </select>
                </div>
                <div class="input-wrapper">
                    <label>Foto Fisik Barang</label>
                    <input type="file" name="gambar" accept="image/*" required>
                </div>
                <div class="input-wrapper">
                    <label>Deskripsi Detail & Kondisi</label>
                    <textarea name="deskripsi" rows="4" placeholder="Jelaskan minus pemakaian atau kelengkapan barang..." required></textarea>
                </div>
                <button type="submit" class="btn-indigo" style="width: 100%; padding: 1rem; margin-top: 1rem;">Publish ke Etalase Kampus</button>
            </form>
        </div>
    </main>

<?php include 'footer.php'; ?>