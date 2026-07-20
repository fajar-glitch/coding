<?php
session_start();
/** @var mysqli $conn */
include '../config.php';

// 1. PROTEKSI HALAMAN SISWA
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../index.php");
    exit;
}

$id_siswa = $_SESSION['id'];
$nama_siswa = $_SESSION['nama'];
$kelas = $_SESSION['kelas'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Siswa Dashboard - SDIT Al Manar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: #f4f7fa;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .welcome-banner {
            background: linear-gradient(135deg, #8cc63f 0%, #7ab337 100%);
            border-radius: 30px;
            color: white;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 10px 20px rgba(140, 198, 63, 0.2);
        }

        .stat-card {
            border-radius: 20px;
            border: none;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .nav-pills .nav-link {
            border-radius: 12px;
            color: #64748b;
            font-weight: 600;
        }

        .nav-pills .nav-link.active {
            background-color: #8cc63f;
            color: white;
        }

        .materi-card {
            border-radius: 20px;
            border: none;
            overflow: hidden;
            transition: all 0.3s;
        }

        .materi-card:hover {
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .icon-box {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .logo-wrapper img {
            animation: pulse-logo 3s ease-in-out infinite;
        }

        @keyframes pulse-logo {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }

            100% {
                transform: scale(1);
            }
        }
    </style>
</head>

<body>

    <div class="container py-5">
        <div class="welcome-banner d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center w-100 justify-content-between justify-content-md-start">
                <div class="d-flex align-items-center">
                    <div class="logo-wrapper me-4 d-none d-sm-block">
                        <img src="../img/SDIT Al Manar.png" alt="Logo" style="width: 80px; height: 80px; object-fit: contain; filter: drop-shadow(0 5px 15px rgba(0,0,0,0.1));">
                    </div>
                    <div>
                        <h2 class="fw-bold mb-1 fs-3 fs-sm-2">Assalamu'alaikum, <?= $nama_siswa ?> kelas <?= $kelas ?>! 👋</h2>
                        <p class="mb-0 opacity-75 d-none d-sm-block">Sudah siap belajar hal baru hari ini?</p>

                        <div class="d-block d-md-none mt-2">
                            <a href="../logout.php" class="btn btn-light btn-sm rounded-pill px-3 fw-bold text-success shadow-sm">Keluar</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-none d-md-block">
                <a href="../logout.php" class="btn btn-light rounded-pill px-4 fw-bold text-success shadow-sm">Keluar</a>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-6 col-md-3">
                <div class="card stat-card shadow-sm p-3 text-center">
                    <h3 class="fw-bold text-success mb-0">
                        <?php echo mysqli_num_rows(mysqli_query($conn, "SELECT id FROM materi")); ?>
                    </h3>
                    <small class="text-muted">Materi Ajar</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card stat-card shadow-sm p-3 text-center">
                    <h3 class="fw-bold text-warning mb-0">
                        <?php echo mysqli_num_rows(mysqli_query($conn, "SELECT id FROM tugas")); ?>
                    </h3>
                    <small class="text-muted">Total Tugas</small>
                </div>
            </div>
        </div>

        <ul class="nav nav-pills mb-4 gap-2" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active px-4 py-2" id="materi-tab" data-bs-toggle="pill" data-bs-target="#materi" type="button">Materi</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link px-4 py-2" id="tugas-tab" data-bs-toggle="pill" data-bs-target="#tugas" type="button">Tugas Saya</button>
            </li>
        </ul>

        <div class="tab-content" id="pills-tabContent">
            <div class="tab-pane fade show active" id="materi" role="tabpanel">
                <div class="row g-4">
                    <?php
                    $res_materi = mysqli_query($conn, "SELECT m.*, u.nama FROM materi m LEFT JOIN users u ON m.id_guru = u.id ORDER BY tgl_upload DESC");
                    while ($m = mysqli_fetch_assoc($res_materi)):
                    ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card materi-card shadow-sm h-100">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="icon-box bg-success bg-opacity-10 text-success me-3">
                                            <i class="bi bi-journal-text"></i>
                                        </div>
                                        <div>
                                            <span class="badge bg-light text-dark mb-1"><?= $m['mapel'] ?></span>
                                            <h6 class="fw-bold mb-0 text-truncate" style="max-width: 150px;"><?= $m['judul'] ?></h6>
                                        </div>
                                    </div>
                                    <p class="small text-muted mb-4 d-flex justify-content-between align-items-center">
                                        <span>
                                            <i class="bi bi-person me-1"></i> <?= $m['nama'] ?>
                                        </span>
                                        <span>
                                            <i class="bi bi-clock me-1"></i> <?= date('d M Y', strtotime($m['tgl_upload'])) ?>
                                        </span>
                                    </p>
                                    <a href="baca_materi.php?id=<?= $m['id'] ?>" class="btn btn-outline-success w-100 rounded-pill fw-bold">Buka Materi</a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <div class="tab-pane fade" id="tugas" role="tabpanel">
                <div class="row g-4">
                    <?php
                    $sql = "SELECT t.*, p.id AS id_kumpul, p.nilai 
                            FROM tugas t 
                            LEFT JOIN pengumpulan_tugas p ON t.id = p.id_tugas AND p.id_siswa = '$id_siswa'
                            ORDER BY t.deadline ASC";

                    $res_tugas = mysqli_query($conn, $sql);

                    while ($t = mysqli_fetch_assoc($res_tugas)):
                        $sudah_kumpul = ($t['id_kumpul'] !== null);
                    ?>
                        <div class="col-md-12">
                            <div class="card materi-card shadow-sm">
                                <div class="card-body p-4 d-md-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        <div class="icon-box <?= $sudah_kumpul ? 'bg-success text-white' : 'bg-warning bg-opacity-10 text-warning' ?> me-3">
                                            <i class="bi <?= $sudah_kumpul ? 'bi-check-all' : 'bi-clock-history' ?>"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-1"><?= $t['judul'] ?></h6>
                                            <small class="text-muted">Batas waktu: <?= date('d M, H:i', strtotime($t['deadline'])) ?></small>
                                        </div>
                                    </div>
                                    <div class="mt-3 mt-md-0">
                                        <?php if ($sudah_kumpul): ?>
                                            <span class="badge bg-success rounded-pill px-3 py-2 me-2">Selesai</span>
                                            <a href="detail_tugas.php?id=<?= $t['id'] ?>" class="btn btn-light rounded-pill btn-sm px-4">Lihat Nilai</a>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2 me-2">Belum dikumpul</span>
                                            <a href="kerjakan_tugas.php?id=<?= $t['id'] ?>" class="btn btn-success rounded-pill btn-sm px-4">Kerjakan</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>