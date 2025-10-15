<?php 
// 1. AKTIFKAN KONEKSI DATABASE
require_once 'config/koneksi.php'; // Menggunakan require_once

// Variabel untuk menandai menu aktif di sidebar
$activeMenu = "laporan";
$pageTitle = "Detail Laporan Kebersihan";

// Variabel default untuk menampung data
$log_kebersihan = [];
$error_message = null; // Variabel untuk menampung pesan error

// 2. AMBIL DATA DARI DATABASE (Tabel: kebersihan_log)
try {
    // PENTING: Menggunakan variabel koneksi MySQLi ($koneksi) dan nama tabel kebersihan_log.
    // Query diubah untuk mengambil data dari tabel kebersihan_log
    $result = $koneksi->query("SELECT * FROM kebersihan_log ORDER BY timestamp DESC");

    // Pastikan query berhasil dieksekusi
    if ($result === false) {
        // Query gagal, tangkap error dari koneksi MySQLi
        throw new \Exception("Query Gagal. Pastikan tabel **kebersihan_log** sudah ada dan kolomnya benar. MySQLi Error: " . $koneksi->error);
    }
    
    // Menggunakan metode fetch_all(MYSQLI_ASSOC) untuk MySQLi
    $log_kebersihan = $result->fetch_all(MYSQLI_ASSOC);

} catch (\Exception $e) {
    // Jika ada masalah koneksi (connect_error ditangani di koneksi.php) atau query
    $log_kebersihan = []; // Pastikan variabel tetap terdefinisi
    $error_message = '<div class="p-4 bg-red-100 text-red-700 rounded-lg shadow-md mb-6 mx-auto max-w-4xl">
                        <h3 class="font-bold">Database Error:</h3>
                        <p>Gagal mengambil data laporan.</p>
                        <p class="text-xs mt-2">Error Teknis: ' . $e->getMessage() . '</p>
                      </div>';
}


// Fungsi helper untuk badge warna
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'Bersih':
            return 'bg-success text-white'; // Hijau
        case 'Cukup Bersih':
            return 'bg-secondary text-white'; // Oranye
        case 'Kotor':
            return 'bg-danger text-white'; // Merah
        default:
            return 'bg-gray-400 text-white';
    }
}

// --- HTML DENGAN TAILWIND CSS (DISAMAKAN DENGAN index.php) ---
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> OSIS CT - Monitoring Kebersihan</title>
    <!-- Load Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Konfigurasi Font Inter dan Warna Primer (IDENTIK DENGAN index.php) -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'primary': '#3b82f6', // Biru Cerah
                        'secondary': '#f97316', // Oranye (Untuk Cukup Bersih)
                        'danger': '#ef4444', // Merah (Untuk Kotor)
                        'warning': '#facc15', // Kuning
                        'success': '#10b981', // Hijau Emerald (Untuk Bersih)
                        'purple-card': '#8b5cf6', // Ungu
                        'red-card': '#f87171', // Merah Muda/Salmon
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <!-- Load Bootstrap Icons (IDENTIK DENGAN index.php) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        /* Gaya tambahan untuk badge status */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
    </style>
</head>
<body class="bg-gray-50 antialiased">

    <!-- Kontainer Utama Dashboard -->
    <div class="flex h-screen overflow-hidden">
        
        <!-- SIDEBAR (Navigasi Samping Modern) -->
        <aside class="w-64 bg-white shadow-xl flex flex-col fixed h-full z-10 transition-all duration-300 transform -translate-x-full md:translate-x-0" id="sidebar">
            <div class="p-4 border-b border-gray-100 flex flex-col items-center">
                <!-- Logo Sekolah & OSIS -->
                <div class="flex items-center space-x-2">
                    <!-- Placeholder Logo Sekolah -->
                    <img src="logo_sekolah.png" onerror="this.onerror=null; this.src='https://placehold.co/40x40/3b82f6/ffffff?text=S';" alt="Logo Sekolah" class="w-10 h-10 rounded-full object-cover">
                    <!-- Placeholder Logo OSIS -->
                    <img src="Logo_Osisct.png.jpeg" onerror="this.onerror=null; this.src='https://placehold.co/40x40/10b981/ffffff?text=O';" alt="Logo OSIS CT" class="w-10 h-10 rounded-full object-cover">
                </div>
                <!-- Judul Aplikasi -->
                <h2 class="text-lg font-bold text-gray-800 mt-2">Monitor <span class="text-primary">OSIS CT</span></h2>
            </div>

            <!-- Navigasi -->
            <nav class="flex-grow p-4 space-y-2">
                <a href="index.php" class="flex items-center p-3 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-primary rounded-xl transition duration-150">
                    <i class="bi bi-grid-fill w-5 h-5 mr-3"></i>
                    Dashboard
                </a>
                <a href="catatan_kebersihan.php" class="flex items-center p-3 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-primary rounded-xl transition duration-150">
                    <i class="bi bi-journal-plus w-5 h-5 mr-3"></i>
                    Catat Kebersihan Baru
                </a>
                <!-- MENU AKTIF Laporan -->
                <a href="laporan.php" class="flex items-center p-3 text-sm font-semibold text-white bg-primary rounded-xl shadow-md shadow-primary/30 transition duration-150">
                    <i class="bi bi-table w-5 h-5 mr-3"></i>
                    Detail Laporan
                </a>
                <a href="statistik.php" class="flex items-center p-3 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-primary rounded-xl transition duration-150">
                    <i class="bi bi-graph-up w-5 h-5 mr-3"></i>
                    Statistik & Analisis
                </a>
            </nav>

            <!-- Footer Sidebar -->
            <div class="p-4 text-center text-xs text-gray-400 border-t border-gray-100">
                Aplikasi OSIS CT &copy; 2024
            </div>
        </aside>

        <!-- Tombol Toggle Sidebar (untuk mobile) -->
        <button id="sidebar-toggle" class="md:hidden fixed top-4 left-4 z-20 p-2 bg-white rounded-full shadow-lg text-gray-700">
            <i class="bi bi-list text-xl"></i>
        </button>

        <!-- MAIN CONTENT (Isi Utama) -->
        <main class="flex-1 overflow-y-auto p-4 md:p-8 md:ml-64 transition-all duration-300">
            <header class="mb-10">
                <h1 class="text-3xl font-bold text-gray-800"><?= $pageTitle ?></h1>
                <p class="text-gray-500 mt-1">Lengkap riwayat pencatatan kebersihan seluruh area.</p>
            </header>

            <!-- Tampilkan Pesan Error (jika ada) -->
            <?php echo $error_message; ?>

            <!-- Data Laporan Container -->
            <div class="bg-white rounded-2xl shadow-xl p-6 md:p-8">
                <h2 class="text-2xl font-semibold text-gray-700 mb-6 border-b pb-3">Riwayat Pemeriksaan Kebersihan</h2>
                
                <?php if (empty($log_kebersihan)): ?>
                    <div class="p-6 text-center text-gray-500 border border-gray-200 rounded-xl bg-gray-50">
                        <i class="bi bi-file-earmark-excel text-4xl mb-3"></i>
                        <p class="font-semibold">Belum ada data laporan yang tercatat.</p>
                        <p class="text-sm">Silakan catat kebersihan baru melalui menu "Catat Kebersihan Baru".</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider rounded-tl-xl">#</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal & Waktu</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Area</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Petugas</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider rounded-tr-xl">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                
                                <?php foreach ($log_kebersihan as $index => $log): 
                                    // Menggunakan kolom 'timestamp' sebagai ganti 'waktu_input'
                                    $waktu_input = isset($log['timestamp']) ? $log['timestamp'] : 'N/A';
                                    // Menggunakan kolom 'lorong' sebagai ganti 'kelas_lorong'
                                    $kelas_lorong = isset($log['lorong']) ? $log['lorong'] : 'N/A';
                                    // Menggunakan kolom 'keterangan'
                                    $keterangan = isset($log['keterangan']) ? $log['keterangan'] : '-';
                                ?>
                                <tr>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= $index + 1 ?></td>
                                    <!-- Menggunakan kolom 'timestamp' -->
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('d M Y H:i', strtotime($waktu_input)) ?></td>
                                    <!-- Menggunakan kolom 'lorong' -->
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold"><?= $kelas_lorong ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-500 max-w-xs truncate"><?= $log['petugas'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="status-badge <?= getStatusBadgeClass($log['status_kebersihan']) ?>">
                                            <?= $log['status_kebersihan'] ?>
                                        </span>
                                    </td>
                                    <!-- Menggunakan kolom 'keterangan' -->
                                    <td class="px-6 py-4 text-sm text-gray-600 max-w-sm"><?= $keterangan ?></td>
                                </tr>
                                <?php endforeach; ?>

                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Paginasi Placeholder -->
                    <div class="mt-6 flex justify-between items-center text-sm text-gray-600">
                        <div>
                            Menampilkan 1 sampai <?= count($log_kebersihan) ?> dari <?= count($log_kebersihan) ?> hasil
                        </div>
                        <div class="flex space-x-2">
                            <button class="px-4 py-2 border border-gray-300 rounded-lg text-gray-500 hover:bg-gray-100" disabled>Sebelumnya</button>
                            <button class="px-4 py-2 bg-primary text-white rounded-lg">1</button>
                            <button class="px-4 py-2 border border-gray-300 rounded-lg text-gray-500 hover:bg-gray-100" disabled>Berikutnya</button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <footer class="mt-16 pt-8 text-center text-gray-400 border-t border-gray-200">
                <small>Halaman Laporan dibuat dengan Tailwind CSS | OSIS CT Monitoring 2024</small>
            </footer>

        </main>
    </div>

    <script>
        // Logika sederhana untuk toggle sidebar di perangkat mobile (IDENTIK DENGAN index.php)
        const sidebar = document.getElementById('sidebar');
        const toggleButton = document.getElementById('sidebar-toggle');
        const mainContent = document.querySelector('main');

        toggleButton.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
            
            // Adjust main content margin on toggle
            if (sidebar.classList.contains('-translate-x-full')) {
                // Sidebar hidden, remove margin
                mainContent.classList.remove('md:ml-64');
            } else {
                // Sidebar shown, add margin for desktop
                if (window.innerWidth >= 768) {
                    mainContent.classList.add('md:ml-64');
                }
            }
        });

        // Ensure sidebar always visible on desktop and main content has margin
        window.addEventListener('resize', () => {
             if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
                mainContent.classList.add('md:ml-64');
            } else {
                // On mobile, if screen size shrinks below md, hide sidebar initially
                sidebar.classList.add('-translate-x-full');
                mainContent.classList.remove('md:ml-64');
            }
        });
        
        // Initial check to ensure correct state on load
        if (window.innerWidth >= 768) {
            sidebar.classList.remove('-translate-x-full');
            mainContent.classList.add('md:ml-64');
        }
    </script>
</body>
</html>
