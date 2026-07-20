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

// 1. Ambil Data Tugas & Cek Durasi
$query_tugas = mysqli_query($conn, "SELECT * FROM tugas WHERE id = '$id_tugas' AND kategori = 'kuis'");
$tugas = mysqli_fetch_assoc($query_tugas);

if (!$tugas) {
    header("Location: dashboard.php");
    exit;
}

// 2. Cek apakah sudah pernah mengerjakan
$cek_kumpul = mysqli_query($conn, "SELECT id FROM pengumpulan_tugas WHERE id_tugas = '$id_tugas' AND id_siswa = '$id_siswa'");
if (mysqli_num_rows($cek_kumpul) > 0) {
    header("Location: kerjakan_tugas.php?id=$id_tugas");
    exit;
}

// ==========================================
// PROSES SIMPAN KUIS (DI HALAMAN YANG SAMA)
// ==========================================
if (isset($_POST['submit_kuis'])) {
    $jawaban_siswa = isset($_POST['jawaban']) ? $_POST['jawaban'] : [];

    $total_bobot = 0;
    $total_nilai_didapat = 0;
    $perlu_koreksi_manual = false;

    // Ambil data semua soal kuis ini untuk dicocokkan kunci jawabannya
    $query_soal_cek = mysqli_query($conn, "SELECT * FROM kuis_soal WHERE id_tugas = '$id_tugas'");
    $daftar_soal = [];
    while ($row = mysqli_fetch_assoc($query_soal_cek)) {
        $daftar_soal[$row['id']] = $row;
        $total_bobot += $row['bobot_nilai'];
    }

    // Detail jawaban siswa yang akan di-json-kan ke database
    $log_jawaban_detail = [];

    foreach ($daftar_soal as $id_soal => $soal) {
        $jwb = isset($jawaban_siswa[$id_soal]) ? $jawaban_siswa[$id_soal] : '';
        $nilai_soal_ini = 0;

        if ($soal['tipe'] == 'PG' || $soal['tipe'] == 'BenarSalah') {
            if (strtoupper(trim($jwb)) === strtoupper(trim($soal['jawaban_benar']))) {
                $nilai_soal_ini = $soal['bobot_nilai'];
            }
        } elseif ($soal['tipe'] == 'PGK') {
            // Evaluasi Pilihan Ganda Kompleks (Array JSON)
            $kunci_pgk = json_decode($soal['jawaban_benar'], true) ?? [];
            $jwb_pgk = is_array($jwb) ? $jwb : [];

            sort($kunci_pgk);
            sort($jwb_pgk);
            if ($kunci_pgk === $jwb_pgk) {
                $nilai_soal_ini = $soal['bobot_nilai'];
            }
        } elseif ($soal['tipe'] == 'Menjodohkan') {
            // Evaluasi Menjodohkan
            $kunci_jodoh = json_decode($soal['jawaban_benar'], true) ?? [];
            $jwb_jodoh = is_array($jwb) ? $jwb : [];

            $cocok = true;
            foreach ($kunci_jodoh as $idx => $item) {
                $jawaban_murid_per_baris = isset($jwb_jodoh[$idx]) ? $jwb_jodoh[$idx] : '';
                if ($item['a'] !== $jawaban_murid_per_baris) {
                    $cocok = false;
                    break;
                }
            }
            if ($cocok) {
                $nilai_soal_ini = $soal['bobot_nilai'];
            }
        } elseif ($soal['tipe'] == 'Isian' || $soal['tipe'] == 'Essay') {
            // Isian singkat & Essay membutuhkan pemeriksaan atau konfirmasi manual guru
            $perlu_koreksi_manual = true;
            $nilai_soal_ini = 0;
        }

        $total_nilai_didapat += $nilai_soal_ini;

        // Simpan log struktural per soal
        $log_jawaban_detail[$id_soal] = [
            'tipe' => $soal['tipe'],
            'jawaban_siswa' => $jwb,
            'nilai_didapat' => $nilai_soal_ini
        ];
    }

    // Kalkulasi nilai akhir skala 100 jika tidak ada essay/isian, 
    // jika ada essay, nilai awal diset dari poin objektif yang benar dulu.
    $nilai_akhir = ($total_bobot > 0) ? ($total_nilai_didapat / $total_bobot) * 100 : 0;
    $nilai_akhir = round($nilai_akhir, 2);

    $jawaban_json = mysqli_real_escape_string($conn, json_encode($log_jawaban_detail));
    $status_koreksi = $perlu_koreksi_manual ? 'belum_diperiksa' : 'selesai';

    // Insert data ke tabel pengumpulan_tugas
    $sql_insert = "INSERT INTO pengumpulan_tugas (id_tugas, id_siswa, jawaban_kuis, nilai, status, tgl_kumpul) 
                   VALUES ('$id_tugas', '$id_siswa', '$jawaban_json', '$nilai_akhir', '$status_koreksi', NOW())";

    if (mysqli_query($conn, $sql_insert)) {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            setTimeout(function() {
                Swal.fire({
                    title: 'Berhasil!',
                    text: 'Ujian Anda telah sukses disimpan.',
                    icon: 'success',
                    confirmButtonColor: '#4f46e5',
                    confirmButtonText: 'Oke',
                    borderRadius: '15px'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'kerjakan_tugas.php?id=$id_tugas';
                    }
                });
            }, 100);
        </script>";
        exit;
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

// 3. Ambil Semua Soal untuk Tampilan
$sql_soal = "SELECT * FROM kuis_soal WHERE id_tugas = '$id_tugas' ORDER BY id ASC";
$res_soal = mysqli_query($conn, $sql_soal);
$total_soal = mysqli_num_rows($res_soal);

$durasi_menit = $tugas['durasi'] ?? 60;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ujian: <?= $tugas['judul'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: #f0f2f5;
            font-family: 'Plus Jakarta Sans', sans-serif;
            user-select: none;
        }

        .navbar-exam {
            background: white;
            border-bottom: 2px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .soal-card {
            border-radius: 16px;
            border: none;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            transition: transform 0.3s;
        }

        .option-item {
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
        }

        .option-item:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }

        .option-item input {
            width: 20px;
            height: 20px;
            margin-right: 15px;
            cursor: pointer;
        }

        .option-item.selected {
            border-color: #4f46e5;
            background: #eef2ff;
            box-shadow: 0 0 0 1px #4f46e5;
        }

        .sticky-sidebar {
            position: -webkit-sticky;
            position: sticky;
            top: 90px;
        }

        .timer-display {
            font-size: 1.8rem;
            font-weight: 800;
            color: #4f46e5;
            font-family: monospace;
        }

        .num-badge {
            width: 35px;
            height: 35px;
            background: #4f46e5;
            color: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-exam mb-4 py-3">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <img src="../img/SDIT Al Manar.png" height="40" class="me-3">
                <div>
                    <h6 class="fw-bold mb-0"><?= $tugas['judul'] ?></h6>
                    <small class="text-muted">Jangan keluar dari halaman ini!</small>
                </div>
            </div>
            <div>
                <span class="badge bg-light text-dark border p-2">Total: <?= $total_soal ?> Soal</span>
            </div>
        </div>
    </nav>

    <div class="container">
        <form id="formKuis" action="" method="POST">
            <input type="hidden" name="id_tugas" value="<?= $id_tugas ?>">

            <div class="row">
                <div class="col-lg-8">
                    <?php $no = 1;
                    while ($s = mysqli_fetch_assoc($res_soal)): ?>
                        <div class="card soal-card">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <div class="num-badge">#<?= $no ?></div>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border-0 px-3 py-2"><?= $s['tipe'] ?></span>
                                </div>

                                <h5 class="fw-bold mb-4 text-dark"><?= $s['pertanyaan'] ?></h5>

                                <div class="options-wrapper">
                                    <?php if ($s['tipe'] == 'PG'):
                                        $opsi = json_decode($s['opsi'], true);
                                        foreach ($opsi as $key => $val): ?>
                                            <label class="option-item">
                                                <input type="radio" name="jawaban[<?= $s['id'] ?>]" value="<?= $key ?>" required>
                                                <span><strong><?= $key ?>.</strong> <?= $val ?></span>
                                            </label>
                                        <?php endforeach; ?>

                                        <?php elseif ($s['tipe'] == 'PGK'):
                                        $opsi = json_decode($s['opsi'], true);
                                        foreach ($opsi as $key => $val): ?>
                                            <label class="option-item">
                                                <input type="checkbox" name="jawaban[<?= $s['id'] ?>][]" value="<?= $key ?>">
                                                <span><strong><?= $key ?>.</strong> <?= $val ?></span>
                                            </label>
                                        <?php endforeach; ?>

                                    <?php elseif ($s['tipe'] == 'BenarSalah'): ?>
                                        <div class="row g-3">
                                            <div class="col-6">
                                                <label class="option-item justify-content-center py-4">
                                                    <input type="radio" name="jawaban[<?= $s['id'] ?>]" value="Benar" required>
                                                    <span class="fw-bold text-success">BENAR</span>
                                                </label>
                                            </div>
                                            <div class="col-6">
                                                <label class="option-item justify-content-center py-4">
                                                    <input type="radio" name="jawaban[<?= $s['id'] ?>]" value="Salah" required>
                                                    <span class="fw-bold text-danger">SALAH</span>
                                                </label>
                                            </div>
                                        </div>

                                    <?php elseif ($s['tipe'] == 'Menjodohkan'):
                                        $data = json_decode($s['opsi'], true);
                                    ?>
                                        <div class="alert alert-light border small py-2 mb-3"><i class="bi bi-info-circle me-1"></i> Pilih jawaban yang sesuai untuk setiap pernyataan di sebelah kiri.</div>
                                        <?php foreach ($data as $index => $item): ?>
                                            <div class="row align-items-center mb-2 g-2">
                                                <div class="col-md-6">
                                                    <div class="p-3 bg-light border rounded-3 fw-semibold small text-dark"><?= $item['q'] ?></div>
                                                </div>
                                                <div class="col-md-6">
                                                    <select name="jawaban[<?= $s['id'] ?>][<?= $index ?>]" class="form-select py-2" required>
                                                        <option value="">Pilih Pasangan...</option>
                                                        <?php
                                                        $kanan_options = array_column($data, 'a');
                                                        foreach ($kanan_options as $opt): ?>
                                                            <option value="<?= $opt ?>"><?= $opt ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>

                                    <?php elseif ($s['tipe'] == 'Isian' || $s['tipe'] == 'Essay'): ?>
                                        <textarea name="jawaban[<?= $s['id'] ?>]" class="form-control" rows="4" placeholder="Ketik jawaban Anda di sini..." required></textarea>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php $no++;
                    endwhile; ?>

                    <div class="text-center mb-5">
                        <button type="submit" name="submit_kuis" id="btnSubmitReal" class="d-none"></button>
                        <button type="button" onclick="konfirmasiSelesai()" class="btn btn-primary btn-lg rounded-pill px-5 shadow-lg">
                            SUBMIT UJIAN SEKARANG <i class="bi bi-check-all ms-2"></i>
                        </button>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="sticky-sidebar">
                        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                            <div class="p-3 bg-dark text-white text-center small text-uppercase fw-bold">Sisa Waktu Anda</div>
                            <div class="card-body text-center py-4">
                                <div id="timerDisplay" class="timer-display">00:00:00</div>
                            </div>
                            <div class="card-footer bg-white border-0 p-3">
                                <div class="d-grid gap-2">
                                    <button type="button" onclick="konfirmasiSelesai()" class="btn btn-outline-primary rounded-3">Kirim Sekarang</button>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-warning mt-3 rounded-4 border-0 shadow-sm small">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            Hati-hati! Merefresh halaman atau keluar tab dapat mengakhiri sesi ujian Anda.
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // 1. Logika Timer
        let totalDetik = <?= $durasi_menit ?> * 60;
        const timerElement = document.getElementById('timerDisplay');

        let countdown = setInterval(function() {
            let jam = Math.floor(totalDetik / 3600);
            let menit = Math.floor((totalDetik % 3600) / 60);
            let detik = totalDetik % 60;

            timerElement.innerHTML = (jam < 10 ? "0" + jam : jam) + ":" + (menit < 10 ? "0" + menit : menit) + ":" + (detik < 10 ? "0" + detik : detik);

            if (totalDetik <= 60 && totalDetik > 0) {
                timerElement.style.color = 'red';
            }

            if (totalDetik <= 0) {
                clearInterval(countdown);
                document.getElementById('btnSubmitReal').click();
            } else {
                totalDetik--;
            }
        }, 1000);

        // 2. Efek Visual Seleksi
        document.addEventListener('change', function(e) {
            if (e.target.type === 'radio' || e.target.type === 'checkbox') {
                const container = e.target.closest('.options-wrapper');
                if (e.target.type === 'radio') {
                    container.querySelectorAll('.option-item').forEach(el => el.classList.remove('selected'));
                }
                if (e.target.checked) {
                    e.target.closest('.option-item').classList.add('selected');
                } else {
                    e.target.closest('.option-item').classList.remove('remove');
                }
            }
        });

        function konfirmasiSelesai() {
            Swal.fire({
                title: 'Selesai Ujian?',
                text: "Pastikan semua jawaban telah terisi!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Kirim',
                confirmButtonColor: '#4f46e5',
                borderRadius: '15px'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('btnSubmitReal').click();
                }
            });
        }
    </script>
</body>

</html>