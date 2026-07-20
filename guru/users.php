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

// 2. PROSES CRUD & IMPORT EXCEL/CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // FORMAT IMPORT EXCEL (CSV)
    if (isset($_POST['action']) && $_POST['action'] === 'import_excel') {
        if (isset($_FILES['file_excel']['name']) && $_FILES['file_excel']['name'] != "") {
            $filename = $_FILES['file_excel']['tmp_name'];
            $file = fopen($filename, "r");

            $is_header = true;
            $berhasil = 0;
            $gagal = 0;

            while (($data = fgetcsv($file, 10000, ";")) !== FALSE) {
                // Lewati baris pertama jika itu judul kolom/header
                if ($is_header) {
                    $is_header = false;
                    continue;
                }

                // Ambil data sesuai kolom di template Excel
                $nama          = mysqli_real_escape_string($conn, $data[0] ?? '');
                $kelas         = mysqli_real_escape_string($conn, $data[1] ?? '');
                $jenis_kelamin = mysqli_real_escape_string($conn, $data[2] ?? '');
                $username      = mysqli_real_escape_string($conn, $data[3] ?? '');
                $password_raw  = $data[4] ?? '123456'; // Default password jika kosong
                $role          = strtolower(mysqli_real_escape_string($conn, $data[5] ?? 'siswa'));

                if (!empty($username) && !empty($nama)) {
                    // Cek duplikasi username
                    $cek_user = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
                    if (mysqli_num_rows($cek_user) == 0) {
                        $password_hashed = password_hash($password_raw, PASSWORD_DEFAULT);
                        $query_insert = "INSERT INTO users (nama, kelas, jenis_kelamin, username, password, role) 
                                         VALUES ('$nama', '$kelas', '$jenis_kelamin', '$username', '$password_hashed', '$role')";
                        if (mysqli_query($conn, $query_insert)) {
                            $berhasil++;
                        } else {
                            $gagal++;
                        }
                    } else {
                        $gagal++; // Username sudah ada
                    }
                }
            }
            fclose($file);
            $status = "success";
            $pesan  = "Import Selesai! $berhasil data berhasil ditambahkan, $gagal data dilewati/gagal.";
        } else {
            $status = "error";
            $pesan  = "Silakan pilih file terlebih dahulu!";
        }
    }

    // TAMBAH USER MANUAL (CREATE)
    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        $nama = mysqli_real_escape_string($conn, $_POST['nama']);
        $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
        $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = mysqli_real_escape_string($conn, $_POST['role']);

        $cek_user = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
        if (mysqli_num_rows($cek_user) > 0) {
            $status = "error";
            $pesan = "Username sudah digunakan!";
        } else {
            $query = "INSERT INTO users (nama, kelas, jenis_kelamin, username, password, role) 
                      VALUES ('$nama', '$kelas', '$jenis_kelamin', '$username', '$password', '$role')";
            if (mysqli_query($conn, $query)) {
                $status = "success";
                $pesan = "Data user berhasil ditambahkan!";
            } else {
                $status = "error";
                $pesan = "Gagal menambahkan data.";
            }
        }
    }

    // EDIT USER (UPDATE)
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        $id = mysqli_real_escape_string($conn, $_POST['id']);
        $nama = mysqli_real_escape_string($conn, $_POST['nama']);
        $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
        $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $role = mysqli_real_escape_string($conn, $_POST['role']);

        if (!empty($_POST['password'])) {
            $pass_hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $query = "UPDATE users SET nama='$nama', kelas='$kelas', jenis_kelamin='$jenis_kelamin', username='$username', password='$pass_hashed', role='$role' WHERE id='$id'";
        } else {
            $query = "UPDATE users SET nama='$nama', kelas='$kelas', jenis_kelamin='$jenis_kelamin', username='$username', role='$role' WHERE id='$id'";
        }

        if (mysqli_query($conn, $query)) {
            $status = "success";
            $pesan = "Data user berhasil diperbarui!";
        } else {
            $status = "error";
            $pesan = "Gagal memperbarui data.";
        }
    }
}

// HAPUS USER (DELETE)
if (isset($_GET['delete'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['delete']);
    if (mysqli_query($conn, "DELETE FROM users WHERE id = '$id_hapus'")) {
        header("Location: users.php?status=success&pesan=User berhasil dihapus");
        exit;
    } else {
        header("Location: users.php?status=error&pesan=Gagal menghapus user");
        exit;
    }
}

if (isset($_GET['status'])) {
    $status = $_GET['status'];
    $pesan = $_GET['pesan'];
}

// 3. AMBIL DATA USERS (READ)
$filter_role = $_GET['filter_role'] ?? '';
$filter_kelas = $_GET['filter_kelas'] ?? '';

$sql = "SELECT * FROM users WHERE 1=1";
if (!empty($filter_kelas)) {
    $sql .= " AND kelas = '" . mysqli_real_escape_string($conn, $filter_kelas) . "'";
}
if (!empty($filter_role)) {
    $sql .= " AND role = '" . mysqli_real_escape_string($conn, $filter_role) . "'";
}
$sql .= " ORDER BY role ASC, kelas ASC, nama ASC";
$query_users = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Daftar Pengguna & Siswa - SDIT Al Manar</title>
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
            <a href="nilai.php" class="nav-link-custom">
                <i class="bi bi-trophy"></i> Rekap Nilai
            </a>

            <span class="nav-section-title mt-2">Data Master</span>
            <a href="users.php" class="nav-link-custom active-menu">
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
                <h3 class="fw-bold mb-1">Manajemen Data Pengguna 👥</h3>
                <p class="text-muted mb-0">Kelola informasi akun Administrator, Guru, dan Siswa SDIT Al Manar.</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalExcel">
                    <i class="bi bi-file-earmark-excel me-1"></i> Import Excel
                </button>
                <button class="btn btn-success rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Manual
                </button>
            </div>
        </div>

        <div class="card table-card shadow-sm p-4 mb-4 bg-white">
            <form method="GET" action="" class="row g-3 align-items-center">
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-secondary">Filter Hak Akses (Role)</label>
                    <select name="filter_role" class="form-select bg-light fw-semibold" onchange="this.form.submit()">
                        <option value="">Semua Hak Akses</option>
                        <option value="guru" <?= $filter_role == 'guru' ? 'selected' : '' ?>>Guru</option>
                        <option value="siswa" <?= $filter_role == 'siswa' ? 'selected' : '' ?>>Siswa</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-secondary">Filter Kelas</label>
                    <select name="filter_kelas" class="form-select bg-light fw-semibold" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        <option value="5A" <?= $filter_kelas == '5A' ? 'selected' : '' ?>>Kelas 5A</option>
                        <option value="5B" <?= $filter_kelas == '5B' ? 'selected' : '' ?>>Kelas 5B</option>
                        <option value="6" <?= $filter_kelas == '6' ? 'selected' : '' ?>>Kelas 6</option>
                    </select>
                </div>
            </form>
        </div>

        <div class="card table-card shadow-sm p-4 bg-white">
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-center">
                            <th width="60" class="rounded-start-3">No</th>
                            <th class="text-start">Nama Lengkap</th>
                            <th>Username</th>
                            <th>L/P</th>
                            <th>Kelas</th>
                            <th>Hak Akses</th>
                            <th width="140" class="rounded-end-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($query_users) === 0): ?>
                            <tr>
                                <td colspan="7" class="text-center p-5 text-muted">Data user tidak ditemukan.</td>
                            </tr>
                            <?php else: $no = 1;
                            while ($user = mysqli_fetch_assoc($query_users)): ?>
                                <tr class="text-center">
                                    <td class="fw-bold text-muted"><?= $no++ ?></td>
                                    <td class="text-start fw-bold text-dark"><?= htmlspecialchars($user['nama']) ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($user['username']) ?></td>
                                    <td><?= htmlspecialchars($user['jenis_kelamin']) ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1"><?= htmlspecialchars($user['kelas'] ?: '-') ?></span>
                                    </td>
                                    <td>
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-3">Admin</span>
                                        <?php elseif ($user['role'] === 'guru'): ?>
                                            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3">Guru</span>
                                        <?php else: ?>
                                            <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3">Siswa</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1 justify-content-center">
                                            <button class="btn btn-sm btn-outline-primary rounded-circle btn-edit" data-bs-toggle="modal" data-bs-target="#modalEdit"
                                                data-id="<?= $user['id'] ?>" data-nama="<?= $user['nama'] ?>" data-kelas="<?= $user['kelas'] ?>"
                                                data-jk="<?= $user['jenis_kelamin'] ?>" data-username="<?= $user['username'] ?>" data-role="<?= $user['role'] ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button onclick="konfirmasiHapus(<?= $user['id'] ?>)" class="btn btn-sm btn-outline-danger rounded-circle">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                        <?php endwhile;
                        endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalExcel" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content p-3">
                <div class="modal-header border-0 pb-0">
                    <h5 class="fw-bold"><i class="bi bi-file-earmark-spreadsheet me-2 text-success"></i>Import via Excel (CSV)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="import_excel">
                    <div class="modal-body">
                        <div class="alert alert-info rounded-4 small mb-3">
                            <h6 class="fw-bold mb-1">💡 Aturan Struktur File Excel/CSV:</h6>
                            <p class="mb-0">Pastikan urutan susunan kolom di file excel Anda adalah sebagai berikut:</p>
                            <ol class="mt-1 mb-2">
                                <li><b>nama</b> (Contoh: Budi Santoso)</li>
                                <li><b>kelas</b> (Contoh: 5A / 5B / 6)</li>
                                <li><b>jenis_kelamin</b> (Isi dengan huruf: <b>L</b> atau <b>P</b>)</li>
                                <li><b>username</b> (Nama login unik tanpa spasi)</li>
                                <li><b>password</b> (Kata sandi akun siswa)</li>
                                <li><b>role</b> (Ketik: <b>siswa</b> / <b>guru</b>)</li>
                            </ol>
                            <span class="text-danger fw-bold">*Penting:</span> Saat menyimpan file di Excel, pilih format <b>CSV (Semicolon delimited) (*.csv)</b>.
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Pilih File CSV / Excel</label>
                            <input type="file" name="file_excel" class="form-control" accept=".csv" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3 btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success rounded-pill px-4 btn-sm">Mulai Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content p-3">
                <div class="modal-header border-0 pb-0">
                    <h5 class="fw-bold"><i class="bi bi-person-plus me-2 text-success"></i>Tambah User Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" placeholder="Contoh: Ahmad Fauzi" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-bold">Kelas</label>
                                <select name="kelas" class="form-select">
                                    <option value="">- Pilih -</option>
                                    <option value="5A">Kelas 5A</option>
                                    <option value="5B">Kelas 5B</option>
                                    <option value="6">Kelas 6</option>
                                    <option value="Guru/Staff">Guru / Staff</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Jenis Kelamin</label>
                                <select name="jenis_kelamin" class="form-select" required>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Hak Akses (Role)</label>
                            <select name="role" class="form-select" required>
                                <option value="siswa">Siswa</option>
                                <option value="guru">Guru</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <hr>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Username</label>
                            <input type="text" name="username" class="form-control" placeholder="username_unik" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Password Akun</label>
                            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3 btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success rounded-pill px-4 btn-sm">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content p-3">
                <div class="modal-header border-0 pb-0">
                    <h5 class="fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Ubah Data User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit-id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Nama Lengkap</label>
                            <input type="text" name="nama" id="edit-nama" class="form-control" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-bold">Kelas</label>
                                <select name="kelas" id="edit-kelas" class="form-select">
                                    <option value="">- Pilih -</option>
                                    <option value="5A">Kelas 5A</option>
                                    <option value="5B">Kelas 5B</option>
                                    <option value="6">Kelas 6</option>
                                    <option value="Guru/Staff">Guru / Staff</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Jenis Kelamin</label>
                                <select name="jenis_kelamin" id="edit-jk" class="form-select" required>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Hak Akses (Role)</label>
                            <select name="role" id="edit-role" class="form-select" required>
                                <option value="siswa">Siswa</option>
                                <option value="guru">Guru</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <hr>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Username</label>
                            <input type="text" name="username" id="edit-username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Ganti Password <span class="text-muted font-normal">(Kosongkan jika tidak diubah)</span></label>
                            <input type="password" name="password" class="form-control" placeholder="Isi hanya jika ingin ganti password">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3 btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 btn-sm">Perbarui Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Logika Sidebar Responsif
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        const overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);

        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });

        // Passing data user ke form modal edit
        const editButtons = document.querySelectorAll('.btn-edit');
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                document.getElementById('edit-id').value = this.dataset.id;
                document.getElementById('edit-nama').value = this.dataset.nama;
                document.getElementById('edit-kelas').value = this.dataset.kelas;
                document.getElementById('edit-jk').value = this.dataset.jk;
                document.getElementById('edit-username').value = this.dataset.username;
                document.getElementById('edit-role').value = this.dataset.role;
            });
        });

        // Konfirmasi Hapus Data dengan SweetAlert2
        function konfirmasiHapus(id) {
            Swal.fire({
                title: 'Apakah anda yakin?',
                text: "Data akun ini akan dihapus permanen dari basis data lms!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus Akun!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `siswa.php?delete=${id}`;
                }
            });
        }

        // Tampilkan Notifikasi Alert PHP
        <?php if ($status): ?>
            Swal.fire({
                icon: '<?= $status ?>',
                title: '<?= $pesan ?>',
                confirmButtonColor: '#8cc63f'
            });
        <?php endif; ?>
    </script>
</body>

</html>