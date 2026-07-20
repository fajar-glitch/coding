<?php
session_start();
/** @var mysqli $conn */
include '../config.php';

// Proteksi Halaman: Hanya guru yang boleh masuk
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../index.php");
    exit;
}

// Ambil data statistik dinamis dari database
$id_guru = $_SESSION['id'];
$jml_materi = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM materi"));
$jml_siswa  = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users WHERE role='siswa'"));
$jml_tugas  = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM tugas"));

// Ambil data 3 materi terakhir yang diterbitkan secara dinamis
$query_materi_terakhir = mysqli_query($conn, "SELECT * FROM materi ORDER BY id DESC LIMIT 3");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Dashboard Guru - SDIT Al Manar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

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
            <a href="dashboard.php" class="nav-link-custom active-menu">
                <i class="bi bi-grid-1x2"></i> Beranda
            </a>
            <a href="materi.php" class="nav-link-custom">
                <i class="bi bi-book"></i> Materi Ajar
            </a>
            <a href="tugas.php" class="nav-link-custom">
                <i class="bi bi-pencil-square"></i> Tugas Siswa
            </a>
            <a href="nilai.php" class="nav-link-custom">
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

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-5">
            <div>
                <?php
                $sapaan = (isset($_SESSION['jenis_kelamin']) && $_SESSION['jenis_kelamin'] == 'L') ? "Pak" : "Bu";
                ?>
                <h3 class="fw-bold text-dark mb-1">
                    Halo, <?php echo $sapaan . " " . htmlspecialchars($_SESSION['nama']); ?>! 👋
                </h3>
                <p class="text-muted mb-0" style="font-size: 0.95rem;">Semangat mengajar di SDIT Al Manar hari ini.</p>
            </div>
            <div class="d-none d-md-block">
                <span class="badge bg-white text-dark shadow-sm p-2 px-3 rounded-pill border fw-semibold">
                    <i class="bi bi-calendar3 me-2 text-success"></i> <?php echo date('d F Y'); ?>
                </span>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="stat-card">
                    <div>
                        <small class="text-muted d-block mb-1 fw-medium">Materi Terbit</small>
                        <h3 class="fw-bold text-dark mb-0"><?php echo $jml_materi; ?></h3>
                    </div>
                    <div class="icon-circle bg-success bg-opacity-10 text-success">
                        <i class="bi bi-journal-bookmark"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card" style="border-left: 4px solid #0d6efd !important;">
                    <div>
                        <small class="text-muted d-block mb-1 fw-medium">Total Siswa</small>
                        <h3 class="fw-bold text-dark mb-0"><?php echo $jml_siswa; ?></h3>
                    </div>
                    <div class="icon-circle bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div>
                        <small class="text-muted d-block mb-1 fw-medium">Tugas Aktif</small>
                        <h3 class="fw-bold text-dark mb-0"><?php echo $jml_tugas; ?></h3>
                    </div>
                    <div class="icon-circle bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-clipboard-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-7">
                <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 20px;">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0 text-dark">Materi Terakhir</h5>
                        <a href="materi.php" class="btn btn-link text-success fw-bold text-decoration-none p-0 small">Lihat Semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-uppercase text-muted" style="font-size: 0.75rem;">
                                    <th>Materi</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($query_materi_terakhir) === 0): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted small">Belum ada materi yang diunggah.</td>
                                    </tr>
                                    <?php else: while ($materi = mysqli_fetch_assoc($query_materi_terakhir)): ?>
                                        <tr>
                                            <td class="fw-semibold text-dark"><?php echo htmlspecialchars($materi['judul'] ?? 'Materi Tanpa Judul'); ?></td>
                                            <td class="text-secondary"><?php echo htmlspecialchars($materi['mapel'] ?? '-'); ?></td>
                                            <td><span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3">Terbit</span></td>
                                        </tr>
                                <?php endwhile;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 20px;">
                    <h5 class="fw-bold mb-4 text-dark">Aksi Cepat</h5>
                    <div class="d-grid gap-3">
                        <button class="btn btn-light border p-3 text-start rounded-4 text-dark fw-medium btn-quick" onclick="location.href='materi.php'">
                            <i class="bi bi-cloud-upload text-success me-3 fs-5"></i> Upload Materi Baru
                        </button>
                        <button class="btn btn-light border p-3 text-start rounded-4 text-dark fw-medium btn-quick" onclick="location.href='tugas.php'">
                            <i class="bi bi-file-earmark-plus text-primary me-3 fs-5"></i> Buat Tugas Harian
                        </button>
                        <button class="btn btn-light border p-3 text-start rounded-4 text-dark fw-medium btn-quick" onclick="location.href='users.php'">
                            <i class="bi bi-file-earmark-excel text-success me-3 fs-5"></i> Kelola & Import Siswa Excel
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        const overlay = document.getElementById('sidebarOverlay');

        toggleBtn.addEventListener('click', function() {
            sidebar.classList.add('active');
            overlay.classList.add('active');
        });

        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    </script>
</body>

</html>