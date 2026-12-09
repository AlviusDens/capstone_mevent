# DESIGN.md — M!VENT (Multi-Organizer Event Management System)

Dokumen ini adalah sumber kebenaran utama (*single source of truth*) untuk arah visual, token warna, tipografi, arsitektur stylesheet per role, mikro-interaksi, dan aturan guardrails frontend pada proyek Laravel **M!VENT**. Setiap perubahan UI/UX pada CSS maupun Blade views wajib mematuhi spesifikasi di bawah ini.

---

## 1. Filosofi Desain & Arah Estetika
- **Karakter Visual:** *Energetic, High-Contrast, Ticket-Inspired Modernity* — memadukan karakter panggung & tiket pertunjukan melalui **Deep Navy (`#2B293D`)**, aksen **Electric Yellow (`#FFE047`)**, dan **Royal Purple (`#4539B4`)** di atas kanvas netral **Off-White (`#F8F9FC`)**, sehingga poster berbagai kategori acara (Konser Musik, Seminar, Pameran, Festival) tetap menjadi pusat perhatian tanpa bertabrakan warna.
- **Motif Tiket Otentik (*Ticket-Stub Visual Language*):** Pemisah perforasi garis putus-putus (*dashed*), takik setengah lingkaran (*circular notches*), kartu berborder tegas, dan badge berbentuk pil.
- **Aturan Anti-Slop:**
  1. **Dilarang menggunakan emoji melayang dekoratif** (seperti `🎉`, `👋`, `✅`, `❌`, `➕`, `📋`, `⌨️`, `📷`, `📄`, `⚠️`) pada antarmuka web. Gunakan ikon vektor SVG yang tajam dan konsisten.
  2. **Tidak boleh ada gambar rusak (*broken image*):** Setiap elemen `<img>` poster event wajib memiliki mekanisme fallback ke placeholder bertipografi/gradien agar tata letak tidak pernah rusak.
  3. **Hierarki Membaca Natural:** Brand logo M!VENT selalu berada di sisi kiri navbar/sidebar; menu navigasi, profil, dan tombol aksi berada di sisi kanan atau area atas workspace.

---

## 2. Token Warna Resmi (Deterministic Color Palette)

Seluruh file CSS role (`style.css`, `eo.css`, `admin.css`, `app.css`) dan halaman standalone (`login`, `panitia`, `ticket_success`) wajib menggunakan palet deterministik berikut:

```css
:root {
    /* Brand & Accent Colors */
    --color-navy-dark: #2B293D;
    --color-navy-light: #383550;
    --color-navy-hover: #1C1B29;
    --color-bluish-grey: #2D2C3C;
    --color-yellow: #FFE047;
    --color-yellow-hover: #F5D328;
    --color-purple: #4539B4;
    --color-purple-soft: #EEECFB;

    /* Neutral & Surface Colors */
    --color-white: #FFFFFF;
    --color-bg-page: #F8F9FC;
    --color-surface-muted: #F1F3F6;
    --color-dark-grey: #5A5A5A;
    --color-muted-grey: #8C8C9E;
    --color-footer-muted: #A9A9B8;
    --color-border: #E4E4EC;

    /* Semantic Status Colors */
    /* Published / Verified / Approved / Success -> Soft Emerald */
    --color-success: #287921;
    --color-success-hover: #21661B;
    --color-success-bg: #DCFCE7;
    --color-success-border: #86EFAC;
    --color-success-text: #166534;

    /* Info / Focus Accent -> Royal Blue */
    --color-info: #4872C6;
    --color-info-bg: #EFF6FF;

    /* Pending Review / Draft Warning -> Warm Amber */
    --color-warning: #D97706;
    --color-warning-accent: #F59E0B;
    --color-warning-bg: #FEF3C7;
    --color-warning-text: #92400E;

    /* Rejected / Failed / Danger -> Soft Rose */
    --color-danger: #DC2626;
    --color-danger-hover: #B91C1C;
    --color-danger-bg: #FEE2E2;
    --color-danger-border: #FCA5A5;
    --color-danger-text: #991B1B;

    /* Typography */
    --font-logo: "Lalezar", cursive;
    --font-heading: "Montserrat", sans-serif;
    --font-body: "Open Sans", sans-serif;

    /* Elevation, Radius & Motion */
    --shadow-sm: 0 2px 10px rgba(43, 41, 61, 0.06);
    --shadow-md: 0 8px 24px rgba(43, 41, 61, 0.10);
    --shadow-lg: 0 16px 36px rgba(43, 41, 61, 0.18);
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 14px;
    --radius-pill: 50px;
    --transition: all 0.25s ease;
}
```

### Aturan Kontras & Aksesibilitas (WCAG AA)
- **Tombol Electric Yellow (`#FFE047`):** Wajib menggunakan teks **Deep Navy (`#2B293D`)** dengan `font-weight: 700–800` agar kontras sangat tajam.
- **Tombol Deep Navy (`#2B293D`):** Menggunakan teks **Electric Yellow (`#FFE047`)** atau **Pure White (`#FFFFFF`)**.
- **Badge Status:** `Published/Verified/Completed` (`#DCFCE7` / `#166534`), `Pending` (`#FEF3C7` / `#92400E`), `Draft` (`#F1F3F6` / `#5A5A5A`), `Rejected/Failed` (`#FEE2E2` / `#991B1B`).

---

## 3. Tipografi & Skala Layout
- **Font Logo M!VENT:** `'Lalezar', cursive` (tanda seru `!` berwarna putih `#FFFFFF`, huruf `M` & `VENT` berwarna `#FFE047`).
- **Font Heading, Tombol, Label Form & Badge:** `'Montserrat', sans-serif` (weights: `500`, `600`, `700`, `800`).
- **Font Body, Deskripsi & Tabel:** `'Open Sans', sans-serif` (weights: `400`, `600`, `700`).
- **Angka Tabular:** Wajib menerapkan `font-variant-numeric: tabular-nums` pada harga tiket (`Rp ...`), jumlah kuota, statistik dashboard, nominal payout, dan log refund.
- **Whitespace & Grid:** Padding halaman workspace lega (`32px–48px` desktop, `20px` tablet/mobile), jarak antar kartu `16px–24px`.

---

## 4. Arsitektur Stylesheet Per Role (`resources/css/`)

Setiap role memiliki bundle CSS terisolasi via Vite (`vite.config.js`) tanpa aturan yatim (*dead CSS*) atau konflik antar-role:

1. **Publik / Pembeli Tiket (`resources/css/style.css`):**
   - Digunakan oleh `layouts/main.blade.php`, `partials/navbar.blade.php`, `home.blade.php`, `detail.blade.php`, `checkout_tiket.blade.php`.
   - Mencakup sticky navbar `#2B293D`, hero search bar & category pills, explore categories circular grid, katalog event card, detail event + pilihan tiket, dan multi-step checkout modal (`Select Tickets` -> `Attendee Details` -> `Order Summary` + ticket stub).
2. **Event Organizer (`resources/css/eo.css`):**
   - Digunakan oleh `layouts/eo.blade.php`, `layouts/eo_onboarding.blade.php`, `partials/sidebar_eo.blade.php`, serta seluruh halaman `EO/*`.
   - `@import` Google Fonts tunggal berada di bagian paling atas file dengan `:root` token resmi M!VENT.
   - Menggunakan namespace komponen terstruktur per fitur:
     - `.eos-*` — Sidebar Deep Navy EO & mobile topbar (`partials/sidebar_eo.blade.php`, `layouts/eo.blade.php`).
     - `.eod-*` — EO Dashboard KPI, ringkasan status, & daftar event (`EO/dashboard.blade.php`).
     - `.eoa-*` — Alur registrasi, OTP, KYC, & pending onboarding (`EO/Registration/*`, `layouts/eo_onboarding.blade.php`).
     - `.eor-*` — Laporan penjualan ringkasan & per-event (`EO/Reports/index.blade.php`, `EO/Reports/sales.blade.php`).
     - `.eoe-*` — Daftar event EO, detail event, modal tambah/hapus panitia, & presensi (`EO/Events/daftar.blade.php`, `EO/Events/detail.blade.php`).
     - `.ce-*` & `.form-container-wide` — Wizard Buat Event 4-step (`EO/Events/create.blade.php`) dan Edit Event (`EO/Events/edit.blade.php`).
     - `.eop-*` — Halaman Pengajuan & Riwayat Payout EO (`EO/Payout/index.blade.php`).
3. **Administrator (`resources/css/admin.css`):**
   - Digunakan oleh `layouts/admin.blade.php`, `partials/sidebar_admin.blade.php`, serta seluruh halaman `Admin/*` (`dashboard`, `kyc/*`, `Event-verification/*`, `Payout/*`, `mass-refund/*`).
   - Mencakup shell sidebar fixed (`268px`), topbar dengan status pill & profil admin, KPI cards, quick action module cards, tabel moderasi, form verifikasi, box audit payout, serta komponen batch toolbar & modal Mass Refund (`.mivent-modal*`).
4. **Konfigurasi Tailwind (`resources/css/app.css`):**
   - Menyimpan `@theme` token M!VENT (`--color-navy-dark`, `--color-yellow`, `--color-purple`, `--font-sans`, `--font-heading`, `--font-logo`) untuk utilitas Tailwind v4 (`welcome.blade.php`).
5. **Halaman Standalone Auth, Panitia & E-Tiket:**
   - `Admin/login.blade.php`, `EO/login.blade.php`, `EO/Panitia/login.blade.php`: Split-screen layout Deep Navy + gradient Royal Purple & Electric Yellow CTA.
   - `EO/Panitia/dashboard.blade.php`, `EO/Panitia/scan.blade.php`, `ticket_success.blade.php`: Menggunakan palet `#2B293D`, `#FFE047`, `#4539B4`, font `Lalezar`/`Montserrat`/`Open Sans`, dan ikon SVG (tanpa `Instrument Sans`, `#38BDF8` cyan, `#2563EB` biru generik, maupun emoji).
   - **Email Templates (`emails/ticket.blade.php`, `Admin/kyc/approved.blade.php`, `Admin/kyc/rejected.blade.php`):** Menggunakan inline CSS agar kompatibel dengan berbagai email client, tetap selaras dengan warna brand `#2B293D` & `#FFE047`.

---

## 5. Sistem Interaktivitas & Mikro-Animasi
1. **Sticky Navbar Publik:** `nav#navbar` menambahkan kelas `.scrolled` saat scroll `> 40px` (transisi halus + backdrop blur).
2. **Tactile Button Feedback:** Tombol CTA (`.btn-search`, `.btn-yellow`, `.eod-btn-primary`, `.eoe-btn-yellow`, `.eop-btn-submit`, `.ce-btn-yellow`, `.ce-btn-navy`) menggunakan transisi hover terangkat (`translateY(-1px/-2px)`) dan efek tekan fisik.
3. **Interactive Filter & Search (Home & EO):** Filter kategori via form GET & pill links tanpa memutus query string pencarian.
4. **Interactive Ticket Stepper & Live Calculator (Checkout):** Tombol `-` dan `+` memperbarui `Qty` dan `Total` secara real-time sebelum melanjutkan ke Midtrans Snap.
5. **Interactive Document Check & Batch Execution (Admin):** Radio validasi KTP/NPWP pada `Admin/kyc/show` memberi feedback visual hijau/merah; modal detail & batch checkbox pada `Admin/mass-refund/index` berjalan non-destruktif; validasi saldo otomatis pada `Admin/Payout/show` menonaktifkan tombol approve jika audit tidak valid.

---

## 6. Guardrails Laravel & Activity Diagram (Wajib Dipertahankan)

Setiap pembaruan tampilan **DILARANG** mengubah logika backend, nama field request, maupun hook JavaScript:
1. **Publik:** Pertahankan form `GET` pencarian/kategori (`keyword`, `category`), `quantities[id]` pada checkout, integrasi Midtrans `window.snap.pay(...)`, dan cetak e-tiket `ticket_success`.
2. **Event Organizer:** Pertahankan route & form wizard `create` (`start_time`, `end_time`, `tickets[i][...]`), `edit` (`@method('PUT')`), status lifecycle (`draft`, `pending`, `published`, `rejected` + `rejection_reason`), submit review (`eo.events.submit`), manajemen panitia (`panitia.store`, `panitia.destroy`), laporan penjualan, dan pengajuan payout (`eo.payout.store` + `updateSaldoEvent()`).
3. **Panitia:** Pertahankan auth panitia (`name`, `password`), kamera `Html5Qrcode`, `processTicket(code)` ke `panitia.scan.process`, dan `#alert-box` hasil scan.
4. **Administrator:** Pertahankan middleware `admin`, `kycActionForm` (`submitApprove`, `submitReject`, `setIndicator`), `event-verification` (`publish`, `reject`), `payout` (`approve`, `reject`), dan `mass-refund` (`queueFromOrder`, `execute`, `openDetailModal`).
