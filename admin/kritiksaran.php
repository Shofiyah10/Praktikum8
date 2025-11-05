<?php
// admin/kritiksaran.php
// Lihat data dari DB KritikSaran.tabel KritiknSaran (read-only)

declare(strict_types=1);

// ====== KONFIG DB (samakan dengan endpoint kamu) ======
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';   // ganti kalau beda
$DB_PASS = '';       // ganti kalau pakai password
$DB_NAME = 'KritikSaran'; // nama database kamu
$TABLE   = 'KritiknSaran'; // nama tabel kamu (case-sensitive di Linux)

$mysqli = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_error) {
  http_response_code(500);
  echo "Koneksi DB gagal: " . htmlspecialchars($mysqli->connect_error);
  exit;
}
$mysqli->set_charset('utf8mb4');

// ====== PARAM UI ======
$q    = trim($_GET['q']   ?? '');             // pencarian
$size = max(1, min(50, (int)($_GET['size'] ?? 10)));  // item per halaman
$page = max(1, (int)($_GET['page'] ?? 1));    // halaman
$off  = ($page - 1) * $size;

// ====== FILTER WHERE (nama/email/subjek/pesan) ======
$where = "1=1";
$params = [];
$types  = "";

if ($q !== "") {
  $where .= " AND (nama LIKE CONCAT('%', ?, '%')
               OR  email LIKE CONCAT('%', ?, '%')
               OR  subjek LIKE CONCAT('%', ?, '%')
               OR  pesan LIKE CONCAT('%', ?, '%'))";
  $params[] = $q; $params[] = $q; $params[] = $q; $params[] = $q;
  $types .= "ssss";
}

// ====== HITUNG TOTAL ======
$sqlCount = "SELECT COUNT(*) AS c FROM {$TABLE} WHERE {$where}";
$stmt = $mysqli->prepare($sqlCount);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

// ====== AMBIL DATA PAGE INI ======
$sqlData = "
  SELECT id, nama, email, subjek, pesan, rating, sumber, ip_address, user_agent, created_at
  FROM {$TABLE}
  WHERE {$where}
  ORDER BY created_at DESC, id DESC
  LIMIT ? OFFSET ?";
$stmt = $mysqli->prepare($sqlData);

// bind param dinamis: cari + limit + offset
if ($types) {
  $t = $types . "ii";
  $params2 = array_merge($params, [$size, $off]);
  $stmt->bind_param($t, ...$params2);
} else {
  $stmt->bind_param("ii", $size, $off);
}

$stmt->execute();
$res = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Admin · Kritik & Saran</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="../bootstrap-5.3.3-dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body{ background:#f8f9fa; }
    .container-narrow{ max-width: 1100px; }
    .nowrap{ white-space: nowrap; }
    .truncate{ max-width: 520px; white-space: pre-wrap; }
    .badge-pill{ border-radius: 999px; }
  </style>
</head>
<body>
<div class="container container-narrow py-4">
  <div class="d-flex align-items-center mb-3">
    <h1 class="h3 mb-0">Kritik & Saran</h1>
    <span class="text-muted ms-3">(<?= number_format($total) ?> total)</span>
    <div class="ms-auto">
      <a class="btn btn-sm btn-outline-secondary" href="<?= e($_SERVER['REQUEST_URI']) ?>">Reload</a>
    </div>
  </div>

  <!-- Pencarian -->
  <form class="row g-2 align-items-end mb-3" method="get">
    <div class="col-md-6">
      <label class="form-label">Cari (nama / email / subjek / pesan)</label>
      <input class="form-control" type="text" name="q" value="<?= e($q) ?>" placeholder="Ketik kata kunci…">
    </div>
    <div class="col-md-2">
      <label class="form-label">Per halaman</label>
      <input class="form-control" type="number" name="size" min="1" max="50" value="<?= e($size) ?>">
    </div>
    <div class="col-md-2">
      <label class="form-label">Halaman</label>
      <input class="form-control" type="number" name="page" min="1" value="<?= e($page) ?>">
    </div>
    <div class="col-md-2">
      <button class="btn btn-dark w-100" type="submit">Terapkan</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-sm table-striped align-middle bg-white">
      <thead class="table-dark">
        <tr>
          <th class="nowrap">#</th>
          <th class="nowrap">Waktu</th>
          <th>Nama</th>
          <th>Email</th>
          <th>Subjek</th>
          <th>Pesan</th>
          <th class="nowrap">Rating</th>
          <th class="nowrap">Sumber</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data.</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $i => $r): ?>
          <tr>
            <td class="nowrap"><?= e(($off + $i + 1)) ?></td>
            <td class="nowrap"><?= e($r['created_at']) ?></td>
            <td><?= e($r['nama']) ?></td>
            <td><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></td>
            <td><?= e($r['subjek']) ?></td>
            <td class="truncate"><?= e($r['pesan']) ?></td>
            <td class="nowrap">
              <?php if ($r['rating'] === null || $r['rating'] === ''): ?>
                -
              <?php else: ?>
                <span class="badge text-bg-secondary badge-pill"><?= e($r['rating']) ?></span>
              <?php endif; ?>
            </td>
            <td class="nowrap"><?= e($r['sumber'] ?: '-') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination sederhana -->
  <?php
    $pages = max(1, (int)ceil($total / $size));
    if ($pages > 1):
      $base = $_GET; unset($base['page']);
      $mk = function($p) use($base){ $base['page']=$p; return '?'.http_build_query($base); };
  ?>
  <nav aria-label="Halaman">
    <ul class="pagination">
      <li class="page-item <?= $page<=1?'disabled':'' ?>">
        <a class="page-link" href="<?= $mk(max(1,$page-1)) ?>">«</a>
      </li>
      <?php
        // tampilkan 1..N kecil (maks 7 tombol)
        $start = max(1, $page-3);
        $end   = min($pages, $page+3);
        for ($p=$start; $p<=$end; $p++):
      ?>
      <li class="page-item <?= $p==$page?'active':'' ?>"><a class="page-link" href="<?= $mk($p) ?>"><?= $p ?></a></li>
      <?php endfor; ?>
      <li class="page-item <?= $page>=$pages?'disabled':'' ?>">
        <a class="page-link" href="<?= $mk(min($pages,$page+1)) ?>">»</a>
      </li>
    </ul>
  </nav>
  <?php endif; ?>
</div>
</body>
</html>
