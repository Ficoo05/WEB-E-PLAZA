<?php
ob_start();
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $dbPassword = $user['password'];

        // Cek apakah kolom password berisi hash bcrypt yang valid ($2y$, $2a$, atau $2b$)
        $isBcryptHash = (bool) preg_match('/^\$2[axy]\$/', $dbPassword);

        if ($isBcryptHash) {
            $passwordValid = password_verify($password, $dbPassword);
        } else {
            // Fallback: kalau database belum di-seed ulang dan kolomnya masih teks polos
            $passwordValid = hash_equals($dbPassword, $password);
        }

        if ($passwordValid) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];

            header("Location: index.php");
            exit;
        } else {
            $error = "Password salah. Silakan coba lagi.";
        }
    } else {
        $error = "Email '" . htmlspecialchars($email) . "' tidak ditemukan di sistem.";
    }
}

$cssVersion = filemtime(__DIR__ . '/style.css');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login E-Plaza UMS</title>
    <link rel="stylesheet" href="style.css?v=<?= $cssVersion ?>">
    <style>
        body { display: flex; justify-content: center; align-items: center; height: 100vh; background: #F8FAFC; margin: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body>
    <div style="background: white; padding: 2.5rem; border-radius: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); width: 100%; max-width: 400px; border:1px solid #E2E8F0;">
        
        <a href="index.php" style="display: inline-flex; justify-content: center; align-items: center; width: 40px; height: 40px; border-radius: 50%; background: #F1F5F9; text-decoration: none; color: #475569; margin-bottom: 20px; transition: all 0.3s ease; border: 1px solid #E2E8F0;" onmouseover="this.style.background='#E2E8F0'; this.style.transform='scale(1.1)';" onmouseout="this.style.background='#F1F5F9'; this.style.transform='scale(1)';" title="Kembali">
            ⬅️
        </a>

        <h2 style="font-weight: 800; margin-bottom: 5px;">Gabung E-Plaza 🎓</h2>
        <p style="color: #64748B; font-size: 0.9rem; margin-bottom: 25px;">Sistem Otentikasi Mahasiswa UMS.</p>
        
        <?php if (!empty($error)): ?>
            <div style="background: #FFF1F2; color: #9F1239; padding: 10px; border-radius: 12px; font-weight: bold; margin-bottom: 15px; font-size: 0.85rem;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="input-wrapper">
                <label>Email Student UMS</label>
                <input type="email" name="email" placeholder="contoh@student.ums.ac.id" required style="width: 100%; padding: 0.9rem; border-radius: 14px; border: 1px solid #E2E8F0; margin-bottom: 1rem;">
            </div>
            <div class="input-wrapper">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required style="width: 100%; padding: 0.9rem; border-radius: 14px; border: 1px solid #E2E8F0; margin-bottom: 1rem;">
            </div>
            <button type="submit" class="btn-indigo" style="width:100%; padding:1rem; font-weight:700; border-radius:14px; border:none; cursor:pointer;">Masuk Sistem</button>
        </form>
        
        <div style="margin-top: 20px; background: #FFFBEB; border: 1px solid #FCD34D; padding: 12px; border-radius: 12px; font-size: 0.75rem; color: #92400E;">
            <strong>🔑 Akun Uji Coba:</strong><br>
            • Penjual: <code>ihsan@student.ums.ac.id</code><br>
            • Pembeli: <code>faris@student.ums.ac.id</code><br>
            • Password: <code>password123</code>
        </div>
    </div>
</body>
</html>