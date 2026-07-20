<?php
session_start();
/** @var mysqli $conn */
include '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../index.php");
    exit;
}

$id_tugas = mysqli_real_escape_string($conn, $_GET['id_tugas']);
$tugas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT judul FROM tugas WHERE id = '$id_tugas'"));

// PROSES SIMPAN SOAL
if (isset($_POST['simpan_soal'])) {
    $tipe = $_POST['tipe'];
    $pertanyaan = mysqli_real_escape_string($conn, $_POST['pertanyaan']);
    $bobot = $_POST['bobot'];
    $opsi = "";
    $jawaban_benar = "";

    if ($tipe == 'PG') {
        $arr_opsi = ['A' => $_POST['pg_a'], 'B' => $_POST['pg_b'], 'C' => $_POST['pg_c'], 'D' => $_POST['pg_d']];
        $opsi = json_encode($arr_opsi);
        $jawaban_benar = $_POST['kunci_pg'];
    } elseif ($tipe == 'PGK') {
        $arr_opsi = ['A' => $_POST['pgk_a'], 'B' => $_POST['pgk_b'], 'C' => $_POST['pgk_c'], 'D' => $_POST['pgk_d']];
        $opsi = json_encode($arr_opsi);
        $jawaban_benar = json_encode($_POST['kunci_pgk'] ?? []); // Array JSON
    } elseif ($tipe == 'Menjodohkan') {
        $kiri = $_POST['jodoh_kiri'];
        $kanan = $_POST['jodoh_kanan'];
        $arr_jodoh = [];
        foreach ($kiri as $index => $val) {
            $arr_jodoh[] = ['q' => $val, 'a' => $kanan[$index]];
        }
        $opsi = json_encode($arr_jodoh);
        $jawaban_benar = $opsi; // Kunci adalah pasangan itu sendiri
    } elseif ($tipe == 'BenarSalah') {
        $opsi = json_encode(['Benar', 'Salah']);
        $jawaban_benar = $_POST['kunci_bs'];
    } elseif ($tipe == 'Isian') {
        $opsi = "";
        $jawaban_benar = mysqli_real_escape_string($conn, $_POST['kunci_isian']);
    } elseif ($tipe == 'Essay') {
        $opsi = "";
        $jawaban_benar = mysqli_real_escape_string($conn, $_POST['kunci_essay']);
    }

    $sql = "INSERT INTO kuis_soal (id_tugas, tipe, pertanyaan, opsi, jawaban_benar, bobot_nilai) 
            VALUES ('$id_tugas', '$tipe', '$pertanyaan', '$opsi', '$jawaban_benar', '$bobot')";

    if (mysqli_query($conn, $sql)) {
        echo "<script>window.location.href='tambah_soal.php?id_tugas=$id_tugas';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../img/SDIT Al Manar.png">
    <title>Builder Kuis - SDIT Al Manar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-soft: #eef2ff;
            --primary-bold: #4f46e5;
        }

        body {
            background: #f4f7fe;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #334155;
            overflow-x: hidden;
        }

        .sticky-builder {
            position: -webkit-sticky;
            position: sticky;
            top: 20px;
            z-index: 100;
        }

        .card-custom {
            border-radius: 20px;
            border: none;
            box-shadow: 0 10px 30px rgba(79, 70, 229, 0.05);
            background: #ffffff;
        }

        .form-control,
        .form-select {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 12px 15px;
        }

        .form-control:focus {
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
            border-color: var(--primary-bold);
        }

        .btn-primary {
            background: var(--primary-bold);
            border: none;
            border-radius: 12px;
            padding: 14px;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background: #4338ca;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
        }

        .btn-success {
            background: #10b981;
        }

        .btn-success:hover {
            background: #059669;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3) !important;
        }

        .badge-tipe {
            font-size: 0.7rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
            padding: 6px 14px;
            border-radius: 10px;
        }

        .soal-list-container {
            border-left: 2px dashed #e2e8f0;
            padding-left: 20px;
        }

        @media (max-width: 991px) {
            .sticky-builder {
                position: relative;
                top: 0;
                margin-bottom: 30px;
            }

            .soal-list-container {
                border-left: none;
                padding-left: 0;
            }
        }
    </style>
</head>

<body>

    <div class="container py-3">
        <div class="row">
            <div class="col-lg-5">
                <div class="sticky-builder">

                    <div class="d-flex align-items-center mb-3">
                        <a href="detail_tugas.php?id=<?= $id_tugas ?>" class="btn btn-white bg-white border shadow-sm rounded-circle p-0 d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                            <i class="bi bi-arrow-left text-dark fs-5"></i>
                        </a>
                        <span class="text-muted small ms-2 fw-semibold">Kembali ke Detail Tugas</span>
                    </div>

                    <div class="card card-custom p-4 border-top border-primary border-5">
                        <div class="d-flex align-items-center mb-4">
                            <div class="bg-primary bg-opacity-10 p-3 rounded-4 me-3">
                                <i class="bi bi-magic text-primary fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0">Pertanyaan Baru</h5>
                                <small class="text-muted">Tambahkan soal ke dalam kuis</small>
                            </div>
                        </div>

                        <form action="" method="POST">
                            <div class="mb-3">
                                <label class="small fw-bold mb-2 text-dark">Tipe Soal</label>
                                <select name="tipe" id="tipeSoal" class="form-select shadow-sm" onchange="gantiTipe()">
                                    <option value="PG">Pilihan Ganda</option>
                                    <option value="PGK">Pilihan Ganda Kompleks</option>
                                    <option value="BenarSalah">Benar / Salah</option>
                                    <option value="Menjodohkan">Menjodohkan</option>
                                    <option value="Isian">Isian Singkat</option>
                                    <option value="Essay">Essay</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="small fw-bold mb-2 text-dark">Pertanyaan</label>
                                <textarea name="pertanyaan" class="form-control shadow-sm" rows="4" placeholder="Tulis soal di sini..." required></textarea>
                            </div>

                            <div id="areaOpsi" class="mb-4 pt-3 border-top">
                            </div>

                            <div class="row mb-4">
                                <div class="col-6">
                                    <label class="small fw-bold mb-2 text-dark">Bobot Poin</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-star-fill text-warning"></i></span>
                                        <input type="number" name="bobot" class="form-control border-start-0" value="10" required>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="simpan_soal" class="btn btn-primary w-100 fw-bold shadow-sm mb-2" style="border-radius: 12px; padding: 14px; transition: all 0.3s;">
                                <i class="bi bi-plus-circle me-2"></i> Tambah ke Daftar
                            </button>
                            <a href="tugas.php" class="btn btn-success w-100 fw-bold shadow-sm d-block text-center text-white" style="border-radius: 12px; padding: 14px; transition: all 0.3s; border: none;">
                                <i class="bi bi-check2-all me-2"></i> Selesai & Simpan Kuis
                            </a>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="soal-list-container">
                    <div class="card card-custom p-4 mb-4 bg-primary text-white shadow-lg">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="bi bi-journal-check display-6 opacity-50"></i>
                            </div>
                            <div>
                                <p class="mb-0 opacity-75 small">Judul Kuis:</p>
                                <h4 class="fw-bold mb-0"><?= htmlspecialchars($tugas['judul'] ?? '') ?></h4>
                            </div>
                        </div>
                    </div>

                    <?php
                    $res = mysqli_query($conn, "SELECT * FROM kuis_soal WHERE id_tugas = '$id_tugas' ORDER BY id ASC");
                    if (mysqli_num_rows($res) == 0):
                    ?>
                        <div class="card card-custom p-5 text-center">
                            <img src="https://illustrations.popsy.co/flat/empty-box.svg" alt="empty" class="mb-3 mx-auto" style="width: 150px;">
                            <h5 class="fw-bold">Belum ada pertanyaan</h5>
                            <p class="text-muted small">Gunakan form di sebelah kiri untuk mulai menambahkan soal.</p>
                        </div>
                    <?php
                    endif;

                    $no = 1;
                    while ($s = mysqli_fetch_assoc($res)):
                    ?>
                        <div class="card card-custom mb-4 overflow-hidden border-start border-primary border-4 shadow-sm">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <span class="badge-tipe bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                                        Soal #<?= $no++ ?> &bull; <?= $s['tipe'] ?>
                                    </span>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light rounded-pill" type="button" data-bs-toggle="dropdown">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu shadow-sm border-0">
                                            <li><a class="dropdown-item text-danger small" href="hapus_soal.php?id=<?= $s['id'] ?>&id_tugas=<?= $id_tugas ?>"><i class="bi bi-trash me-2"></i> Hapus</a></li>
                                        </ul>
                                    </div>
                                </div>

                                <h6 class="fw-bold mb-3 text-dark"><?= $s['pertanyaan'] ?></h6>

                                <div class="p-3 rounded-4 bg-light bg-opacity-50 small border border-light">
                                    <?php if ($s['tipe'] == 'PG' || $s['tipe'] == 'PGK'): $o = json_decode($s['opsi'], true) ?? []; ?>
                                        <div class="row g-2">
                                            <?php foreach ($o as $key => $val): ?>
                                                <div class="col-6 text-muted">
                                                    <span class="fw-bold text-primary"><?= $key ?>.</span> <?= htmlspecialchars($val) ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="mt-3 pt-2 border-top text-success fw-bold">
                                            <i class="bi bi-check-circle-fill me-1"></i> Kunci:
                                            <?php
                                            $kunci_dec = json_decode($s['jawaban_benar'], true);
                                            echo is_array($kunci_dec) ? implode(', ', $kunci_dec) : $s['jawaban_benar'];
                                            ?>
                                        </div>

                                    <?php elseif ($s['tipe'] == 'Menjodohkan'): $jodoh = json_decode($s['opsi'], true) ?? []; ?>
                                        <?php foreach ($jodoh as $item): ?>
                                            <div class="d-flex justify-content-between bg-white p-2 px-3 rounded-3 mb-2 border-0 shadow-sm">
                                                <span><?= htmlspecialchars($item['q']) ?></span>
                                                <i class="bi bi-arrow-right text-primary mx-2"></i>
                                                <span class="fw-bold"><?= htmlspecialchars($item['a']) ?></span>
                                            </div>
                                        <?php endforeach; ?>

                                    <?php elseif ($s['tipe'] == 'Isian' || $s['tipe'] == 'Essay'): ?>
                                        <div class="text-success fw-bold">
                                            <i class="bi bi-bookmark-star-fill me-2"></i> Acuan Kunci Jawaban:
                                        </div>
                                        <div class="text-muted mt-1 p-2 bg-white rounded shadow-sm border border-light">
                                            <?= nl2br(htmlspecialchars($s['jawaban_benar'])) ?>
                                        </div>
                                        <div class="mt-2 text-secondary small">
                                            <i class="bi bi-info-circle"></i> Catatan: Sistem tidak menilai otomatis. Koreksi dilakukan manual di halaman periksa guru.
                                        </div>

                                    <?php elseif ($s['tipe'] == 'BenarSalah'): ?>
                                        <div class="d-flex gap-2">
                                            <span class="badge <?= $s['jawaban_benar'] == 'Benar' ? 'bg-success' : 'bg-secondary' ?> p-2 px-3">Benar</span>
                                            <span class="badge <?= $s['jawaban_benar'] == 'Salah' ? 'bg-danger' : 'bg-secondary' ?> p-2 px-3">Salah</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-3 text-end">
                                    <span class="badge bg-success bg-opacity-10 text-success fw-bold" style="font-size: 0.75rem;">+ <?= $s['bobot_nilai'] ?> Poin</span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function gantiTipe() {
            const tipe = document.getElementById('tipeSoal').value;
            const area = document.getElementById('areaOpsi');
            let html = "";

            if (tipe === 'PG') {
                html = `<label class="small fw-bold text-primary mb-2">Opsi Jawaban & Kunci</label>`;
                ['A', 'B', 'C', 'D'].forEach(v => {
                    html += `<div class="input-group mb-2 shadow-sm small"><span class="input-group-text">${v}</span><input type="text" name="pg_${v.toLowerCase()}" class="form-control" required></div>`;
                });
                html += `<select name="kunci_pg" class="form-select border-primary mt-2 shadow-sm"><option value="A">Kunci A</option><option value="B">Kunci B</option><option value="C">Kunci C</option><option value="D">Kunci D</option></select>`;
            } else if (tipe === 'PGK') {
                html = `<label class="small fw-bold text-primary mb-2">Opsi & Checklist Jawaban</label>`;
                ['A', 'B', 'C', 'D'].forEach(v => {
                    html += `<div class="input-group mb-2 shadow-sm small"><div class="input-group-text"><input class="form-check-input mt-0" type="checkbox" name="kunci_pgk[]" value="${v}"></div><span class="input-group-text">${v}</span><input type="text" name="pgk_${v.toLowerCase()}" class="form-control" placeholder="Teks Opsi..." required></div>`;
                });
            } else if (tipe === 'BenarSalah') {
                html = `<label class="small fw-bold text-primary mb-2">Pilih Jawaban Benar</label>
                <div class="d-flex gap-2">
                    <input type="radio" class="btn-check" name="kunci_bs" id="bs1" value="Benar" checked autocomplete="off">
                    <label class="btn btn-outline-success w-50 rounded-3" for="bs1">BENAR</label>
                    <input type="radio" class="btn-check" name="kunci_bs" id="bs2" value="Salah" autocomplete="off">
                    <label class="btn btn-outline-danger w-50 rounded-3" for="bs2">SALAH</label>
                </div>`;
            } else if (tipe === 'Menjodohkan') {
                html = `<label class="small fw-bold text-primary mb-2">Pasangan (Kiri & Kanan)</label>
                <div id="jodoh-container">
                    <div class="row g-2 mb-2">
                        <div class="col-5"><input type="text" name="jodoh_kiri[]" class="form-control form-control-sm" placeholder="Pertanyaan" required></div>
                        <div class="col-2 text-center pt-1"><i class="bi bi-arrow-left-right text-muted"></i></div>
                        <div class="col-5"><input type="text" name="jodoh_kanan[]" class="form-control form-control-sm" placeholder="Jawaban" required></div>
                    </div>
                </div>
                <button type="button" onclick="tambahJodoh()" class="btn btn-sm btn-outline-primary w-100 rounded-3 mt-2 small"><i class="bi bi-plus"></i> Tambah Pasangan</button>`;
            } else if (tipe === 'Isian') {
                html = `<label class="small fw-bold text-primary mb-2">Kunci Jawaban Isian Singkat</label>
                <input type="text" name="kunci_isian" class="form-control shadow-sm" placeholder="Masukkan kata kunci jawaban..." required>
                <div class="alert alert-warning py-2 border-0 rounded-3 small shadow-sm mt-2 mb-0"><i class="bi bi-info-circle me-2"></i> Catatan: Hanya sebagai acuan koreksi manual guru.</div>`;
            } else if (tipe === 'Essay') {
                html = `<label class="small fw-bold text-primary mb-2">Kunci / Inti Jawaban Essay</label>
                <textarea name="kunci_essay" class="form-control shadow-sm" rows="3" placeholder="Masukkan ringkasan atau poin penting jawaban yang benar..." required></textarea>
                <div class="alert alert-warning py-2 border-0 rounded-3 small shadow-sm mt-2 mb-0"><i class="bi bi-info-circle me-2"></i> Catatan: Hanya sebagai acuan koreksi manual guru.</div>`;
            }
            area.innerHTML = html;
        }

        function tambahJodoh() {
            const container = document.getElementById('jodoh-container');
            const div = document.createElement('div');
            div.className = 'row g-2 mb-2';
            div.innerHTML = `<div class="col-5"><input type="text" name="jodoh_kiri[]" class="form-control form-control-sm" required></div><div class="col-2 text-center pt-1"><i class="bi bi-arrow-left-right text-muted"></i></div><div class="col-5"><input type="text" name="jodoh_kanan[]" class="form-control form-control-sm" required></div>`;
            container.appendChild(div);
        }

        gantiTipe();
    </script>
</body>

</html>