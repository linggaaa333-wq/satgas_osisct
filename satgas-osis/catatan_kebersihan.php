<?php
// Tentukan direktori tempat foto akan diunggah.
// CATATAN: Pastikan direktori ini ada dan memiliki izin tulis (write permission) di server Anda.
define('UPLOAD_DIR', 'uploads/kebersihan/');

// Perbaiki jalur include
// NOTE: Asumsi file koneksi ada di lokasi yang benar
include dirname(__FILE__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'koneksi.php'; 

// --- FUNGSI UTILITY: Mengatur ulang array $_FILES untuk input multiple ---
// Jika nama input file adalah foto_area[], PHP mengatur $_FILES['foto_area'] sebagai:
// ['name' => ['file1', 'file2'], 'type' => ['type1', 'type2'], ...]
// Fungsi ini mengubahnya menjadi:
// [0 => ['name' => 'file1', 'type' => 'type1', ...], 1 => ['name' => 'file2', 'type' => 'type2', ...], ...]
function reArrayFiles(&$file_post) {
    $file_ary = array();
    if (empty($file_post) || !isset($file_post['name']) || !is_array($file_post['name'])) {
        return $file_ary;
    }
    $file_count = count($file_post['name']);
    $file_keys = array_keys($file_post);

    for ($i=0; $i<$file_count; $i++) {
        foreach ($file_keys as $key) {
            $file_ary[$i][$key] = $file_post[$key][$i];
        }
    }
    return $file_ary;
}

// --- LOGIKA PHP UNTUK MENYIMPAN DATA BERULANG (MULTIPLE AREA) ---

$message = '';
$message_type = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil array Petugas dan gabungkan menjadi satu string
    $petugas_arr = $_POST['petugas'] ?? [];
    $petugas_cleaned = array_filter(array_map('trim', $petugas_arr)); // Hapus input kosong
    $petugas_string = implode(", ", $petugas_cleaned); // Gabungkan dengan koma
    
    // Menerima input dalam bentuk array untuk setiap area yang dicatat
    $lorongs = $_POST['lorong'] ?? [];
    $statuses = $_POST['status_kebersihan'] ?? [];
    $organik_counts = $_POST['sampah_organik'] ?? [];
    $non_organik_counts = $_POST['sampah_non_organik'] ?? [];
    $tanpa_label_counts = $_POST['sampah_tanpa_label'] ?? [];
    
    // Menerima dan mengatur ulang data file upload
    $files = $_FILES['foto_area'] ?? [];
    $area_files = reArrayFiles($files); 

    // Validasi: Cek Petugas dan minimal satu area dicatat
    if (empty($petugas_string) || count($lorongs) === 0 || count($lorongs) < 1) {
        $message = "Minimal satu Nama Petugas dan setidaknya satu Area dengan Status Kebersihan harus diisi.";
        $message_type = 'danger';
    } elseif (!isset($koneksi) || $koneksi->connect_error) {
        $message = "Koneksi database tidak tersedia. Error: " . ($koneksi->connect_error ?? 'Variabel koneksi tidak ditemukan.');
        $message_type = 'danger';
    } else {
        $total_saved = 0;
        $all_success = true;
        
        // Loop melalui setiap area yang dikirimkan (diasumsikan semua array memiliki panjang yang sama)
        for ($i = 0; $i < count($lorongs); $i++) {
            $lorong = trim($lorongs[$i] ?? '');
            $status = $statuses[$i] ?? '';
            
            // Filter dan sanitasi hitungan sampah
            $sampah_organik = filter_var($organik_counts[$i] ?? 0, FILTER_VALIDATE_INT, array('options' => array('default' => 0)));
            $sampah_non_organik = filter_var($non_organik_counts[$i] ?? 0, FILTER_VALIDATE_INT, array('options' => array('default' => 0)));
            $sampah_tanpa_label = filter_var($tanpa_label_counts[$i] ?? 0, FILTER_VALIDATE_INT, array('options' => array('default' => 0)));

            $foto_path = NULL; // Default value untuk database
            $current_file = $area_files[$i] ?? null;

            // Cek Lorong dan Status tidak boleh kosong
            if (empty($lorong) || empty($status)) {
                // $all_success = false; // Jika ada baris yang kosong, hanya abaikan saja (continue)
                continue; // Lompati penyimpanan jika data area tidak lengkap
            }
            
            // --- Logika Upload Foto (Hanya jika ada file) ---
            if ($current_file && $current_file['error'] === UPLOAD_ERR_OK) {
                // Tentukan nama file yang unik
                $file_extension = strtolower(pathinfo($current_file['name'], PATHINFO_EXTENSION));
                $unique_name = uniqid('foto_area_') . '.' . $file_extension;
                $target_file = UPLOAD_DIR . $unique_name;
                
                // Validasi dasar
                $allowed_types = ['jpg', 'jpeg', 'png'];
                $max_size = 5000000; // 5MB

                if (!in_array($file_extension, $allowed_types) || $current_file['size'] > $max_size) {
                    $message .= "Peringatan: Foto untuk Lorong '" . htmlspecialchars($lorong) . "' diabaikan (Ukuran > 5MB atau tipe harus JPG/PNG).<br>";
                    // Biarkan $foto_path tetap NULL
                } else {
                    // Buat direktori jika belum ada
                    if (!is_dir(UPLOAD_DIR)) {
                        @mkdir(UPLOAD_DIR, 0777, true);
                    }
                    
                    // Pindahkan file dari temp ke lokasi permanen
                    if (move_uploaded_file($current_file["tmp_name"], $target_file)) {
                        $foto_path = $target_file; // Simpan path untuk DB
                    } else {
                        $message .= "Peringatan: Gagal memindahkan file foto untuk Lorong '" . htmlspecialchars($lorong) . "'. Pastikan folder " . UPLOAD_DIR . " memiliki izin tulis.<br>";
                    }
                }
            }
            // --- Akhir Logika Upload Foto ---

            // SQL insertion: Tambahkan kolom `foto_path`
            // $petugas_string berisi semua nama petugas yang digabungkan
            $sql = "INSERT INTO kebersihan_log (petugas, lorong, status_kebersihan, sampah_organik, sampah_non_organik, sampah_tanpa_label, foto_path, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            try {
                $stmt = $koneksi->prepare($sql);
                
                if ($stmt === FALSE) {
                    throw new Exception("Error mempersiapkan statement. Pastikan tabel `kebersihan_log` memiliki kolom yang diperlukan, termasuk `foto_path` (VARCHAR/TEXT). MySQL Error: " . $koneksi->error);
                }

                // Bind parameter dengan "sssiiis" (string, string, string, integer, integer, integer, string)
                $stmt->bind_param("sssiiis", 
                    $petugas_string, // Menggunakan string gabungan petugas
                    $lorong, 
                    $status, 
                    $sampah_organik, 
                    $sampah_non_organik, 
                    $sampah_tanpa_label,
                    $foto_path // Parameter baru: Jalur Foto
                );

                if ($stmt->execute()) {
                    $total_saved++;
                } else {
                    throw new Exception("Error saat menyimpan data untuk Lorong '" . $lorong . "': " . $stmt->error);
                }

                $stmt->close();

            } catch (Exception $e) {
                // Kumpulkan pesan error untuk ditampilkan
                $message .= "Gagal menyimpan catatan untuk Lorong '" . htmlspecialchars($lorong) . "': " . $e->getMessage() . "<br>";
                $message_type = 'danger';
                $all_success = false;
            }
        }
        
        // Pesan akhir berdasarkan hasil
        if ($total_saved > 0) {
            $final_message = "Berhasil menyimpan **$total_saved** catatan kebersihan.";
            if (count($lorongs) > $total_saved) {
                $final_message .= " Beberapa area mungkin gagal disimpan. Cek detail error jika ada.";
                $message_type = ($message_type === 'danger') ? 'danger' : 'warning';
                $message = $final_message . "<br>" . $message; // Gabungkan pesan sukses dan error
            } else {
                $message = $final_message;
                $message_type = 'success';
            }
        } elseif (!$all_success) {
            $message = "Semua pengiriman gagal atau data tidak valid. " . $message;
            $message_type = 'danger';
        } else {
             $message = "Formulir dikirim, tetapi tidak ada lorong valid yang ditemukan untuk disimpan.";
             $message_type = 'warning';
        }
        
        // Tutup koneksi setelah selesai
        if (isset($koneksi) && !$koneksi->connect_error) {
            $koneksi->close();
        }
    }
}
// --- HTML DENGAN TAILWIND CSS ---
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catat Kebersihan Baru - OSIS CT</title>
    <!-- Load Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Konfigurasi Font Inter dan Warna Primer -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'primary': '#3b82f6', 
                        'secondary': '#f97316', 
                        'danger': '#ef4444', 
                        'warning': '#facc15', 
                        'success': '#10b981', 
                        'purple-card': '#8b5cf6', 
                        'red-card': '#f87171', 
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <!-- Load Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        main {
            transition: margin-left 0.3s ease-in-out;
        }
        /* Custom style for cleaner select dropdown */
        .custom-select {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%239CA3AF'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.21 8.27a.75.75 0 01.02-1.06z' clip-rule='evenodd' /%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1.5em 1.5em;
        }
        /* Style untuk menyembunyikan panah input type number */
        input[type='number']::-webkit-inner-spin-button,
        input[type='number']::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type='number'] {
            -moz-appearance: textfield;
        }
        /* Style for required border on focus (used in dynamic area) */
        .required-focus:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 1px #3b82f6 !important;
        }
    </style>
</head>
<body class="bg-gray-100 antialiased">

    <!-- Kontainer Utama Aplikasi -->
    <div class="flex h-screen overflow-hidden">
        
        <!-- SIDEBAR -->
        <aside class="w-64 bg-white shadow-xl flex flex-col fixed h-full z-10 transition-all duration-300 transform -translate-x-full md:translate-x-0" id="sidebar">
            <div class="p-4 border-b border-gray-100 flex flex-col items-center">
                <!-- Logo Sekolah & OSIS (Placeholder) -->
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
                <a href="index.php" class="flex items-center p-3 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-primary rounded-xl transition duration-150">
                    <i class="bi bi-grid-fill w-5 h-5 mr-3"></i>
                    Dashboard
                </a>
                <a href="catatan_kebersihan.php" class="flex items-center p-3 text-sm font-semibold text-white bg-primary rounded-xl shadow-md shadow-primary/30 transition duration-150">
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
        <button id="sidebar-toggle" class="md:hidden fixed top-4 left-4 z-20 p-2 bg-white rounded-full shadow-lg text-gray-700 hover:bg-gray-50 transition duration-150">
            <i class="bi bi-list text-xl"></i>
        </button>

        <!-- MAIN CONTENT (Form Pencatatan) -->
        <main class="flex-1 overflow-y-auto p-4 md:p-8 md:ml-64 transition-all duration-300">
            <header class="mb-8 md:mb-10 pt-4 md:pt-0">
                <h1 class="text-3xl font-extrabold text-gray-900">Catat Kebersihan Baru</h1>
                <p class="text-gray-500 mt-1">Isi formulir ini untuk mencatat hasil pengecekan area sekolah.</p>
            </header>

            <!-- Kontainer Form -->
            <div class="bg-white p-6 md:p-10 rounded-3xl shadow-2xl max-w-4xl mx-auto border border-gray-100">
                <h2 class="text-2xl font-bold text-primary mb-6 border-b border-gray-200 pb-3">Formulir Pengecekan Area (Multi-Area & Multi-Petugas)</h2>

                <!-- Area Pesan (Success/Danger PHP) -->
                <?php if ($message): ?>
                    <div class="p-4 rounded-xl mb-6 font-semibold shadow-md 
                        <?php 
                            if ($message_type === 'success') echo 'bg-success/15 border border-success text-success';
                            if ($message_type === 'danger') echo 'bg-danger/15 border border-danger text-danger';
                            if ($message_type === 'warning') echo 'bg-warning/15 border border-warning text-warning-700';
                        ?>">
                        <p><?= $message ?></p>
                    </div>
                <?php endif; ?>
                
                <!-- Area Pesan Sisi Klien (JavaScript) -->
                <div id="js-message-container"></div>

                <!-- PENTING: Tambahkan enctype="multipart/form-data" untuk upload file -->
                <form method="POST" action="catatan_kebersihan.php" class="space-y-6" enctype="multipart/form-data">
                    
                    <!-- Nama Petugas (Dinamis) -->
                    <div class="pb-4 border-b border-gray-100">
                        <div class="flex justify-between items-center mb-2">
                             <label class="block text-sm font-bold text-gray-700">Nama Petugas/Pencatat (Bisa Lebih dari Satu)</label>
                             <button type="button" id="add-petugas-btn"
                                 class="flex items-center px-3 py-1 bg-purple-card text-white text-xs font-semibold rounded-lg shadow-md hover:bg-purple-card/90 transition duration-150 transform hover:scale-[1.02]">
                                 <i class="bi bi-person-plus-fill mr-1"></i> Tambah Petugas
                            </button>
                        </div>
                        <div id="petugas-container" class="space-y-2">
                            <!-- Input petugas akan ditambahkan di sini -->
                        </div>
                        <p class="text-xs text-gray-500 mt-2">Masukkan semua nama petugas yang melakukan pengecekan ini. Minimal satu petugas harus diisi.</p>
                    </div>

                    <!-- Judul Tabel Dinamis -->
                    <h3 class="text-lg font-bold text-gray-700 mt-6 mb-4 flex justify-between items-center pt-4 border-t border-gray-100">
                        Daftar Area yang Diperiksa
                        <!-- Tombol Tambah Area -->
                        <button type="button" id="add-area-btn"
                                 class="flex items-center px-4 py-2 bg-primary text-white text-sm font-semibold rounded-xl shadow-md hover:bg-primary/90 transition duration-150 transform hover:scale-[1.02]">
                            <i class="bi bi-plus-circle-fill mr-2"></i> Tambah Area Baru
                        </button>
                    </h3>

                    <!-- Header Tabel (Disesuaikan grid-cols-12 untuk menampung Foto Area) -->
                    <div class="hidden md:grid grid-cols-12 gap-2 text-xs font-bold text-gray-500 border-b pb-2 px-2">
                        <div class="col-span-3">Nama Lorong/Area</div>
                        <div class="col-span-2">Status</div>
                        <div class="col-span-1 text-center text-success">Organik</div> <!-- col-span-1 -->
                        <div class="col-span-1 text-center text-primary">Non-Organik</div> <!-- col-span-1 -->
                        <div class="col-span-1 text-center text-danger">Tanpa Label</div> <!-- col-span-1 -->
                        <div class="col-span-3 text-center">Foto Area (Max 5MB)</div> <!-- NEW: col-span-3 -->
                        <div class="col-span-1"></div>
                    </div>
                    
                    <!-- Kontainer Area Dinamis -->
                    <div id="area-container" class="space-y-4">
                        <!-- Baris area akan ditambahkan di sini oleh JavaScript -->
                        <p class="text-center text-gray-400 py-4" id="empty-area-message">Tekan "Tambah Area Baru" untuk memulai pencatatan.</p>
                    </div>

                    <!-- Tombol Submit -->
                    <div class="pt-6 border-t border-gray-100">
                        <button type="submit"
                                 class="w-full flex justify-center items-center py-3.5 px-4 border border-transparent rounded-xl shadow-xl 
                                         text-lg font-bold text-white bg-secondary hover:bg-secondary/90 
                                         focus:outline-none focus:ring-4 focus:ring-secondary/50 transition duration-200 transform hover:scale-[1.01] active:scale-[0.99]">
                            <i class="bi bi-send-fill w-5 h-5 mr-3"></i>
                            KIRIM SEMUA CATATAN KEBERSIHAN
                        </button>
                    </div>
                </form>
            </div>

            <footer class="mt-16 pt-8 pb-4 text-center text-gray-400 border-t border-gray-200">
                <small>Dashboard dibuat dengan Tailwind CSS | OSIS CT Monitoring 2024</small>
            </footer>

        </main>
    </div>

    <script>
        // --- LOGIKA FORMULIR DINAMIS (JavaScript) ---
        
        // 1. Logika Area (Lorong)
        const areaContainer = document.getElementById('area-container');
        const addAreaBtn = document.getElementById('add-area-btn');
        const emptyAreaMessage = document.getElementById('empty-area-message');
        let areaIndex = 0;

        const createAreaRow = () => {
            const newRow = document.createElement('div');
            newRow.id = `area-row-${areaIndex}`;
            // Sesuaikan grid-cols-12 di sini
            newRow.classList.add('area-row', 'bg-gray-50', 'p-4', 'rounded-xl', 'shadow-sm', 'border', 'border-gray-100', 'grid', 'grid-cols-1', 'md:grid-cols-12', 'gap-3', 'md:gap-2', 'items-center', 'relative');
            
            // Perhatikan perubahan pada md:col-span-* agar totalnya 12 (3+2+1+1+1+3+1 = 12)
            const rowContent = `
                <!-- Lorong/Area (col-span-3) -->
                <div class="md:col-span-3">
                    <label class="block md:hidden text-xs font-semibold text-gray-700 mb-1">Nama Lorong/Area</label>
                    <input type="text" name="lorong[]" required 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm required-focus"
                            placeholder="lorong lab rpl, lantai 2">
                </div>

                <!-- Status Kebersihan (col-span-2) -->
                <div class="md:col-span-2">
                    <label class="block md:hidden text-xs font-semibold text-gray-700 mb-1">Status</label>
                    <div class="relative">
                        <select name="status_kebersihan[]" required
                                 class="custom-select w-full px-3 py-2 border border-gray-300 rounded-lg text-sm required-focus bg-white">
                            <option value="">-- Pilih --</option>
                            <option value="Bersih">Bersih</option>
                            <option value="Cukup Bersih">Cukup Bersih</option>
                            <option value="Kotor">Kotor</option>
                        </select>
                    </div>
                </div>

                <!-- Sampah Organik (col-span-1) -->
                <div class="md:col-span-1">
                    <label class="block md:hidden text-xs font-semibold text-gray-700 mb-1 flex items-center">
                        <i class="bi bi-recycle text-success mr-1"></i> Organik
                    </label>
                    <input type="number" name="sampah_organik[]" value="0" min="0" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm required-focus text-center">
                </div>

                <!-- Sampah Non-Organik (col-span-1) -->
                <div class="md:col-span-1">
                    <label class="block md:hidden text-xs font-semibold text-gray-700 mb-1 flex items-center">
                        <i class="bi bi-trash-fill text-primary mr-1"></i> Non-Organik
                    </label>
                    <input type="number" name="sampah_non_organik[]" value="0" min="0" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm required-focus text-center">
                </div>

                <!-- Sampah Tanpa Label (col-span-1) -->
                <div class="md:col-span-1">
                    <label class="block md:hidden text-xs font-semibold text-gray-700 mb-1 flex items-center">
                        <i class="bi bi-tag-slash-fill text-danger mr-1"></i> Tanpa Label
                    </label>
                    <input type="number" name="sampah_tanpa_label[]" value="0" min="0" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm required-focus text-center">
                </div>

                <!-- NEW: Foto Area (col-span-3) -->
                <div class="md:col-span-3">
                    <label class="block md:hidden text-xs font-semibold text-gray-700 mb-1">Foto Area (Opsional)</label>
                    <input type="file" name="foto_area[]" accept="image/jpeg,image/png"
                           class="w-full text-sm text-gray-500
                                  file:mr-4 file:py-1.5 file:px-3
                                  file:rounded-lg file:border-0
                                  file:text-xs file:font-semibold
                                  file:bg-primary/10 file:text-primary
                                  hover:file:bg-primary/20 transition duration-150
                                  cursor-pointer" />
                </div>
                
                <!-- Tombol Hapus (col-span-1) -->
                <div class="md:col-span-1 flex justify-end md:justify-center items-center absolute md:static top-0 right-0 p-2 md:p-0">
                    <button type="button" onclick="removeAreaRow(${areaIndex})"
                            class="text-danger hover:text-red-700 p-1 md:p-2 rounded-full transition duration-150">
                        <i class="bi bi-x-circle-fill text-lg"></i>
                    </button>
                </div>
            `;
            newRow.innerHTML = rowContent;
            areaContainer.appendChild(newRow);
            areaIndex++;
            updateEmptyMessage();
        };

        const removeAreaRow = (index) => {
            const rowToRemove = document.getElementById(`area-row-${index}`);
            if (rowToRemove) {
                rowToRemove.remove();
            }
            updateEmptyMessage();
        };

        const updateEmptyMessage = () => {
            const rows = document.querySelectorAll('.area-row');
            if (rows.length === 0) {
                emptyAreaMessage.classList.remove('hidden');
            } else {
                emptyAreaMessage.classList.add('hidden');
            }
        };

        addAreaBtn.addEventListener('click', createAreaRow);


        // 2. Logika Petugas (Multi-Petugas)
        const petugasContainer = document.getElementById('petugas-container');
        const addPetugasBtn = document.getElementById('add-petugas-btn');
        let petugasIndex = 0;

        const createPetugasInput = () => {
            const newPetugasDiv = document.createElement('div');
            newPetugasDiv.id = `petugas-input-${petugasIndex}`;
            newPetugasDiv.classList.add('flex', 'space-x-2', 'items-center', 'petugas-row');

            const inputElement = document.createElement('input');
            inputElement.type = 'text';
            inputElement.name = 'petugas[]';
            inputElement.required = true;
            inputElement.classList.add('flex-1', 'px-4', 'py-2.5', 'border-2', 'border-gray-300', 'rounded-xl', 'focus:ring-purple-card', 'focus:border-purple-card', 'transition', 'duration-200', 'shadow-sm', 'placeholder-gray-400');
            inputElement.placeholder = `Nama Petugas ${petugasIndex + 1} (misal: Lingga Agitha Pratama)`;
            
            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.classList.add('text-gray-400', 'hover:text-danger', 'p-2', 'transition', 'duration-150');
            removeButton.innerHTML = `<i class="bi bi-trash-fill text-lg"></i>`;
            // Logika baru untuk mencegah penghapusan jika hanya ada 1
            removeButton.onclick = () => removePetugasInput(petugasIndex);

            newPetugasDiv.appendChild(inputElement);
            newPetugasDiv.appendChild(removeButton);
            petugasContainer.appendChild(newPetugasDiv);
            petugasIndex++;
        };

        const removePetugasInput = (index) => {
            const container = document.getElementById('petugas-container');
            const currentRows = container.querySelectorAll('.petugas-row');

            // Cek apakah ini bukan elemen terakhir
            if (currentRows.length > 1) {
                const rowToRemove = document.getElementById(`petugas-input-${index}`);
                if (rowToRemove) {
                    rowToRemove.remove();
                }
            } else {
                // Tampilkan pesan kesalahan kustom
                alertMessage('Minimal harus ada satu Nama Petugas yang dicatat. Kolom tidak dapat dihapus.', 'warning');
            }
        };

        addPetugasBtn.addEventListener('click', createPetugasInput);

        // 3. Logika Pesan Kustom (Pengganti alert())
        const alertMessage = (msg, type) => {
            const msgDiv = document.getElementById('js-message-container');
            
            // Tentukan kelas CSS berdasarkan tipe pesan
            const alertClasses = {
                'success': 'bg-success/15 border border-success text-success',
                'danger': 'bg-danger/15 border border-danger text-danger',
                'warning': 'bg-warning/15 border border-warning text-warning-700'
            };

            msgDiv.innerHTML = `
                <div class="p-4 rounded-xl mb-6 font-semibold shadow-md ${alertClasses[type]}" 
                     role="alert" style="animation: fadeout 3s forwards;">
                    <p>${msg}</p>
                </div>
            `;
            // Hapus pesan setelah 3 detik
            setTimeout(() => {
                msgDiv.innerHTML = '';
            }, 3000); 
        }

        // Tambahkan animasi fadeout sederhana
        const style = document.createElement('style');
        style.innerHTML = `
            @keyframes fadeout {
                0% { opacity: 1; }
                80% { opacity: 1; }
                100% { opacity: 0; }
            }
        `;
        document.head.appendChild(style);


        // 4. Logika Validasi Form Submission
        const form = document.querySelector('form');
        form.addEventListener('submit', function(event) {
            // 1. Validasi Petugas (Minimal satu terisi)
            const petugasInputs = document.querySelectorAll('#petugas-container input[name="petugas[]"]');
            let isPetugasValid = false;
            
            petugasInputs.forEach(input => {
                if (input.value.trim() !== '') {
                    isPetugasValid = true;
                }
            });

            // 2. Validasi Area (Minimal satu baris area ada)
            const areaRows = document.querySelectorAll('.area-row');
            let isAreaPresent = areaRows.length > 0;


            if (!isPetugasValid) {
                event.preventDefault(); // Hentikan pengiriman
                alertMessage('Validasi Gagal: Minimal satu Nama Petugas harus diisi.', 'danger'); 
                // Scroll ke bagian Petugas
                document.getElementById('petugas-container').scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else if (!isAreaPresent) {
                event.preventDefault(); // Hentikan pengiriman
                alertMessage('Validasi Gagal: Minimal satu Area Kebersihan harus dicatat.', 'danger');
                // Scroll ke bagian Area
                document.getElementById('area-container').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            
            // Catatan: Validasi input lorong/status yang kosong (required) akan ditangani oleh browser, 
            // dan validasi lengkap oleh PHP di sisi server.
        });


        // --- Inisialisasi Saat Load ---
        window.addEventListener('load', () => {
            createAreaRow(); // Satu baris area default
            createPetugasInput(); // Satu input petugas default
        });

        // --- Logika Sidebar (Existing) ---
        const sidebar = document.getElementById('sidebar');
        const toggleButton = document.getElementById('sidebar-toggle');
        const mainContent = document.querySelector('main');

        toggleButton.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
            
            if (sidebar.classList.contains('-translate-x-full')) {
                mainContent.classList.remove('md:ml-64');
            } else {
                if (window.innerWidth >= 768) {
                    mainContent.classList.add('md:ml-64');
                }
            }
        });

        window.addEventListener('resize', () => {
             if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
                mainContent.classList.add('md:ml-64');
            } else {
                sidebar.classList.add('-translate-x-full');
                mainContent.classList.remove('md:ml-64');
            }
        });
        
        if (window.innerWidth >= 768) {
            sidebar.classList.remove('-translate-x-full');
            mainContent.classList.add('md:ml-64');
        }
    </script>
</body>
</html>
