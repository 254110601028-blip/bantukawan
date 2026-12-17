<?php
session_start();
require_once 'config.php';
$db = new Database();

$kategori_filter = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$sql_kampanye = "SELECT * FROM kampanye WHERE status = 'Aktif'";
$params = [];

if ($kategori_filter !== '') {
    $sql_kampanye .= " AND kategori = ?";
    $params[] = $kategori_filter;
}
$sql_kampanye .= " ORDER BY id_kampanye DESC";

$kampanye_list = $db->sql($sql_kampanye, $params);
$total_terkumpul = $db->sql("SELECT COALESCE(SUM(nominal), 0) AS total FROM donasi WHERE status_verifikasi = 'Terverifikasi'");
$dana_global = $total_terkumpul[0]['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BantuKawan - Galang Dana & Donasi Sosial Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">🤝 BantuKawan</a>
        <div class="d-flex align-items-center gap-2">
            <?php if (!empty($_SESSION['user'])) : ?>
                <span class="text-light small">Halo, <strong><?= htmlspecialchars($_SESSION['user']['nama']) ?></strong></span>
                <a href="admin.php" class="btn btn-outline-light btn-sm">Panel Admin</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
            <?php else : ?>
                <a href="login.php" class="btn btn-warning btn-sm fw-bold">Login Google</a>
                <a href="admin.php" class="btn btn-outline-light btn-sm">Panel Admin</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container mb-5">
    <div class="p-4 p-md-5 mb-4 bg-white rounded-3 shadow-sm border-start border-4 border-success">
        <h1 class="fw-bold mb-2">BantuKawan — Peduli Bencana & Sosial Kampus</h1>
        <p class="text-muted mb-3">Platform galang dana dan donasi transparan untuk membantu civitas akademika dan masyarakat terdampak musibah.</p>
        <div class="d-inline-block bg-success-subtle text-success fw-bold px-3 py-2 rounded">
            Total Donasi Terverifikasi: <?= rupiah($dana_global) ?>
        </div>
    </div>

    <div class="mb-4 d-flex flex-wrap gap-2">
        <a href="index.php" class="btn btn-sm <?= $kategori_filter === '' ? 'btn-dark' : 'btn-outline-dark' ?>">Semua</a>
        <a href="index.php?kategori=Bencana" class="btn btn-sm <?= $kategori_filter === 'Bencana' ? 'btn-dark' : 'btn-outline-dark' ?>">Bencana</a>
        <a href="index.php?kategori=Kesehatan" class="btn btn-sm <?= $kategori_filter === 'Kesehatan' ? 'btn-dark' : 'btn-outline-dark' ?>">Kesehatan</a>
        <a href="index.php?kategori=Pendidikan" class="btn btn-sm <?= $kategori_filter === 'Pendidikan' ? 'btn-dark' : 'btn-outline-dark' ?>">Pendidikan</a>
        <a href="index.php?kategori=Sosial" class="btn btn-sm <?= $kategori_filter === 'Sosial' ? 'btn-dark' : 'btn-outline-dark' ?>">Sosial</a>
    </div>

    <div class="row g-4">
        <?php foreach ($kampanye_list as $k) :
            $target = max(1, (int)$k['target_dana']);
            $persen = min(100, round(((int)$k['dana_terkumpul'] / $target) * 100));
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body d-flex flex-column">
                    <span class="badge bg-info text-dark mb-2" style="width: fit-content;"><?= htmlspecialchars($k['kategori']) ?></span>
                    <h5 class="card-title fw-bold"><?= htmlspecialchars($k['judul']) ?></h5>
                    <p class="card-text text-muted small"><?= htmlspecialchars(mb_strimwidth($k['deskripsi'], 0, 120, '...')) ?></p>

                    <div class="mt-auto pt-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Terkumpul: <strong class="text-success"><?= rupiah($k['dana_terkumpul']) ?></strong></span>
                            <span><strong><?= $persen ?>%</strong></span>
                        </div>
                        <div class="progress mb-2" style="height: 10px;">
                            <div class="progress-bar bg-success" style="width: <?= $persen ?>%"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small text-muted mb-3">
                            <span>Target: <?= rupiah($k['target_dana']) ?></span>
                            <span>Batas: <?= htmlspecialchars($k['batas_waktu']) ?></span>
                        </div>
                        <a href="detail.php?id=<?= (int)$k['id_kampanye'] ?>" class="btn btn-success w-100 fw-bold">Lihat Detail & Donasi</a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>