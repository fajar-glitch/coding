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

// 2. AMBIL DATA TUGAS & PENGUMPULAN
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

// Perbaikan fungsi escape agar valid dan aman dari SQL Injection
$id_tugas = mysqli_real_escape_string($conn, $_GET['id']);

// Tambahkan kolom p.jawaban_kuis pada query SQL utama siswa
$sql = "SELECT t.*, u.nama as nama_guru, p.file_jawaban, p.catatan_siswa, p.nilai, p.catatan_guru, p.status as status_kumpul, p.tgl_kumpul, p.jawaban_kuis
        FROM tugas t
        LEFT JOIN users u ON t.id_guru = u.id
        LEFT JOIN pengumpulan_tugas p ON t.id = p.id_tugas AND p.id_siswa = '$id_siswa'
        WHERE t.id = '$id_tugas'";

$query = mysqli_query($conn, $sql);
$data  = mysqli_fetch_assoc($query);

if (!$data) {
    header("Location: index.php");
    exit;
}

// Ambil string JSON jawaban kuis dari database
$jawaban_raw = isset($data['jawaban_kuis']) ? trim($data['jawaban_kuis']) : '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Detail Tugas - SDIT Al Manar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: #f4f7fa;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .card-custom {
            border-radius: 25px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .score-circle {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 8px solid #8cc63f;
            background: white;
            margin: 0 auto;
        }

        .status-badge {
            font-size: 0.85rem;
            padding: 8px 16px;
            border-radius: 10px;
        }

        /* Styling tambahan untuk visual jawaban kuis siswa */
        .answer-box {
            min-height: 42px;
            border-radius: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
        }

        .answer-box.correct {
            border-left: 4px solid #198754 !important;
            background-color: #f8fff9 !important;
        }

        .answer-box.wrong {
            border-left: 4px solid #dc3545 !important;
            background-color: #fff8f8 !important;
        }
    </style>
</head>

<body>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-11">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <a href="dashboard.php" class="btn btn-white bg-white shadow-sm rounded-pill px-4">
                        <i class="bi bi-arrow-left me-2"></i> Kembali
                    </a>
                    <h5 class="fw-bold mb-0">Detail Hasil Tugas</h5>
                </div>

                <div class="row g-4">
                    <div class="col-md-7">
                        <div class="card card-custom h-100">
                            <div class="card-body p-4">
                                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2 mb-3"><?= $data['mapel'] ?></span>
                                <h3 class="fw-bold mb-3"><?= $data['judul'] ?></h3>

                                <div class="mb-4 text-muted small">
                                    <p class="mb-1"><i class="bi bi-person me-2"></i> Guru: <strong><?= $data['nama_guru'] ?></strong></p>
                                    <p class="mb-0"><i class="bi bi-calendar-event me-2"></i> Batas: <?= date('d M Y, H:i', strtotime($data['deadline'])) ?></p>
                                </div>

                                <hr class="opacity-50">

                                <h6 class="fw-bold mb-2">Instruksi:</h6>
                                <p class="text-secondary small mb-4"><?= nl2br($data['deskripsi']) ?></p>

                                <h6 class="fw-bold mt-4 mb-3">Jawaban Kamu:</h6>

                                <?php
                                // KONDISI A: JIKA JAWABAN BERUPA KUIS (Kolom jawaban_kuis ada represents string JSON)
                                if (!empty($jawaban_raw) && $jawaban_raw !== '[]' && $jawaban_raw !== 'null'):

                                    // Tarik bank soal kuis_soal asli berdasarkan relasi ID Tugas
                                    $sql_kuis = "SELECT * FROM kuis_soal WHERE id_tugas = '$id_tugas' ORDER BY id ASC";
                                    $res_kuis = mysqli_query($conn, $sql_kuis);

                                    // Uraikan string data log JSON kuis siswa
                                    $jawaban_siswa_json = json_decode($jawaban_raw, true) ?? [];
                                    $no = 1;

                                    while ($s = mysqli_fetch_assoc($res_kuis)):
                                        $id_soal = $s['id'];

                                        // Filter objek map array log pengerjaan nomor ini
                                        $log_soal = isset($jawaban_siswa_json[$id_soal]) ? $jawaban_siswa_json[$id_soal] : null;
                                        $jwb_siswa = $log_soal ? $log_soal['jawaban_siswa'] : '';
                                        $poin_didapat = $log_soal ? $log_soal['nilai_didapat'] : 0;

                                        // Set skema warna box review jawaban kuis
                                        if ($s['tipe'] == 'Essay' || $s['tipe'] == 'Isian') {
                                            $status_class = '';
                                            $badge_soal = 'bg-secondary text-secondary';
                                        } else {
                                            $status_class = ($poin_didapat > 0) ? 'correct' : 'wrong';
                                            $badge_soal = ($poin_didapat > 0) ? 'bg-success text-success' : 'bg-danger text-danger';
                                        }
                                ?>
                                        <div class="card p-3 mb-3 border rounded-4 shadow-sm bg-white">
                                            <div class="d-flex justify-content-between mb-2 align-items-center">
                                                <span class="badge bg-primary bg-opacity-10 text-primary small">Soal #<?= $no++ ?> (<?= $s['tipe'] ?>)</span>
                                                <span class="badge <?= $badge_soal ?> bg-opacity-10 border-0 px-2 py-1 small">
                                                    Poin: <?= $poin_didapat ?> / <?= $s['bobot_nilai'] ?>
                                                </span>
                                            </div>

                                            <p class="mb-3 fw-semibold text-dark small"><?= $s['pertanyaan'] ?></p>

                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="small fw-bold opacity-50 mb-1" style="font-size: 0.75rem;">Jawaban Anda:</label>
                                                    <div class="answer-box <?= $status_class ?> small">
                                                        <?php
                                                        if (is_array($jwb_siswa)) {
                                                            if ($s['tipe'] == 'Menjodohkan') {
                                                                $opsi_asal = json_decode($s['opsi'], true) ?? [];
                                                                echo '<ul class="mb-0 ps-3 small">';
                                                                foreach ($jwb_siswa as $idx => $val_jwb) {
                                                                    $label_kiri = isset($opsi_asal[$idx]['q']) ? $opsi_asal[$idx]['q'] : 'Pernyataan ' . ($idx + 1);
                                                                    echo "<li>$label_kiri ➔ <strong>" . htmlspecialchars($val_jwb) . "</strong></li>";
                                                                }
                                                                echo '</ul>';
                                                            } else {
                                                                // Pilihan Ganda Kompleks (PGK)
                                                                echo '<span class="fw-bold text-dark">' . htmlspecialchars(implode(', ', $jwb_siswa)) . '</span>';
                                                            }
                                                        } else {
                                                            echo '<span class="fw-bold text-dark">' . ($jwb_siswa !== '' ? nl2br(htmlspecialchars($jwb_siswa)) : '-') . '</span>';
                                                        }
                                                        ?>
                                                    </div>
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="small fw-bold opacity-50 mb-1" style="font-size: 0.75rem;">Kunci Jawaban:</label>
                                                    <div class="answer-box small">
                                                        <?php
                                                        $kunci = $s['jawaban_benar'];
                                                        $kunci_array = json_decode($kunci, true);

                                                        if (is_array($kunci_array)) {
                                                            if ($s['tipe'] == 'Menjodohkan') {
                                                                echo '<ul class="mb-0 ps-3 small text-success">';
                                                                foreach ($kunci_array as $item) {
                                                                    echo "<li>" . htmlspecialchars($item['q']) . " ➔ <strong>" . htmlspecialchars($item['a']) . "</strong></li>";
                                                                }
                                                                echo '</ul>';
                                                            } else {
                                                                echo '<span class="text-success fw-bold">' . htmlspecialchars(implode(', ', $kunci_array)) . '</span>';
                                                            }
                                                        } else {
                                                            echo '<span class="text-success fw-bold">' . nl2br(htmlspecialchars($kunci)) . '</span>';
                                                        }
                                                        ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>

                                <?php
                                // KONDISI B: JIKA TUGAS BIASA (MENGIRIMKAN BERKAS/FILE)
                                elseif (!empty($data['file_jawaban'])):
                                ?>
                                    <div class="p-3 bg-light rounded-4 border">
                                        <p class="small text-muted mb-2 italic">"<?= htmlspecialchars($data['catatan_siswa'] ?: 'Tidak ada catatan.') ?>"</p>
                                        <a href="../uploads/tugas/<?= urlencode($data['file_jawaban']) ?>" target="_blank" class="btn btn-sm btn-success rounded-pill">
                                            <i class="bi bi-file-earmark-arrow-down me-1"></i> Lihat File Jawaban
                                        </a>
                                    </div>

                                <?php
                                // KONDISI C: BELUM ADA RESPON KIRIMAN APAPUN DI DATABASE
                                else:
                                ?>
                                    <div class="alert alert-warning rounded-4 small border-0 shadow-sm py-2">
                                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Anda belum mengirimkan file jawaban atau lembar kuis untuk tugas ini.
                                    </div>
                                <?php endif; ?>

                            </div>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="card card-custom h-100 text-center">
                            <div class="card-body p-4">
                                <h6 class="fw-bold text-muted mb-4">Status & Nilai</h6>

                                <?php if ($data['nilai'] !== null): ?>
                                    <div class="score-circle mb-3">
                                        <small class="text-muted" style="font-size: 0.7rem;">NILAI</small>
                                        <h2 class="fw-bold text-success mb-0"><?= $data['nilai'] ?></h2>
                                    </div>
                                    <span class="status-badge bg-success bg-opacity-10 text-success d-inline-block mb-4">
                                        <i class="bi bi-patch-check-fill me-1"></i> Sudah Dinilai
                                    </span>

                                    <div class="text-start bg-light p-3 rounded-4">
                                        <h6 class="fw-bold small mb-1"><i class="bi bi-chat-dots me-2"></i> Catatan Guru:</h6>
                                        <p class="small text-secondary mb-0"><?= htmlspecialchars($data['catatan_guru'] ?: 'Bagus! Terus pertahankan prestasimu.') ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="py-5">
                                        <i class="bi bi-hourglass-split display-1 text-warning opacity-25"></i>
                                        <p class="mt-3 fw-bold text-muted">Menunggu Penilaian</p>
                                        <p class="small text-muted px-3">
                                            <?php if (!empty($data['tgl_kumpul'])): ?>
                                                Tugasmu sudah terkirim pada <?= date('d/m/Y', strtotime($data['tgl_kumpul'])) ?>. Harap bersabar ya!
                                            <?php else: ?>
                                                Belum ada jawaban yang dikirimkan untuk tugas ini.
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($data['tgl_kumpul'])): ?>
                                    <div class="mt-4 pt-4 border-top">
                                        <div class="d-flex justify-content-between small text-muted">
                                            <span>Dikirim pada:</span>
                                            <span><?= date('d M Y, H:i', strtotime($data['tgl_kumpul'])) ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between small text-muted mt-2">
                                            <span>Status:</span>
                                            <span class="<?= $data['status_kumpul'] == 'terlambat' ? 'text-danger' : 'text-success' ?>">
                                                <?= ucfirst($data['status_kumpul']) ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>