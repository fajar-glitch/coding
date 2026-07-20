<?php
// 1. Memulai atau memanggil sesi yang sedang berjalan
session_start();

// 2. Menghapus semua variabel sesi
$_SESSION = array();

// 3. Jika ingin benar-benar menghancurkan cookie sesi (opsional tapi disarankan)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 4. Menghancurkan sesi secara total di server
session_destroy();

// 5. Mengarahkan pengguna kembali ke halaman login (index.php)
header("Location: index.php");
exit();
