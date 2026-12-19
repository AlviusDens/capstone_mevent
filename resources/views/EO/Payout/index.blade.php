@extends('layouts.eo')

@section('title', 'Kelola Payout & Pencairan Dana')

@section('content')
    <div class="eop-page">

        <div class="eop-header">
            <span class="eop-eyebrow">Keuangan Event Organizer</span>
            <h1>Pencairan Dana (Payout)</h1>
            <p>Ajukan pencairan hasil penjualan tiket per event Anda ke rekening bank pribadi atau perusahaan.</p>
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="alert">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-error" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <!-- KARTU INFORMASI SALDO -->
        <div class="eop-stats-grid">
            <div class="eop-stat-card">
                <p class="eop-stat-label">Total Pendapatan Kotor (Semua Event)</p>
                <h3 class="eop-stat-value">Rp {{ number_format($totalRevenue ?? 0, 0, ',', '.') }}</h3>
            </div>
            <div class="eop-stat-card">
                <p class="eop-stat-label">Total Saldo Tersedia untuk Dicairkan</p>
                <h3 class="eop-stat-value is-available">Rp {{ number_format($availableBalance ?? 0, 0, ',', '.') }}</h3>
            </div>
        </div>

        <!-- FORM PENGAJUAN PAYOUT PER EVENT -->
        <div class="eop-card">
            <h3 class="eop-card-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Buat Pengajuan Payout Baru</span>
            </h3>

            <form action="{{ route('eo.payout.store') }}" method="POST">
                @csrf

                <!-- PILIH EVENT -->
                <div class="form-group">
                    <label for="eventSelect">Pilih Event</label>
                    <select name="event_id" id="eventSelect" required onchange="updateSaldoEvent(this)">
                        <option value="" data-saldo="0" disabled selected>-- Pilih Event yang Akan Dicairkan Dananya --</option>
                        @foreach ($events as $ev)
                            <option value="{{ $ev->id }}" data-saldo="{{ $ev->available_balance }}"
                                {{ old('event_id') == $ev->id ? 'selected' : '' }}
                                {{ $ev->available_balance <= 0 ? 'disabled' : '' }}>
                                {{ $ev->event_name }} — (Saldo Tersedia: Rp
                                {{ number_format($ev->available_balance, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                    <small id="saldoEventInfo" class="eop-saldo-hint"></small>
                </div>

                <div class="eop-form-grid">
                    <div class="form-group">
                        <label for="amountInput">Nominal Payout (Rp)</label>
                        <input type="number" name="amount" id="amountInput" value="{{ old('amount') }}"
                            placeholder="Contoh: 150000" required>
                    </div>
                    <div class="form-group">
                        <label for="bank_name">Nama Bank (BCA, Mandiri, dll)</label>
                        <input type="text" id="bank_name" name="bank_name" value="{{ old('bank_name') }}" placeholder="Contoh: BCA" required>
                    </div>
                </div>

                <div class="eop-form-grid">
                    <div class="form-group">
                        <label for="bank_account_number">Nomor Rekening Tujuan</label>
                        <input type="text" id="bank_account_number" name="bank_account_number" value="{{ old('bank_account_number') }}"
                            placeholder="Contoh: 1234567890" required>
                    </div>
                    <div class="form-group">
                        <label for="bank_account_holder">Nama Pemilik Rekening (Sesuai Buku Tabungan)</label>
                        <input type="text" id="bank_account_holder" name="bank_account_holder" value="{{ old('bank_account_holder') }}"
                            placeholder="Contoh: Budi Santoso" required>
                    </div>
                </div>

                <button type="submit" class="eop-btn-submit">
                    Kirim Pengajuan Payout
                </button>
            </form>
        </div>

        <!-- TABEL RIWAYAT PAYOUT -->
        <div class="eop-card">
            <h3 class="eop-card-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                <span>Riwayat Pengajuan Payout</span>
            </h3>

            <div class="eop-table-wrap">
                <table class="eop-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Event</th>
                            <th>Tanggal</th>
                            <th>Jumlah</th>
                            <th>Tujuan Bank</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payouts as $payout)
                            <tr>
                                <td class="eop-code">{{ $payout->payout_code }}</td>
                                <td style="font-weight: 600; color: var(--color-bluish-grey);">{{ $payout->event_name ?? '-' }}</td>
                                <td>{{ date('d M Y, H:i', strtotime($payout->created_at)) }}</td>
                                <td style="font-weight: 700; font-variant-numeric: tabular-nums;">Rp {{ number_format($payout->net_amount, 0, ',', '.') }}</td>
                                <td>
                                    {{ $payout->bank_name }} - {{ $payout->bank_account_number }}<br>
                                    <small style="color: var(--color-muted-grey);">a.n {{ $payout->bank_account_holder }}</small>
                                </td>
                                <td>
                                    @if ($payout->status == 'pending')
                                        <span class="eop-badge is-pending">Pending</span>
                                    @elseif(in_array($payout->status, ['completed', 'approved', 'transferred']))
                                        <span class="eop-badge is-success">Berhasil / Ditransfer</span>
                                    @else
                                        <span class="eop-badge is-rejected">Ditolak</span>
                                        @if (!empty($payout->rejection_reason))
                                            <div class="eop-rejection-note">Alasan: {{ $payout->rejection_reason }}</div>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 28px; color: var(--color-muted-grey);">
                                    Belum ada riwayat pengajuan payout.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        function updateSaldoEvent(selectEl) {
            const selectedOption = selectEl.options[selectEl.selectedIndex];
            const saldo = parseFloat(selectedOption.getAttribute('data-saldo')) || 0;
            const amountInput = document.getElementById('amountInput');
            const infoEl = document.getElementById('saldoEventInfo');

            if (saldo > 0) {
                amountInput.max = saldo;
                amountInput.value = saldo;
                infoEl.textContent = 'Maksimal pencairan untuk event ini: Rp ' + saldo.toLocaleString('id-ID');
            } else {
                amountInput.removeAttribute('max');
                infoEl.textContent = '';
            }
        }
    </script>
@endsection
