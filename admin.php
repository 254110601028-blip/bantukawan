<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['user_id']) || strtolower((string) ($_SESSION['role'] ?? '')) !== 'admin') {
    header('Location: dev_admin_login.php');
    exit;
}

$db = new Database();

function renderBuktiLink(?string $namaFile): string
{
    $bersih = basename((string) $namaFile);
    $pathAbsolut = __DIR__ . '/uploads/' . $bersih;

    if ($bersih !== '' && is_file($pathAbsolut)) {
        $urlAman = 'uploads/' . rawurlencode($bersih);
        return '<a href="' . $urlAman . '" target="_blank" class="btn btn-sm btn-outline-primary">Lihat Bukti</a>';
    }

    return '<span class="text-muted small">Bukti belum ada</span>';
}

function uploadBuktiFile(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $dirUpload = __DIR__ . '/uploads';
    if (!is_dir($dirUpload)) {
        mkdir($dirUpload, 0775, true);
    }

    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    $izinkan = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    if (!in_array($ext, $izinkan, true)) {
        return null;
    }

    $namaBaru = uniqid('bukti_', true) . '.' . $ext;
    $tujuan = $dirUpload . '/' . $namaBaru;

    if (move_uploaded_file($file['tmp_name'], $tujuan)) {
        return $namaBaru;
    }

    return null;
}

$pesanSukses = '';
$pesanError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'verifikasi_donasi') {
            $idDonasi = (int) ($_POST['id_donasi'] ?? 0);
            $statusBaru = $_POST['status_baru'] ?? '';

            if ($idDonasi > 0 && in_array($statusBaru, ['Diterima', 'Ditolak'], true)) {
                $donasiLama = $db->get('donasi', ['id_donasi' => $idDonasi]);

                if ($donasiLama) {
                    $db->save('donasi', ['status' => $statusBaru], ['id_donasi' => $idDonasi]);

                    $idKampanye = (int) ($donasiLama['id_kampanye'] ?? 0);
                    $nominalDonasi = (int) ($donasiLama['nominal'] ?? 0);
                    $kampanye = $idKampanye > 0 ? $db->get('kampanye', ['id_kampanye' => $idKampanye]) : false;

                    if ($kampanye) {
                        $danaSekarang = (int) ($kampanye['dana_terkumpul'] ?? 0);
                        if ($statusBaru === 'Diterima' && $donasiLama['status'] !== 'Diterima') {
                            $db->save('kampanye', ['dana_terkumpul' => $danaSekarang + $nominalDonasi], ['id_kampanye' => $idKampanye]);
                        } elseif ($statusBaru === 'Ditolak' && $donasiLama['status'] === 'Diterima') {
                            $db->save('kampanye', ['dana_terkumpul' => max(0, $danaSekarang - $nominalDonasi)], ['id_kampanye' => $idKampanye]);
                        }
                    }

                    $pesanSukses = "Status donasi #{$idDonasi} diperbarui menjadi {$statusBaru}.";
                }
            }
        } elseif ($aksi === 'tambah_kampanye') {
            $judul = trim($_POST['judul'] ?? '');
            $kategori = trim($_POST['kategori'] ?? 'Umum');
            $targetDana = (int) ($_POST['target_dana'] ?? 0);
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $namaGambar = uploadBuktiFile($_FILES['gambar'] ?? []);

            if ($judul === '' || $targetDana <= 0) {
                $pesanError = 'Judul kampanye dan target dana wajib diisi dengan benar.';
            } else {
                $db->insert('kampanye', [
                    'judul'          => $judul,
                    'kategori'       => $kategori,
                    'target_dana'    => $targetDana,
                    'dana_terkumpul' => 0,
                    'deskripsi'      => $deskripsi,
                    'gambar'         => $namaGambar,
                ]);
                $pesanSukses = 'Kampanye baru berhasil ditambahkan.';
            }
        } elseif ($aksi === 'tambah_penyaluran') {
            $idKampanye = (int) ($_POST['id_kampanye'] ?? 0);
            $judulLaporan = trim($_POST['judul_laporan'] ?? '');
            $nominalDisalurkan = (int) ($_POST['nominal_disalurkan'] ?? 0);
            $tanggalPenyaluran = $_POST['tanggal_penyaluran'] ?? date('Y-m-d');
            $keterangan = trim($_POST['keterangan'] ?? '');
            $buktiFile = uploadBuktiFile($_FILES['bukti_file'] ?? []);

            if ($idKampanye <= 0 || $judulLaporan === '' || $nominalDisalurkan <= 0) {
                $pesanError = 'Kampanye, judul laporan, dan nominal penyaluran wajib diisi.';
            } else {
                $db->insert('penyaluran_dana', [
                    'id_kampanye'        => $idKampanye,
                    'judul_laporan'      => $judulLaporan,
                    'nominal_disalurkan' => $nominalDisalurkan,
                    'tanggal_penyaluran' => $tanggalPenyaluran,
                    'keterangan'         => $keterangan,
                    'bukti_file'         => $buktiFile,
                ]);
                $pesanSukses = 'Laporan penyaluran dana berhasil dicatat.';
            }
        }
    } catch (Throwable $e) {
        $pesanError = 'Terjadi kesalahan: ' . $e->getMessage();
    }
}

$totalKampanyeRow = $db->sql("SELECT COUNT(*) AS total FROM kampanye");
$totalKampanye = (int) ($totalKampanyeRow[0]['total'] ?? 0);

$menungguRow = $db->sql("SELECT COUNT(*) AS total FROM donasi WHERE LOWER(status) IN ('menunggu', 'pending')");
$menungguVerifikasi = (int) ($menungguRow[0]['total'] ?? 0);

$diterimaRow = $db->sql("SELECT COALESCE(SUM(nominal), 0) AS total FROM donasi WHERE LOWER(status) = 'diterima'");
$totalDonasiDiterima = (int) ($diterimaRow[0]['total'] ?? 0);

$kampanyeList = $db->sql("SELECT * FROM kampanye ORDER BY id_kampanye DESC");
$donasiList = $db->sql("
    SELECT d.*, k.judul AS nama_kampanye
    FROM donasi d
    LEFT JOIN kampanye k ON d.id_kampanye = k.id_kampanye
    ORDER BY d.id_donasi DESC
");
$penyaluranList = $db->sql("
    SELECT p.*, k.judul AS nama_kampanye
    FROM penyaluran_dana p
    LEFT JOIN kampanye k ON p.id_kampanye = k.id_kampanye
    ORDER BY p.id_penyaluran DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - BantuKawan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="admin.php">BantuKawan Admin</a>
        <div class="d-flex align-items-center gap-2 text-white">
            <span class="small"><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></span>
            <a href="index.php" class="btn btn-sm btn-outline-light">Beranda</a>
            <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <h1 class="h3 mb-1">Dashboard Admin BantuKawan</h1>
    <p class="text-muted mb-4">Verifikasi donasi, kelola kampanye, dan catat penyaluran dana.</p>

    <?php if ($pesanSukses !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($pesanSukses, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($pesanError !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($pesanError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Total Kampanye</div>
                    <div class="fs-3 fw-bold"><?= $totalKampanye ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Donasi Menunggu Verifikasi</div>
                    <div class="fs-3 fw-bold text-warning"><?= $menungguVerifikasi ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Total Donasi Diterima</div>
                    <div class="fs-3 fw-bold text-success"><?= rupiah($totalDonasiDiterima) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Verifikasi Bukti Donasi</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Donatur</th>
                        <th>Kampanye</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Doa / Pesan</th>
                        <th>Bukti</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($donasiList as $row): ?>
                    <?php $statusRow = $row['status'] ?? 'Menunggu'; ?>
                    <tr>
                        <td><?= (int) ($row['id_donasi'] ?? 0) ?></td>
                        <td><?= htmlspecialchars($row['nama_donatur'] ?? 'Hamba Allah', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['nama_kampanye'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= rupiah((int) ($row['nominal'] ?? 0)) ?></td>
                        <td><?= htmlspecialchars($row['metode_pembayaran'] ?? 'Transfer Bank', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['pesan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= renderBuktiLink($row['bukti_transfer'] ?? null) ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($statusRow, ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="aksi" value="verifikasi_donasi">
                                <input type="hidden" name="id_donasi" value="<?= (int) ($row['id_donasi'] ?? 0) ?>">
                                <button type="submit" name="status_baru" value="Diterima" class="btn btn-sm btn-success">Terima</button>
                                <button type="submit" name="status_baru" value="Ditolak" class="btn btn-sm btn-outline-danger">Tolak</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold">Tambah Kampanye Baru</div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="aksi" value="tambah_kampanye">
                        <div class="mb-3">
                            <label class="form-label">Judul Kampanye</label>
                            <input type="text" name="judul" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <input type="text" name="kategori" class="form-control" value="Bencana">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Target Dana (Rp)</label>
                            <input type="number" name="target_dana" class="form-control" min="1000" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Gambar Kampanye</label>
                            <input type="file" name="gambar" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" rows="3" class="form-control"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Kampanye</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold">Catat Penyaluran Dana</div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="aksi" value="tambah_penyaluran">
                        <div class="mb-3">
                            <label class="form-label">Kampanye</label>
                            <select name="id_kampanye" class="form-select" required>
                                <option value="">-- Pilih Kampanye --</option>
                                <?php foreach ($kampanyeList as $k): ?>
                                    <option value="<?= (int) $k['id_kampanye'] ?>"><?= htmlspecialchars($k['judul'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Judul Laporan</label>
                            <input type="text" name="judul_laporan" class="form-control" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Nominal Disalurkan (Rp)</label>
                                <input type="number" name="nominal_disalurkan" class="form-control" min="1000" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Penyaluran</label>
                                <input type="date" name="tanggal_penyaluran" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bukti Penyaluran</label>
                            <input type="file" name="bukti_file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" rows="2" class="form-control"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success">Simpan Penyaluran</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">Riwayat Laporan Penyaluran Dana</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Kampanye</th>
                        <th>Judul Laporan</th>
                        <th>Tanggal</th>
                        <th>Nominal</th>
                        <th>Bukti</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($penyaluranList as $p): ?>
                    <tr>
                        <td><?= (int) ($p['id_penyaluran'] ?? 0) ?></td>
                        <td><?= htmlspecialchars($p['nama_kampanye'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($p['judul_laporan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($p['tanggal_penyaluran'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= rupiah((int) ($p['nominal_disalurkan'] ?? 0)) ?></td>
                        <td><?= renderBuktiLink($p['bukti_file'] ?? null) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>