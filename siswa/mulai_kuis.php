<?php
session_start();
/** @var mysqli $conn */
include '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../index.php");
    exit;
}

$id_siswa = $_SESSION['id'];
$id_tugas = mysqli_real_escape_string($conn, $_GET['id']);

// 1. Ambil Detail Kuis
$query = "SELECT t.*, u.nama as nama_guru 
          FROM tugas t 
          LEFT JOIN users u ON t.id_guru = u.id 
          WHERE t.id = '$id_tugas' AND t.kategori = 'kuis'";
$tugas = mysqli_fetch_assoc(mysqli_query($conn, $query));

if (!$tugas) {
    header("Location: dashboard.php");
    exit;
}

// 2. Hitung Jumlah Soal
$query_soal = mysqli_query($conn, "SELECT COUNT(*) as total FROM kuis_soal WHERE id_tugas = '$id_tugas'");
$total_soal = mysqli_fetch_assoc($query_soal)['total'];

// 3. Cek apakah sudah pernah mengerjakan
$cek_kumpul = mysqli_query($conn, "SELECT id FROM pengumpulan_tugas WHERE id_tugas = '$id_tugas' AND id_siswa = '$id_siswa'");
if (mysqli_num_rows($cek_kumpul) > 0) {
    header("Location: kerjakan_tugas.php?id=$id_tugas"); // Arahkan ke halaman status jika sudah beres
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mulai Kuis - <?= $tugas['judul'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: #f0f4f8;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .quiz-card {
            border-radius: 30px;
            border: none;
            overflow: hidden;
        }

        .quiz-header {
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
            color: white;
            padding: 40px 20px;
        }

        .info-pill {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 10px 20px;
            backdrop-filter: blur(5px);
        }

        .instruction-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .instruction-icon {
            width: 32px;
            height: 32px;
            background: #e0e7ff;
            color: #4338ca;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            flex-shrink: 0;
        }

        .btn-start {
            background: #10b981;
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 15px;
            font-weight: 800;
            transition: 0.3s;
        }

        .btn-start:hover {
            background: #059669;
            transform: translateY(-3px);
            color: white;
        }
    </style>
</head>

<body>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="card quiz-card shadow-lg">
                    <div class="quiz-header text-center">
                        <span class="badge bg-white text-primary mb-3 px-3 py-2 rounded-pill fw-bold"><?= strtoupper($tugas['mapel']) ?></span>
                        <h2 class="fw-bold mb-4"><?= $tugas['judul'] ?></h2>

                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            <div class="info-pill">
                                <i class="bi bi-list-ol me-2"></i> <?= $total_soal ?> Soal
                            </div>
                            <div class="info-pill">
                                <i class="bi bi-clock me-2"></i> <?= $tugas['durasi'] ?> Menit
                            </div>
                            <div class="info-pill">
                                <i class="bi bi-person me-2"></i> <?= $tugas['nama_guru'] ?>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-5">
                        <h5 class="fw-bold mb-4 text-center">Instruksi Pengerjaan</h5>

                        <div class="instruction-item">
                            <div class="instruction-icon"><i class="bi bi-check2-circle"></i></div>
                            <div>Pastikan koneksi internet stabil selama mengerjakan kuis.</div>
                        </div>
                        <div class="instruction-item">
                            <div class="instruction-icon"><i class="bi bi-laptop"></i></div>
                            <div>Jangan menutup tab browser atau berpindah aplikasi agar sesi tidak berakhir.</div>
                        </div>
                        <div class="instruction-item">
                            <div class="instruction-icon"><i class="bi bi-hourglass-split"></i></div>
                            <div>Waktu akan mulai dihitung mundur saat Anda menekan tombol mulai.</div>
                        </div>
                        <div class="instruction-item">
                            <div class="instruction-icon"><i class="bi bi-send-check"></i></div>
                            <div>Klik tombol "Selesai" di akhir soal untuk mengirimkan jawaban Anda.</div>
                        </div>

                        <hr class="my-4 opacity-50">

                        <div class="text-center">
                            <p class="text-muted small mb-4">Dengan menekan tombol di bawah, Anda setuju untuk mengerjakan kuis dengan jujur.</p>

                            <div class="d-grid gap-2">
                                <a href="pengerjaan_kuis.php?id=<?= $id_tugas ?>" class="btn btn-start shadow">
                                    MULAI KERJAKAN SEKARANG <i class="bi bi-arrow-right ms-2"></i>
                                </a>
                                <a href="dashboard.php" class="btn btn-link text-muted mt-2 text-decoration-none">
                                    <i class="bi bi-x-circle me-1"></i> Batal, kembali ke dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-warning mt-4 rounded-4 border-0 shadow-sm d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-warning"></i>
                    <div class="small">
                        <strong>Peringatan:</strong> Kuis ini hanya dapat dikerjakan <strong>satu kali</strong>. Pastikan Anda memiliki waktu luang yang cukup sebelum memulai.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>