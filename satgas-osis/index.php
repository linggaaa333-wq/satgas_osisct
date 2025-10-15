<?php
// Perbaiki jalur include seperti yang sudah disepakati
include dirname(__FILE__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'koneksi.php'; 

// --- LOGIKA PHP UNTUK MENGAMBIL DATA (TIDAK BERUBAH) ---
$data_ringkasan = [
    'Bersih' => 0,
    'Cukup Bersih' => 0,
    'Kotor' => 0,
];
$total_catatan = 0;

try {
    // Pastikan koneksi.php berhasil di-include
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        $sql = "SELECT status_kebersihan, COUNT(*) as count FROM kebersihan_log GROUP BY status_kebersihan";
        $result = $koneksi->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                if (isset($data_ringkasan[$row['status_kebersihan']])) {
                    $data_ringkasan[$row['status_kebersihan']] = $row['count'];
                }
                $total_catatan += $row['count'];
            }
        }
    }
} catch (Exception $e) {
    // Abaikan error di sini, atau tampilkan pesan error jika perlu
} finally {
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        // Hanya tutup koneksi jika berhasil dibuka sebelumnya
        // Note: Asumsi koneksi dibuka di koneksi.php, tapi akan ditutup di sini.
        // Jika kode ini akan terus digunakan, pertimbangkan untuk tidak menutupnya di dashboard
        // namun untuk contoh ini, kita biarkan logic penutupan tetap ada
        // $koneksi->close(); 
    }
}

// Data dummy jika database tidak terhubung atau kosong
if ($total_catatan == 0) {
    $data_ringkasan = [
        'Bersih' => 5,
        'Cukup Bersih' => 2,
        'Kotor' => 1,
    ];
    $total_catatan = 8;
}

// Fungsi untuk menentukan warna kartu berdasarkan status (menyesuaikan dengan preferensi warna Anda)
function getColorClass($status) {
    switch ($status) {
        case 'Bersih':
            return ['bg' => 'bg-success', 'icon' => 'bi-trophy']; // Hijau
        case 'Cukup Bersih':
            return ['bg' => 'bg-secondary', 'icon' => 'bi-lightbulb']; // Oranye
        case 'Kotor':
            return ['bg' => 'bg-danger', 'icon' => 'bi-x-octagon']; // Merah
        default:
            return ['bg' => 'bg-gray-400', 'icon' => 'bi-question-lg'];
    }
}

// --- HTML DENGAN TAILWIND CSS ---
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard OSIS CT - Monitoring Kebersihan</title>
    <!-- Load Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Konfigurasi Font Inter dan Warna Primer -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'primary': '#3b82f6', // Biru Cerah (Menyesuaikan dengan Aplikasi Toko)
                        'secondary': '#f97316', // Oranye
                        'danger': '#ef4444', // Merah
                        'warning': '#facc15', // Kuning
                        'success': '#10b981', // Hijau Emerald
                        'purple-card': '#8b5cf6', // Ungu (Menyesuaikan dengan Aplikasi Toko)
                        'red-card': '#f87171', // Merah Muda/Salmon (Menyesuaikan dengan Aplikasi Toko)
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <!-- Load Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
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
                    <img src="logo_sekolah.png" alt="Logo Sekolah" class="w-10 h-10 rounded-full object-cover">
                    <!-- Placeholder Logo OSIS -->
                    <img src="Logo_Osisct.png.jpeg" alt="Logo OSIS CT" class="w-10 h-10 rounded-full object-cover">
                </div>
                <!-- Judul Aplikasi -->
                <h2 class="text-lg font-bold text-gray-800 mt-2">Monitor <span class="text-primary">OSIS CT</span></h2>
            </div>

            <!-- Navigasi -->
            <nav class="flex-grow p-4 space-y-2">
                <a href="index.php" class="flex items-center p-3 text-sm font-semibold text-white bg-primary rounded-xl shadow-md shadow-primary/30 transition duration-150">
                    <i class="bi bi-grid-fill w-5 h-5 mr-3"></i>
                    Dashboard
                </a>
                <a href="catatan_kebersihan.php" class="flex items-center p-3 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-primary rounded-xl transition duration-150">
                    <i class="bi bi-journal-plus w-5 h-5 mr-3"></i>
                    Catat Kebersihan Baru
                </a>
                <a href="laporan.php" class="flex items-center p-3 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-primary rounded-xl transition duration-150">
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
                <h1 class="text-3xl font-bold text-gray-800">Dashboard</h1>
                <p class="text-gray-500 mt-1">Sistem Monitoring Kebersihan Sekolah</p>
            </header>

            <!-- Ringkasan Status Kebersihan (Cards Tally Gaya Aplikasi Toko) -->
            <h2 class="text-xl font-semibold text-gray-700 mb-6">Ringkasan Status Lorong</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-12">
                
                <?php foreach ($data_ringkasan as $status => $count): 
                    $color = getColorClass($status);
                    $bg_class = $color['bg'];
                    $icon_class = $color['icon'];
                    $title_text = "Lorong " . $status;
                    $subtitle_text = "Total " . $count . " catatan";

                    // Mengubah teks keterangan sesuai status
                    if ($status == 'Bersih') $keterangan = "Lorong dalam kondisi prima";
                    else if ($status == 'Cukup Bersih') $keterangan = "Membutuhkan sedikit pembersihan";
                    else if ($status == 'Kotor') $keterangan = "Perlu tindakan pembersihan segera";
                    else $keterangan = "Data tidak terdefinisi";
                ?>
                <div class="<?= $bg_class ?> text-white p-6 rounded-2xl shadow-xl transition duration-300 hover:scale-[1.02] cursor-pointer">
                    <div class="flex justify-between items-start">
                        <!-- Ikon di kiri atas, lebih besar -->
                        <i class="bi <?= $icon_class ?> text-6xl opacity-70"></i>
                        <!-- Jumlah di kanan, lebih kecil -->
                        <div class="text-right">
                             <span class="text-3xl font-extrabold block"><?= $count ?></span>
                        </div>
                    </div>
                    
                    <h3 class="text-xl font-bold mt-8"><?= $title_text ?></h3>
                    <p class="text-sm opacity-90 mt-1"><?= $keterangan ?></p>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Bagian Aksi Cepat (Cards Gaya Aplikasi Toko - Baris Kedua) -->
            <h2 class="text-xl font-semibold text-gray-700 mb-6">Aksi Cepat & Administrasi</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <!-- Card Aksi 1: Catat Kebersihan -->
                <a href="catatan_kebersihan.php" class="block bg-primary text-white p-6 rounded-2xl shadow-xl transition duration-300 hover:scale-[1.02] transform">
                    <div class="flex items-center mb-4">
                        <i class="bi bi-pencil-square text-5xl opacity-70"></i>
                    </div>
                    <h3 class="text-xl font-bold">Catat Kebersihan Baru</h3>
                    <p class="text-sm opacity-90 mt-1">Mulai pemeriksaan lorong sekarang.</p>
                </a>

                <!-- Card Aksi 2: Lihat Laporan -->
                <a href="laporan.php" class="block bg-purple-card text-white p-6 rounded-2xl shadow-xl transition duration-300 hover:scale-[1.02] transform">
                    <div class="flex items-center mb-4">
                        <i class="bi bi-table text-5xl opacity-70"></i>
                    </div>
                    <h3 class="text-xl font-bold">Detail Laporan</h3>
                    <p class="text-sm opacity-90 mt-1">Cek semua riwayat pencatatan.</p>
                </a>

                <!-- Card Aksi 3: Analisis Data -->
                <a href="statistik.php" class="block bg-red-card text-white p-6 rounded-2xl shadow-xl transition duration-300 hover:scale-[1.02] transform">
                    <div class="flex items-center mb-4">
                        <i class="bi bi-bar-chart-line-fill text-5xl opacity-70"></i>
                    </div>
                    <h3 class="text-xl font-bold">Statistik & Analisis</h3>
                    <p class="text-sm opacity-90 mt-1">Lihat grafik performa kebersihan.</p>
                </a>
            </div>

            <footer class="mt-16 pt-8 text-center text-gray-400 border-t border-gray-200">
                <small>Dashboard dibuat dengan Tailwind CSS | OSIS CT Monitoring 2024</small>
            </footer>

        </main>
    </div>

    <script>
        // Logika sederhana untuk toggle sidebar di perangkat mobile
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
