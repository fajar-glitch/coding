<?php
session_start();
/** @var mysqli $conn */
include '../config.php';

// 1. PROTEKSI HALAMAN
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../index.php");
    exit;
}

$id_tugas = mysqli_real_escape_string($conn, $_GET['id'] ?? '');
$act = $_GET['act'] ?? ''; // Parameter deteksi Export Excel

// 2. AMBIL DATA UTAMA TUGAS
$tugas_query = mysqli_query($conn, "SELECT * FROM tugas WHERE id = '$id_tugas'");
$tugas = mysqli_fetch_assoc($tugas_query);

if (!$tugas) {
    echo "Tugas tidak ditemukan.";
    exit;
}

// 3. HITUNG STATISTIK SINGKAT
$total_siswa_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'siswa'");
$total_siswa = mysqli_fetch_assoc($total_siswa_query)['total'];

$sudah_mengerjakan_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE id_tugas = '$id_tugas'");
$sudah_mengerjakan = mysqli_fetch_assoc($sudah_mengerjakan_query)['total'];

$belum_mengerjakan = $total_siswa - $sudah_mengerjakan;

// 4. AMBIL DAFTAR PROGRESS SISWA
$sql_siswa = "SELECT s.nama, s.kelas, p.id as id_pengumpulan, p.tgl_kumpul, p.nilai, p.status 
              FROM users s 
              LEFT JOIN pengumpulan_tugas p ON s.id = p.id_siswa AND p.id_tugas = '$id_tugas'
              WHERE s.role = 'siswa'
              ORDER BY s.kelas ASC, s.nama ASC";
$res_siswa = mysqli_query($conn, $sql_siswa);

// Tampung data ke array untuk mempermudah perulangan ganda (HTML & Excel)
$data_siswa = [];
if ($res_siswa) {
    while ($row = mysqli_fetch_assoc($res_siswa)) {
        $data_siswa[] = $row;
    }
}

// =======================================================================
// INTERSEPSI EXPORT EXCEL (Jika parameter ?act=excel aktif)
// =======================================================================
if ($act === 'excel') {
    header("Content-Type: application/vnd-ms-excel");
    header("Content-Disposition: attachment; filename=Progress_Tugas_" . urlencode(str_replace(' ', '_', $tugas['judul'])) . "_" . date('Ymd') . ".xls");
    header("Pragma: no-cache");
    header("Expires: 0");
?>
    <!DOCTYPE html>
    <html>

    <head>
        <meta charset="UTF-8">
        <style>
            body {
                font-family: Arial, sans-serif;
            }

            th {
                background-color: #2e7d32;
                color: #ffffff;
                font-weight: bold;
                text-align: center;
                height: 30px;
            }

            td {
                vertical-align: middle;
            }

            .text-center {
                text-align: center;
            }

            .text-success {
                color: #2e7d32;
                font-weight: bold;
            }

            .text-danger {
                color: #d32f2f;
                font-weight: bold;
            }
        </style>
    </head>

    <body>
        <table border="0">
            <tr>
                <td colspan="6" style="font-size: 16px; font-weight: bold; text-align: center;">SDIT AL MANAR</td>
            </tr>
            <tr>
                <td colspan="6" style="font-size: 13px; font-weight: bold; text-align: center;">LAPORAN PROGRESS PENGUMPULAN & NILAI TUGAS</td>
            </tr>
            <tr>
                <td colspan="6" style="font-size: 11px; text-align: center; color: #555;">Tugas: <strong><?= htmlspecialchars($tugas['judul']) ?></strong> (<?= htmlspecialchars($tugas['mapel']) ?>)</td>
            </tr>
            <tr>
                <td colspan="6" style="font-size: 11px; text-align: center; color: #555;">Batas Pengumpulan: <?= date('d M Y, H:i', strtotime($tugas['deadline'])) ?></td>
            </tr>
            <tr>
                <td colspan="6">&nbsp;</td>
            </tr>
        </table>

        <table border="1" cellpadding="5" cellspacing="0">
            <thead>
                <tr>
                    <th width="50">No</th>
                    <th width="250">Nama Lengkap Siswa</th>
                    <th width="80">Kelas</th>
                    <th width="120">Status</th>
                    <th width="180">Waktu Kumpul</th>
                    <th width="100">Nilai</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1;
                foreach ($data_siswa as $s): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= htmlspecialchars($s['nama']) ?></td>
                        <td class="text-center"><?= htmlspecialchars($s['kelas']) ?></td>
                        <td class="text-center" style="font-weight: bold; <?= $s['id_pengumpulan'] ? 'color: #2e7d32;' : 'color: #d32f2f;' ?>">
                            <?= $s['id_pengumpulan'] ? 'Selesai' : 'Belum' ?>
                        </td>
                        <td class="text-center"><?= $s['tgl_kumpul'] ? date('d-m-Y H:i', strtotime($s['tgl_kumpul'])) : '-' ?></td>
                        <td class="text-center <?= $s['nilai'] >= 75 ? 'text-success' : 'text-danger' ?>">
                            <?= $s['nilai'] !== null ? $s['nilai'] : '-' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </body>

    </html>
<?php
    exit;
}
// =======================================================================
// AKHIR BLOK EXPORT EXCEL
// =======================================================================
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Detail Tugas - <?= htmlspecialchars($tugas['judul']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --soft-bg: #f8fafc;
            --primary-color: #2e7d32;
        }

        body {
            background: var(--soft-bg);
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }

        .stats-card {
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 16px;
            transition: 0.3s;
        }

        .table-container {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02);
        }

        .avatar-initial {
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e2e8f0;
            color: #475569;
            border-radius: 10px;
            font-weight: bold;
            font-size: 0.9rem;
        }

        .status-pill {
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 600;
        }

        @media (max-width: 576px) {
            .container {
                padding-left: 15px;
                padding-right: 15px;
            }

            .table-container {
                padding: 12px;
                border-radius: 16px;
            }
        }
    </style>
</head>

<body>

    <div class="container py-4 py-md-5">
        <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-3 mb-4">
            <a href="tugas.php" class="btn btn-white bg-white border shadow-sm rounded-circle p-2 d-inline-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                <i class="bi bi-arrow-left text-dark fs-5"></i>
            </a>
            <div>
                <h3 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($tugas['judul']) ?></h3>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-1"><?= htmlspecialchars($tugas['mapel']) ?></span>
                    <span class="text-muted small"><i class="bi bi-calendar-event me-1"></i> Batas: <?= date('d M Y, H:i', strtotime($tugas['deadline'])) ?></span>
                </div>
            </div>
        </div>

        <div class="row g-3 g-md-4 mb-4 mb-md-5">
            <div class="col-6 col-md-4">
                <div class="card stats-card p-3 p-md-4 bg-white shadow-sm h-100">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 p-2 p-md-3 rounded-3 me-2 me-md-3 d-none d-sm-block">
                            <i class="bi bi-people text-primary fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark"><?= $total_siswa ?></h4>
                            <p class="text-muted small mb-0" style="font-size: 0.8rem;">Total Siswa</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card stats-card p-3 p-md-4 bg-white shadow-sm h-100">
                    <div class="d-flex align-items-center">
                        <div class="bg-success bg-opacity-10 p-2 p-md-3 rounded-3 me-2 me-md-3 d-none d-sm-block">
                            <i class="bi bi-check2-all text-success fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark"><?= $sudah_mengerjakan ?></h4>
                            <p class="text-muted small mb-0" style="font-size: 0.8rem;">Sudah Kumpul</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card stats-card p-3 p-md-4 bg-white shadow-sm h-100">
                    <div class="d-flex align-items-center">
                        <div class="bg-warning bg-opacity-10 p-2 p-md-3 rounded-3 me-2 me-md-3 d-none d-sm-block">
                            <i class="bi bi-clock-history text-warning fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark"><?= $belum_mengerjakan ?></h4>
                            <p class="text-muted small mb-0" style="font-size: 0.8rem;">Belum Kumpul</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-container bg-white border">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 mb-4 px-1">
                <h5 class="fw-bold mb-0 text-dark">Progress Siswa</h5>
                <div class="d-flex gap-2 justify-content-between">
                    <a href="?id=<?= $id_tugas ?>&act=excel" class="btn btn-success btn-sm rounded-pill px-3 py-1">
                        <i class="bi bi-file-earmark-excel me-1"></i> Excel
                    </a>
                    <?php if (isset($tugas['kategori']) && $tugas['kategori'] == 'kuis'): ?>
                        <a href="tambah_soal.php?id_tugas=<?= $id_tugas ?>" class="btn btn-primary btn-sm rounded-pill px-3 py-1"><i class="bi bi-pencil-square me-1"></i> Edit Soal</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="min-width: 600px;">
                    <thead class="table-light">
                        <tr style="font-size: 0.85rem;" class="text-secondary text-uppercase">
                            <th class="border-0 px-3 py-3">Siswa</th>
                            <th class="border-0 text-center py-3">Status</th>
                            <th class="border-0 text-center py-3">Waktu Kumpul</th>
                            <th class="border-0 text-center py-3">Nilai</th>
                            <th class="border-0 text-center py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data_siswa)): ?>
                            <tr>
                                <td colspan="5" class="text-center p-4 text-muted">Belum ada data siswa.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($data_siswa as $s): ?>
                                <tr>
                                    <td class="px-3">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-initial me-3 d-none d-sm-flex"><?= substr(htmlspecialchars($s['nama']), 0, 1) ?></div>
                                            <div>
                                                <div class="fw-bold text-dark" style="font-size: 0.9rem;"><?= htmlspecialchars($s['nama']) ?></div>
                                                <div class="text-muted small" style="font-size: 0.75rem;"><?= htmlspecialchars($s['kelas']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($s['id_pengumpulan']): ?>
                                            <span class="status-pill bg-success bg-opacity-10 text-success">Selesai</span>
                                        <?php else: ?>
                                            <span class="status-pill bg-danger bg-opacity-10 text-danger">Belum</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-muted small" style="font-size: 0.8rem;">
                                        <?= $s['tgl_kumpul'] ? date('d M, H:i', strtotime($s['tgl_kumpul'])) : '-' ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold <?= $s['nilai'] >= 75 ? 'text-success' : 'text-danger' ?>" style="font-size: 1rem;">
                                            <?= $s['nilai'] !== null ? $s['nilai'] : '-' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($s['id_pengumpulan']): ?>
                                            <a href="periksa_jawaban.php?id=<?= $s['id_pengumpulan'] ?>" class="btn btn-sm btn-warning rounded-pill px-3 fw-bold" style="font-size: 0.8rem;">
                                                <i class="bi bi-search"></i> <span class="d-none d-sm-inline ms-1">Periksa</span>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-light disabled rounded-pill px-3" style="font-size: 0.8rem;">-</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>