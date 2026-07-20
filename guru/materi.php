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

// 2. LOGIKA PROSES SIMPAN (HANYA FILE)
if (isset($_POST['simpan'])) {
    $judul   = mysqli_real_escape_string($conn, $_POST['judul']);
    $mapel   = mysqli_real_escape_string($conn, $_POST['mapel']);
    $id_guru = $_SESSION['id'];
    $new_filename = "";

    if (!empty($_FILES['file_materi']['name'])) {
        $filename = $_FILES['file_materi']['name'];
        $ext      = pathinfo($filename, PATHINFO_EXTENSION);
        $new_filename = time() . "_" . uniqid() . "." . $ext;

        if (!is_dir('../uploads/materi')) mkdir('../uploads/materi', 0777, true);
        move_uploaded_file($_FILES['file_materi']['tmp_name'], "../uploads/materi/" . $new_filename);

        // Query hanya menyimpan Judul, Mapel, Nama File, dan ID Guru
        $sql = "INSERT INTO materi (judul, mapel, nama_file, id_guru) 
                VALUES ('$judul', '$mapel', '$new_filename', '$id_guru')";

        if (mysqli_query($conn, $sql)) {
            $status = "success";
            $pesan  = "Materi berhasil diunggah!";
        } else {
            $status = "error";
            $pesan  = "Gagal menyimpan ke database.";
        }
    } else {
        $status = "error";
        $pesan  = "Wajib memilih file materi!";
    }
}

// 3. LOGIKA PROSES HAPUS
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    $ambil = mysqli_query($conn, "SELECT nama_file FROM materi WHERE id='$id_hapus'");
    $data_file = mysqli_fetch_assoc($ambil);

    if ($data_file && !empty($data_file['nama_file'])) {
        $path = "../uploads/materi/" . $data_file['nama_file'];
        if (file_exists($path)) unlink($path);
    }

    if (mysqli_query($conn, "DELETE FROM materi WHERE id='$id_hapus'")) {
        // MENGGUNAKAN SESSION AGAR PESAN TETAP MUNCUL SETELAH REDIRECT
        $_SESSION['status'] = "success";
        $_SESSION['pesan']  = "Materi telah dihapus.";
    } else {
        $_SESSION['status'] = "error";
        $_SESSION['pesan']  = "Gagal menghapus materi.";
    }

    // REDIRECT UNTUK MEMBERSIHKAN URL DARI '?hapus=...'
    header("Location: materi.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Kelola Materi - SDIT Al Manar</title>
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
            <a href="materi.php" class="nav-link-custom active-menu">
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">Materi Ajar 📚</h3>
                <p class="text-muted small mb-0">Kelola bahan ajar untuk siswa-siswi Anda.</p>
            </div>

            <button class="btn btn-success rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-lg me-md-2"></i>
                <span class="d-none d-md-inline">Tambah Materi</span>
            </button>
        </div>

        <div class="card border-0 shadow-sm p-4" style="border-radius: 20px;">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr class="small text-uppercase text-muted">
                            <th>Materi</th>
                            <th>Mapel</th>
                            <th>Tanggal</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $res = mysqli_query($conn, "SELECT * FROM materi ORDER BY tgl_upload DESC");
                        if (mysqli_num_rows($res) > 0):
                            while ($row = mysqli_fetch_assoc($res)):
                        ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="icon-circle bg-success bg-opacity-10 text-success me-3" style="width: 40px; height: 40px; font-size: 1rem;">
                                                <i class="bi bi-file-earmark-text"></i>
                                            </div>
                                            <span class="fw-semibold"><?php echo $row['judul']; ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-success-subtle text-success rounded-pill px-3"><?php echo $row['mapel']; ?></span></td>
                                    <td class="small text-muted"><?php echo date('d M Y', strtotime($row['tgl_upload'])); ?></td>
                                    <td class="text-center">
                                        <?php if (!empty($row['nama_file'])): ?>
                                            <a href="../uploads/materi/<?php echo $row['nama_file']; ?>" target="_blank" class="btn btn-sm btn-warning border rounded-pill me-1 text-white">
                                                <i class="bi bi-file-earmark-arrow-down"></i>
                                            </a>
                                        <?php endif; ?>

                                        <a href="baca_materi.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info text-white border-0 rounded-pill me-1">
                                            <i class="bi bi-eye"></i>
                                        </a>

                                        <button onclick="confirmDelete(<?php echo $row['id']; ?>)" class="btn btn-sm btn-danger bg-opacity-10 text-white border-0 rounded-pill">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile;
                        else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">Belum ada materi yang diunggah.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 25px;">
                <div class="modal-header border-0 p-4 pb-0">
                    <h5 class="fw-bold mb-0">Upload Materi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-success">Judul Materi</label>
                            <input type="text" name="judul" class="form-control rounded-4 p-3 bg-light border-0" placeholder="Contoh: Aljabar Dasar" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-success">Mata Pelajaran</label>
                            <select name="mapel" class="form-select rounded-4 p-3 bg-light border-0" required>
                                <option value="">-- Pilih Mata Pelajaran --</option>
                                <?php
                                // 1. Ambil data dari tabel mapel
                                $query_mapel = mysqli_query($conn, "SELECT nama FROM mapel ORDER BY nama ASC");

                                // 2. Lakukan perulangan untuk menampilkan semua mapel sebagai opsi
                                while ($mp = mysqli_fetch_assoc($query_mapel)):
                                ?>
                                    <option value="<?= htmlspecialchars($mp['nama']) ?>">
                                        <?= htmlspecialchars($mp['nama']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-bold text-success">Pilih File (PDF/Gambar/Doc)</label>
                            <div class="p-3 border border-2 border-dashed rounded-4 bg-light text-center">
                                <input type="file" name="file_materi" class="form-control" required>
                            </div>
                        </div>
                        <button type="submit" name="simpan" class="btn btn-success w-100 rounded-4 p-3 fw-bold shadow-sm">
                            UNGGAH MATERI <i class="bi bi-cloud-arrow-up ms-2"></i>
                        </button>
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

        // --- Konfirmasi Hapus ---
        function confirmDelete(id) {
            Swal.fire({
                title: 'Hapus Materi?',
                text: "Data tidak bisa dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Ya, Hapus'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'materi.php?hapus=' + id;
                }
            });
        }

        // --- Alert Flash Message ---
        <?php if (isset($_SESSION['status'])): ?>
            Swal.fire({
                icon: '<?= $_SESSION['status'] ?>',
                title: '<?= $_SESSION['pesan'] ?>',
                confirmButtonColor: '#8cc63f'
            });
            <?php
            // Hapus session setelah alert muncul agar tidak muncul lagi saat refresh
            unset($_SESSION['status']);
            unset($_SESSION['pesan']);
            ?>
        <?php endif; ?>

        // Tambahkan juga untuk variabel $status (proses simpan)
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