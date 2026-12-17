<?php
session_start();
require_once 'config.php';
$db = new Database();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$kampanye = $db->get('kampanye', ['id_kampanye' => $id]);

if (!$kampanye) {
    die("Kampanye tidak ditemukan.");
}

$pesan_alert = "";
$nama_default = $_SESSION['user']['nama'] ?? ($_SESSION['nama'] ?? '');

if (isset($_POST['kirim_donasi'])) {
    $nama    = trim($_POST['nama_donatur'] ?? '');
    $nim     = trim($_POST['nim_atau_instansi'] ?? '') ?: '-';
    $nominal = (int)($_POST['nominal'] ?? 0);
    $metode  = trim($_POST['metode_pembayaran'] ?? '') ?: 'Transfer Bank';
    $doa     = trim($_POST['pesan_doa'] ?? '');

    $nama_file = $_FILES['bukti']['name'] ?? '';
    $tmp_file  = $_FILES['bukti']['tmp_name'] ?? '';
    $ekstensi  = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    $allowed   = ['jpg', 'jpeg', 'png', 'pdf'];

    if ($nama !== '' && in_array($ekstensi, $allowed, true) && $nominal >= 1000 && is_uploaded_file($tmp_file)) {
        $file_baru = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $nama_file);
        if (!is_dir('uploads')) {
            mkdir('uploads', 0775, true);
        }
        move_uploaded_file($tmp_file, "uploads/" . $file_baru);

        $insertOk = $db->insert('donasi', [
            'id_kampanye'       => $id,
            'nama_donatur'      => $nama,
            'nim_atau_instansi' => $nim,
            'nominal'           => $nominal,
            'metode_pembayaran' => $metode,
            'pesan_doa'         => $doa,
            'pesan'             => $doa,
            'bukti_transfer'    => $file_baru,
            'status'            => 'Menunggu',
            'status_verifikasi' => 'Menunggu'
        ]);

        if ($insertOk) {
            $pesan_alert = "<div class='alert alert-success'>Terima kasih! Donasi sebesar <strong>" . rupiah($nominal) . "</strong> via <strong>" . htmlspecialchars($metode, ENT_QUOTES, 'UTF-8') . "</strong> berhasil dikirim dan sedang menunggu verifikasi admin.</div>";
        } else {
            $pesan_alert = "<div class='alert alert-danger'>Gagal menyimpan data donasi ke database.</div>";
        }
    } else {
        $pesan_alert = "<div class='alert alert-danger'>Pastikan nama terisi, nominal minimal Rp 1.000, dan format bukti JPG/PNG/PDF.</div>";
    }
}

$kampanye = $db->get('kampanye', ['id_kampanye' => $id]);
$target = max(1, (int)$kampanye['target_dana']);
$persen = min(100, round(((int)$kampanye['dana_terkumpul'] / $target) * 100));

$donatur_list = $db->sql(
    "SELECT * FROM donasi WHERE id_kampanye = ? AND (LOWER(status_verifikasi) = 'terverifikasi' OR LOWER(status) = 'diterima') ORDER BY id_donasi DESC",
    [$id]
);
$penyaluran_list = $db->sql(
    "SELECT * FROM penyaluran_dana WHERE id_kampanye = ? ORDER BY tanggal_penyaluran DESC",
    [$id]
);
$namaSession = $_SESSION['user']['nama'] ?? ($_SESSION['nama'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($kampanye['judul'], ENT_QUOTES, 'UTF-8') ?> - BantuKawan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">← Kembali ke Beranda</a>
        <div class="d-flex align-items-center gap-2">
            <?php if ($namaSession !== '') : ?>
                <span class="text-light small">Halo, <strong><?= htmlspecialchars($namaSession, ENT_QUOTES, 'UTF-8') ?></strong></span>
                <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
            <?php else : ?>
                <a href="login.php" class="btn btn-warning btn-sm fw-bold">Login Google</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container mb-5">
    <?= $pesan_alert ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 p-4 mb-4">
                <span class="badge bg-info text-dark mb-2" style="width: fit-content;"><?= htmlspecialchars($kampanye['kategori'], ENT_QUOTES, 'UTF-8') ?></span>
                <h3 class="fw-bold"><?= htmlspecialchars($kampanye['judul'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="text-muted"><?= nl2br(htmlspecialchars($kampanye['deskripsi'], ENT_QUOTES, 'UTF-8')) ?></p>

                <div class="bg-light p-3 rounded border mt-2">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Dana Terkumpul: <strong class="text-success"><?= rupiah($kampanye['dana_terkumpul']) ?></strong></span>
                        <span><strong><?= $persen ?>%</strong></span>
                    </div>
                    <div class="progress mb-2" style="height: 12px;">
                        <div class="progress-bar bg-success" style="width: <?= $persen ?>%"></div>
                    </div>
                    <small class="text-muted">Target Dana: <?= rupiah($kampanye['target_dana']) ?> • Batas Waktu: <?= htmlspecialchars($kampanye['batas_waktu'], ENT_QUOTES, 'UTF-8') ?></small>
                </div>
            </div>

            <div class="card shadow-sm border-0 p-4 mb-4">
                <h5 class="fw-bold mb-3">📊 Laporan Transparansi Penyaluran Dana</h5>
                <?php if (count($penyaluran_list) > 0) : ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($penyaluran_list as $salur) : ?>
                            <li class="list-group-item px-0">
                                <div class="d-flex justify-content-between">
                                    <strong><?= htmlspecialchars($salur['judul_laporan'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="text-danger fw-bold">- <?= rupiah($salur['nominal_disalurkan']) ?></span>
                                </div>
                                <small class="text-muted d-block"><?= htmlspecialchars($salur['tanggal_penyaluran'], ENT_QUOTES, 'UTF-8') ?></small>
                                <p class="small mb-0 mt-1"><?= htmlspecialchars($salur['keterangan'], ENT_QUOTES, 'UTF-8') ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <p class="text-muted small mb-0">Belum ada catatan penyaluran dana untuk kampanye ini.</p>
                <?php endif; ?>
            </div>

            <div class="card shadow-sm border-0 p-4">
                <h5 class="fw-bold mb-3">💬 Doa & Dukungan Donatur</h5>
                <?php foreach ($donatur_list as $d) : ?>
                    <div class="border-bottom pb-2 mb-2">
                        <div class="d-flex justify-content-between">
                            <strong><?= htmlspecialchars($d['nama_donatur'], ENT_QUOTES, 'UTF-8') ?> <small class="text-muted">(<?= htmlspecialchars($d['nim_atau_instansi'] ?? '-', ENT_QUOTES, 'UTF-8') ?>)</small></strong>
                            <span class="text-success fw-bold"><?= rupiah($d['nominal']) ?></span>
                        </div>
                        <small class="text-muted d-block">Via: <?= htmlspecialchars($d['metode_pembayaran'] ?? 'Transfer Bank', ENT_QUOTES, 'UTF-8') ?></small>
                        <p class="small text-muted mb-0">"<?= htmlspecialchars($d['pesan_doa'] ?? ($d['pesan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"</p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm border-0 p-4 sticky-top" style="top: 20px;">
                <h5 class="fw-bold mb-3">Kirim Donasi Sekarang</h5>
                <?php if (($kampanye['status'] ?? 'Aktif') === 'Aktif') : ?>
                <div class="alert alert-secondary small">
                    <strong>Rekening & E-Wallet Tujuan:</strong><br>
                    • Transfer Bank (BSI): <strong>7123456789</strong> a.n. Sosial Kampus<br>
                    • DANA: <strong>0812-3456-7890</strong><br>
                    • GoPay: <strong>0812-3456-7890</strong><br>
                    • QRIS: <strong>Scan QRIS Sosial Kampus</strong>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Nama Donatur (boleh "Hamba Allah")</label>
                        <input type="text" name="nama_donatur" class="form-control" value="<?= htmlspecialchars($nama_default, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">NIM / Prodi / Instansi</label>
                        <input type="text" name="nim_atau_instansi" class="form-control" placeholder="Contoh: 254110601028 / Umum">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nominal Donasi (Rp)</label>
                        <input type="number" name="nominal" class="form-control" min="1000" placeholder="50000" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Metode Pembayaran</label>
                        <select name="metode_pembayaran" class="form-select" required>
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="DANA">DANA</option>
                            <option value="GoPay">GoPay</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pesan / Doa Dukungan</label>
                        <textarea name="pesan_doa" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Upload Bukti Pembayaran (JPG/PNG/PDF)</label>
                        <input type="file" name="bukti" class="form-control" required>
                    </div>
                    <button type="submit" name="kirim_donasi" class="btn btn-success w-100 fw-bold">Konfirmasi Donasi</button>
                </form>
                <?php else : ?>
                    <div class="alert alert-warning mb-0">Penggalangan dana untuk program ini telah selesai.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>