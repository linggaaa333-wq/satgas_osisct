<?php
// 1. AKTIFKAN KONEKSI DATABASE
require_once 'config/koneksi.php'; 

// 2. TENTUKAN ZONA WAKTU
date_default_timezone_set('Asia/Bandung');

// 3. CEK KONFIRMASI (Mencegah akses langsung tanpa parameter konfirmasi)
if (!isset($_GET['konfirmasi']) || $_GET['konfirmasi'] !== 'ya') {
    // Redirect kembali ke laporan dengan pesan error jika tidak ada konfirmasi
    header("Location: laporan.php?status=gagal&pesan=Aksi reset dibatalkan atau tidak terotorisasi.");
    exit;
}

// 4. TENTUKAN TANGGAL HARI INI
$tanggal_hari_ini = date('Y-m-d'); 

// 5. JALANKAN PERINTAH SQL UNTUK MENGHAPUS DATA LAMA
// Hapus semua entri yang dibuat SEBELUM hari ini (Mekanisme "Ganti Hari")
$sql_delete = "DELETE FROM kebersihan_log WHERE DATE(timestamp) < '$tanggal_hari_ini'";


if ($koneksi->query($sql_delete) === TRUE) {
    // Berhasil dihapus, redirect kembali ke laporan dengan pesan sukses
    $pesan = urlencode("Data kebersihan log lama (sebelum $tanggal_hari_ini) berhasil dihapus.");
    header("Location: laporan.php?status=sukses&pesan=$pesan");
} else {
    // Gagal dihapus, redirect kembali ke laporan dengan pesan error
    $pesan_error = urlencode("ERROR: Gagal reset harian. MySQLi Error: " . $koneksi->error);
    header("Location: laporan.php?status=gagal&pesan=$pesan_error");
}

// 6. TUTUP KONEKSI
$koneksi->close();
exit;
?>
