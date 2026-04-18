
<div class="mb-3">
    <a href="menu_yonetimi.php" class="btn btn-primary">
        <i class="fas fa-utensils me-2"></i>Menü Yönetimi
    </a>
    <a href="index.php" class="btn btn-light">
        <i class="fas fa-home me-2"></i>Masalara Dön
    </a>
</div>

<?php
// extra_yonetici_kategori.php — GLOBAL + KATEGORİ bazlı yönetim
require_once 'db.php';

function table_exists(mysqli $conn, string $name): bool {
  $name_esc = $conn->real_escape_string($name);
  $res = $conn->query("SHOW TABLES LIKE '{$name_esc}'");
  return $res && $res->num_rows > 0;
}

$has_categories = table_exists($conn, 'categories');

// Kategoriler (opsiyonel)
$categories = [];
if ($has_categories) {
  $res = $conn->query("SELECT id, name FROM categories ORDER BY name");
  if ($res) { while ($row=$res->fetch_assoc()) $categories[]=$row; }
}

function handleForm($conn, $table, $has_categories) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === $table) {
        $name  = trim($_POST['name']);
        $price = floatval($_POST['price']);
        $cid   = isset($_POST['category_id']) && $_POST['category_id'] !== '' ? intval($_POST['category_id']) : null;

        if ($cid === null || !$has_categories) {
            $stmt = $conn->prepare("INSERT INTO $table (category_id, name, price) VALUES (NULL, ?, ?)");
            $stmt->bind_param("sd", $name, $price);
        } else {
            $stmt = $conn->prepare("INSERT INTO $table (category_id, name, price) VALUES (?, ?, ?)");
            $stmt->bind_param("isd", $cid, $name, $price);
        }
        $stmt->execute();
        $stmt->close();
        header("Location: ".basename($_SERVER['PHP_SELF'])."#".$table); exit;
    }
    if (isset($_GET['delete']) && isset($_GET['table']) && $_GET['table'] === $table) {
        $id = intval($_GET['delete']);
        $stmt = $conn->prepare("DELETE FROM $table WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        header("Location: ".basename($_SERVER['PHP_SELF'])."#".$table); exit;
    }

    if ($has_categories) {
      $sql = "SELECT t.*, c.name AS category_name FROM $table t LEFT JOIN categories c ON c.id=t.category_id ORDER BY COALESCE(c.name,'GLOBAL'), t.name";
    } else {
      $sql = "SELECT t.*, NULL AS category_name FROM $table t ORDER BY t.name";
    }
    $result = $conn->query($sql);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

$extras     = handleForm($conn, "extras", $has_categories);
$swaps_in   = handleForm($conn, "swaps_in", $has_categories);
$swaps_out  = handleForm($conn, "swaps_out", $has_categories);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Extra / Swaps Yönetimi (Global + Kategori)</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="p-4">
<div class="container">
  <h2 class="mb-4">Extra / Swaps Yönetimi (Global + Kategori)</h2>

  <ul class="nav nav-tabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#extrasTab">Extras</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#swapsInTab">Swaps In</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#swapsOutTab">Swaps Out</button></li>
  </ul>

  <div class="tab-content mt-3">
    <!-- Extras -->
    <div class="tab-pane fade show active" id="extrasTab">
      <form method="post" class="row g-2 mb-3" action="<?= htmlspecialchars(basename($_SERVER['PHP_SELF'])) ?>">
        <input type="hidden" name="action" value="extras">
        <div class="col-md-3">
          <?php if ($has_categories): ?>
            <select name="category_id" class="form-select">
              <option value="">Global (tüm ürünler)</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input type="text" class="form-control" value="Kategori tablosu yok" disabled>
          <?php endif; ?>
        </div>
        <div class="col-md-4"><input type="text" name="name" class="form-control" placeholder="Ad" required></div>
        <div class="col-md-3"><input type="number" step="0.01" name="price" class="form-control" placeholder="Fiyat" required></div>
        <div class="col-md-2"><button class="btn btn-success w-100">Ekle</button></div>
      </form>
      <table class="table table-striped align-middle">
        <thead><tr><th>ID</th><th>Kategori</th><th>Ad</th><th>Fiyat</th><th></th></tr></thead>
        <tbody>
        <?php foreach($extras as $r): ?>
          <tr>
            <td><?= $r['id'] ?></td>
            <td><?= $r['category_name'] ? htmlspecialchars($r['category_name']) : '<span class="badge text-bg-secondary">GLOBAL</span>' ?></td>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><?= number_format((float)$r['price'],2) ?> ₺</td>
            <td><a href="?delete=<?= $r['id'] ?>&table=extras#extrasTab" class="btn btn-danger btn-sm">Sil</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Swaps In -->
    <div class="tab-pane fade" id="swapsInTab">
      <form method="post" class="row g-2 mb-3" action="<?= htmlspecialchars(basename($_SERVER['PHP_SELF'])) ?>">
        <input type="hidden" name="action" value="swaps_in">
        <div class="col-md-3">
          <?php if ($has_categories): ?>
            <select name="category_id" class="form-select">
              <option value="">Global (tüm ürünler)</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input type="text" class="form-control" value="Kategori tablosu yok" disabled>
          <?php endif; ?>
        </div>
        <div class="col-md-4"><input type="text" name="name" class="form-control" placeholder="Ad" required></div>
        <div class="col-md-3"><input type="number" step="0.01" name="price" class="form-control" placeholder="Fiyat" required></div>
        <div class="col-md-2"><button class="btn btn-success w-100">Ekle</button></div>
      </form>
      <table class="table table-striped align-middle">
        <thead><tr><th>ID</th><th>Kategori</th><th>Ad</th><th>Fiyat</th><th></th></tr></thead>
        <tbody>
        <?php foreach($swaps_in as $r): ?>
          <tr>
            <td><?= $r['id'] ?></td>
            <td><?= $r['category_name'] ? htmlspecialchars($r['category_name']) : '<span class="badge text-bg-secondary">GLOBAL</span>' ?></td>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><?= number_format((float)$r['price'],2) ?> ₺</td>
            <td><a href="?delete=<?= $r['id'] ?>&table=swaps_in#swapsInTab" class="btn btn-danger btn-sm">Sil</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Swaps Out -->
    <div class="tab-pane fade" id="swapsOutTab">
      <form method="post" class="row g-2 mb-3" action="<?= htmlspecialchars(basename($_SERVER['PHP_SELF'])) ?>">
        <input type="hidden" name="action" value="swaps_out">
        <div class="col-md-3">
          <?php if ($has_categories): ?>
            <select name="category_id" class="form-select">
              <option value="">Global (tüm ürünler)</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input type="text" class="form-control" value="Kategori tablosu yok" disabled>
          <?php endif; ?>
        </div>
        <div class="col-md-4"><input type="text" name="name" class="form-control" placeholder="Ad" required></div>
        <div class="col-md-3"><input type="number" step="0.01" name="price" class="form-control" placeholder="Fiyat" required></div>
        <div class="col-md-2"><button class="btn btn-success w-100">Ekle</button></div>
      </form>
      <table class="table table-striped align-middle">
        <thead><tr><th>ID</th><th>Kategori</th><th>Ad</th><th>Fiyat</th><th></th></tr></thead>
        <tbody>
        <?php foreach($swaps_out as $r): ?>
          <tr>
            <td><?= $r['id'] ?></td>
            <td><?= $r['category_name'] ? htmlspecialchars($r['category_name']) : '<span class="badge text-bg-secondary">GLOBAL</span>' ?></td>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><?= number_format((float)$r['price'],2) ?> ₺</td>
            <td><a href="?delete=<?= $r['id'] ?>&table=swaps_out#swapsOutTab" class="btn btn-danger btn-sm">Sil</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
