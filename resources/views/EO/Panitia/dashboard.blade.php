<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Panitia - M!VENT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lalezar&family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --color-navy-dark: #2B293D;
            --color-navy-light: #383550;
            --color-navy-hover: #1C1B29;
            --color-bluish-grey: #2D2C3C;
            --color-yellow: #FFE047;
            --color-yellow-hover: #F5D328;
            --color-purple: #4539B4;
            --color-purple-soft: #EEECFB;
            --color-bg-page: #F8F9FC;
            --color-dark-grey: #5A5A5A;
            --color-muted-grey: #8C8C9E;
            --color-border: #E4E4EC;
            --color-danger-bg: #FEE2E2;
            --color-danger-text: #991B1B;
            --color-danger: #DC2626;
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
            gap: 16px;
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

        .brand-role {
            font-family: 'Montserrat', sans-serif;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.8px;
            color: var(--color-yellow);
            background: rgba(69, 57, 180, 0.55);
            border: 1px solid rgba(255, 224, 71, 0.35);
            padding: 3px 8px;
            border-radius: 6px;
            text-transform: uppercase;
        }

        .user-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
            font-weight: 600;
            color: #FFFFFF;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.14);
            padding: 7px 14px;
            border-radius: 9999px;
        }

        .container {
            max-width: 820px;
            margin: 44px auto;
            padding: 0 20px;
        }

        .welcome-card {
            background: #FFFFFF;
            border-radius: 18px;
            border: 1.5px solid var(--color-border);
            box-shadow: 0 4px 20px rgba(43, 41, 61, 0.06);
            padding: 40px 32px;
            text-align: center;
            margin-bottom: 26px;
        }

        .avatar-circle {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: var(--color-purple-soft);
            color: var(--color-purple);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }

        .welcome-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 24px;
            font-weight: 800;
            color: var(--color-navy-dark);
            margin-bottom: 8px;
        }

        .welcome-subtitle {
            font-size: 15px;
            color: var(--color-dark-grey);
            max-width: 520px;
            margin: 0 auto;
            line-height: 1.65;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .action-card {
            background: #FFFFFF;
            border: 1.5px solid var(--color-border);
            border-radius: 16px;
            padding: 28px 24px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(43, 41, 61, 0.05);
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .action-card:hover {
            transform: translateY(-3px);
            border-color: var(--color-navy-dark);
            box-shadow: 0 10px 24px rgba(43, 41, 61, 0.1);
        }

        .action-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
        }

        .action-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 17px;
            font-weight: 700;
            color: var(--color-navy-dark);
            margin-bottom: 8px;
        }

        .action-desc {
            font-size: 13.5px;
            color: var(--color-dark-grey);
            line-height: 1.55;
            margin-bottom: 24px;
        }

        .btn-action {
            width: 100%;
            padding: 12px 16px;
            border-radius: 10px;
            font-family: 'Montserrat', sans-serif;
            font-size: 14px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.25s ease;
        }

        .btn-yellow {
            background-color: var(--color-yellow);
            color: var(--color-navy-dark);
        }

        .btn-yellow:hover {
            background-color: var(--color-yellow-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(255, 224, 71, 0.35);
        }

        .btn-logout {
            background-color: var(--color-danger-bg);
            color: var(--color-danger-text);
            border: 1px solid #FCA5A5;
        }

        .btn-logout:hover {
            background-color: var(--color-danger);
            color: #FFFFFF;
            border-color: var(--color-danger);
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <a href="#" class="brand-logo">
            M<span>!</span>VENT
            <strong class="brand-role">Panitia</strong>
        </a>
        <div class="user-tag">
            <span style="width: 8px; height: 8px; border-radius: 50%; background: #4ADE80; display: inline-block;"></span>
            {{ auth()->user()->name ?? 'Panitia Event' }} (Panitia)
        </div>
    </nav>

    <div class="container">
        <div class="welcome-card">
            <div class="avatar-circle" aria-hidden="true">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <polyline points="16 11 18 13 22 9"></polyline>
                </svg>
            </div>
            <h1 class="welcome-title">Halo, {{ auth()->user()->name ?? 'Panitia' }}!</h1>
            <p class="welcome-subtitle">
                Selamat datang di Panel Kepanitiaan M!VENT. Anda dapat melakukan validasi e-tiket pengunjung di lokasi gerbang masuk event.
            </p>
        </div>

        <div class="action-grid">
            <!-- Scan Tiket Card -->
            <div class="action-card">
                <div>
                    <div class="action-icon" style="background: var(--color-purple-soft); color: var(--color-purple);">
                        <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                        </svg>
                    </div>
                    <h3 class="action-title">Scan Tiket Peserta</h3>
                    <p class="action-desc">Validasi kehadiran peserta event di pintu masuk (gate) menggunakan scanner kamera atau kode order.</p>
                </div>
                <button type="button" class="btn-action btn-yellow" onclick="window.location.href='{{ route('panitia.scan.index') }}'">
                    Buka Scanner QR
                </button>
            </div>

            <!-- Logout Card -->
            <div class="action-card">
                <div>
                    <div class="action-icon" style="background: var(--color-danger-bg); color: var(--color-danger-text);">
                        <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </div>
                    <h3 class="action-title">Akhiri Sesi Panitia</h3>
                    <p class="action-desc">Keluar dari panel kepanitiaan jika giliran tugas Anda hari ini telah selesai.</p>
                </div>
                <form action="{{ route('panitia.logout') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="btn-action btn-logout" onclick="return confirm('Apakah Anda yakin ingin keluar dari panel panitia?');">
                        Logout Sesi
                    </button>
                </form>
            </div>
        </div>
    </div>

</body>
</html>
