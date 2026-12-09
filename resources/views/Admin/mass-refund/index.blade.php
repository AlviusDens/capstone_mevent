@extends('layouts.admin')
@section('title', 'Mass Refund & Sengketa — M!VENT')
@section('page-title', 'Mass Refund & Sengketa')
@section('page-subtitle', 'Eksekusi pengembalian dana massal dan penyelesaian sengketa transaksi melalui API Midtrans.')

@section('content')

    @php
        $totalAntrean = $items->total();
        $siapAjukan = $eligiblePaidOrders->count();
        $logBerhasil = collect($logs)->where('is_pg_call', true)->where('is_success', true)->count();
        $logGagal = collect($logs)->where('is_pg_call', true)->where('is_success', false)->count();
    @endphp

    <style>
        .mivent-form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .mivent-control {
            padding: 9px 12px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            font-size: 13.5px;
            font-family: 'Open Sans', sans-serif;
            color: #1F2937;
            background-color: #FFFFFF;
            outline: none;
            transition: border-color 0.2s ease;
        }

        .mivent-control:focus {
            border-color: #2B293D;
        }

        .mivent-control.grow {
            flex: 1 1 220px;
        }

        .batch-toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            margin-bottom: 16px;
        }

        .exec-results-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .exec-box {
            border-radius: 12px;
            padding: 16px 18px;
            border: 1px solid transparent;
        }

        .exec-box.success {
            background-color: #ECFDF5;
            border-color: #A7F3D0;
            color: #065F46;
        }

        .exec-box.failed {
            background-color: #FEF2F2;
            border-color: #FECACA;
            color: #991B1B;
        }

        .exec-box h4 {
            margin: 0 0 8px 0;
            font-size: 14.5px;
            font-weight: 700;
        }

        .exec-box ul {
            margin: 0;
            padding-left: 18px;
            font-size: 13px;
            line-height: 1.55;
        }

        .badge-failed {
            background-color: #FEE2E2;
            color: #B91C1C;
        }

        .mono-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 700;
            color: #2B293D;
        }

        .reason-cell {
            max-width: 260px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pagination-wrap {
            margin-top: 16px;
        }

        /* Modal Detail */
        .mivent-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 9999;
        }

        .mivent-modal-backdrop.show {
            display: flex;
        }

        .mivent-modal {
            background: #FFFFFF;
            border-radius: 14px;
            width: 100%;
            max-width: 540px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }

        .mivent-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            border-bottom: 1px solid #E5E7EB;
            background-color: #2B293D;
            color: #FFFFFF;
        }

        .mivent-modal-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
        }

        .mivent-modal-close {
            background: transparent;
            border: none;
            color: #FFFFFF;
            font-size: 18px;
            cursor: pointer;
            line-height: 1;
        }

        .mivent-modal-body {
            padding: 20px;
            font-size: 13.5px;
            color: #374151;
            line-height: 1.6;
        }

        .mivent-modal-body p {
            margin: 0 0 8px 0;
        }

        .mivent-modal-reason {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 10px 12px;
            margin: 12px 0;
        }

        .mivent-modal-footer {
            padding: 12px 20px;
            border-top: 1px solid #E5E7EB;
            display: flex;
            justify-content: flex-end;
            background-color: #F9FAFB;
        }
    </style>

    {{-- Notifikasi Tambah Antrean --}}
    @if (session('status_message'))
        <div class="alert success">{{ session('status_message') }}</div>
    @endif

    {{-- Hasil Eksekusi API Batch (Output untuk Admin memeriksa hasil) --}}
    @if (session('execution_results'))
        @php $res = session('execution_results'); @endphp
        <div class="exec-results-grid">
            <div class="exec-box success">
                <h4>Berhasil Diproses ({{ count($res['success']) }})</h4>
                <ul>
                    @forelse ($res['success'] as $ok)
                        <li><strong>{{ $ok['order_code'] }}</strong>: {{ $ok['message'] }}</li>
                    @empty
                        <li>Tidak ada transaksi yang berhasil pada batch ini.</li>
                    @endforelse
                </ul>
            </div>
            <div class="exec-box failed">
                <h4>Gagal Diproses ({{ count($res['failed']) }})</h4>
                <ul>
                    @forelse ($res['failed'] as $fail)
                        <li><strong>{{ $fail['order_code'] }}</strong>: {{ $fail['reason'] }}</li>
                    @empty
                        <li>Tidak ada kegagalan pada batch ini.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif

    <!-- 1. RINGKASAN STATISTIK REFUND & SENGKETA -->
    <section class="stats" aria-label="Statistik Refund dan Sengketa">
        <div class="stat-card stat-highlight">
            <div>
                <div class="stat-card-top">
                    <span class="stat-title">Total Antrean Refund</span>
                    <span class="stat-pill-tag">Database</span>
                </div>
                <div class="stat-number warning">{{ number_format($totalAntrean, 0, ',', '.') }}</div>
                <div class="stat-caption">Data pengajuan refund &amp; sengketa tercatat</div>
            </div>
            <div class="stat-progress">
                <div class="stat-progress-bar amber" style="width: 72%;"></div>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-card-top">
                    <span class="stat-title">Order Paid Eligible</span>
                    <span class="stat-pill-tag info">Siap Proses</span>
                </div>
                <div class="stat-number info">{{ number_format($siapAjukan, 0, ',', '.') }}</div>
                <div class="stat-caption">Transaksi lunas belum masuk antrean</div>
            </div>
            <div class="stat-progress">
                <div class="stat-progress-bar blue" style="width: 65%;"></div>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-card-top">
                    <span class="stat-title">Eksekusi PG Sukses</span>
                    <span class="stat-icon-box" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </span>
                </div>
                <div class="stat-number">{{ number_format($logBerhasil, 0, ',', '.') }}</div>
                <div class="stat-caption">Dari 10 log eksekusi API terakhir</div>
            </div>
            <div class="stat-progress">
                <div class="stat-progress-bar" style="width: 80%;"></div>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-card-top">
                    <span class="stat-title">Eksekusi PG Gagal</span>
                    <span class="stat-icon-box" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="15" y1="9" x2="9" y2="15"></line>
                            <line x1="9" y1="9" x2="15" y2="15"></line>
                        </svg>
                    </span>
                </div>
                <div class="stat-number">{{ number_format($logGagal, 0, ',', '.') }}</div>
                <div class="stat-caption">Ditolak PG / butuh tindak lanjut manual</div>
            </div>
            <div class="stat-progress">
                <div class="stat-progress-bar navy" style="width: 35%;"></div>
            </div>
        </div>
    </section>

    <!-- 2. INPUT ANTREAN DARI ORDER PAID -->
    <section class="card" style="margin-bottom: 22px;">
        <div class="card-header-flex">
            <div class="card-title-group">
                <h2>Tambah Transaksi ke Antrean Refund / Sengketa</h2>
                <p>Pilih transaksi berstatus <strong>paid</strong> untuk dimasukkan ke daftar eksekusi Mass Refund atau
                    Sengketa.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.mass-refund.queue') }}" class="mivent-form-row">
            @csrf
            <select name="order_id" required class="mivent-control grow">
                <option value="">-- Pilih Order Paid --</option>
                @foreach ($eligiblePaidOrders as $ord)
                    <option value="{{ $ord->id }}">
                        {{ $ord->order_code }} | {{ $ord->customer_name }} — {{ $ord->event_title }} (Rp
                        {{ number_format($ord->grand_total, 0, ',', '.') }})
                    </option>
                @endforeach
            </select>

            <select name="type" class="mivent-control">
                <option value="requested">Pengajuan Refund</option>
                <option value="disputed">Sengketa (Dispute)</option>
            </select>

            <input type="text" name="reason" required placeholder="Alasan refund atau detail sengketa..."
                class="mivent-control grow">

            <button type="submit" class="btn btn-navy">
                <span>+ Masukkan Antrean</span>
            </button>
        </form>
    </section>

    <!-- 3. DAFTAR ANTREAN & EKSEKUSI MASSAL KE PAYMENT GATEWAY -->
    <section class="card" style="margin-bottom: 22px;">
        <div class="card-header-flex">
            <div class="card-title-group">
                <h2>Daftar Transaksi Eligible Refund &amp; Sengketa</h2>
                <p>Centang satu atau beberapa transaksi lalu konfirmasi eksekusi API ke Midtrans.</p>
            </div>

            <form method="GET" action="{{ route('admin.mass-refund.index') }}" class="mivent-form-row">
                <select name="category" class="mivent-control">
                    <option value="">Semua Kategori</option>
                    <option value="refund" @selected(request('category') === 'refund')>Mass Refund</option>
                    <option value="dispute" @selected(request('category') === 'dispute')>Sengketa (Dispute)</option>
                </select>

                <select name="status" class="mivent-control">
                    <option value="">Semua Status</option>
                    <option value="requested" @selected(request('status') === 'requested')>Requested</option>
                    <option value="disputed" @selected(request('status') === 'disputed')>Disputed</option>
                    <option value="refunded" @selected(request('status') === 'refunded')>Refunded</option>
                    <option value="requested" @selected(request('status') === 'processing')>processing</option>
                    <option value="failed" @selected(request('status') === 'failed')>Failed</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                </select>

                <button type="submit" class="btn btn-gray btn-sm">Filter</button>
                @if (request()->hasAny(['category', 'status']) && (request('category') || request('status')))
                    <a href="{{ route('admin.mass-refund.index') }}" class="btn btn-gray btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <form id="massExecuteForm" method="POST" action="{{ route('admin.mass-refund.execute') }}">
            @csrf

            <div class="batch-toolbar">
                <div class="mivent-form-row" style="flex: 1;">
                    <input type="text" name="admin_note" placeholder="Catatan alasan eksekusi Admin (opsional)"
                        class="mivent-control grow">

                    <select name="decision" class="mivent-control">
                        <option value="approve_refund">Eksekusi Refund ke PG (Midtrans)</option>
                        <option value="reject_dispute">Tolak Pengajuan / Sengketa</option>
                    </select>
                </div>

                <button type="button" onclick="confirmMassExecution()" class="btn btn-yellow">
                    <span>Jalankan Eksekusi Terpilih</span>
                    <span aria-hidden="true">&rarr;</span>
                </button>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 36px;"><input type="checkbox" id="checkAll" aria-label="Pilih Semua">
                            </th>
                            <th>Order Code</th>
                            <th>Peserta &amp; Event</th>
                            <th>Metode</th>
                            <th>Nominal Refund</th>
                            <th>Alasan / Sengketa</th>
                            <th>Status</th>
                            <th style="text-align: right;">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td>
                                    @if (in_array($item->status, ['requested', 'disputed', 'failed']))
                                        <input type="checkbox" name="selected_ids[]" value="{{ $item->id }}"
                                            class="row-check">
                                    @endif
                                </td>
                                <td>
                                    <div class="mono-code">{{ $item->order_code }}</div>
                                    @if ($item->gateway_refund_id)
                                        <div style="font-size: 11px; color: var(--color-muted-grey);">
                                            {{ $item->gateway_refund_id }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="table-module-title">{{ $item->customer_name }}</div>
                                    <div class="table-module-sub">{{ $item->event_title }}</div>
                                </td>
                                <td style="text-transform: uppercase; font-size: 12px; font-weight: 600;">
                                    {{ $item->payment_method }}
                                </td>
                                <td>
                                    <strong>Rp {{ number_format($item->amount, 0, ',', '.') }}</strong>
                                </td>
                                <td>
                                    <div class="reason-cell" title="{{ $item->reason }}">{{ $item->reason }}</div>
                                </td>
                                <td>
                                    @if ($item->status === 'refunded')
                                        <span class="badge verified">Refunded</span>
                                    @elseif ($item->status === 'processing')
                                        <span class="badge pending">Processing</span>
                                    @elseif ($item->status === 'disputed')
                                        <span class="badge pending">Disputed</span>
                                    @elseif ($item->status === 'requested')
                                        <span class="badge draft">Requested</span>
                                    @elseif ($item->status === 'failed')
                                        <span class="badge badge-failed">Failed</span>
                                    @else
                                        <span class="badge draft">{{ ucfirst($item->status) }}</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <button type="button" onclick="openDetailModal({{ $item->id }})"
                                        class="btn btn-gray btn-sm">
                                        Periksa Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8"
                                    style="text-align: center; padding: 28px; color: var(--color-muted-grey);">
                                    Belum ada antrean refund atau sengketa pada tabel <code>refunds</code>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pagination-wrap">
                {{ $items->links() }}
            </div>
        </form>
    </section>

    <!-- 4. RIWAYAT LOG EKSEKUSI API & AKTIVITAS ADMIN -->
    <section class="card">
        <div class="card-header-flex">
            <div class="card-title-group">
                <h2>Riwayat Eksekusi API &amp; Aktivitas Admin</h2>
                <p>Catatan respons Payment Gateway (Midtrans) dan keputusan penyelesaian sengketa terbaru.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Admin ID</th>
                        <th>Order Code</th>
                        <th>Jenis Aksi</th>
                        <th>HTTP</th>
                        <th>Status PG</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td style="font-size: 12.5px;">{{ $log['timestamp'] ?? '-' }}</td>
                            <td><strong>#{{ $log['admin_id'] ?? '-' }}</strong></td>
                            <td class="mono-code">{{ $log['order_code'] ?? '-' }}</td>
                            <td>{{ $log['action_type'] ?? '-' }}</td>
                            <td>{{ $log['http_status'] ?? '-' }}</td>
                            <td>
                                @if (!empty($log['is_success']))
                                    <span class="badge verified">SUCCESS</span>
                                @else
                                    <span class="badge badge-failed">FAILED</span>
                                @endif
                            </td>
                            <td style="font-size: 12.5px; color: #4B5563;">{{ $log['message'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 24px; color: var(--color-muted-grey);">
                                Belum ada riwayat eksekusi API yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- MODAL PEMERIKSAAN DETAIL TRANSAKSI -->
    <div id="detailModal" class="mivent-modal-backdrop" onclick="if(event.target === this) closeDetailModal()">
        <div class="mivent-modal" role="dialog" aria-modal="true" aria-labelledby="detailModalTitle">
            <div class="mivent-modal-header">
                <h3 id="detailModalTitle">Detail Transaksi &amp; Alasan</h3>
                <button type="button" class="mivent-modal-close" onclick="closeDetailModal()"
                    aria-label="Tutup">&times;</button>
            </div>
            <div id="detailContent" class="mivent-modal-body">Memuat data...</div>
            <div class="mivent-modal-footer">
                <button type="button" class="btn btn-navy btn-sm" onclick="closeDetailModal()">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('checkAll')?.addEventListener('change', function(e) {
            document.querySelectorAll('.row-check').forEach(cb => cb.checked = e.target.checked);
        });

        function confirmMassExecution() {
            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            const showUrl = (id) => "{{ route('admin.mass-refund.show', ['id' => '__ID__']) }}".replace('__ID__', id);
            const checkedCount = document.querySelectorAll('.row-check:checked').length;
            const form = document.getElementById('massExecuteForm');

            if (checkedCount === 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Belum Ada Transaksi Dipilih',
                        text: 'Centang minimal satu transaksi pada tabel sebelum menjalankan eksekusi.',
                        confirmButtonColor: '#2B293D'
                    });
                } else {
                    alert('Centang minimal satu transaksi terlebih dahulu.');
                }
                return;
            }

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Konfirmasi Eksekusi API',
                    text: `Proses ${checkedCount} transaksi terpilih sekarang?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#2B293D',
                    cancelButtonColor: '#8C8C9E',
                    confirmButtonText: 'Ya, Eksekusi',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else if (confirm(`Proses ${checkedCount} transaksi terpilih sekarang?`)) {
                form.submit();
            }
        }

        async function openDetailModal(id) {
            const res = await fetch(showUrl(id), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const modal = document.getElementById('detailModal');
            const content = document.getElementById('detailContent');
            modal.classList.add('show');
            content.innerHTML = 'Memuat detail transaksi...';

            try {
                const res = await fetch(`/admin/mass-refund/${id}`);
                const data = await res.json();

                if (!res.ok) {
                    content.innerHTML = `<p style="color: #B91C1C;">${data.message || 'Gagal memuat data.'}</p>`;
                    return;
                }

                const r = data.refund;
                const ticketList = (data.tickets || [])
                    .map(t =>
                        `<li><span class="mono-code">${t.ticket_code}</span> (${t.attendee_name}) &mdash; <strong>${t.status}</strong></li>`
                    )
                    .join('');

                content.innerHTML = `
                    <p><strong>Order Code:</strong> <span class="mono-code">${r.order_code}</span></p>
                    <p><strong>Event:</strong> ${r.event_title}</p>
                    <p><strong>Peserta:</strong> ${r.customer_name} (${r.customer_email})</p>
                    <p><strong>Metode Pembayaran:</strong> ${String(r.payment_method).toUpperCase()}</p>
                    <p><strong>Nominal Refund:</strong> Rp ${Number(r.amount).toLocaleString('id-ID')}</p>
                    <p><strong>Status Saat Ini:</strong> ${String(r.status).toUpperCase()}</p>
                    <div class="mivent-modal-reason">
                        <strong>Alasan Refund / Sengketa:</strong>
                        <p style="margin-top: 4px; margin-bottom: 0;">${r.reason}</p>
                    </div>
                    <div>
                        <strong>E-Ticket Terkait:</strong>
                        <ul style="margin: 6px 0 0 0; padding-left: 18px;">${ticketList || '<li>Tidak ada e-ticket</li>'}</ul>
                    </div>
                `;
            } catch (err) {
                content.innerHTML =
                    '<p style="color: #B91C1C;">Terjadi kesalahan jaringan saat mengambil detail transaksi.</p>';
            }
        }

        function closeDetailModal() {
            document.getElementById('detailModal')?.classList.remove('show');
        }
    </script>

@endsection
