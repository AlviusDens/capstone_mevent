@extends('layouts.admin')
@section('title', 'Mass Refund Event — M!VENT')
@section('page-title', 'Mass Refund Event')
@section('page-subtitle', 'Pengembalian dana massal berbasis event untuk acara fiktif atau yang dibatalkan secara mendadak.')

@section('content')
@php
$totalEligibleEvents = $eligibleEvents->total();
$totalDanaEligible = $eligibleEvents->getCollection()->sum('total_paid_amount');
$logBerhasil = collect($logs)->where('is_pg_call', true)->where('is_success', true)->count();
$logGagal = collect($logs)->where('is_pg_call', true)->where('is_success', false)->count();
@endphp

{{-- Alert Validasi / Hasil Eksekusi --}}
@if ($errors->any())
<div class="mr-alert mr-alert-danger">
    <div class="mr-alert-title">Terjadi Kesalahan:</div>
    <ul class="mr-alert-list">
        @foreach ($errors->all() as $err)
        <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>
@endif

@if (session('execution_results'))
@php $res = session('execution_results'); @endphp
<div class="mr-alert mr-alert-info">
    <div class="mr-alert-title">
        Hasil Eksekusi Mass Refund — {{ $res['event_title'] ?? '' }}
    </div>
    <div>
        Berhasil via API: <strong class="mr-num">{{ count($res['success']) }}</strong> transaksi |
        Gagal / Perlu Refund Manual: <strong class="mr-num">{{ count($res['failed']) }}</strong> transaksi
    </div>
    @if (count($res['failed']) > 0)
    <ul class="mr-alert-list">
        @foreach ($res['failed'] as $f)
        <li><strong class="mono-code">{{ $f['order_code'] }}</strong>: {{ $f['reason'] }}</li>
        @endforeach
    </ul>
    @endif
</div>
@endif

{{-- KPI Ringkasan --}}
<div class="mr-grid-kpi">
    <div class="mr-kpi-card is-highlight">
        <div class="mr-kpi-label">Eligible Event</div>
        <div class="mr-kpi-value is-purple">{{ $totalEligibleEvents }}</div>
    </div>
    <div class="mr-kpi-card">
        <div class="mr-kpi-label">Total Dana Halaman Ini</div>
        <div class="mr-kpi-value">Rp {{ number_format($totalDanaEligible, 0, ',', '.') }}</div>
    </div>
    <div class="mr-kpi-card">
        <div class="mr-kpi-label">Log API Sukses</div>
        <div class="mr-kpi-value is-success">{{ $logBerhasil }}</div>
    </div>
    <div class="mr-kpi-card">
        <div class="mr-kpi-label">Log API Gagal</div>
        <div class="mr-kpi-value is-danger">{{ $logGagal }}</div>
    </div>
</div>

{{-- Daftar Eligible Refund Event --}}
<div class="mr-card">
    <div class="mr-card-header">
        <div>
            <h2 class="mr-card-title">Daftar Eligible Refund Event</h2>
            <p class="mr-card-subtitle">
                Menampilkan event yang telah terjadi, memiliki transaksi lunas (paid), dan belum dicairkan ke EO.
            </p>
        </div>

        <form method="GET" action="{{ route('admin.mass-refund.index') }}" class="mr-search-form">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama event / EO..."
                class="mr-search-input">
            <button type="submit" class="mr-btn mr-btn-primary">Cari</button>
            @if (request('search'))
            <a href="{{ route('admin.mass-refund.index') }}" class="mr-btn mr-btn-neutral">Reset</a>
            @endif
        </form>
    </div>

    <div class="mr-table-wrap">
        <table class="mr-table">
            <thead>
                <tr>
                    <th>Event &amp; Penyelenggara</th>
                    <th>Jadwal Event</th>
                    <th>Transaksi &amp; Dana</th>
                    <th>Kehadiran (Check-in)</th>
                    <th class="mr-text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($eligibleEvents as $ev)
                @php
                $checkinRate = $ev->total_tickets_sold > 0
                ? round(($ev->total_checked_in / $ev->total_tickets_sold) * 100, 1)
                : 0;
                @endphp
                <tr>
                    <td>
                        <div class="mr-event-title">{{ $ev->title }}</div>
                        <div class="mr-event-eo">
                            EO: {{ $ev->organization_name }} ({{ $ev->eo_email }})
                        </div>
                        <div class="mr-event-loc">
                            {{ $ev->venue_name }}, {{ $ev->city }}
                        </div>
                    </td>
                    <td>
                        <div class="mr-schedule-time">
                            {{ \Carbon\Carbon::parse($ev->start_time)->format('d M Y, H:i') }} WIB
                        </div>
                        <span class="mr-badge {{ $ev->status === 'cancelled' ? 'mr-badge-err' : 'mr-badge-warn' }}">
                            {{ strtoupper($ev->status) }}
                        </span>
                    </td>
                    <td>
                        <div class="mr-amount-text">
                            Rp {{ number_format((float) $ev->total_paid_amount, 0, ',', '.') }}
                        </div>
                        <div class="mr-sub-meta">
                            {{ $ev->total_paid_orders }} order &bull; {{ $ev->total_tickets_sold }} tiket
                        </div>
                    </td>
                    <td>
                        <div class="mr-checkin-text">
                            {{ $ev->total_checked_in }} / {{ $ev->total_tickets_sold }} tiket ({{ $checkinRate }}%)
                        </div>
                        @if ((int) $ev->total_checked_in === 0 && (int) $ev->total_tickets_sold > 0)
                        <span class="mr-badge mr-badge-err">0% Hadir (Indikasi Fiktif/Batal)</span>
                        @else
                        <span class="mr-badge mr-badge-ok">Ada Aktivitas Scan</span>
                        @endif
                    </td>
                    <td class="mr-cell-actions">
                        <div class="mr-action-group">
                            <button
                                type="button"
                                class="mr-btn mr-btn-refund"
                                data-id="{{ $ev->id }}"
                                data-title="{{ $ev->title }}"
                                data-orders="{{ (int) $ev->total_paid_orders }}"
                                data-amount="{{ (float) $ev->total_paid_amount }}"
                                onclick="openRefundModal(this)">
                                Refund
                            </button>
                            <button
                                type="button"
                                class="mr-btn mr-btn-detail"
                                data-id="{{ $ev->id }}"
                                onclick="openDetailModal(this)">
                                Detail
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="mr-empty-cell">
                        Tidak ada event yang memenuhi kriteria Eligible Mass Refund saat ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">
        {{ $eligibleEvents->links() }}
    </div>
</div>

{{-- Log Eksekusi API Payment Gateway --}}
<div class="mr-card">
    <div class="mr-card-header is-compact">
        <div>
            <h3 class="mr-card-title-sm">Log Eksekusi API Payment Gateway</h3>
            <p class="mr-card-subtitle">Menampilkan maksimal 10 riwayat panggilan API refund terbaru.</p>
        </div>
    </div>
    <div class="mr-table-wrap">
        <table class="mr-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Order Code</th>
                    <th>HTTP</th>
                    <th>Status</th>
                    <th>Pesan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                <tr>
                    <td class="mr-num">{{ $log['timestamp'] ?? '-' }}</td>
                    <td class="mono-code">{{ $log['order_code'] ?? '-' }}</td>
                    <td class="mr-num">{{ $log['http_status'] ?? '-' }}</td>
                    <td>
                        <span class="mr-badge {{ !empty($log['is_success']) ? 'mr-badge-ok' : 'mr-badge-err' }}">
                            {{ !empty($log['is_success']) ? 'SUKSES' : 'GAGAL' }}
                        </span>
                    </td>
                    <td>{{ $log['message'] ?? '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="mr-empty-cell">
                        Belum ada log eksekusi API refund.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- MODAL 1: KONFIRMASI MASS REFUND EVENT --}}
<div id="refundModal" class="mr-modal-backdrop">
    <div class="mr-modal mr-modal-sm">
        <h3 class="mr-modal-title">Konfirmasi Mass Refund Event</h3>
        <p class="mr-modal-desc">
            Anda akan mengembalikan dana untuk <strong>seluruh transaksi lunas</strong> pada event:
        </p>
        <div class="mr-modal-alert">
            <div id="rmEventTitle" class="mr-modal-alert-title"></div>
            <div id="rmEventSummary" class="mr-modal-alert-sub"></div>
        </div>

        <form method="POST" action="{{ route('admin.mass-refund.execute') }}">
            @csrf
            <input type="hidden" name="event_id" id="rmEventId">

            <label for="rmReason" class="mr-form-label">
                Alasan Mass Refund <span class="mr-required">*</span>
            </label>
            <textarea
                name="reason"
                id="rmReason"
                rows="3"
                required
                maxlength="250"
                placeholder="Contoh: Event terbukti fiktif / dibatalkan mendadak oleh penyelenggara."
                class="mr-textarea"></textarea>

            <div class="mr-modal-actions">
                <button type="button" class="mr-btn mr-btn-neutral" onclick="closeModal('refundModal')">Batal</button>
                <button type="submit" class="mr-btn mr-btn-refund">Eksekusi Mass Refund</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 2: DETAIL LENGKAP EVENT --}}
<div id="detailModal" class="mr-modal-backdrop">
    <div class="mr-modal">
        <div class="mr-modal-header">
            <div>
                <h3 id="dmTitle" class="mr-modal-title">Memuat Detail Event...</h3>
                <p id="dmSubtitle" class="mr-modal-subtitle"></p>
            </div>
            <button type="button" class="mr-btn mr-btn-neutral" onclick="closeModal('detailModal')">Tutup</button>
        </div>

        <div id="dmLoading" class="mr-loading-box">
            Mengambil data penjualan, peserta, metode pembayaran, dan email pembeli...
        </div>

        <div id="dmContent" style="display:none;">
            {{-- 1. Jumlah Peserta --}}
            <div class="mr-section-title">1. Jumlah Peserta &amp; Status Kehadiran</div>
            <div class="mr-stat-boxes">
                <div class="mr-stat-box">
                    <div class="mr-stat-box-label">TOTAL PESERTA</div>
                    <div id="dmTotalParticipants" class="mr-stat-box-val">0</div>
                </div>
                <div class="mr-stat-box">
                    <div class="mr-stat-box-label">SUDAH CHECK-IN</div>
                    <div id="dmCheckedIn" class="mr-stat-box-val is-success">0</div>
                </div>
                <div class="mr-stat-box">
                    <div class="mr-stat-box-label">BELUM CHECK-IN</div>
                    <div id="dmNotCheckedIn" class="mr-stat-box-val is-danger">0</div>
                </div>
            </div>

            {{-- 2. Jumlah Penjualan Tiket --}}
            <div class="mr-section-title">2. Jumlah Penjualan Tiket</div>
            <div class="mr-table-wrap">
                <table class="mr-table">
                    <thead>
                        <tr>
                            <th>Jenis Tiket</th>
                            <th>Harga Satuan</th>
                            <th>Terjual / Kuota</th>
                            <th class="mr-text-right">Total Penjualan</th>
                        </tr>
                    </thead>
                    <tbody id="dmTicketRows"></tbody>
                </table>
            </div>

            {{-- 3. Metode Pembayaran --}}
            <div class="mr-section-title">3. Rincian Metode Pembayaran</div>
            <div class="mr-table-wrap">
                <table class="mr-table">
                    <thead>
                        <tr>
                            <th>Metode Pembayaran</th>
                            <th>Jumlah Transaksi</th>
                            <th>Dukungan Refund Midtrans</th>
                            <th class="mr-text-right">Total Nominal</th>
                        </tr>
                    </thead>
                    <tbody id="dmPaymentRows"></tbody>
                </table>
            </div>

            {{-- 4. Jumlah Penjualan per Email --}}
            <div class="mr-section-title">4. Jumlah Penjualan per Email Pembeli</div>
            <div class="mr-table-wrap">
                <table class="mr-table">
                    <thead>
                        <tr>
                            <th>Email Pembeli</th>
                            <th>Nama &amp; No. HP</th>
                            <th>Jumlah Order</th>
                            <th>Total Tiket</th>
                            <th class="mr-text-right">Total Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody id="dmEmailRows"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    const fmtRp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
    }

    function openRefundModal(btn) {
        const {
            id,
            title,
            orders,
            amount
        } = btn.dataset;
        document.getElementById('rmEventId').value = id;
        document.getElementById('rmEventTitle').textContent = title;
        document.getElementById('rmEventSummary').textContent =
            `${orders} transaksi lunas dengan total dana ${fmtRp(amount)} akan diproses refund.`;
        document.getElementById('rmReason').value = '';
        document.getElementById('refundModal').classList.add('active');
    }

    async function openDetailModal(btn) {
        const eventId = btn.dataset.id;
        const modal = document.getElementById('detailModal');
        const loading = document.getElementById('dmLoading');
        const content = document.getElementById('dmContent');

        document.getElementById('dmTitle').textContent = 'Memuat Detail Event...';
        document.getElementById('dmSubtitle').textContent = '';
        loading.style.display = 'block';
        content.style.display = 'none';
        modal.classList.add('active');

        try {
            const url = `{{ url('/admin/mass-refund') }}/${eventId}`;
            const res = await fetch(url, {
                headers: {
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();

            if (!res.ok) {
                throw new Error(data.message || 'Gagal memuat detail event.');
            }

            document.getElementById('dmTitle').textContent = data.event.title;
            document.getElementById('dmSubtitle').textContent =
                `EO: ${data.event.organization_name} (${data.event.eo_email}) • Lokasi: ${data.event.venue_name}, ${data.event.city}`;

            // 1. Peserta
            document.getElementById('dmTotalParticipants').textContent =
                `${data.participant_summary.total_participants} Peserta`;
            document.getElementById('dmCheckedIn').textContent =
                `${data.participant_summary.checked_in_count} (${data.participant_summary.checkin_percentage}%)`;
            document.getElementById('dmNotCheckedIn').textContent =
                `${data.participant_summary.not_checked_in_count} Peserta`;

            // 2. Penjualan Tiket
            const ticketTbody = document.getElementById('dmTicketRows');
            ticketTbody.innerHTML = data.ticket_summary.breakdown.map(t => `
                    <tr>
                        <td class="mr-event-title">${t.name}</td>
                        <td class="mr-num">${fmtRp(t.price)}</td>
                        <td class="mr-num">${t.sold_qty} / ${t.quota} tiket</td>
                        <td class="mr-text-right mr-amount-text">${fmtRp(t.total_revenue)}</td>
                    </tr>
                `).join('') + `
                    <tr class="mr-table-total-row">
                        <td colspan="2">TOTAL PENJUALAN TIKET</td>
                        <td class="mr-num">${data.ticket_summary.total_sold} tiket</td>
                        <td class="mr-text-right mr-num">${fmtRp(data.ticket_summary.total_revenue)}</td>
                    </tr>
                `;

            // 3. Metode Pembayaran
            const payTbody = document.getElementById('dmPaymentRows');
            payTbody.innerHTML = data.payment_methods.map(p => `
                    <tr>
                        <td class="mr-event-title" style="text-transform:uppercase;">${p.payment_method}</td>
                        <td class="mr-num">${p.total_orders} transaksi</td>
                        <td>
                            <span class="mr-badge ${p.api_refundable ? 'mr-badge-ok' : 'mr-badge-warn'}">
                                ${p.api_refundable ? 'Auto-Refund API Midtrans' : 'Refund Manual (Transfer)'}
                            </span>
                        </td>
                        <td class="mr-text-right mr-amount-text">${fmtRp(p.total_amount)}</td>
                    </tr>
                `).join('');

            // 4. Penjualan per Email
            const emailTbody = document.getElementById('dmEmailRows');
            emailTbody.innerHTML = data.sales_by_email.map(e => `
                    <tr>
                        <td class="mr-event-title">${e.customer_email}</td>
                        <td>${e.customer_name || '-'}<div class="mr-sub-meta">${e.customer_phone || '-'}</div></td>
                        <td class="mr-num">${e.total_orders} order</td>
                        <td class="mr-num">${e.total_tickets} tiket</td>
                        <td class="mr-text-right mr-amount-text">${fmtRp(e.total_amount)}</td>
                    </tr>
                `).join('');

            loading.style.display = 'none';
            content.style.display = 'block';
        } catch (err) {
            loading.innerHTML = `<span class="mr-loading-error">${err.message}</span>`;
        }
    }
</script>
@endsection