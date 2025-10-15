<?php
// =========================================================================
// !!! BAGIAN 1: KONEKSI DATABASE (SAMA SEPERTI LAPORAN.PHP) !!!
// =========================================================================
$host = "localhost";
$user = "root";
$pass = "";
// >>>>>> GANTI INI dengan nama database Anda yang BENAR
$db = "db_osis_kebersihan"; 

$koneksi = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (mysqli_connect_errno()){
    die("Gagal terhubung ke MySQL: " . mysqli_connect_error());
}

// =========================================================================
// !!! BAGIAN 2: QUERY UNTUK MENGHITUNG STATISTIK !!!
// =========================================================================

// Query untuk menghitung jumlah lorong berdasarkan status kebersihan
$query_status = "SELECT status_kebersihan, COUNT(*) AS total 
                 FROM kebersihan_log 
                 GROUP BY status_kebersihan";
$result_status = mysqli_query($koneksi, $query_status);

if (!$result_status) {
    die("Query Error Statistik: " . mysqli_error($koneksi));
}

// Inisialisasi variabel untuk menyimpan data chart
$status_counts = [
    'Bersih' => 0,
    'Cukup Bersih' => 0,
    'Kotor' => 0,
];
$total_catatan = 0;

// Isi variabel $status_counts dengan hasil query
while ($row = mysqli_fetch_assoc($result_status)) {
    $status = trim($row['status_kebersihan']);
    $count = (int)$row['total'];
    
    // Periksa apakah status ada di array yang kita definisikan
    if (array_key_exists($status, $status_counts)) {
        $status_counts[$status] = $count;
    }
    $total_catatan += $count;
}

// Siapkan data untuk JavaScript Chart.js
$chart_labels = json_encode(array_keys($status_counts));
$chart_data = json_encode(array_values($status_counts));

// Pisahkan hitungan untuk tampilan kartu
$total_bersih = $status_counts['Bersih'];
$total_cukup_bersih = $status_counts['Cukup Bersih'];
$total_kotor = $status_counts['Kotor'];

// Tutup koneksi database
mysqli_close($koneksi);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Statistik Kebersihan</title>
    <!-- Memuat Tailwind CSS dan Chart.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Memuat Heroicons untuk ikon -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script> 
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        /* Gaya minimalis untuk kartu */
        .card {
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.06);
            /* Font Inter sebagai default */
            font-family: 'Inter', sans-serif; 
        }
    </style>
</head>
<body class="p-6 md:p-10 bg-gray-100 min-h-screen font-sans">
    <div class="max-w-7xl mx-auto">
        
        <!-- Tombol Kembali ke Dashboard -->
        <a href="index.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 mb-6 transition duration-150">
            <!-- Ikon Arrow Left -->
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
            Kembali ke Dashboard
        </a>

        <h1 class="text-4xl font-extrabold mb-4 text-gray-900">Statistik dan Analisis</h1>
        <p class="text-gray-600 mb-10">Visualisasi status kebersihan Lorong berdasarkan catatan terakhir.</p>

        <!-- Ringkasan Kartu (Dibuat lebih minimalis) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            
            <!-- Kartu 1: Lorong Bersih (Hijau) -->
            <div class="card bg-green-500 text-white p-5 flex items-start justify-between">
                <div class="flex flex-col">
                    <p class="text-lg font-bold uppercase mb-1">Bersih</p>
                    <h2 class="text-4xl font-extrabold"><?php echo $total_bersih; ?></h2>
                </div>
                <!-- Ikon Trofi (Trophy) - Lebih besar dan ringkas -->
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="opacity-70 mt-1"><path d="M11 15h2"/><path d="M19 6h-2c0 2.8-2 5-2 5s-2-2.2-2-5h-2"/><path d="M12 18V2m4 4-2-4-2 4m0 0H7"/></svg>
            </div>

            <!-- Kartu 2: Lorong Cukup Bersih (Oranye) -->
            <div class="card bg-orange-500 text-white p-5 flex items-start justify-between">
                <div class="flex flex-col">
                    <p class="text-lg font-bold uppercase mb-1">Cukup Bersih</p>
                    <h2 class="text-4xl font-extrabold"><?php echo $total_cukup_bersih; ?></h2>
                </div>
                <!-- Ikon Bola Lampu (Bulb/Lightbulb) - Lebih besar dan ringkas -->
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="opacity-70 mt-1"><path d="M15 14v1c0 1-1 2-2 2h-2c-1 0-2-1-2-2v-1"/><path d="M12 2L9 6h6L12 2z"/><path d="M12 6a4 4 0 014 4v5a1 1 0 01-1 1h-6a1 1 0 01-1-1v-5a4 4 0 014-4z"/></svg>
            </div>

            <!-- Kartu 3: Lorong Kotor (Merah) -->
            <div class="card bg-red-600 text-white p-5 flex items-start justify-between">
                <div class="flex flex-col">
                    <p class="text-lg font-bold uppercase mb-1">Kotor</p>
                    <h2 class="text-4xl font-extrabold"><?php echo $total_kotor; ?></h2>
                </div>
                <!-- Ikon Tanda Silang (X/X-circle) - Lebih besar dan ringkas -->
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="opacity-70 mt-1"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6"/><path d="M9 9l6 6"/></svg>
            </div>
        </div>

        <!-- Diagram Batang (Bar Chart) -->
        <div class="bg-white p-6 rounded-xl shadow-2xl">
            <h3 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">Distribusi Status Kebersihan (Total: <?php echo $total_catatan; ?> Catatan)</h3>
            <div class="w-full h-96">
                <canvas id="kebersihanChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Script Chart.js -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Data diambil dari PHP
            const labels = <?php echo $chart_labels; ?>;
            const dataCounts = <?php echo $chart_data; ?>;

            const data = {
                labels: labels,
                datasets: [{
                    label: 'Jumlah Lorong',
                    data: dataCounts,
                    backgroundColor: [
                        'rgba(16, 185, 129, 0.9)', // Hijau untuk Bersih (green-500)
                        'rgba(249, 115, 22, 0.9)', // Oranye untuk Cukup Bersih (orange-500)
                        'rgba(220, 38, 38, 0.9)'   // Merah untuk Kotor (red-600)
                    ],
                    borderColor: [
                        'rgba(16, 185, 129, 1)',
                        'rgba(249, 115, 22, 1)',
                        'rgba(220, 38, 38, 1)'
                    ],
                    borderWidth: 1
                }]
            };

            const config = {
                type: 'bar', // Jenis diagram: Batang
                data: data,
                options: {
                    responsive: true,
                    maintainAspectRatio: false, // Penting agar chart bisa menggunakan tinggi div induk
                    plugins: {
                        legend: {
                            display: false // Tidak menampilkan legend karena hanya ada 1 dataset
                        },
                        title: {
                            display: true,
                            text: 'Status Kebersihan Lorong'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Jumlah'
                            },
                            ticks: {
                                precision: 0 // Menampilkan bilangan bulat
                            }
                        }
                    }
                }
            };

            // Inisialisasi Chart
            const kebersihanChart = new Chart(
                document.getElementById('kebersihanChart'),
                config
            );
        });
    </script>
</body>
</html>
