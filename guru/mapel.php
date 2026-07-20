<?php
session_start();
/** @var mysqli $conn */
include '../config.php';

// 1. PROTEKSI HALAMAN
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../index.php");
    exit;
}

$status = "";
$pesan  = "";

// =======================================================================
// PROSES CRUD (CREATE, UPDATE, DELETE)
// =======================================================================

// A. PROSES TAMBAH (CREATE) & EDIT (UPDATE)
if (isset($_POST['simpan_mapel'])) {
    $id     = mysqli_real_escape_string($conn, $_POST['id'] ?? '');
    $nama   = mysqli_real_escape_string($conn, $_POST['nama']);

    if (empty($id)) {
        // Mode Tambah Baru
        $query = mysqli_query($conn, "INSERT INTO mapel (nama) VALUES ('$nama')");
        if ($query) {
            $status = "success";
            $pesan = "Mata pelajaran berhasil ditambahkan!";
        } else {
            $status = "error";
            $pesan = "Gagal menambahkan mata pelajaran.";
        }
    } else {
        // Mode Edit Data
        $query = mysqli_query($conn, "UPDATE mapel SET nama = '$nama' WHERE id = '$id'");
        if ($query) {
            $status = "success";
            $pesan = "Mata pelajaran berhasil diperbarui!";
        } else {
            $status = "error";
            $pesan = "Gagal memperbarui mata pelajaran.";
        }
    }
}

// B. PROSES HAPUS (DELETE)
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    $query = mysqli_query($conn, "DELETE FROM mapel WHERE id = '$id_hapus'");
    if ($query) {
        $status = "success";
        $pesan = "Mata pelajaran berhasil dihapus!";
    } else {
        $status = "error";
        $pesan = "Gagal menghapus mata pelajaran.";
    }
}

// =======================================================================
// AMBIL DATA KEBUTUHAN HALAMAN
// =======================================================================

// Ambil data tabel mapel secara langsung (Tanpa JOIN users/guru)
$sql_mapel = "SELECT id, nama AS nama_mapel FROM mapel ORDER BY nama ASC";
$res_mapel = mysqli_query($conn, $sql_mapel);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Data Mapel - SDIT Al Manar</title>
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

    <?php if (!empty($status)): ?>
        <script>
            Swal.fire({
                icon: '<?= $status ?>',
                title: '<?= $status === "success" ? "Berhasil!" : "Gagal!" ?>',
                text: '<?= $pesan ?>',
                confirmButtonColor: '#2e7d32'
            }).then(() => {
                window.location.href = 'mapel.php';
            });
        </script>
    <?php endif; ?>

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
            <a href="nilai.php" class="nav-link-custom">
                <i class="bi bi-trophy"></i> Rekap Nilai
            </a>

            <span class="nav-section-title mt-2">Data Master</span>
            <a href="users.php" class="nav-link-custom">
                <i class="bi bi-people"></i> Data User
            </a>
            <a href="mapel.php" class="nav-link-custom active-menu">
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1">Data Mata Pelajaran 🏷️</h3>
                <p class="text-muted mb-0">Kelola master data mata pelajaran pada sistem LMS.</p>
            </div>

            <button class="btn btn-success rounded-pill px-4 shadow-sm" onclick="bukaModalTambah()">
                <i class="bi bi-plus-lg me-1"></i>
                <span class="d-none d-md-inline">Tambah Mapel</span>
            </button>
        </div>

        <div class="card table-card shadow-sm p-4 bg-white">
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-center">
                            <th width="70" class="rounded-start-3">No</th>
                            <th class="text-start">Nama Mata Pelajaran</th>
                            <th width="180" class="rounded-end-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($res_mapel) == 0): ?>
                            <tr>
                                <td colspan="3" class="text-center p-5 text-muted"><i class="bi bi-tags display-4 d-block mb-3 opacity-25"></i>Belum ada data mata pelajaran.</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1;
                            while ($row = mysqli_fetch_assoc($res_mapel)): ?>
                                <tr class="text-center">
                                    <td class="fw-bold text-muted"><?= $no++ ?></td>
                                    <td class="text-start fw-bold text-dark"><?= htmlspecialchars($row['nama_mapel']) ?></td>
                                    <td>
                                        <div class="d-flex gap-2 justify-content-center">
                                            <button class="btn btn-sm btn-outline-primary rounded-pill px-3"
                                                onclick="bukaModalEdit('<?= $row['id'] ?>', '<?= htmlspecialchars($row['nama_mapel'], ENT_QUOTES) ?>')">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="konfirmasiHapus('<?= $row['id'] ?>')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?> <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalMapel" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="fw-bold text-dark" id="modalTitle">Tambah Mata Pelajaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body py-3">
                        <input type="hidden" name="id" id="mapel_id">

                        <div class="mb-2">
                            <label class="form-label small fw-bold text-secondary">Nama Mata Pelajaran</label>
                            <input type="text" name="nama" id="mapel_nama" class="form-control bg-light" placeholder="Contoh: Matematika, Bahasa Arab" required>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_mapel" class="btn btn-sm btn-success rounded-pill px-4">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // --- Logika Sidebar ---
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        const overlay = document.querySelector('.sidebar-overlay');

        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });

        overlay.addEventListener('click', function() {
            sidebar.remove('active');
            overlay.remove('active');
        });

        const bootstrapModal = new bootstrap.Modal(document.getElementById('modalMapel'));

        function bukaModalTambah() {
            document.getElementById('modalTitle').innerText = "Tambah Mata Pelajaran";
            document.getElementById('mapel_id').value = "";
            document.getElementById('mapel_nama').value = "";
            bootstrapModal.show();
        }

        function bukaModalEdit(id, nama) {
            document.getElementById('modalTitle').innerText = "Ubah Mata Pelajaran";
            document.getElementById('mapel_id').value = id;
            document.getElementById('mapel_nama').value = nama;
            bootstrapModal.show();
        }

        function konfirmasiHapus(id) {
            Swal.fire({
                title: 'Apakah anda yakin?',
                text: "Data mapel yang dihapus tidak bisa dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d32f2f',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'mapel.php?hapus=' + id;
                }
            });
        }
    </script>
</body>

</html>