<?php
session_start();
include 'config.php';

// 1. Jika sudah login, langsung lempar ke dashboard
if (isset($_SESSION['login'])) {
    $folder = ($_SESSION['role'] == 'guru') ? 'guru' : 'siswa';
    header("Location: $folder/dashboard.php");
    exit;
}

$status = "";
$pesan  = "";
$target = ""; // <--- TAMBAHKAN INI agar Intelephense tidak protes

// 2. Logika Proses Login
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");

    if (mysqli_num_rows($query) === 1) {
        $data = mysqli_fetch_assoc($query);

        // PERBAIKAN: Perbandingan string biasa
        if ($password === $data['password']) {
            $_SESSION['login'] = true;
            $_SESSION['id']    = $data['id'];
            $_SESSION['nama']  = $data['nama'];
            $_SESSION['kelas']  = $data['kelas'];
            $_SESSION['jenis_kelamin'] = $data['jenis_kelamin'];
            $_SESSION['role']  = $data['role'];

            $status = "success";

            // LOGIKA SAPAAN BARU:
            if ($data['role'] == 'guru') {
                // Jika guru, gunakan sapaan Pak/Bu
                $sapaan = ($data['jenis_kelamin'] == 'L') ? "Pak " : "Bu ";
                $pesan  = "Selamat Datang, " . $sapaan . $data['nama'] . "!";
                $target = 'guru/dashboard.php';
            } else {
                // Jika siswa, hilangkan sapaan Pak/Bu
                $pesan  = "Selamat Datang, " . $data['nama'] . "!";
                $target = 'siswa/dashboard.php'; // Sesuaikan dengan nama file dashboard siswa Anda
            }
        } else {
            $status = "error";
            $pesan  = "Kata sandi yang Anda masukkan salah!";
        }
    } else {
        $status = "error";
        $pesan  = "Username tidak terdaftar di sistem!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="img/SDIT Al Manar.png">
    <title>Masuk - LMS SDIT Al Manar</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-bootstrap-4/bootstrap-4.css" rel="stylesheet">

    <style>
        /* ... (Gunakan CSS yang sama seperti sebelumnya) ... */
        body {
            background: radial-gradient(circle, #f0fdf4 0%, #dcfce7 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 20px;
        }

        .login-card {
            border: none;
            border-radius: 30px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
            background: #ffffff;
            overflow: hidden;
            max-width: 850px;
            width: 100%;
        }

        .login-side-info {
            background-color: #8cc63f;
            background-image: linear-gradient(180deg, #8cc63f 0%, #6fa12f 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            padding: 40px;
            position: relative;
        }

        .logo-img {
            width: 160px;
            z-index: 1;
            filter: drop-shadow(0 10px 15px rgba(0, 0, 0, 0.2));
            margin-bottom: 20px;
        }

        .input-group-custom {
            background-color: #f0fdf4;
            border: 2px solid transparent;
            border-radius: 15px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            padding: 2px 15px;
            margin-bottom: 15px;
        }

        .input-group-custom:focus-within {
            border-color: #8cc63f;
            background-color: #ffffff;
            box-shadow: 0 5px 15px rgba(140, 198, 63, 0.1);
        }

        .input-group-custom i {
            color: #8cc63f;
            font-size: 1.2rem;
            margin-right: 10px;
        }

        .input-group-custom input {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            padding: 12px 5px;
            width: 100%;
            /* TAMBAHKAN BARIS DI BAWAH INI */
            outline: none !important;
        }

        /* Pastikan juga untuk mematikan outline pada state focus */
        .input-group-custom input:focus {
            outline: none !important;
            box-shadow: none !important;
        }

        .btn-login-custom {
            background: linear-gradient(90deg, #8cc63f 0%, #7db335 100%);
            border: none;
            border-radius: 15px;
            padding: 14px;
            font-weight: 700;
            color: white;
            transition: 0.3s;
            width: 100%;
        }

        @media (max-width: 768px) {
            .login-side-info {
                padding: 30px 20px !important;
                flex-direction: row !important;
                gap: 15px;
            }

            .logo-img {
                width: 60px !important;
                margin-bottom: 0 !important;
            }

            .login-side-info p {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="container d-flex justify-content-center">
        <div class="card login-card">
            <div class="row g-0">
                <div class="col-md-5 login-side-info text-center">
                    <img src="img/SDIT Al Manar.png" alt="Logo" class="logo-img">
                    <h3 class="fw-bold">SDIT Al Manar</h3>
                    <p class="small opacity-75">Portal Pembelajaran Modern</p>
                </div>

                <div class="col-md-7 p-5 my-auto">
                    <div class="mb-4 text-center text-md-start">
                        <h4 class="fw-bold text-dark">Selamat Datang! 👋</h4>
                        <p class="text-muted small">Masukkan akun untuk mulai belajar.</p>
                    </div>

                    <form action="" method="POST">
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-success">Username</label>
                            <div class="input-group-custom">
                                <i class="bi bi-person-badge"></i>
                                <input type="text" name="username" placeholder="Ketik username..." required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-bold text-success">Kata Sandi</label>
                            <div class="input-group-custom">
                                <i class="bi bi-shield-lock"></i>
                                <input type="password" name="password" placeholder="Ketik kata sandi..." required>
                            </div>
                        </div>

                        <button type="submit" name="login" class="btn btn-login-custom">
                            MASUK KE KELAS <i class="bi bi-rocket-takeoff ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Cek apakah ada status yang dikirim dari PHP
        <?php if ($status !== ""): ?>
            Swal.fire({
                icon: '<?php echo $status; ?>',
                title: '<?php echo ($status == "success") ? "Berhasil!" : "Ups!"; ?>',
                text: '<?php echo $pesan; ?>',
                confirmButtonColor: '#8cc63f',
                timer: <?php echo ($status == "success") ? "2000" : "5000"; ?>,
                showConfirmButton: <?php echo ($status == "success") ? "false" : "true"; ?>
            }).then(() => {
                <?php if ($status == "success"): ?>
                    window.location.href = '<?php echo $target; ?>';
                <?php endif; ?>
            });
        <?php endif; ?>
    </script>

</body>

</html>