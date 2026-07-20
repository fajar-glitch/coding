<?php
// 1. Pengaturan Database
$host     = "localhost";        // Biasanya tetap localhost
$user     = "yayasa58_fajar";   // Username database
$password = "f4j@raBd90";       // Password database
$database = "yayasa58_lms";     // Nama database Anda

// 2. Membuat Koneksi
$conn = mysqli_connect($host, $user, $password, $database);

// 3. Cek Koneksi
if (!$conn) {
    die("Gagal terhubung dengan database: " . mysqli_connect_error());
}

// Set zona waktu agar sesuai dengan waktu Indonesia (opsional tapi penting untuk tugas)
date_default_timezone_set('Asia/Jakarta');
