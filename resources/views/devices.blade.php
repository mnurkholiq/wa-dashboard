<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Perangkat WhatsApp</title>
    <!-- Memanggil Tailwind CSS via CDN untuk proses development cepat -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <!-- Container Utama: Responsif disesuaikan untuk HP (p-4) dan Tablet/PC (max-w-3xl) -->
    <div class="max-w-3xl mx-auto p-4 md:p-8 mt-10">
        
        <div class="bg-white rounded-xl shadow-lg p-6 md:p-10 border border-gray-100">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800 mb-2">Perangkat WhatsApp</h1>
            <p class="text-gray-500 mb-8 text-sm md:text-base">Tautkan nomor WhatsApp Anda untuk mulai mengirim pesan otomatis.</p>

            <!-- Tombol Tambah Perangkat -->
            <button id="btnAddDevice" class="w-full md:w-auto bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-6 rounded-lg transition duration-200 flex items-center justify-center gap-2 shadow-md">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                </svg>
                Tambah WhatsApp Baru
            </button>

            <!-- Area Tampilan Status & QR Code (Awalnya Disembunyikan) -->
            <div id="qrContainer" class="hidden mt-10 flex flex-col items-center justify-center p-6 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                <p id="statusText" class="text-blue-600 font-medium mb-4 animate-pulse">Menghubungkan ke server...</p>
                
                <!-- Gambar QR Code -->
                <div class="bg-white p-2 rounded-lg shadow-sm border border-gray-200">
                    <img id="qrImage" src="" alt="QR Code WhatsApp" class="hidden w-64 h-64 object-contain">
                </div>
                
                <p class="text-xs text-gray-400 mt-4 text-center">Buka WhatsApp di HP Anda > Perangkat Tertaut > Tautkan Perangkat</p>
            </div>

        </div>
    </div>

    <!-- Script Logika Frontend -->
    <script>
        const btnAddDevice = document.getElementById('btnAddDevice');
        const qrContainer = document.getElementById('qrContainer');
        const statusText = document.getElementById('statusText');
        const qrImage = document.getElementById('qrImage');
        
        let pollingInterval;

        btnAddDevice.addEventListener('click', async () => {
            // 1. Tampilkan area loading dan matikan tombol agar tidak di-klik 2x
            btnAddDevice.disabled = true;
            btnAddDevice.classList.add('opacity-50', 'cursor-not-allowed');
            qrContainer.classList.remove('hidden');
            statusText.textContent = "Meminta sesi baru ke server...";
            qrImage.classList.add('hidden');

            try {
                // 2. Tembak API Laravel untuk membuat sesi
                const response = await fetch('/device/add', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.status) {
                    const sessionName = data.session_name;
                    statusText.textContent = "Menyiapkan QR Code, mohon tunggu...";
                    
                    // 3. Mulai proses Polling setiap 2 detik untuk mengambil QR Code
                    startPollingQR(sessionName);
                } else {
                    statusText.textContent = "Gagal: " + data.message;
                    statusText.classList.replace('text-blue-600', 'text-red-600');
                    btnAddDevice.disabled = false;
                }
            } catch (error) {
                statusText.textContent = "Terjadi kesalahan koneksi.";
                btnAddDevice.disabled = false;
            }
        });

        // Fungsi untuk mengecek QR Code secara berulang ke Laravel
        function startPollingQR(sessionName) {
            // Bersihkan interval lama jika ada
            if (pollingInterval) clearInterval(pollingInterval);

            pollingInterval = setInterval(async () => {
                try {
                    const res = await fetch(`/device/qr/${sessionName}`);
                    const result = await res.json();

                    if (result.status === true && result.qr_code) {
                        // QR Code berhasil didapatkan!
                        qrImage.src = result.qr_code;
                        qrImage.classList.remove('hidden');
                        statusText.textContent = "QR Code siap dipindai!";
                        statusText.classList.replace('animate-pulse', 'animate-none');
                        statusText.classList.replace('text-blue-600', 'text-green-600');
                        
                        // Hentikan polling agar tidak membebani server terus-menerus
                        clearInterval(pollingInterval);
                    } else if (result.status === 'waiting') {
                        // Node.js masih men-generate QR
                        statusText.textContent = "Mengambil data QR Code...";
                    }
                } catch (error) {
                    console.error("Gagal mengambil QR:", error);
                }
            }, 2500); // Polling setiap 2.5 detik
        }
    </script>
</body>
</html>