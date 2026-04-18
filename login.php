<?php
session_start();
require_once 'db.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    try {
        // Kullanıcıyı çek (aktif)
        $stmt = $pdo->prepare("SELECT id, name, role, password FROM users WHERE username = ? AND status = 1 LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        $ok = false;

        if ($user) {
            $hash = $user['password'] ?? '';

            // Hash bilgisini kontrol et
            $info = password_get_info($hash); // ['algo'=>0 ise hash değil]
            if (($info['algo'] ?? 0) === 0) {
                // Eski/düz metin parola saklanmış olabilir
                // DİKKAT: Bu sadece geçiş içindir; düz metin tutmak yanlıştır.
                if (hash_equals((string)$hash, (string)$password)) {
                    $ok = true;
                    // Hemen güvenli hash'e geçir
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $upd->execute([$newHash, $user['id']]);
                }
            } else {
                // Modern hash ile doğrula
                if (password_verify($password, $hash)) {
                    $ok = true;
                    // Gerekirse rehash
                    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $upd->execute([$newHash, $user['id']]);
                    }
                }
            }
        }

        if ($ok) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            $error = "Kullanıcı adı veya şifre hatalı!";
        }

    } catch (Throwable $t) {
        error_log('Login error: ' . $t->getMessage());
        http_response_code(500);
        $error = "Sunucu hatası.";
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <title>Giriş</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title mb-4">Giriş Yap</h5>

          <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>

          <form method="post" novalidate>
            <div class="mb-3">
              <label for="username" class="form-label">Kullanıcı Adı</label>
              <input type="text" class="form-control" id="username" name="username" required autofocus>
            </div>
            <div class="mb-3">
              <label for="password" class="form-label">Şifre</label>
              <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Giriş Yap</button>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
