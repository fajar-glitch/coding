<?php
session_start();
/** @var mysqli $conn */
include '../config.php';

// 1. PROTEKSI HALAMAN
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../index.php");
    exit;
}

$id_guru = $_SESSION['id'];
$status = "";
$pesan  = "";

// 2. PROSES DATA FILTER DARI GET
$filter_kelas = mysqli_real_escape_string($conn, $_GET['kelas'] ?? '');
$filter_mapel = mysqli_real_escape_string($conn, $_GET['mapel'] ?? '');
$search_siswa = mysqli_real_escape_string($conn, $_GET['search_siswa'] ?? '');
$act          = $_GET['act'] ?? ''; // Parameter deteksi Export Excel

// 3. PROSES DATA FILTER DARI GET
$filter_kelas = mysqli_real_escape_string($conn, $_GET['kelas'] ?? '');
$filter_mapel = mysqli_real_escape_string($conn, $_GET['mapel'] ?? '');
$search_siswa = mysqli_real_escape_string($conn, $_GET['search_siswa'] ?? '');
$act          = $_GET['act'] ?? ''; // Parameter deteksi Export Excel

// SEBELUMNYA ADA DI DALAM 'if ($act !== 'excel')'
// Sekarang dikeluarkan agar selalu terdefinisi di mata VS Code / Intelephense
$query_daftar_kelas = mysqli_query($conn, "SELECT DISTINCT kelas FROM users WHERE role = 'siswa' AND kelas IS NOT NULL AND kelas != '' ORDER BY kelas ASC");
$query_daftar_mapel = mysqli_query($conn, "SELECT DISTINCT mapel FROM materi WHERE id_guru = '$id_guru' AND mapel IS NOT NULL AND mapel != '' ORDER BY mapel ASC");

// 4. QUERY UTAMA REKAP NILAI
$sql_rekap = "SELECT 
                u.nama AS nama_siswa, 
                u.kelas AS kelas_siswa, 
                t.mapel AS nama_mapel, 
                t.judul AS judul_tugas,
                p.nilai AS nilai_total, 
                p.tgl_kumpul AS waktu_selesai, 
                p.status AS status_koreksi,
                p.id AS id_nilai,
                t.id AS id_tugas
              FROM pengumpulan_tugas p
              JOIN users u ON p.id_siswa = u.id
              JOIN tugas t ON p.id_tugas = t.id
              WHERE t.id_guru = '$id_guru'";

if (!empty($filter_kelas)) {
    $sql_rekap .= " AND u.kelas = '$filter_kelas'";
}
if (!empty($filter_mapel)) {
    $sql_rekap .= " AND t.mapel = '$filter_mapel'";
}
if (!empty($search_siswa)) {
    $sql_rekap .= " AND u.nama LIKE '%$search_siswa%'";
}

$sql_rekap .= " ORDER BY u.kelas ASC, u.nama ASC, t.mapel ASC";
$res_rekap = mysqli_query($conn, $sql_rekap);

// 5. LOGIKA HITUNG STATISTIK / DATA ARRAY
$data_nilai = [];
$total_peserta = 0;
$rata_rata = 0;
$nilai_tertinggi = 0;
$belum_dikoreksi = 0;
$total_nilai = 0;

if ($res_rekap) {
    $total_peserta = mysqli_num_rows($res_rekap);
    while ($row = mysqli_fetch_assoc($res_rekap)) {
        $data_nilai[] = $row;
        $total_nilai += $row['nilai_total'];
        if ($row['nilai_total'] > $nilai_tertinggi) {
            $nilai_tertinggi = $row['nilai_total'];
        }
        if (in_array($row['status_koreksi'], ['Belum Diperiksa', 'Belum Periksa', 'Pending'])) {
            $belum_dikoreksi++;
        }
    }
    $rata_rata = $total_peserta > 0 ? round($total_nilai / $total_peserta, 1) : 0;
}

// =======================================================================
// INTERSEPSI EXPORT EXCEL (Jika parameter ?act=excel aktif)
// =======================================================================
if ($act === 'excel') {
    header("Content-Type: application/vnd-ms-excel");
    header("Content-Disposition: attachment; filename=Rekap_Nilai_Siswa_" . date('Ymd_His') . ".xls");
    header("Pragma: no-cache");
    header("Expires: 0");
?>
    <!DOCTYPE html>
    <html>

    <head>
        <meta charset="UTF-8">
    </head>

    <body>
        <table border="0">
            <tr>
                <td colspan="7" style="font-size: 16px; font-weight: bold; text-align: center;">SDIT AL MANAR</td>
            </tr>
            <tr>
                <td colspan="7" style="font-size: 13px; font-weight: bold; text-align: center;">LAPORAN REKAPITULASI DATA NILAI TUGAS SISWA</td>
            </tr>
            <tr>
                <td colspan="7" style="font-size: 11px; text-align: center; color: #555;">
                    Filter - Kelas: <?= !empty($filter_kelas) ? $filter_kelas : 'Semua' ?> | Mapel: <?= !empty($filter_mapel) ? $filter_mapel : 'Semua' ?>
                </td>
            </tr>
            <tr>
                <td colspan="7">&nbsp;</td>
            </tr>
        </table>
        <table border="1" cellpadding="5" cellspacing="0">
            <thead>
                <tr style="background-color: #2e7d32; color: #ffffff; font-weight: bold;">
                    <th>No</th>
                    <th>Nama Lengkap Siswa</th>
                    <th>Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Judul Tugas</th>
                    <th>Nilai Total</th>
                    <th>Status Koreksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1;
                foreach ($data_nilai as $row): ?>
                    <tr>
                        <td style="text-align: center;"><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['nama_siswa']) ?></td>
                        <td style="text-align: center;"><?= htmlspecialchars($row['kelas_siswa']) ?></td>
                        <td><?= htmlspecialchars($row['nama_mapel']) ?></td>
                        <td><?= htmlspecialchars($row['judul_tugas']) ?></td>
                        <td style="text-align: center; font-weight: bold; <?= $row['nilai_total'] >= 70 ? 'color: #2e7d32;' : 'color: #d32f2f;' ?>"><?= $row['nilai_total'] ?? '0' ?></td>
                        <td style="text-align: center;"><?= htmlspecialchars($row['status_koreksi']) ?></td>
                    </tr>
                <?php endforeach;
                if (empty($data_nilai)) echo '<tr><td colspan="7" style="text-align:center; color:#999;">Tidak ada data.</td></tr>'; ?>
            </tbody>
        </table>
    </body>

    </html>
<?php
    exit; // Menghentikan sisa pembacaan halaman HTML biasa agar tidak masuk ke Excel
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
    <title>Rekap Nilai - SDIT Al Manar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-color: #2e7d32;
            --primary-light: rgba(46, 125, 50, 0.08);
            --text-muted: #64748b;
            --transition-speed: 0.3s;
        }

        body {
            background-color: #f8fafc;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }

        /* SIDEBAR COMPACT DESIGN */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #ffffff;
            border-right: 1px solid rgba(226, 232, 240, 0.8);
            display: flex;
            flex-direction: column;
            padding: 16px 12px;
            z-index: 1040;
            transition: transform var(--transition-speed) ease;
        }

        .sidebar-header {
            padding: 4px 8px 14px 8px;
            border-bottom: 1px dashed #e2e8f0;
            margin-bottom: 12px;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .sidebar-brand h6 {
            color: #1e293b;
            font-size: 0.9rem;
            letter-spacing: 0.3px;
        }

        /* NAV MENU ULTRA COMPACT */
        .nav-menu {
            display: flex;
            flex-direction: column;
            gap: 3px;
            /* Menghapus flex-grow: 1 agar konten tidak dipaksa melar ke bawah */
        }

        .nav-section-title {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #94a3b8;
            font-weight: 700;
            padding: 8px 12px 2px 12px;
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 12px;
            color: #475569;
            font-size: 0.88rem;
            font-weight: 500;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .nav-link-custom i {
            font-size: 1.1rem;
            color: #64748b;
            transition: color 0.2s ease;
        }

        /* HOVER EFFECTS */
        .nav-link-custom:hover {
            background-color: #f1f5f9;
            color: #1e293b;
        }

        .nav-link-custom:hover i {
            color: var(--primary-color);
        }

        /* ACTIVE MENU STATE WITH INDICATOR */
        .nav-link-custom.active-menu {
            background-color: var(--primary-light);
            color: var(--primary-color);
            font-weight: 600;
            position: relative;
        }

        .nav-link-custom.active-menu i {
            color: var(--primary-color);
        }

        .nav-link-custom.active-menu::before {
            content: '';
            position: absolute;
            left: 0;
            top: 25%;
            height: 50%;
            width: 3px;
            background-color: var(--primary-color);
            border-radius: 0 4px 4px 0;
        }

        /* FOOTER SIDEBAR - MENEMPEL DI BAWAH MENU AKHIR */
        .sidebar-footer {
            padding-top: 12px;
            margin-top: 12px;
            border-top: 1px dashed #e2e8f0;
            /* Diubah jadi dashed agar serasi dengan pembatas header */
        }

        /* CONTENT OFFSET FIX */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px 40px;
            min-height: 100vh;
            transition: margin var(--transition-speed) ease;
        }

        /* CARD STATISTIK */
        .stat-card {
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .icon-circle {
            width: 46px;
            height: 46px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        /* RESPONSIVE BREAKPOINTS */
        @media (max-width: 767.98px) {
            .sidebar {
                transform: translateX(-100%);
                height: 100vh;
            }

            .sidebar.active {
                transform: translateX(0);
                box-shadow: 15px 0 30px rgba(0, 0, 0, 0.05);
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100vw;
                height: 100vh;
                background: rgba(15, 23, 42, 0.3);
                backdrop-filter: blur(4px);
                z-index: 1030;
                display: none;
            }

            .sidebar-overlay.active {
                display: block;
            }
        }
    </style>
</head>

<body>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-brand">
                <img src="../img/SDIT Al Manar.png" width="45" height="45" alt="Logo">
                <div>
                    <h6 class="fw-bold mb-0">SDIT AL MANAR</h6>
                    <small class="text-muted" style="font-size: 0.75rem;">LMS Guru Panel</small>
                </div>
            </a>
        </div>

        <div class="nav-menu">
            <span class="nav-section-title">Menu Utama</span>
            <a href="dashboard.php" class="nav-link-custom">
                <i class="bi bi-grid-1x2"></i> Beranda
            </a>
            <a href="materi.php" class="nav-link-custom">
                <i class="bi bi-book"></i> Materi Ajar
            </a>
            <a href="tugas.php" class="nav-link-custom">
                <i class="bi bi-pencil-square"></i> Tugas Siswa
            </a>
            <a href="nilai.php" class="nav-link-custom active-menu">
                <i class="bi bi-trophy"></i> Rekap Nilai
            </a>

            <span class="nav-section-title mt-2">Data Master</span>
            <a href="users.php" class="nav-link-custom">
                <i class="bi bi-people"></i> Data User
            </a>
            <a href="mapel.php" class="nav-link-custom">
                <i class="bi bi-tags"></i> Data Mapel
            </a>

            <div class="sidebar-footer">
                <a href="../logout.php" class="btn btn-outline-danger w-100 rounded-3 btn-sm py-2">
                    <i class="bi bi-box-arrow-left me-2"></i> Keluar Akun
                </a>
            </div>
        </div>
    </div>

    <div class="main-content">
        <nav class="navbar navbar-light bg-white d-md-none mb-4 shadow-sm rounded-4 px-2">
            <div class="container-fluid">
                <button class="btn btn-outline-success border-0" id="sidebarToggle">
                    <i class="bi bi-list fs-3"></i>
                </button>
                <span class="fw-bold text-dark">SDIT Al Manar</span>
            </div>
        </nav>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h3 class="fw-bold mb-1">Rekap Nilai Siswa 🏆</h3>
                <p class="text-muted mb-0">Saring data nilai berdasarkan Kombinasi Kelas, Mata Pelajaran, dan Nama Siswa.</p>
            </div>
            <div class="d-flex gap-2">
                <button onclick="window.print()" class="btn btn-primary rounded-pill px-3 shadow-sm"><i class="bi bi-printer me-1"></i> Cetak PDF</button>
                <a href="nilai.php?act=excel&kelas=<?= $filter_kelas ?>&mapel=<?= urlencode($filter_mapel) ?>&search_siswa=<?= urlencode($search_siswa) ?>" class="btn btn-success rounded-pill px-3 shadow-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Excel
                </a>
            </div>
        </div>

        <div class="card table-card shadow-sm p-4 mb-4 bg-white d-print-none">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary">Filter Kelas</label>
                    <select name="kelas" class="form-select bg-light fw-semibold" onchange="this.form.submit()">
                        <option value="">-- Semua Kelas --</option>
                        <?php while ($k = mysqli_fetch_assoc($query_daftar_kelas)): ?>
                            <option value="<?= $k['kelas'] ?>" <?= $filter_kelas == $k['kelas'] ? 'selected' : '' ?>>Kelas <?= htmlspecialchars($k['kelas']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-bold text-secondary">Filter Mata Pelajaran</label>
                    <select name="mapel" class="form-select bg-light fw-semibold" onchange="this.form.submit()">
                        <option value="">-- Semua Mapel --</option>
                        <?php while ($m = mysqli_fetch_assoc($query_daftar_mapel)): ?>
                            <option value="<?= $m['mapel'] ?>" <?= $filter_mapel == $m['mapel'] ? 'selected' : '' ?>><?= htmlspecialchars($m['mapel']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-5">
                    <label class="form-label small fw-bold text-secondary">Cari Nama Siswa</label>
                    <div class="input-group">
                        <input type="text" name="search_siswa" class="form-control bg-light" placeholder="Ketik nama siswa..." value="<?= htmlspecialchars($search_siswa) ?>">
                        <button class="btn btn-success" type="submit"><i class="bi bi-search"></i> Cari</button>
                        <?php if (!empty($filter_kelas) || !empty($filter_mapel) || !empty($search_siswa)): ?>
                            <a href="nilai.php" class="btn btn-secondary"><i class="bi bi-x-circle"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card h-100 stats-card shadow-sm bg-white p-3 border-start border-primary border-4"><small class="text-muted d-block fw-bold mb-1">Total Data</small>
                    <h4 class="fw-bold text-dark mb-0"><?= $total_peserta ?></h4>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card h-100 stats-card shadow-sm bg-white p-3 border-start border-success border-4"><small class="text-muted d-block fw-bold mb-1">Rata-rata Nilai</small>
                    <h4 class="fw-bold text-success mb-0"><?= $rata_rata ?></h4>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card h-100 stats-card shadow-sm bg-white p-3 border-start border-warning border-4"><small class="text-muted d-block fw-bold mb-1">Nilai Tertinggi</small>
                    <h4 class="fw-bold text-warning mb-0"><?= $nilai_tertinggi ?></h4>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card h-100 stats-card shadow-sm bg-white p-3 border-start border-danger border-4"><small class="text-muted d-block fw-bold mb-1">Belum Diperiksa</small>
                    <h4 class="fw-bold text-danger mb-0"><?= $belum_dikoreksi ?></h4>
                </div>
            </div>
        </div>

        <div id="tabel-rekap-print" class="card table-card shadow-sm p-4 bg-white">
            <div class="mb-3">
                <h5 class="fw-bold mb-1">Laporan Rekapitulasi Nilai Siswa</h5>
                <p class="text-muted small mb-0">Kriteria: Kelas [<strong><?= !empty($filter_kelas) ? htmlspecialchars($filter_kelas) : 'Semua' ?></strong>] | Mapel [<strong><?= !empty($filter_mapel) ? htmlspecialchars($filter_mapel) : 'Semua' ?></strong>]</p>
            </div>
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-center">
                            <th width="50">No</th>
                            <th class="text-start">Nama Lengkap</th>
                            <th>Kelas</th>
                            <th class="text-start">Mata Pelajaran & Judul Tugas</th>
                            <th width="100">Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data_nilai)): ?>
                            <tr>
                                <td colspan="6" class="text-center p-5 text-muted"><i class="bi bi-clipboard-x display-4 d-block mb-3 opacity-25"></i>Tidak ditemukan data nilai.</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1;
                            foreach ($data_nilai as $row_nilai): ?>
                                <tr class="text-center">
                                    <td class="fw-bold text-muted"><?= $no++ ?></td>
                                    <td class="text-start fw-bold text-dark"><?= htmlspecialchars($row_nilai['nama_siswa']) ?></td>
                                    <td><span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-1 fw-semibold"><?= htmlspecialchars($row_nilai['kelas_siswa']) ?></span></td>
                                    <td class="text-start">
                                        <span class="d-block fw-semibold text-secondary" style="font-size: 0.85rem;"><i class="bi bi-tag-fill me-1 text-success"></i><?= htmlspecialchars($row_nilai['nama_mapel']) ?></span>
                                        <small class="text-muted"><?= htmlspecialchars($row_nilai['judul_tugas']) ?></small>
                                    </td>
                                    <td><span class="fs-5 fw-bold <?= $row_nilai['nilai_total'] >= 70 ? 'text-success' : 'text-danger' ?>"><?= $row_nilai['nilai_total'] ?? '0' ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // --- Logika Sidebar ---
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        const overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);

        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });

        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    </script>
</body>

</html>