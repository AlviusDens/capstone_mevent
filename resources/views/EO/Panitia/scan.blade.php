<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Tiket Panitia - M!VENT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lalezar&family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --color-navy-dark: #2B293D;
            --color-navy-hover: #1C1B29;
            --color-bluish-grey: #2D2C3C;
            --color-yellow: #FFE047;
            --color-yellow-hover: #F5D328;
            --color-purple: #4539B4;
            --color-bg-page: #F8F9FC;
            --color-dark-grey: #5A5A5A;
            --color-muted-grey: #8C8C9E;
            --color-border: #E4E4EC;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: var(--color-bg-page);
            color: var(--color-bluish-grey);
            font-family: 'Open Sans', sans-serif;
            min-height: 100vh;
        }

        .navbar {
            background: var(--color-navy-dark);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            box-shadow: 0 4px 16px rgba(43, 41, 61, 0.14);
        }

        .brand-logo {
            font-family: 'Lalezar', cursive;
            font-size: 30px;
            font-weight: 400;
            line-height: 1;
            color: var(--color-yellow);
            letter-spacing: 0.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 9px;
        }

        .brand-logo span {
            color: #FFFFFF;
        }

        .user-tag {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
            font-weight: 600;
            color: #FFFFFF;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.14);
            padding: 6px 12px;
            border-radius: 9999px;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            background: var(--color-yellow);
            color: var(--color-navy-dark);
            border: none;
            border-radius: 9999px;
            font-family: 'Montserrat', sans-serif;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-back:hover {
            background: var(--color-yellow-hover);
        }

        .scan-container {
            max-width: 620px;
            margin: 28px auto;
            padding: 0 20px 44px;
        }

        .scan-heading {
            font-family: 'Montserrat', sans-serif;
            font-size: 24px;
            font-weight: 800;
            color: var(--color-navy-dark);
            margin-bottom: 4px;
        }

        .scan-subtitle {
            color: var(--color-dark-grey);
            margin-bottom: 20px;
            font-size: 14px;
        }

        .scan-card {
            background: #FFFFFF;
            padding: 26px;
            border-radius: 16px;
            border: 1.5px solid var(--color-border);
            box-shadow: 0 4px 18px rgba(43, 41, 61, 0.06);
        }

        .scan-manual-box {
            background: var(--color-bg-page);
            padding: 20px;
            border-radius: 12px;
            border: 1px solid var(--color-border);
            margin-bottom: 22px;
        }

        .scan-section-title {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 12px 0;
            font-family: 'Montserrat', sans-serif;
            font-size: 15px;
            font-weight: 700;
            color: var(--color-navy-dark);
        }

        .scan-input {
            display: block !important;
            width: 100% !important;
            box-sizing: border-box !important;
            padding: 13px 15px !important;
            margin-bottom: 12px !important;
            border: 1.5px solid #D0D0DF !important;
            border-radius: 9px !important;
            font-size: 15px !important;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
            background: #FFFFFF !important;
            color: var(--color-navy-dark) !important;
            outline: none;
        }

        .scan-input:focus {
            border-color: var(--color-purple) !important;
            box-shadow: 0 0 0 3px rgba(69, 57, 180, 0.14);
        }

        .scan-btn-submit {
            display: block !important;
            width: 100% !important;
            background: var(--color-yellow) !important;
            color: var(--color-navy-dark) !important;
            padding: 13px !important;
            border: none !important;
            border-radius: 9px !important;
            font-family: 'Montserrat', sans-serif !important;
            font-weight: 800 !important;
            font-size: 14.5px !important;
            cursor: pointer !important;
            transition: background-color 0.2s ease;
        }

        .scan-btn-submit:hover {
            background: var(--color-yellow-hover) !important;
        }

        .scan-divider {
            border: 0;
            border-top: 1px dashed var(--color-border);
            margin: 22px 0;
        }

        .scan-camera-box {
            position: relative;
            width: 100%;
            background: var(--color-navy-dark);
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 15px;
            min-height: 220px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .scan-cam-controls {
            display: flex;
            gap: 10px;
        }

        .btn-cam-start {
            flex: 1;
            padding: 11px;
            background: var(--color-navy-dark);
            color: var(--color-yellow);
            border: none;
            border-radius: 9px;
            font-family: 'Montserrat', sans-serif;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-cam-start:hover {
            background: var(--color-navy-hover);
        }

        .btn-cam-stop {
            display: none;
            flex: 1;
            padding: 11px;
            background: #DC2626;
            color: #FFFFFF;
            border: none;
            border-radius: 9px;
            font-family: 'Montserrat', sans-serif;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
        }

        #reader video {
            transform: scaleX(-1) !important;
            -webkit-transform: scaleX(-1) !important;
        }
    </style>
</head>

<body>

    <!-- NAVBAR ATAS (TANPA SIDEBAR) -->
    <nav class="navbar">
        <a href="{{ url('/panitia/dashboard') }}" class="brand-logo">M<span>!</span>VENT</a>
        <div class="user-tag">
            <span style="width: 8px; height: 8px; border-radius: 50%; background: #4ADE80; display: inline-block;"></span>
            <span>{{ auth()->user()->name ?? 'Panitia Event' }} (Panitia)</span>
            <a href="{{ url('/panitia/dashboard') }}" class="btn-back">
                Kembali
            </a>
        </div>
    </nav>

    <div class="scan-container">

        <h2 class="scan-heading">Scan Tiket Masuk Event</h2>
        <p class="scan-subtitle">
            Gunakan input manual di bawah atau nyalakan kamera untuk scan QR code.
        </p>

        <!-- KOTAK UTAMA -->
        <div class="scan-card">

            <!-- 1. KOTAK INPUT KODE MANUAL -->
            <div class="scan-manual-box">
                <h3 class="scan-section-title">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                        <line x1="6" y1="8" x2="6.01" y2="8"></line>
                        <line x1="10" y1="8" x2="10.01" y2="8"></line>
                        <line x1="14" y1="8" x2="14.01" y2="8"></line>
                        <line x1="18" y1="8" x2="18.01" y2="8"></line>
                        <line x1="7" y1="16" x2="17" y2="16"></line>
                    </svg>
                    <span>Masukkan Kode Tiket Manual</span>
                </h3>

                <form id="scan-form" style="display: block !important; width: 100% !important;">
                    @csrf
                    <input type="text" id="ticket_code" name="ticket_code" class="scan-input"
                        placeholder="Ketik kode tiket di sini (Contoh: TKT-ABC123XYZ)"
                        required autocomplete="off">

                    <button type="submit" class="scan-btn-submit">
                        Proses Kode Tiket
                    </button>
                </form>
            </div>

            <hr class="scan-divider">

            <!-- KOTAK NOTIFIKASI HASIL SCAN -->
            <div id="alert-box"></div>

            <!-- 2. AREA KAMERA (OPSIONAL) -->
            <h3 class="scan-section-title">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>
                <span>Atau Gunakan Kamera</span>
            </h3>
            <div class="scan-camera-box">
                <div id="reader" style="width: 100%;"></div>
                <div id="camera-status"
                    style="position: absolute; color: #A9A9B8; font-size: 13px; text-align: center; padding: 20px;">
                    Menyiapkan kamera...
                </div>
            </div>

            <!-- TOMBOL KONTROL KAMERA -->
            <div class="scan-cam-controls">
                <button type="button" id="btn-start-cam" class="btn-cam-start">
                    Nyalakan Kamera
                </button>
                <button type="button" id="btn-stop-cam" class="btn-cam-stop">
                    Matikan Kamera
                </button>
            </div>

        </div>
    </div>

    <!-- Library HTML5 QR Code & jQuery -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const html5QrCode = new Html5Qrcode("reader");
        let isScanning = false;
        let isProcessing = false; // Pengunci agar tidak mengirim request berulang saat jeda
        const JEDA_SCAN_DETIK = 3; // Durasi jeda 3 detik agar panitia bisa membaca hasil scan

        // Fungsi mengaktifkan kembali kamera setelah jeda selesai
        function jedaKameraDanReset() {
            setTimeout(() => {
                isProcessing = false;
                try {
                    if (isScanning && html5QrCode.getState() === 3) { // 3 = PAUSED
                        html5QrCode.resume();
                    }
                } catch (e) {}
            }, JEDA_SCAN_DETIK * 1000);
        }

        // Fungsi kirim kode tiket ke server
        function processTicket(code) {
            if (isProcessing) return;
            isProcessing = true;

            // Bekukan (pause) gambar kamera sementara agar tidak membaca QR yang sama berkali-kali
            try {
                if (isScanning && html5QrCode.getState() === 2) { // 2 = SCANNING
                    html5QrCode.pause(true);
                }
            } catch (e) {}

            $.ajax({
                url: "{{ route('panitia.scan.process') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    ticket_code: code
                },
                success: function(response) {
                    $('#alert-box').html(`
                        <div style="background: #dcfce7; color: #166534; padding: 15px; border-radius: 10px; margin-bottom: 15px; border: 1.5px solid #86efac; font-size: 14px;">
                            <div style="font-family: 'Montserrat', sans-serif; font-size: 15px; font-weight: 800; margin-bottom: 6px;">TIKET LOLOS — ${response.message}</div>
                            <strong>Nama:</strong> ${response.data.attendee_name}<br>
                            <strong>Event:</strong> ${response.data.event_title}<br>
                            <strong>Tipe:</strong> ${response.data.ticket_type}<br>
                            <strong>Waktu:</strong> ${response.data.checked_in_at}
                            <div style="margin-top: 8px; font-size: 12px; color: #166534; font-weight: 600;">
                                Kamera dijeda ${JEDA_SCAN_DETIK} detik untuk pengecekan...
                            </div>
                        </div>
                    `);
                    $('#ticket_code').val('');
                    jedaKameraDanReset();
                },
                error: function(xhr) {
                    let res = xhr.responseJSON;
                    let errorMsg = res ? res.message : 'Kode tiket tidak valid atau sudah digunakan.';
                    let isWarning = res && res.status === 'warning';

                    $('#alert-box').html(`
                        <div style="background: ${isWarning ? '#fef3c7' : '#fee2e2'}; color: ${isWarning ? '#92400e' : '#991b1b'}; padding: 15px; border-radius: 10px; margin-bottom: 15px; border: 1.5px solid ${isWarning ? '#fcd34d' : '#fca5a5'}; font-size: 14px;">
                            <div style="font-family: 'Montserrat', sans-serif; font-size: 14.5px; font-weight: 800; margin-bottom: 4px;">${isWarning ? 'PERINGATAN:' : 'GAGAL:'}</div>
                            ${errorMsg}
                            <div style="margin-top: 8px; font-size: 12px; opacity: 0.85;">
                                Kamera akan aktif kembali dalam ${JEDA_SCAN_DETIK} detik...
                            </div>
                        </div>
                    `);
                    $('#ticket_code').val('');
                    jedaKameraDanReset();
                }
            });
        }

        // Fungsi menyalakan kamera
        function startCamera() {
            $('#camera-status').text('Meminta akses kamera...');
            html5QrCode.start({
                    facingMode: "environment"
                }, {
                    fps: 10,
                    qrbox: {
                        width: 200,
                        height: 200
                    }
                },
                (decodedText) => {
                    if (isProcessing) return; // Abaikan pembacaan kamera selama jeda 3 detik
                    $('#ticket_code').val(decodedText);
                    processTicket(decodedText);
                },
                (errorMessage) => {}
            ).then(() => {
                isScanning = true;
                isProcessing = false;
                $('#camera-status').hide();
                $('#btn-start-cam').hide();
                $('#btn-stop-cam').show();

                const videoEl = document.querySelector('#reader video');
                if (videoEl) {
                    videoEl.style.setProperty('transform', 'scaleX(-1)', 'important');
                }
            }).catch((err) => {
                isScanning = false;
                $('#camera-status').html(
                    `Kamera tidak aktif / diblokir browser. Anda bisa langsung ketik kode di atas.`).show();
            });
        }

        // Fungsi mematikan kamera
        function stopCamera() {
            if (isScanning) {
                html5QrCode.stop().then(() => {
                    isScanning = false;
                    isProcessing = false;
                    $('#camera-status').text('Kamera dimatikan.').show();
                    $('#btn-stop-cam').hide();
                    $('#btn-start-cam').show();
                });
            }
        }

        // Jalankan kamera otomatis
        $(document).ready(function() {
            startCamera();
        });

        $('#btn-start-cam').on('click', startCamera);
        $('#btn-stop-cam').on('click', stopCamera);

        // Submit form input kode manual
        $('#scan-form').on('submit', function(e) {
            e.preventDefault();
            let code = $('#ticket_code').val().trim();
            if (code) {
                processTicket(code);
            }
        });
    </script>
</body>

</html>
