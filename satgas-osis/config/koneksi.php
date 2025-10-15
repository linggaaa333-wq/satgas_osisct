<?php
// GANTI DENGAN KREDENSIAL DATABASE ANDA
$host = "localhost"; 
$user = "root";    
$pass = "";        
$db_name = "db_osis_kebersihan"; // Ganti dengan nama database yang benar

// Buat koneksi
$koneksi = new mysqli($host, $user, $pass, $db_name);

// Cek koneksi
if ($koneksi->connect_error) {
    // Di lingkungan produksi, jangan tampilkan error detail. Cukup log dan tampilkan pesan generik.
    // Di sini kita tampilkan untuk debugging.
    die("Koneksi database gagal: " . $koneksi->connect_error);
}

// Opsional: Set karakter set ke UTF8
$koneksi->set_charset("utf8");

// Catatan: Variabel $koneksi sekarang tersedia untuk digunakan di file lain.
?>
