@extends('layouts.eo_onboarding')
@section('title', 'Verifikasi Email - M!VENT')
@section('content')

<div class="eoa-flow-shell">

    <!-- 4-STEP PROGRESS INDICATOR -->
    <div class="eoa-stepper-wrap" aria-label="Tahapan Pendaftaran Event Organizer">
        <div class="eoa-stepper">
            <div class="eoa-step is-completed">
                <div class="eoa-step-track">
                    <span class="eoa-step-line is-hidden"></span>
                    <span class="eoa-step-circle">✓</span>
                    <span class="eoa-step-line"></span>
                </div>
                <span class="eoa-step-label">Registrasi</span>
            </div>

            <div class="eoa-step is-active">
                <div class="eoa-step-track">
                    <span class="eoa-step-line"></span>
                    <span class="eoa-step-circle">2</span>
                    <span class="eoa-step-line"></span>
                </div>
                <span class="eoa-step-label">Verifikasi OTP</span>
            </div>

            <div class="eoa-step">
                <div class="eoa-step-track">
                    <span class="eoa-step-line"></span>
                    <span class="eoa-step-circle">3</span>
                    <span class="eoa-step-line"></span>
                </div>
                <span class="eoa-step-label">Berkas KYC</span>
            </div>

            <div class="eoa-step">
                <div class="eoa-step-track">
                    <span class="eoa-step-line"></span>
                    <span class="eoa-step-circle">4</span>
                    <span class="eoa-step-line is-hidden"></span>
                </div>
                <span class="eoa-step-label">Verifikasi Admin</span>
            </div>
        </div>
    </div>

    <!-- KARTU VERIFIKASI OTP -->
    <div class="eoa-card eoa-card-sm">
        <div class="eoa-card-header">
            <div class="eoa-icon-badge eoa-badge-yellow">
                <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </div>

            <span class="eoa-step-eyebrow">TAHAP 2 DARI 4</span>
            <h1>Verifikasi Email Anda</h1>
            <p class="eoa-subtitle">
                Kami telah mengirimkan 6 digit kode OTP ke alamat email berikut. Masukkan kode tersebut untuk melanjutkan aktivasi akun EO.
            </p>
            @if (!empty($email ?? session('eo_email')))
            <div class="eoa-email-pill" aria-label="Email tujuan OTP">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <span>{{ $email ?? session('eo_email') }}</span>
            </div>
            @endif
        </div>

        @if (session('error'))
        <div class="eoa-alert eoa-alert-error" role="alert">
            {{ session('error') }}
        </div>
        @endif

        @if (session('success'))
        <div class="eoa-alert eoa-alert-success" role="alert">
            {{ session('success') }}
        </div>
        @endif

        <form action="{{ route('eo.otp.verify') }}" method="POST" class="eoa-form">
            @csrf

            <div class="eoa-form-group">
                <label for="otp" class="eoa-label eoa-label-center">Kode OTP (6 Digit) <span class="eoa-req">*</span></label>
                <input
                    type="text"
                    id="otp"
                    name="otp"
                    class="otp-input eoa-otp-input"
                    placeholder="••••••"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    autocomplete="one-time-code"
                    required
                    autofocus>
                <p class="eoa-field-hint eoa-text-center">Periksa folder Kotak Masuk atau Spam pada email yang Anda daftarkan. Kode berlaku selama 3 menit.</p>
            </div>

            <button type="submit" class="eoa-btn-navy">
                <span>Verifikasi &amp; Lanjutkan</span>
                <span class="eoa-btn-arrow">→</span>
            </button>
        </form>

        <div class="eoa-perforation" aria-hidden="true"></div>

        <div class="eoa-otp-resend-box">
            <span class="eoa-otp-resend-label">Tidak menerima kode OTP?</span>
            <form action="{{ route('eo.otp.resend') }}" method="POST" class="eoa-otp-resend-form">
                @csrf
                <button
                    type="submit"
                    id="eoaResendOtpBtn"
                    class="eoa-btn-resend"
                    data-cooldown="{{ (int) ($resendCooldown ?? 0) }}"
                    {{ (int) ($resendCooldown ?? 0) > 0 ? 'disabled' : '' }}>
                    @if ((int) ($resendCooldown ?? 0) > 0)
                    Kirim Ulang OTP ({{ (int) $resendCooldown }}d)
                    @else
                    Kirim Ulang OTP
                    @endif
                </button>
            </form>
        </div>

        <div class="eoa-card-footer-link eoa-otp-back-link">
            <span>Salah alamat email?</span>
            <a href="{{ route('eo.register') }}">Daftar ulang</a>
        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const resendBtn = document.getElementById('eoaResendOtpBtn');
        if (!resendBtn) return;

        let remaining = parseInt(resendBtn.dataset.cooldown || '0', 10);
        if (remaining <= 0) return;

        const timer = setInterval(function() {
            remaining -= 1;
            if (remaining <= 0) {
                clearInterval(timer);
                resendBtn.disabled = false;
                resendBtn.textContent = 'Kirim Ulang OTP';
                return;
            }
            resendBtn.textContent = 'Kirim Ulang OTP (' + remaining + 'd)';
        }, 1000);
    });
</script>
@endsection