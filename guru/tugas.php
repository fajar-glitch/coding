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

// Cari bagian // 2. LOGIKA PROSES SIMPAN TUGAS
if (isset($_POST['simpan_tugas'])) {
    $judul    = mysqli_real_escape_string($conn, $_POST['judul']);
    $mapel    = mysqli_real_escape_string($conn, $_POST['mapel']);
    $kategori = $_POST['kategori']; // Ambil kategori
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $deadline  = $_POST['deadline'];

    $sql = "INSERT INTO tugas (judul, mapel, kategori, deskripsi, deadline, id_guru) 
            VALUES ('$judul', '$mapel', '$kategori', '$deskripsi', '$deadline', '$id_guru')";

    if (mysqli_query($conn, $sql)) {
        $new_id = mysqli_insert_id($conn); // Ambil ID tugas yang baru saja dibuat

        if ($kategori == 'kuis') {
            // Jika kuis, arahkan langsung ke halaman buat soal
            header("Location: tambah_soal.php?id_tugas=" . $new_id);
            exit;
        } else {
            $status = "success";
            $pesan  = "Tugas baru berhasil dibagikan!";
        }
    } else {
        $status = "error";
        $pesan  = "Gagal menyimpan tugas.";
    }
}

// 3. LOGIKA HAPUS TUGAS
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    if (mysqli_query($conn, "DELETE FROM tugas WHERE id='$id_hapus' AND id_guru='$id_guru'")) {
        $status = "success";
        $pesan  = "Tugas berhasil dihapus.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Kelola Tugas - SDIT Al Manar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --sidebar-width: 250px;
            /* Diperkecil dari 280px agar lebih compact */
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
            /* Padding luar sidebar dirapatkan */
            z-index: 1040;
            transition: transform var(--transition-speed) ease;
        }

        .sidebar-header {
            padding: 4px 8px 14px 8px;
            /* Lebih rapat vertikal */
            border-bottom: 1px dashed #e2e8f0;
            margin-bottom: 12px;
            /* Jarak ke menu dipersempit */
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
            /* Jarak antar tombol menu sangat rapat */
            /* flex-grow: 1 dihilangkan agar konten tidak dipaksa melar ke bawah */
        }

        .nav-section-title {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #94a3b8;
            font-weight: 700;
            padding: 8px 12px 2px 12px;
            /* Padding diperkecil */
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 12px;
            /* Ukuran tinggi tombol menu dibuat tipis/rapat */
            color: #475569;
            font-size: 0.88rem;
            /* Font sedikit diperkecil agar proporsional */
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

        /* FOOTER SIDEBAR - SEKARANG MENEMPEL PAS DI BAWAH MENU AKHIR */
        .sidebar-footer {
            padding-top: 12px;
            margin-top: 12px;
            border-top: 1px dashed #e2e8f0;
            /* Diubah dashed agar serasi dengan pembatas header */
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
            /* Padding card ikut dirapatkan */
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

        .task-card {
            border-radius: 20px;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .task-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1) !important;
        }

        .deadline-badge {
            font-size: 0.75rem;
            padding: 5px 12px;
            border-radius: 8px;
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
            <a href="tugas.php" class="nav-link-custom active-menu">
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
                <h3 class="fw-bold">Tugas Siswa 📝</h3>
                <p class="text-muted">Berikan instruksi dan pantau progres tugas siswa.</p>
            </div>
            <button class="btn btn-success rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTugas">
                <i class="bi bi-plus-lg me-md-2"></i>
                <span class="d-none d-md-inline">Tambah Tugas</span>
            </button>
        </div>

        <div class="row">
            <?php
            // Query mengambil tugas dan menghitung jumlah pengumpul (asumsi ada tabel pengumpulan_tugas)
            $query = mysqli_query($conn, "SELECT t.*, 
                    (SELECT COUNT(*) FROM pengumpulan_tugas p WHERE p.id_tugas = t.id) as total_pengumpul 
                    FROM tugas t WHERE t.id_guru = '$id_guru' ORDER BY t.created_at DESC");

            if (mysqli_num_rows($query) > 0):
                while ($row = mysqli_fetch_assoc($query)):
                    $is_overdue = (strtotime($row['deadline']) < time());
            ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 task-card shadow-sm">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between mb-3">
                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3"><?= $row['mapel'] ?></span>
                                    <span class="deadline-badge <?= $is_overdue ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning' ?>">
                                        <i class="bi bi-clock me-1"></i> <?= date('d M, H:i', strtotime($row['deadline'])) ?>
                                    </span>
                                </div>

                                <h5 class="fw-bold mb-2"><?= $row['judul'] ?></h5>
                                <p class="text-muted small text-truncate-2"><?= substr($row['deskripsi'], 0, 100) ?>...</p>
                                <span class="badge <?= $row['kategori'] == 'kuis' ? 'bg-primary' : 'bg-secondary' ?> rounded-pill px-2  mb-4" style="font-size: 0.7rem;">
                                    <i class="bi <?= $row['kategori'] == 'kuis' ? 'bi-controller' : 'bi-file-earmark-text' ?> me-1"></i>
                                    <?= strtoupper($row['kategori']) ?>
                                </span>
                                <div class="d-flex align-items-center justify-content-between mt-auto pt-3 border-top">
                                    <div class="text-muted small">
                                        <i class="bi bi-people me-1"></i> <strong><?= $row['total_pengumpul'] ?></strong> Siswa Mengumpulkan
                                    </div>
                                    <div class="btn-group">
                                        <a href="detail_tugas.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-success rounded-start-pill">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?= $row['id'] ?>)" class="btn btn-sm btn-outline-danger rounded-end-pill">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile;
            else: ?>
                <div class="col-12 text-center py-5">
                    <div class="mb-3">
                        <i class="bi bi-clipboard-x text-muted opacity-25" style="font-size: 5rem;"></i>
                    </div>
                    <h5 class="fw-bold text-muted">Belum Ada Tugas</h5>
                    <p class="text-muted small">Klik tombol "Buat Tugas" untuk mulai berbagi tugas dengan siswa.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal fade" id="modalTugas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 25px;">
                <div class="modal-header border-0 p-4 pb-0">
                    <h5 class="fw-bold">Buat Tugas Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Judul Tugas</label>
                            <input type="text" name="judul" class="form-control rounded-3" placeholder="Contoh: Merangkum Bab 1" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Mata Pelajaran</label>
                            <select name="mapel" class="form-select rounded-3">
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
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Deadline (Batas Waktu)</label>
                            <input type="datetime-local" name="deadline" class="form-control rounded-3" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Instruksi Tugas</label>
                            <textarea name="deskripsi" class="form-control rounded-3" rows="4" placeholder="Tuliskan detail apa yang harus dikerjakan siswa..." required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Kategori Tugas</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="kategori" id="katTugas" value="tugas" checked>
                                    <label class="form-check-label small" for="katTugas">Tugas File</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="kategori" id="katKuis" value="kuis">
                                    <label class="form-check-label small" for="katKuis">Kuis Online</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" name="simpan_tugas" class="btn btn-success w-100 rounded-3 p-2 fw-bold">
                            SEBARKAN TUGAS <i class="bi bi-send ms-2"></i>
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

        function confirmDelete(id) {
            Swal.fire({
                title: 'Hapus Tugas?',
                text: "Semua data pengumpulan siswa juga akan terhapus!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Ya, Hapus'
            }).then((result) => {
                if (result.isConfirmed) window.location.href = 'tugas.php?hapus=' + id;
            });
        }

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