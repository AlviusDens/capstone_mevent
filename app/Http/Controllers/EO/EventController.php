<?php

namespace App\Http\Controllers\EO;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use Throwable;

class EventController extends Controller
{
    // Form tambah event
    public function create()
    {
        if (!session('eo_login') || !session('eo_user_id')) {
            return redirect()->route('eo.login')
                ->with('error', 'Silakan login sebagai EO terlebih dahulu.');
        }

        $categories = DB::table('event_categories')
            ->orderBy('name')
            ->get();

        $oldTickets = old('tickets', []);
        return view('EO.Events.create', compact('categories', 'oldTickets'));
    }

    // Simpan event dan jenis tiket
    public function store(Request $request)
    {
        if (!session('eo_login') || !session('eo_user_id')) {
            return redirect()->route('eo.login')
                ->with('error', 'Silakan login sebagai EO terlebih dahulu.');
        }

        $validated = $request->validate([
            'category_id' => 'required|integer|exists:event_categories,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'banner_image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'venue_name' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'address' => 'required|string',
            'start_time' => 'required|date|after:now',
            'end_time' => 'required|date|after:start_time',

            'tickets' => 'required|array|min:1',
            'tickets.*.name' => 'required|string|max:255',
            'tickets.*.price' => 'required|numeric|min:0',
            'tickets.*.quota' => 'required|integer|min:1',
            'tickets.*.max_per_order' => 'required|integer|min:1',
            'tickets.*.start_sales' => 'nullable|date',
            'tickets.*.end_sales' => 'nullable|date',
        ]);

        // Pastikan total kuota seluruh jenis tiket tidak melebihi batas kapasitas event.
        $this->validateTicketQuota($validated['tickets']);

        $userId = session('eo_user_id');

        $organizer = DB::table('users')
            ->where('id', $userId)
            ->where('role', 'organizer')
            ->where('status', 'verified')
            ->first();

        if (!$organizer) {
            return back()
                ->withInput()
                ->withErrors([
                    'event' => 'Akun EO tidak ditemukan atau tidak aktif di database.',
                ]);
        }

        // Validasi waktu penjualan tiket
        foreach ($validated['tickets'] as $index => $ticket) {
            if (
                !empty($ticket['start_sales']) &&
                !empty($ticket['end_sales']) &&
                strtotime($ticket['end_sales']) <= strtotime($ticket['start_sales'])
            ) {
                throw ValidationException::withMessages([
                    "tickets.$index.end_sales" => 'Akhir penjualan harus setelah awal penjualan.',
                ]);
            }
        }

        $detectedKeywords = $this->detectForbiddenKeywords([
            $validated['title'],
            $validated['description'],
            $validated['venue_name'],
            $validated['city'],
            $validated['address'],
            ...array_column($validated['tickets'], 'name'),
        ]);

        // Jika mengandung kata terlarang -> langsung 'rejected' oleh sistem (bukan 'draft')
        // Jika lolos filter -> simpan sebagai 'pending' (Pending Review)
        $hasForbiddenContent = count($detectedKeywords) > 0;
        $initialStatus = $hasForbiddenContent ? 'rejected' : 'pending';
        $rejectionReason = $hasForbiddenContent
            ? 'Ditolak otomatis oleh sistem karena mengandung kata terlarang: ' . implode(', ', $detectedKeywords) . '.'
            : null;

        $publicDisk = config('filesystems.public_disk', 'public');
        $bannerPath = null;

        try {
            $bannerPath = $request->file('banner_image')->store('events', $publicDisk);

            DB::transaction(function () use (
                $validated,
                $userId,
                $bannerPath,
                $initialStatus,
                $rejectionReason
            ) {
                // Buat slug unik
                $baseSlug = Str::slug($validated['title']);
                if ($baseSlug === '') {
                    $baseSlug = 'event';
                }

                $slug = $baseSlug;
                $counter = 1;
                while (DB::table('events')->where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $counter;
                    $counter++;
                }

                // Simpan event dengan status 'pending' atau langsung 'rejected' jika mengandung kata terlarang
                $eventId = DB::table('events')->insertGetId([
                    'user_id' => $userId,
                    'category_id' => $validated['category_id'],
                    'title' => $validated['title'],
                    'slug' => $slug,
                    'description' => $validated['description'],
                    'banner_image' => $bannerPath,
                    'venue_name' => $validated['venue_name'],
                    'city' => $validated['city'],
                    'address' => $validated['address'],
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'status' => $initialStatus,
                    'rejection_reason' => $rejectionReason,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Simpan jenis tiket
                foreach ($validated['tickets'] as $ticket) {
                    DB::table('ticket_types')->insert([
                        'event_id' => $eventId,
                        'name' => $ticket['name'],
                        'price' => $ticket['price'],
                        'quota' => $ticket['quota'],
                        'reserved_quota' => 0,
                        'sold_quota' => 0,
                        'max_per_order' => $ticket['max_per_order'],
                        'start_sales' => $ticket['start_sales'] ?? null,
                        'end_sales' => $ticket['end_sales'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        } catch (Throwable $e) {
            if ($bannerPath) {
                rescue(fn() => Storage::disk($publicDisk)->delete($bannerPath), report: true);
            }

            report($e);

            return back()
                ->withInput()
                ->withErrors([
                    'event' => 'Event gagal disimpan. Periksa data dan konfigurasi database.',
                ]);
        }

        if ($hasForbiddenContent) {
            return redirect()->route('eo.events.index')
                ->with('error', 'Event otomatis ditolak (Rejected) oleh sistem karena terdeteksi kata terlarang: (' . implode(', ', $detectedKeywords) . '). Silakan perbaiki konten melalui menu Edit sebelum mengajukan kembali.');
        }

        return redirect()->route('eo.events.index')
            ->with('success', 'Event berhasil dibuat dan diajukan untuk verifikasi admin!');
    }

    // Daftar event milik EO
    public function index()
    {
        if (!session('eo_login') || !session('eo_user_id')) {
            return redirect()->route('eo.login');
        }

        $events = DB::table('events')
            ->where('user_id', session('eo_user_id'))
            ->orderByDesc('created_at')
            ->get();

        return view('EO.Events.daftar', compact('events'));
    }

    public function submitForReview($id)
    {
        if (!session('eo_login') || !session('eo_user_id')) {
            return redirect()->route('eo.login');
        }

        $event = DB::table('events')
            ->where('id', $id)
            ->where('user_id', session('eo_user_id'))
            ->first();

        if (!$event) {
            return redirect()->route('eo.events.index')
                ->with('error', 'Event tidak ditemukan.');
        }

        if ($event->status !== 'draft') {
            return redirect()->route('eo.events.index')
                ->with('error', 'Hanya event berstatus draft yang dapat diajukan.');
        }

        $tickets = DB::table('ticket_types')
            ->where('event_id', $id)
            ->get();

        if ($tickets->count() < 1) {
            return redirect()->route('eo.events.index')
                ->with('error', 'Tambahkan minimal satu jenis tiket.');
        }

        $detectedKeywords = $this->detectForbiddenKeywords([
            $event->title,
            $event->description,
            $event->venue_name,
            $event->city,
            $event->address,
            ...$tickets->pluck('name')->all(),
        ]);

        if (count($detectedKeywords) > 0) {
            $rejectionReason = 'Ditolak otomatis oleh sistem karena mengandung kata terlarang: ' . implode(', ', $detectedKeywords) . '.';

            DB::table('events')
                ->where('id', $id)
                ->where('user_id', session('eo_user_id'))
                ->where('status', 'draft')
                ->update([
                    'status' => 'rejected',
                    'rejection_reason' => $rejectionReason,
                    'updated_at' => now(),
                ]);

            return redirect()->route('eo.events.index')
                ->with('error', 'Pengajuan gagal. Event otomatis ditolak (Rejected) oleh sistem karena terdeteksi kata terlarang: (' . implode(', ', $detectedKeywords) . ').');
        }

        DB::table('events')
            ->where('id', $id)
            ->where('user_id', session('eo_user_id'))
            ->where('status', 'draft')
            ->update([
                'status' => 'pending',
                'rejection_reason' => null,
                'updated_at' => now(),
            ]);

        return redirect()->route('eo.events.index')
            ->with('success', 'Event berhasil diajukan untuk verifikasi admin.');
    }

    public function edit($id)
    {
        if (!session('eo_login') || !session('eo_user_id')) {
            return redirect()->route('eo.login');
        }

        $userId = session('eo_user_id');

        $event = DB::table('events')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$event) {
            return redirect()->route('eo.events.index')->with('error', 'Event tidak ditemukan.');
        }

        if (!in_array($event->status, ['draft', 'rejected'])) {
            return redirect()->route('eo.events.index')->with('error', 'Event yang sedang diajukan atau dipublikasikan tidak dapat diedit.');
        }

        $categories = DB::table('event_categories')->get();
        $tickets = DB::table('ticket_types')->where('event_id', $id)->get();

        return view('EO.Events.edit', compact('event', 'categories', 'tickets'));
    }

    public function update(Request $request, $id)
    {
        if (!session('eo_login') || !session('eo_user_id')) {
            return redirect()->route('eo.login');
        }

        $userId = session('eo_user_id');

        $event = DB::table('events')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$event || !in_array($event->status, ['draft', 'rejected'])) {
            return redirect()->route('eo.events.index')->with('error', 'Event tidak dapat diperbarui.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:event_categories,id',
            'description' => 'required|string',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'venue_name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'address' => 'required|string',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'tickets' => 'required|array|min:1',
            'tickets.*.name' => 'required|string|max:255',
            'tickets.*.price' => 'required|numeric|min:0',
            'tickets.*.quota' => 'required|integer|min:1',
            'tickets.*.max_per_order' => 'required|integer|min:1',
        ]);

        // Validasi juga saat EO mengedit kuota tiket event.
        $this->validateTicketQuota($validated['tickets']);

        $detectedKeywords = $this->detectForbiddenKeywords([
            $validated['title'],
            $validated['description'],
            $validated['venue_name'],
            $validated['city'],
            $validated['address'],
            ...array_column($validated['tickets'], 'name'),
        ]);

        $hasForbiddenContent = count($detectedKeywords) > 0;

        // Jika masih mengandung kata terlarang -> paksa status 'rejected' (jangan simpan ke 'draft')
        // Jika bersih dan sebelumnya 'rejected' -> kembalikan ke 'draft' untuk diajukan ulang
        $newStatus = $hasForbiddenContent
            ? 'rejected'
            : (($event->status === 'rejected') ? 'draft' : $event->status);

        $rejectionReason = $hasForbiddenContent
            ? 'Ditolak otomatis oleh sistem karena mengandung kata terlarang: ' . implode(', ', $detectedKeywords) . '.'
            : null;

        $publicDisk = config('filesystems.public_disk', 'public');
        $oldBannerPath = $event->banner_image;
        $bannerPath = $oldBannerPath;
        $uploadedBannerPath = null;

        if ($request->hasFile('banner_image')) {
            $uploadedBannerPath = $request->file('banner_image')->store('events', $publicDisk);
            $bannerPath = $uploadedBannerPath;
        }

        try {
            DB::transaction(function () use ($validated, $id, $bannerPath, $newStatus, $rejectionReason) {
                DB::table('events')->where('id', $id)->update([
                    'title' => $validated['title'],
                    'slug' => Str::slug($validated['title']) . '-' . time(),
                    'category_id' => $validated['category_id'],
                    'description' => $validated['description'],
                    'banner_image' => $bannerPath,
                    'venue_name' => $validated['venue_name'],
                    'city' => $validated['city'],
                    'address' => $validated['address'],
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'status' => $newStatus,
                    'rejection_reason' => $rejectionReason,
                    'updated_at' => now(),
                ]);

                // Hapus tiket lama dan masukkan tiket baru yang ter-update
                DB::table('ticket_types')->where('event_id', $id)->delete();

                foreach ($validated['tickets'] as $ticket) {
                    DB::table('ticket_types')->insert([
                        'event_id' => $id,
                        'name' => $ticket['name'],
                        'price' => $ticket['price'],
                        'quota' => $ticket['quota'],
                        'max_per_order' => $ticket['max_per_order'],
                        'start_sales' => $ticket['start_sales'] ?? null,
                        'end_sales' => $ticket['end_sales'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        } catch (Throwable $e) {
            if ($uploadedBannerPath) {
                rescue(fn() => Storage::disk($publicDisk)->delete($uploadedBannerPath), report: true);
            }

            throw $e;
        }

        if ($uploadedBannerPath && $oldBannerPath && $oldBannerPath !== $uploadedBannerPath) {
            rescue(fn() => Storage::disk($publicDisk)->delete($oldBannerPath), report: true);
        }

        if ($hasForbiddenContent) {
            return redirect()->route('eo.events.index')
                ->with('error', 'Perubahan disimpan dengan status Ditolak (Rejected) karena masih terdeteksi kata terlarang: (' . implode(', ', $detectedKeywords) . ').');
        }

        return redirect()->route('eo.events.index')->with('success', 'Event berhasil diperbarui!');
    }

    // Detail event untuk halaman publik
    public function show($slug)
    {
        $event = DB::table('events')
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (!$event) {
            abort(404);
        }

        $category = DB::table('event_categories')
            ->where('id', $event->category_id)
            ->first();

        $tickets = DB::table('ticket_types')
            ->where('event_id', $event->id)
            ->orderBy('price', 'asc')
            ->get();

        $isEventEnded = Carbon::parse($event->end_time ?? $event->start_time)->lte(now());

        return view('detail', compact(
            'event',
            'category',
            'tickets',
            'isEventEnded'
        ));
    }

    public function eoShow($id)
    {
        if (!session('eo_login') || !session('eo_user_id')) {
            return redirect()->route('eo.login');
        }

        $userId = session('eo_user_id');

        $event = DB::table('events')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$event) {
            return redirect()->route('eo.events.index')
                ->with('error', 'Event tidak ditemukan.');
        }

        $category = DB::table('event_categories')
            ->where('id', $event->category_id)
            ->first();

        $tickets = DB::table('ticket_types')
            ->where('event_id', $id)
            ->orderBy('price', 'asc')
            ->get();

        // Gunakan leftJoin agar data tiket tetap tampil meskipun order_item_id bernilai NULL
        $presensi = DB::table('e_tickets')
            ->join('orders', 'e_tickets.order_id', '=', 'orders.id')
            ->leftJoin('order_items', 'e_tickets.order_item_id', '=', 'order_items.id')
            ->leftJoin('ticket_types', 'order_items.ticket_type_id', '=', 'ticket_types.id')
            ->where('orders.event_id', $id)
            ->select(
                'e_tickets.id',
                'e_tickets.ticket_code',
                'e_tickets.status',
                'e_tickets.attendee_name',
                'e_tickets.attendee_email',
                'e_tickets.checked_in_at',
                DB::raw("COALESCE(ticket_types.name, '-') as ticket_type_name")
            )
            ->orderByRaw("CASE WHEN e_tickets.status = 'used' THEN 1 ELSE 2 END")
            ->orderByDesc('e_tickets.checked_in_at')
            ->get();

        return view('EO.Events.detail', compact('event', 'category', 'tickets', 'presensi'));
    }

    private function validateTicketQuota(array $tickets): void
    {
        $totalQuotaInput = array_sum(array_column($tickets, 'quota'));

        // Atur melalui config/events.php; 10000 digunakan jika konfigurasi belum tersedia.
        $maxVenueCapacity = (int) config('events.max_venue_capacity', 10000);

        if ($totalQuotaInput > $maxVenueCapacity) {
            throw ValidationException::withMessages([
                'tickets' => [
                    "Total kuota tiket ({$totalQuotaInput}) melebihi kapasitas maksimum event ({$maxVenueCapacity}).",
                ],
            ]);
        }
    }
    private function detectForbiddenKeywords(array $texts): array
    {
        $defaultKeywords = [
            'judi',
            'sara',
            'kekerasan',
            'narkoba',
            'pornografi',
            'radikalisme',
            'sabung ayam',
            'tarung bebas',
            'ponzi',
            'jancok',
            'patek',
            'kontol',
        ];

        // Bisa dipindahkan ke config/events.php pada key 'forbidden_keywords' agar mudah dikelola
        $forbiddenKeywords = config('events.forbidden_keywords', $defaultKeywords);

        $combined = implode(' ', array_filter($texts, fn($value) => is_string($value) && $value !== ''));
        $textToScan = Str::lower(preg_replace('/\s+/', ' ', $combined) ?? $combined);

        $detected = [];
        foreach ($forbiddenKeywords as $word) {
            $normalizedWord = Str::lower(trim($word));
            if ($normalizedWord === '') {
                continue;
            }

            // Batas huruf agar 'sara' tidak salah mendeteksi kata seperti 'saran' atau 'sarana'
            $pattern = '/(?<!\p{L})' . preg_quote($normalizedWord, '/') . '(?!\p{L})/u';
            if (preg_match($pattern, $textToScan)) {
                $detected[] = $word;
            }
        }

        return array_values(array_unique($detected));
    }
}
