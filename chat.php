<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$myId = $_SESSION['user_id'];

// Mulai chat baru dari halaman detail produk
if (isset($_GET['start_product'])) {
    $productId = (int)$_GET['start_product'];
    $pstmt = $pdo->prepare("SELECT user_id FROM products WHERE id = ?");
    $pstmt->execute([$productId]);
    $prod = $pstmt->fetch();
    if (!$prod) { header("Location: index.php"); exit; }
    $sellerId = $prod['user_id'];

    if ($sellerId == $myId) { header("Location: index.php"); exit; }

    $cek = $pdo->prepare("SELECT id FROM chats WHERE product_id = ? AND buyer_id = ?");
    $cek->execute([$productId, $myId]);
    $existing = $cek->fetch();
    if ($existing) {
        $chatId = $existing['id'];
    } else {
        $ins = $pdo->prepare("INSERT INTO chats (product_id, buyer_id, seller_id) VALUES (?, ?, ?)");
        $ins->execute([$productId, $myId, $sellerId]);
        $chatId = $pdo->lastInsertId();
    }
    header("Location: chat.php?id=" . $chatId);
    exit;
}

$chatId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$cstmt = $pdo->prepare("SELECT c.*, p.nama_produk, p.gambar FROM chats c JOIN products p ON c.product_id = p.id WHERE c.id = ?");
$cstmt->execute([$chatId]);
$chat = $cstmt->fetch();

if (!$chat || ($chat['buyer_id'] != $myId && $chat['seller_id'] != $myId)) {
    header("Location: chat_list.php");
    exit;
}

$lawanId = ($chat['buyer_id'] == $myId) ? $chat['seller_id'] : $chat['buyer_id'];
$lawanStmt = $pdo->prepare("SELECT nama, role FROM users WHERE id = ?");
$lawanStmt->execute([$lawanId]);
$lawan = $lawanStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty(trim($_POST['isi'] ?? ''))) {
    $ins = $pdo->prepare("INSERT INTO messages (chat_id, sender_id, isi) VALUES (?, ?, ?)");
    $ins->execute([$chatId, $myId, trim($_POST['isi'])]);
    header("Location: chat.php?id=" . $chatId . "#bottom");
    exit;
}

$msgStmt = $pdo->prepare("SELECT m.*, u.nama FROM messages m JOIN users u ON m.sender_id = u.id WHERE chat_id = ? ORDER BY m.created_at ASC");
$msgStmt->execute([$chatId]);
$messages = $msgStmt->fetchAll();

// Daftar chat untuk panel kiri
$listStmt = $pdo->prepare("SELECT c.id, p.nama_produk,
    (CASE WHEN c.buyer_id = ? THEN u2.nama ELSE u1.nama END) AS lawan_nama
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
    <main class="container" style="padding-top: 2rem; padding-bottom: 4rem;">
        <h2 style="font-weight:800; margin-bottom:1.2rem;"><i class="fa-solid fa-comment-dots"></i> Pesan Chat</h2>
        <div class="chat-wrap">
            <div class="chat-list">
                <?php foreach ($chatList as $c): ?>
                    <a href="chat.php?id=<?= $c['id'] ?>" class="chat-list-item <?= $c['id'] == $chatId ? 'active' : '' ?>">
                        <strong><?= htmlspecialchars($c['lawan_nama']) ?></strong>
                        <small><?= htmlspecialchars($c['nama_produk']) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="chat-box">
                <div class="chat-box-header">
                    <?= htmlspecialchars($lawan['nama']) ?>
                    <small style="display:block; color:#94A3B8; font-weight:600;">Topik: <?= htmlspecialchars($chat['nama_produk']) ?></small>
                </div>
                <div class="chat-messages" id="chatScroll">
                    <?php if (count($messages) === 0): ?>
                        <div class="empty-chat-state">Belum ada pesan. Mulai percakapan dengan <?= htmlspecialchars($lawan['nama']) ?> sekarang.</div>
                    <?php endif; ?>
                    <?php foreach ($messages as $m): ?>
                        <div class="bubble <?= $m['sender_id'] == $myId ? 'me' : 'other' ?>">
                            <?= htmlspecialchars($m['isi']) ?>
                            <small><?= htmlspecialchars($m['nama']) ?> · <?= date('d M H:i', strtotime($m['created_at'])) ?></small>
                        </div>
                    <?php endforeach; ?>
                    <div id="bottom"></div>
                </div>
                <form class="chat-input-row" method="POST" action="chat.php?id=<?= $chatId ?>">
                    <input type="text" name="isi" placeholder="Tulis pesan..." autocomplete="off" required>
                    <button type="submit"><i class="fa-solid fa-paper-plane"></i></button>
                </form>
            </div>
        </div>
    </main>
    <script>
        var box = document.getElementById('chatScroll');
        if (box) box.scrollTop = box.scrollHeight;
    </script>
<?php include 'footer.php'; ?>
