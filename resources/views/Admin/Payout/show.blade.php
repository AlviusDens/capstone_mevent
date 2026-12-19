@extends('layouts.admin')

@section('title', 'Detail Audit Payout ' . $payout->payout_code)
@section('page-title', 'Audit & Approval Payout')
@section('page-subtitle', 'Verifikasi pengajuan pencairan dana dan transfer ke Event Organizer.')

@section('content')
    <div style="margin-bottom: 18px;">
        <a href="{{ route('admin.payout.index') }}" class="btn btn-gray btn-sm">
            &larr; Kembali ke Daftar Payout
        </a>
    </div>

    <div class="admin-grid-2">

        <!-- KARTU 1: IDENTITAS EO, REKENING & RINCIAN PAYOUT -->
        <div class="card">
            <div class="card-header-flex">
                <div class="card-title-group">
                    <h2>1. Identitas EO &amp; Rekening Tujuan</h2>
                </div>
            </div>
            <table class="admin-kv-table">
                <tr>
                    <td class="admin-kv-label">Kode Payout</td>
                    <td><strong class="mono-code">{{ $payout->payout_code }}</strong></td>
                </tr>
                <tr>
                    <td class="admin-kv-label">Nama EO</td>
                    <td><strong>{{ $payout->eo_name }}</strong> ({{ $payout->eo_email }})</td>
                </tr>
                <tr>
                    <td class="admin-kv-label">Event Terkait</td>
                    <td><strong>{{ $payout->event_name }}</strong></td>
                </tr>
                <tr>
                    <td class="admin-kv-label">Bank Tujuan</td>
                    <td><strong>{{ strtoupper($payout->bank_name) }}</strong></td>
                </tr>
                <tr>
                    <td class="admin-kv-label">Nomor Rekening</td>
                    <td><strong style="font-size: 15px; letter-spacing: 0.5px; font-variant-numeric: tabular-nums;">{{ $payout->bank_account_number }}</strong></td>
                </tr>
                <tr>
                    <td class="admin-kv-label">Pemilik Rekening</td>
                    <td><strong>{{ $payout->bank_account_holder }}</strong></td>
                </tr>
                <tr>
                    <td class="admin-kv-label">Pendapatan Kotor (Gross)</td>
                    <td style="font-variant-numeric: tabular-nums;">Rp {{ number_format((float) $payout->gross_amount, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="admin-kv-label">Komisi Platform (Fee)</td>
                    <td style="color: var(--color-danger-text); font-variant-numeric: tabular-nums;">- Rp {{ number_format((float) $payout->commission_fee, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="admin-kv-label"><strong>Dana Bersih Ditransfer</strong></td>
                    <td class="admin-net-highlight">
                        Rp {{ number_format((float) $payout->net_amount, 0, ',', '.') }}
                    </td>
                </tr>
            </table>
        </div>

        <!-- KARTU 2: HASIL PEMERIKSAAN SALDO & KEPUTUSAN AUDIT -->
        <div class="card">
            <div class="card-header-flex">
                <div class="card-title-group">
                    <h2>2. Hasil Pemeriksaan Sistem (Audit Saldo)</h2>
                </div>
            </div>

            <div class="audit-summary-box">
                <div class="audit-summary-row">
                    <span style="color: var(--color-dark-grey);">Total Pemasukan Tiket Lunas (Event):</span>
                    <strong>Rp {{ number_format($audit['total_pemasukan_event'], 0, ',', '.') }}</strong>
                </div>
                <div class="audit-summary-row">
                    <span style="color: var(--color-dark-grey);">Payout Event Sudah Dicairkan:</span>
                    <span style="color: var(--color-danger-text);">- Rp {{ number_format($audit['total_sudah_dicairkan'], 0, ',', '.') }}</span>
                </div>
                <hr class="audit-summary-divider">
                <div class="audit-summary-row" style="font-size: 15px;">
                    <span><strong>Saldo Kotor Event Tersedia:</strong></span>
                    <strong style="color: var(--color-success-text);">Rp {{ number_format($audit['saldo_kotor_tersedia'], 0, ',', '.') }}</strong>
                </div>
            </div>

            <!-- Status Validasi Otomatis -->
            @if ($isAuditValid)
                <div class="alert success">
                    <strong>Hasil Audit Valid:</strong> Saldo transaksi event mencukupi (Rp
                    {{ number_format((float) $payout->gross_amount, 0, ',', '.') }}) dan perhitungan potongan komisi
                    sesuai.
                </div>
            @else
                <div class="alert error">
                    <strong>Peringatan Audit:</strong>
                    @if (!$isSaldoCukup)
                        <span>Nominal pengajuan melebihi saldo transaksi lunas pada event ini!</span>
                    @endif
                    @if (!$isHitunganValid)
                        <span>Selisih perhitungan gross_amount dikurangi commission_fee tidak sesuai dengan net_amount!</span>
                    @endif
                </div>
            @endif

            <!-- FORM KEPUTUSAN ADMIN -->
            @if ($payout->status === 'pending')
                <form action="{{ route('admin.payout.approve', $payout->id) }}" method="POST"
                    style="margin-bottom: 16px;">
                    @csrf
                    <button type="submit" class="btn btn-green"
                        onclick="return confirm('Setujui pengajuan {{ $payout->payout_code }} dan teruskan perintah transfer dana bersih Rp {{ number_format((float) $payout->net_amount, 0, ',', '.') }} ke Payment Gateway?');"
                        {{ !$isAuditValid ? 'disabled' : '' }}
                        style="width: 100%; padding: 12px; {{ !$isAuditValid ? 'opacity: 0.5; cursor: not-allowed;' : '' }}">
                        Setujui &amp; Proses Transfer Dana
                    </button>
                </form>

                <hr class="decision-card-divider" style="margin: 16px 0;">

                <form action="{{ route('admin.payout.reject', $payout->id) }}" method="POST">
                    @csrf
                    <div class="field" style="margin-bottom: 10px;">
                        <label style="color: var(--color-danger-text);">Alasan Penolakan (Wajib jika ditolak)</label>
                        <textarea name="rejection_reason" rows="2" required
                            placeholder="Tuliskan alasan penolakan (misal: Nama pemilik rekening tidak sesuai data KYC / Saldo transaksi tidak sesuai)..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-red"
                        onclick="return confirm('Tolak pengajuan payout {{ $payout->payout_code }}?');"
                        style="width: 100%; padding: 11px;">
                        Tolak Pengajuan Payout
                    </button>
                </form>
            @else
                <!-- Tampilan Riwayat Audit Jika Sudah Diproses -->
                <div class="audit-summary-box" style="margin-bottom: 0; font-size: 13.5px;">
                    <strong>Status Akhir:</strong> {{ strtoupper($payout->status) }}<br>
                    <strong>Diproses Oleh Admin:</strong>
                    {{ $payout->processor_name ?? 'Admin #' . $payout->processed_by }}<br>
                    <strong>Waktu Diproses:</strong>
                    {{ $payout->processed_at ? \Carbon\Carbon::parse($payout->processed_at)->format('d M Y, H:i') : '-' }}<br>
                    @if ($payout->status === 'completed' || $payout->status === 'approved')
                        <strong>Bukti / Referensi Transfer:</strong> {{ $payout->proof_of_transfer ?? '-' }}
                    @elseif ($payout->status === 'rejected')
                        <strong style="color: var(--color-danger-text);">Alasan Penolakan:</strong> {{ $payout->rejection_reason }}
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- KARTU 3: RIWAYAT TRANSAKSI TIKET TERKAIT -->
    <div class="card">
        <div class="card-header-flex">
            <div class="card-title-group">
                <h2>3. Riwayat Transaksi Tiket Lunas ({{ $payout->event_name }})</h2>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode Order</th>
                        <th>Status Pembayaran</th>
                        <th>Tanggal Transaksi</th>
                        <th style="text-align: right;">Nominal Masuk</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($audit['riwayat_transaksi'] as $trx)
                        <tr>
                            <td class="mono-code">{{ $trx->order_code ?? 'ORD-' . $trx->id }}</td>
                            <td>
                                <span class="badge verified">
                                    {{ strtoupper($trx->status) }}
                                </span>
                            </td>
                            <td style="color: var(--color-dark-grey);">
                                {{ \Carbon\Carbon::parse($trx->created_at)->format('d M Y, H:i') }}</td>
                            <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">Rp
                                {{ number_format((float) $trx->total_amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="padding: 24px; text-align: center; color: var(--color-muted-grey);">
                                Tidak ditemukan riwayat transaksi tiket yang berstatus lunas untuk event ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
