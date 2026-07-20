<?php
session_start();
/** @var mysqli $conn */
include '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../index.php");
    exit;
}

$id_pengumpulan = mysqli_real_escape_string($conn, $_GET['id']);

// 1. Ambil Data Pengumpulan, Siswa, dan Info Tugas
$query = "SELECT p.*, s.nama, s.kelas, t.judul, t.deskripsi as instruksi, t.kategori, t.id as id_tugas 
          FROM pengumpulan_tugas p 
          JOIN users s ON p.id_siswa = s.id 
          JOIN tugas t ON p.id_tugas = t.id 
          WHERE p.id = '$id_pengumpulan'";
$data = mysqli_fetch_assoc(mysqli_query($conn, $query));

if (!$data) {
    die("Data tidak ditemukan.");
}

$id_tugas = $data['id_tugas'];
$is_kuis = ($data['kategori'] == 'kuis');

// 2. Proses Simpan Nilai & Pembaruan Log Skor Per Soal
if (isset($_POST['update_nilai'])) {
    $nilai_total = $_POST['nilai'];
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);

    if ($is_kuis && isset($_POST['skor_soal'])) {
        // Ambil kembali data log jawaban siswa saat ini
        $jawaban_siswa_json = json_decode($data['jawaban_kuis'], true) ?? [];

        // Loop array input skor baru dari form
        foreach ($_POST['skor_soal'] as $id_soal => $skor_baru) {
            if (isset($jawaban_siswa_json[$id_soal])) {
                $jawaban_siswa_json[$id_soal]['nilai_didapat'] = (int)$skor_baru;
            }
        }

        // Encode kembali log yang sudah diperbarui skor per soalnya
        $jawaban_kuis_updated = mysqli_real_escape_string($conn, json_encode($jawaban_siswa_json));

        // Update total nilai, catatan guru, dan log JSON kuis sekaligus
        $update_sql = "UPDATE pengumpulan_tugas 
                       SET nilai = '$nilai_total', catatan_guru = '$catatan', jawaban_kuis = '$jawaban_kuis_updated', status = 'diperiksa' 
                       WHERE id = '$id_pengumpulan'";
    } else {
        // Update standar untuk tugas biasa (non-kuis)
        $update_sql = "UPDATE pengumpulan_tugas 
                       SET nilai = '$nilai_total', catatan_guru = '$catatan', status = 'diperiksa' 
                       WHERE id = '$id_pengumpulan'";
    }

    $update = mysqli_query($conn, $update_sql);
    if ($update) {
        echo "
    <!DOCTYPE html>
    <html>
    <body>
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                title: 'Berhasil!',
                text: 'Penilaian dan rincian skor telah disimpan.',
                icon: 'success',
                confirmButtonColor: '#4f46e5',
                confirmButtonText: 'Oke'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'detail_tugas.php?id=$id_tugas';
                }
            });
        </script>
    </body>
    </html>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Periksa: <?= $data['judul'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background: #f4f7fe;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .main-card {
            border-radius: 24px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.02);
        }

        .answer-box {
            border-radius: 15px;
            padding: 15px;
            margin-top: 8px;
            border: 1px solid #e2e8f0;
        }

        .correct {
            background: #dcfce7;
            border-color: #22c55e;
            color: #166534;
        }

        .wrong {
            background: #fee2e2;
            border-color: #ef4444;
            color: #991b1b;
        }

        .sticky-panel {
            position: sticky;
            top: 20px;
        }
    </style>
</head>

<body>

    <form action="" method="POST">
        <div class="container py-5">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center mb-4">
                        <a href="detail_tugas.php?id=<?= $id_tugas ?>" class="btn btn-white shadow-sm rounded-circle me-3"><i class="bi bi-arrow-left"></i></a>
                        <div>
                            <h4 class="fw-bold mb-0">Pemeriksaan <?= ucfirst($data['kategori']) ?></h4>
                            <p class="text-muted mb-0"><?= $data['nama'] ?> (<?= $data['kelas'] ?>)</p>
                        </div>
                    </div>

                    <div class="card main-card p-4 mb-4">
                        <h6 class="fw-bold text-uppercase small text-muted mb-3">Informasi Tugas</h6>
                        <h5 class="fw-bold"><?= $data['judul'] ?></h5>
                        <div class="p-3 bg-light rounded-3 small"><?= $data['instruksi'] ?></div>
                    </div>

                    <?php if ($is_kuis): ?>
                        <h6 class="fw-bold mb-3">Daftar Jawaban Kuis & Edit Skor:</h6>
                        <?php
                        $jawaban_siswa_json = json_decode($data['jawaban_kuis'], true) ?? [];

                        $sql_kuis = "SELECT * FROM kuis_soal WHERE id_tugas = '$id_tugas' ORDER BY id ASC";
                        $res_kuis = mysqli_query($conn, $sql_kuis);
                        $no = 1;

                        while ($s = mysqli_fetch_assoc($res_kuis)):
                            $id_soal = $s['id'];

                            $log_soal = isset($jawaban_siswa_json[$id_soal]) ? $jawaban_siswa_json[$id_soal] : null;
                            $jwb_siswa = $log_soal ? $log_soal['jawaban_siswa'] : '';
                            $poin_didapat = $log_soal ? $log_soal['nilai_didapat'] : 0;

                            if ($s['tipe'] == 'Essay' || $s['tipe'] == 'Isian') {
                                $status_class = '';
                            } else {
                                $status_class = ($poin_didapat > 0) ? 'correct' : 'wrong';
                            }
                        ?>
                            <div class="card main-card p-4 mb-3 border">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="badge bg-primary bg-opacity-10 text-primary">Soal #<?= $no++ ?> (<?= $s['tipe'] ?>)</span>

                                    <div class="d-flex align-items-center bg-light p-1 rounded-3 border" style="max-width: 180px;">
                                        <span class="small text-muted fw-bold px-2">Skor:</span>
                                        <input type="number"
                                            name="skor_soal[<?= $id_soal ?>]"
                                            class="form-control form-control-sm text-center fw-bold border-0 bg-white hitung-skor"
                                            value="<?= $poin_didapat ?>"
                                            min="0"
                                            max="<?= $s['bobot_nilai'] ?>"
                                            data-bobot="<?= $s['bobot_nilai'] ?>"
                                            style="width: 60px; border-radius: 6px;" required>
                                        <span class="small text-secondary fw-bold px-2">/ <?= $s['bobot_nilai'] ?></span>
                                    </div>
                                </div>

                                <p class="mb-3 fw-semibold text-dark"><?= $s['pertanyaan'] ?></p>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="small fw-bold opacity-50">Jawaban Siswa:</label>
                                        <div class="answer-box <?= $status_class ?> p-2 border rounded">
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
                                                    echo '<span class="fw-bold">' . htmlspecialchars(implode(', ', $jwb_siswa)) . '</span>';
                                                }
                                            } else {
                                                echo '<span class="fw-bold">' . ($jwb_siswa !== '' ? nl2br(htmlspecialchars($jwb_siswa)) : '-') . '</span>';
                                            }
                                            ?>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="small fw-bold opacity-50">Kunci Jawaban:</label>
                                        <div class="answer-box bg-light p-2 border rounded">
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

                    <?php else: ?>
                        <div class="card main-card p-4">
                            <h6 class="fw-bold mb-3">Hasil Kerja Siswa:</h6>
                            <label class="small fw-bold text-muted">Lampiran File:</label>
                            <?php if ($data['file_jawaban']): ?>
                                <div class="d-flex align-items-center p-3 border rounded-3 mt-1">
                                    <i class="bi bi-file-earmark-text fs-2 text-primary me-3"></i>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold small"><?= $data['file_jawaban'] ?></div>
                                        <a href="../uploads/tugas/<?= $data['file_jawaban'] ?>" target="_blank" class="btn btn-sm btn-primary mt-2 rounded-pill px-3">Buka File</a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-muted small italic">Tidak ada file yang diunggah.</div>
                            <?php endif; ?>
                            <div class="mb-4 mt-3">
                                <label class="small fw-bold text-muted">Catatan Siswa:</label>
                                <div class="p-3 border rounded-3 mt-1" style="white-space: pre-line;"><?= $data['catatan_siswa'] ?: '<em>Tidak ada jawaban teks.</em>' ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <div class="sticky-panel">
                        <div class="card main-card p-4 shadow-sm border-top border-primary border-4">
                            <h5 class="fw-bold mb-4">Input Nilai</h5>

                            <div class="mb-3 text-center">
                                <label class="form-label small fw-bold">Skor Akhir Total</label>
                                <input type="number" id="skor_total_input" name="nilai" class="form-control form-control-lg text-center fw-bold fs-2 text-primary border-0 bg-light"
                                    value="<?= $data['nilai'] ?: 0 ?>" min="0" max="100" placeholder="0" required>
                                <?php if ($is_kuis): ?>
                                    <small class="text-muted d-block mt-1">Skor otomatis terhitung dari jumlah poin soal.</small>
                                <?php endif; ?>
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-bold">Catatan Guru (Feedback)</label>
                                <textarea name="catatan" class="form-control" rows="5" placeholder="Berikan saran atau pujian..."><?= $data['catatan_guru'] ?></textarea>
                            </div>

                            <button type="submit" name="update_nilai" class="btn btn-primary w-100 rounded-pill py-3 fw-bold">
                                <i class="bi bi-send-check me-2"></i> Simpan Penilaian
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const inputsSkor = document.querySelectorAll('.hitung-skor');
            const inputSkorTotal = document.getElementById('skor_total_input');

            function hitungUlangTotal() {
                let totalDapat = 0;
                let totalBobotMax = 0;

                inputsSkor.forEach(input => {
                    let nilai = parseInt(input.value) || 0;
                    let max = parseInt(input.getAttribute('data-bobot')) || 0;

                    // Validasi pembatas input agar tidak melampaui bobot maksimum soal
                    if (nilai > max) {
                        nilai = max;
                        input.value = max;
                    }
                    if (nilai < 0) {
                        nilai = 0;
                        input.value = 0;
                    }

                    totalDapat += nilai;
                    totalBobotMax += max;
                });

                // Konversi proporsional ke skala nilai 100
                if (totalBobotMax > 0) {
                    let nilaiKonversi = Math.round((totalDapat / totalBobotMax) * 100);
                    inputSkorTotal.value = nilaiKonversi;
                }
            }

            // Daftarkan trigger event kalkulasi real-time saat guru mengetikkan nilai baru
            inputsSkor.forEach(input => {
                input.addEventListener('input', hitungUlangTotal);
                input.addEventListener('change', hitungUlangTotal);
            });
        });
    </script>
</body>

</html>