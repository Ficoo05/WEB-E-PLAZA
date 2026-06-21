<?php
require_once 'config.php';

// Validasi: wajib login sebagai penjual
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'penjual') {
    header("Location: index.php");
    exit;
}
$myId = $_SESSION['user_id'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $myId]);
$produk = $stmt->fetch();

if (!$produk) {
    die("Barang tidak ditemukan atau bukan milik kamu.");
}

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$error_file = '';
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_produk']);
    $category_id = (int)$_POST['category_id'];
    $harga = (int)$_POST['harga'];
    $tipe = $_POST['tipe'];
    $deskripsi = trim($_POST['deskripsi']);

    // Foto bersifat opsional saat edit: jika tidak diunggah ulang, foto lama tetap dipakai
    $namaGambarFinal = $produk['gambar'];
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0 && $_FILES['gambar']['size'] > 0) {
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $fileName = $_FILES['gambar']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (in_array($fileExt, $allowedExt)) {
            $fotoBaru = time() . '_' . uniqid() . '.' . $fileExt;
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            move_uploaded_file($_FILES['gambar']['tmp_name'], 'uploads/' . $fotoBaru);

            // Hapus foto lama supaya tidak menumpuk file sampah
            if (!empty($produk['gambar']) && $produk['gambar'] !== 'default.jpg' && strpos($produk['gambar'], 'http') !== 0 && file_exists('uploads/' . $produk['gambar'])) {
                @unlink('uploads/' . $produk['gambar']);
            }
            $namaGambarFinal = $fotoBaru;
        } else {
            $error_file = "Format file gambar tidak valid! Gunakan ekstensi JPG, JPEG, PNG, atau WEBP.";
        }
    }

    // Barang yang statusnya sudah terjual tidak boleh diubah lagi datanya (jaga integritas riwayat transaksi)
    if ($produk['status'] === 'terjual') {
        $error_file = "Barang ini sudah terjual dan tidak dapat diedit lagi.";
    }

    if (empty($error_file)) {
        $up = $pdo->prepare("UPDATE products SET nama_produk = ?, category_id = ?, deskripsi = ?, harga_sekarang = ?, tipe = ?, gambar = ? WHERE id = ? AND user_id = ?");
        // Catatan: harga_awal tidak diubah agar histori bid lelang tetap konsisten; harga_sekarang yang dipakai tampil ke pembeli
        $up->execute([$nama, $category_id, $deskripsi, $harga, $tipe, $namaGambarFinal, $id, $myId]);

        $produk['nama_produk'] = $nama;
        $produk['category_id'] = $category_id;
        $produk['deskripsi'] = $deskripsi;
        $produk['harga_sekarang'] = $harga;
        $produk['tipe'] = $tipe;
        $produk['gambar'] = $namaGambarFinal;
        $success_msg = "✅ Perubahan barang berhasil disimpan.";
    }
}

include 'header.php';
$srcGambar = (strpos($produk['gambar'], 'http') === 0) ? $produk['gambar'] : 'uploads/' . $produk['gambar'];
?>

    <main class="container" style="max-width: 600px; padding-top: 3rem; padding-bottom: 5rem;">
        <a href="kelola_barang.php" style="display:inline-block; margin-bottom: 1.2rem; color: var(--primary); text-decoration: none; font-weight: 700;">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Kelola Barang
        </a>
        <div style="background: white; padding: 2.5rem; border-radius: var(--br); box-shadow: var(--shadow-sm); border: 1px solid #E2E8F0;">
            <h2>Edit Barang ✏️</h2>
            <p style="font-size:0.85rem; color:#64748B; margin-bottom:20px;">Perbarui foto, harga, deskripsi, kategori, atau metode penjualan barangmu.</p>

            <?php if (!empty($error_file)): ?>
                <div style="color: #9F1239; background: #FFF1F2; padding: 10px; border-radius: 8px; font-weight: bold; margin-bottom: 15px;"><?= htmlspecialchars($error_file) ?></div>
            <?php endif; ?>
            <?php if (!empty($success_msg)): ?>
                <div style="color: #065F46; background: #ECFDF5; padding: 10px; border-radius: 8px; font-weight: bold; margin-bottom: 15px;"><?= $success_msg ?></div>
            <?php endif; ?>

            <?php if ($produk['status'] === 'terjual'): ?>
                <div class="escrow-note" style="border-color:#F43F5E; background:#FFF1F2; color:#9F1239;">Barang ini sudah terjual, data tidak dapat diubah lagi.</div>
            <?php else: ?>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="input-wrapper">
                    <label>Foto Saat Ini</label>
                    <img src="<?= htmlspecialchars($srcGambar) ?>" alt="Foto Barang" style="width:140px; height:140px; object-fit:cover; border-radius:10px; border:1px solid var(--border); margin-bottom:0.6rem;" onerror="this.onerror=null; this.src='https://placehold.co/200x200/F5F5F5/AAAAAA?text=No+Img';">
                </div>
                <div class="input-wrapper">
                    <label>Ganti Foto (kosongkan jika tidak ingin mengubah)</label>
                    <input type="file" name="gambar" accept="image/*">
                </div>
                <div class="input-wrapper">
                    <label>Nama Barang Dagangan</label>
                    <input type="text" name="nama_produk" value="<?= htmlspecialchars($produk['nama_produk']) ?>" required>
                </div>
                <div class="input-wrapper">
                    <label>Kategori</label>
                    <select name="category_id" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $produk['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="input-wrapper">
                    <label>Harga Jual / Bid Saat Ini (Rp)</label>
                    <input type="number" name="harga" value="<?= (int)$produk['harga_sekarang'] ?>" required>
                </div>
                <div class="input-wrapper">
                    <label>Metode Penjualan</label>
                    <select name="tipe" required>
                        <option value="biasa" <?= $produk['tipe'] === 'biasa' ? 'selected' : '' ?>>Beli Langsung (Harga Pas via RekBer)</option>
                        <option value="lelang" <?= $produk['tipe'] === 'lelang' ? 'selected' : '' ?>>Sistem Lelang (Bidding Kontestan)</option>
                    </select>
                </div>
                <div class="input-wrapper">
                    <label>Deskripsi Detail & Kondisi</label>
                    <textarea name="deskripsi" rows="4" required><?= htmlspecialchars($produk['deskripsi']) ?></textarea>
                </div>
                <button type="submit" class="btn-indigo" style="width: 100%; padding: 1rem; margin-top: 1rem;">Simpan Perubahan</button>
            </form>
            <?php endif; ?>
        </div>
    </main>

<?php include 'footer.php'; ?>
