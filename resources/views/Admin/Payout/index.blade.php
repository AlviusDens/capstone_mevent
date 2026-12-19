@extends('layouts.admin')

@section('title', 'Audit & Approval Payout - Admin M!VENT')
@section('page-title', 'Audit & Approval Payout')
@section('page-subtitle', 'Verifikasi pengajuan pencairan dana dan transfer ke Event Organizer.')

@section('content')
    <div class="card">
        <div class="card-header-flex">
            <div class="card-title-group">
                <h2>Daftar Pengajuan Payout EO</h2>
                <p>Audit kelengkapan data, validasi saldo transaksi, dan proses transfer dana EO.</p>
            </div>
            <span class="badge draft">{{ count($payouts) }} Pengajuan</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode &amp; Waktu Pengajuan</th>
                        <th>Event Organizer</th>
                        <th>Rekening Tujuan</th>
                        <th>Rincian Dana</th>
                        <th>Status</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payouts as $item)
                        <tr>
                            <td>
                                <strong class="mono-code">{{ $item->payout_code }}</strong><br>
                                <span class="table-module-sub">
                                    {{ \Carbon\Carbon::parse($item->requested_at ?? $item->created_at)->format('d M Y, H:i') }}
                                </span>
                            </td>
                            <td>
                                <div class="table-module-title">{{ $item->eo_name }}</div>
                                <div class="table-module-sub">{{ $item->eo_email }}</div>
                            </td>
                            <td>
                                <strong>{{ strtoupper($item->bank_name) }}</strong> - {{ $item->bank_account_number }}<br>
                                <span class="table-module-sub">a.n. {{ $item->bank_account_holder }}</span>
                            </td>
                            <td style="font-variant-numeric: tabular-nums;">
                                <div style="font-weight: 700; color: var(--color-navy-dark);">
                                    Bersih: Rp {{ number_format((float) $item->net_amount, 0, ',', '.') }}
                                </div>
                                <div class="table-module-sub">
                                    Kotor: Rp {{ number_format((float) $item->gross_amount, 0, ',', '.') }} | Fee: Rp
                                    {{ number_format((float) $item->commission_fee, 0, ',', '.') }}
                                </div>
                            </td>
                            <td>
                                @if ($item->status === 'pending')
                                    <span class="badge pending">Menunggu Audit</span>
                                @elseif ($item->status === 'completed' || $item->status === 'approved')
                                    <span class="badge completed">Berhasil Ditransfer</span>
                                    @if ($item->proof_of_transfer)
                                        <div class="table-module-sub" style="margin-top: 4px;">Ref:
                                            {{ $item->proof_of_transfer }}</div>
                                    @endif
                                @elseif ($item->status === 'rejected')
                                    <span class="badge badge-failed">Ditolak</span>
                                    @if ($item->rejection_reason)
                                        <div style="font-size: 11px; color: var(--color-danger-text); margin-top: 4px; max-width: 220px;">
                                            Alasan: {{ $item->rejection_reason }}</div>
                                    @endif
                                @endif
                            </td>
                            <td style="text-align: center;">
                                <a href="{{ route('admin.payout.show', $item->id) }}" class="btn btn-navy btn-sm">
                                    {{ $item->status === 'pending' ? 'Periksa & Audit' : 'Lihat Detail' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 40px; text-align: center; color: var(--color-muted-grey);">
                                Belum ada pengajuan payout dari Event Organizer.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
