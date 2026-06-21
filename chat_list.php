<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$myId = $_SESSION['user_id'];

$listStmt = $pdo->prepare("SELECT c.id, p.nama_produk, p.gambar,
    (CASE WHEN c.buyer_id = ? THEN u2.nama ELSE u1.nama END) AS lawan_nama,
    (SELECT isi FROM messages WHERE chat_id = c.id ORDER BY created_at DESC LIMIT 1) AS last_msg
    FROM chats c
    JOIN products p ON c.product_id = p.id
    JOIN users u1 ON c.buyer_id = u1.id
    JOIN users u2 ON c.seller_id = u2.id
    WHERE c.buyer_id = ? OR c.seller_id = ?
    ORDER BY c.id DESC");
$listStmt->execute([$myId, $myId, $myId]);
$chatList = $listStmt->fetchAll();

include 'header.php';
?>
    <main class="container" style="padding-top: 2rem; padding-bottom: 4rem; max-width: 700px;">
        <h2 style="font-weight:800; margin-bottom:1.2rem;"><i class="fa-solid fa-comment-dots"></i> Daftar Chat Saya</h2>
        <div class="chat-list" style="width:100%;">
            <?php if (count($chatList) === 0): ?>
                <div class="empty-chat-state">Belum ada percakapan. Buka halaman detail barang dan klik "Chat Penjual" untuk mulai chatting.</div>
            <?php endif; ?>
            <?php foreach ($chatList as $c): ?>
                <a href="chat.php?id=<?= $c['id'] ?>" class="chat-list-item">
                    <strong><?= htmlspecialchars($c['lawan_nama']) ?></strong>
                    <small>Topik: <?= htmlspecialchars($c['nama_produk']) ?></small>
                    <small style="color:var(--primary);"><?= $c['last_msg'] ? htmlspecialchars(mb_strimwidth($c['last_msg'],0,60,'...')) : 'Belum ada pesan' ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    </main>
<?php include 'footer.php'; ?>
