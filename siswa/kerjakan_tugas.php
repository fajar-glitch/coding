<?php
session_start();
/** @var mysqli $conn */
include '../config.php';

// 1. PROTEKSI HALAMAN
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../index.php");
    exit;
}

$id_siswa = $_SESSION['id'];
$nama_siswa = $_SESSION['nama'];
$kelas = $_SESSION['kelas'];
$status = "";
$pesan  = "";

// 2. AMBIL DATA TUGAS
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$id_tugas = mysqli_real_escape_string($conn, $_GET['id']);
// Tambahkan kolom 'kategori' pada query (asumsi ada kolom kategori di tabel tugas)
$query_tugas = mysqli_query($conn, "SELECT t.*, u.nama as nama_guru 
                                    FROM tugas t 
                                    LEFT JOIN users u ON t.id_guru = u.id 
                                    WHERE t.id = '$id_tugas'");
$tugas = mysqli_fetch_assoc($query_tugas);

if (!$tugas) {
    header("Location: dashboard.php");
    exit;
}

// Cek apakah sudah pernah mengumpulkan
$cek_kumpul = mysqli_query($conn, "SELECT * FROM pengumpulan_tugas WHERE id_tugas = '$id_tugas' AND id_siswa = '$id_siswa'");
$sudah_ada = mysqli_fetch_assoc($cek_kumpul);

// 3. LOGIKA JIKA TUGAS ADALAH KUIS
// Jika kuis, arahkan langsung ke halaman mulai kuis tanpa melalui form upload
if ($tugas['kategori'] == 'kuis' && !$sudah_ada) {
    header("Location: mulai_kuis.php?id=$id_tugas");
    exit;
}

// 4. LOGIKA PROSES UPLOAD
if (isset($_POST['kirim_tugas'])) {
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);
    $file_name = $_FILES['file_tugas']['name'];
    $tmp_name  = $_FILES['file_tugas']['tmp_name'];

    $ekstensi  = pathinfo($file_name, PATHINFO_EXTENSION);
    $new_name  = "TUGAS_" . $id_tugas . "_" . $kelas . "_" . $nama_siswa . "." . $ekstensi;
    $target    = "../uploads/tugas/" . $new_name;

    if (move_uploaded_file($tmp_name, $target)) {
        // Cek apakah tugas terlambat
        $status_tugas = (strtotime(date('Y-m-d H:i:s')) > strtotime($tugas['deadline'])) ? 'terlambat' : 'diserahkan';

        $sql = "INSERT INTO pengumpulan_tugas (id_tugas, id_siswa, file_jawaban, catatan_siswa, status) 
                VALUES ('$id_tugas', '$id_siswa', '$new_name', '$catatan', '$status_tugas')";

        if (mysqli_query($conn, $sql)) {
            $status = "success";
            $pesan  = "Alhamdulillah! Tugasmu berhasil dikirim.";
        } else {
            $status = "error";
            $pesan  = "Gagal menyimpan data ke database.";
        }
    } else {
        $status = "error";
        $pesan  = "Gagal mengunggah file. Pastikan folder uploads/tugas tersedia.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Kerjakan Tugas - SDIT Al Manar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background: #f4f7fa;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .card-tugas {
            border-radius: 25px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .btn-premium {
            background: linear-gradient(135deg, #8cc63f 0%, #7ab337 100%);
            border: none;
            color: white;
            font-weight: 700;
            transition: all 0.3s;
        }

        .btn-premium:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(140, 198, 63, 0.4);
            color: white;
        }

        .deadline-box {
            background: #fff5f5;
            border-left: 4px solid #fc8181;
            padding: 15px;
            border-radius: 12px;
        }
    </style>
</head>

<body>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card card-tugas">
                    <div class="card-body p-4">
                        <?php if ($sudah_ada): ?>
                            <div class="alert alert-success rounded-4 p-4 text-center border-0">
                                <i class="bi bi-check-circle-fill display-4 d-block mb-3"></i>
                                <h5 class="fw-bold">Alhamdulillah!</h5>
                                <p class="mb-2 text-dark">
                                    Kamu sudah menyelesaikan <?= $tugas['kategori'] == 'kuis' ? 'Kuis' : 'Tugas' ?> ini.
                                </p>
                                <span class="badge bg-white text-success px-3 py-2 mb-3">
                                    Status: <?= ucfirst($sudah_ada['status']) ?>
                                </span>
                                <div class="mt-2">
                                    <a href="dashboard.php" class="btn btn-sm btn-outline-success rounded-pill px-4">Kembali ke Dashboard</a>
                                </div>
                            </div>

                        <?php elseif ($tugas['kategori'] == 'kuis'): ?>
                            <div class="text-center py-4">
                                <div class="mb-4">
                                    <i class="bi bi-patch-question text-warning" style="font-size: 4rem;"></i>
                                </div>
                                <h4 class="fw-bold">Siap untuk Mulai Kuis?</h4>
                                <p class="text-muted mb-4">Pastikan koneksi internetmu stabil sebelum memulai.</p>
                                <a href="mulai_kuis.php?id=<?= $id_tugas ?>" class="btn btn-premium w-100 py-3 rounded-pill shadow-sm">
                                    MULAI KERJAKAN KUIS <i class="bi bi-play-fill ms-2"></i>
                                </a>
                            </div>

                        <?php else: ?>
                            <h5 class="fw-bold mb-4">Kirim Jawabanmu 🚀</h5>
                            <form action="" method="POST" enctype="multipart/form-data">
                                <div class="mb-4">
                                    <label class="form-label fw-bold small">Unggah File (PDF/Gambar/Word)</label>
                                    <input type="file" name="file_tugas" class="form-control rounded-3 py-2" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold small">Catatan (Opsional)</label>
                                    <textarea name="catatan" class="form-control rounded-3" rows="3"></textarea>
                                </div>
                                <button type="submit" name="kirim_tugas" class="btn btn-premium w-100 py-3 rounded-pill shadow-sm">
                                    KIRIM TUGAS SEKARANG <i class="bi bi-send ms-2"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        <?php if ($status): ?>
            Swal.fire({
                icon: '<?= $status ?>',
                title: '<?= $pesan ?>',
                confirmButtonColor: '#8cc63f'
            }).then(() => {
                if ('<?= $status ?>' === 'success') window.location.href = 'dashboard.php';
            });
        <?php endif; ?>
    </script>
</body>

</html>