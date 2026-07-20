<?php
session_start();
/** @var mysqli $conn */
include '../config.php';

if (!isset($_SESSION['login'])) {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: materi.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
// Mengambil nama_lengkap dari tabel users (sesuai diskusi sebelumnya)
$query = mysqli_query($conn, "SELECT m.*, u.nama as nama_pengajar 
                              FROM materi m 
                              LEFT JOIN users u ON m.id_guru = u.id 
                              WHERE m.id = '$id'");
$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "Materi tidak ditemukan.";
    exit;
}

$file_path = "../uploads/materi/" . $data['nama_file'];
$file_ext  = strtolower(pathinfo($data['nama_file'], PATHINFO_EXTENSION));
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title><?= $data['judul'] ?> - SDIT Al Manar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-grad: linear-gradient(135deg, #8cc63f 0%, #7ab337 100%);
            --glass-bg: rgba(255, 255, 255, 0.8);
        }

        body {
            background: #f0f4f8;
            background-image: radial-gradient(#8cc63f22 1px, transparent 1px);
            background-size: 20px 20px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #2d3748;
        }

        .glass-card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 24px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
        }

        .btn-premium-back {
            background: white;
            border: none;
            border-radius: 15px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .btn-premium-back:hover {
            transform: translateX(-5px);
            background: #fdfdfd;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
        }

        .badge-subject {
            background: var(--primary-grad);
            color: white;
            padding: 8px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.85rem;
            box-shadow: 0 4px 12px rgba(140, 198, 63, 0.3);
        }

        .materi-header {
            padding: 2.5rem;
            margin-bottom: 2rem;
            animation: fadeInDown 0.6s ease-out;
        }

        .file-viewer-container {
            border-radius: 24px;
            overflow: hidden;
            background: #ffffff;
            min-height: 70vh;
            animation: fadeInUp 0.8s ease-out;
        }

        .file-viewer-frame {
            width: 100%;
            height: 75vh;
            border: none;
        }

        .empty-state-icon {
            font-size: 5rem;
            background: linear-gradient(135deg, #cbd5e0 0%, #a0aec0 100%);

            /* Tambahkan baris di bawah ini */
            -webkit-background-clip: text;
            /* Untuk Chrome, Safari, dan Edge lama */
            background-clip: text;
            /* Standar properti untuk Firefox dan browser modern */

            -webkit-text-fill-color: transparent;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Customize scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #8cc63f;
            border-radius: 10px;
        }
    </style>
</head>

<body>

    <div class="container py-5">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <a href="dashboard.php" class="btn btn-premium-back text-dark">
                <i class="bi bi-chevron-left me-2 text-success"></i> Kembali ke List
            </a>
            <div class="badge-subject">
                <i class="bi bi-book-half me-2"></i> <?= $data['mapel'] ?>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="glass-card materi-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="fw-bold mb-3" style="letter-spacing: -1px;"><?= $data['judul'] ?></h1>
                            <div class="d-flex gap-4 text-muted small fw-medium">
                                <span><i class="bi bi-person-circle me-2 text-success"></i> <?= $data['nama_pengajar'] ?? 'Admin SDIT' ?></span>
                                <span><i class="bi bi-calendar-event me-2 text-success"></i> <?= date('d M Y', strtotime($data['tgl_upload'])) ?></span>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end mt-4 mt-md-0">
                            <a href="<?= $file_path ?>" download class="btn btn-success rounded-4 px-4 py-3 fw-bold shadow-sm">
                                <i class="bi bi-cloud-arrow-down-fill me-2"></i> Download Materi
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="glass-card file-viewer-container">
                    <?php if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'webp'])): ?>
                        <div class="p-4 text-center bg-white">
                            <img src="<?= $file_path ?>" class="img-fluid rounded-4" style="max-height: 80vh; object-fit: contain;" alt="Materi Visual">
                        </div>
                    <?php elseif ($file_ext == 'pdf'): ?>
                        <iframe src="<?= $file_path ?>#toolbar=0" class="file-viewer-frame"></iframe>
                    <?php else: ?>
                        <div class="py-5 text-center">
                            <div class="empty-state-icon mb-4">
                                <i class="bi bi-file-earmark-lock2"></i>
                            </div>
                            <h3 class="fw-bold">Pratinjau Tidak Tersedia</h3>
                            <p class="text-muted mx-auto" style="max-width: 400px;">Format file <strong>.<?= $file_ext ?></strong> tidak mendukung tampilan langsung. Silakan klik tombol di bawah untuk membuka materi.</p>
                            <a href="<?= $file_path ?>" class="btn btn-lg btn-primary rounded-pill px-5 mt-3 shadow">
                                Buka File Sekarang
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <footer class="text-center mt-5 text-muted small">
            <p>&copy; 2026 SDIT Al Manar - Media Pembelajaran Digital</p>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>