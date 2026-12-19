@extends('layouts.admin')

@section('title', 'Pemeriksaan Pengajuan Event — M!VENT Admin')

@section('content')

<div class="header">
    <h1>Pemeriksaan Pengajuan Event</h1>
    <p>Tinjau dan verifikasi kelayakan event yang diajukan oleh Event Organizer sebelum dipublikasikan ke publik.</p>
</div>

<div class="card">
    <div class="card-header-flex">
        <div class="card-title-group">
            <h2>Daftar Event Menunggu Review</h2>
            <p>Verifikasi informasi acara sebelum dipublikasikan ke katalog publik.</p>
        </div>
        <span class="badge pending">{{ count($events) }} Event</span>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama Event</th>
                    <th>Event Organizer</th>
                    <th>Kategori</th>
                    <th>Waktu Mulai</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($events as $event)
                    <tr>
                        <td style="font-weight: 700; color: var(--color-navy-dark);">{{ $event->title }}</td>
                        <td>{{ $event->eo_name }}</td>
                        <td><span class="badge badge-category">{{ $event->category_name }}</span></td>
                        <td>{{ \Carbon\Carbon::parse($event->start_time)->translatedFormat('d M Y, H:i') }}</td>
                        <td>
                            <span class="badge pending">
                                PENDING REVIEW
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.event-verification.show', $event->id) }}" class="btn btn-navy btn-sm">
                                Periksa Kelayakan &rarr;
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 36px; color: var(--color-muted-grey);">
                            Tidak ada pengajuan event yang sedang menunggu review.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
