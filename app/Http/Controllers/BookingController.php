<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class BookingController extends Controller
{
    private const STATUSES = ['pending', 'approved', 'rejected'];

    private const SURAT_MAX_KB = 2048;

    public function home(): View
    {
        $user = auth()->user();
        $now = now('Asia/Jakarta');

        $latest = Booking::kelompokkan(
            Booking::with('room')->where('user_id', $user->id)->latest()->limit(40)->get()
        )->take(5);

        $nextFirst = Booking::with('room')
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('tanggal', '>=', $now->toDateString())
            ->orderBy('tanggal')
            ->orderBy('sesi')
            ->first();

        $next = $nextFirst ? Booking::kelompokkan(
            $nextFirst->grup
                ? Booking::with('room')->where('grup', $nextFirst->grup)->where('status', 'approved')->get()
                : collect([$nextFirst])
        )->first() : null;

        $hour = (int) $now->format('G');
        $greeting = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return view('bookings.home', [
            'greeting' => $greeting,
            'today' => $now,
            'latest' => $latest,
            'next' => $next,
        ]);
    }

    public function create(Request $request): View
    {
        $today = now('Asia/Jakarta')->toDateString();

        $rooms = Room::orderBy('gedung')->orderBy('lantai')->orderBy('ruangan')
            ->get(['id', 'gedung', 'lantai', 'ruangan', 'kapasitas'])
            ->map(fn (Room $r) => [
                'id' => $r->id,
                'nama' => $r->nama,
                'gedung' => $r->gedung,
                'lantai' => (int) $r->lantai,
                'ruangan' => (int) $r->ruangan,
                'kapasitas' => (int) $r->kapasitas,
            ]);

        $taken = [];
        Booking::where('status', 'approved')
            ->whereDate('tanggal', '>=', $today)
            ->get(['room_id', 'tanggal', 'sesi'])
            ->each(function ($b) use (&$taken) {
                $taken[$b->room_id][$b->tanggal->toDateString()][] = (int) $b->sesi;
            });

        $tanggalQuery = (string) $request->query('tanggal');
        $prefill = [
            'room_id' => $request->query('room_id'),
            'tanggal' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalQuery) && $tanggalQuery >= $today ? $tanggalQuery : $today,
            'sesi' => array_values(array_filter((array) $request->query('sesi'), 'is_numeric')),
        ];

        return view('bookings.create', [
            'rooms' => $rooms,
            'taken' => $taken,
            'sesi' => config('sesi'),
            'today' => $today,
            'prefill' => $prefill,
            'jamSekarang' => now('Asia/Jakarta')->format('H.i'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $today = now('Asia/Jakarta')->toDateString();

        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'tanggal' => ['required', 'date', 'after_or_equal:'.$today],
            'sesi' => ['required', 'array', 'min:1'],
            'sesi.*' => ['integer', 'distinct', 'in:'.implode(',', array_keys(config('sesi')))],
            'keperluan' => ['required', 'string', 'max:255'],
            'surat' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:'.self::SURAT_MAX_KB],
        ], [
            'room_id.required' => 'Pilih ruangan terlebih dahulu.',
            'room_id.exists' => 'Ruangan yang dipilih tidak ditemukan.',
            'tanggal.required' => 'Tanggal peminjaman wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal peminjaman tidak boleh di masa lalu.',
            'sesi.required' => 'Pilih minimal satu sesi.',
            'sesi.array' => 'Pilih minimal satu sesi.',
            'sesi.min' => 'Pilih minimal satu sesi.',
            'sesi.*.in' => 'Sesi yang dipilih tidak valid.',
            'sesi.*.distinct' => 'Sesi yang dipilih tidak boleh dobel.',
            'keperluan.required' => 'Keperluan kegiatan wajib diisi.',
            'keperluan.max' => 'Keperluan maksimal 255 karakter.',
            'surat.required' => 'Unggah surat permohonan peminjaman.',
            'surat.file' => 'Surat gagal diunggah, coba lagi.',
            'surat.uploaded' => 'Surat gagal diunggah, coba lagi.',
            'surat.mimes' => 'Surat harus berformat PDF, DOC, atau DOCX.',
            'surat.max' => 'Ukuran surat maksimal 2 MB.',
        ]);

        $daftarSesi = collect($data['sesi'])->map(fn ($n) => (int) $n)->sort()->values();
        $label = fn (Collection $n) => 'Sesi '.$n->implode(', ');

        $lewat = $daftarSesi->filter(function (int $n) use ($data) {
            $selesai = str_replace('.', ':', config('sesi')[$n]['selesai']);

            return Carbon::parse($data['tanggal'].' '.$selesai, 'Asia/Jakarta')->lt(now('Asia/Jakarta'));
        });
        if ($lewat->isNotEmpty()) {
            return back()->withInput()
                ->withErrors(['sesi' => $label($lewat).' sudah lewat. Pilih sesi atau tanggal lain.']);
        }

        $slot = fn () => Booking::where('room_id', $data['room_id'])
            ->whereDate('tanggal', $data['tanggal'])
            ->whereIn('sesi', $daftarSesi);

        $duplikat = $slot()->where('user_id', auth()->id())->where('status', 'pending')->pluck('sesi')->sort()->values();
        if ($duplikat->isNotEmpty()) {
            return back()->withInput()
                ->withErrors(['sesi' => 'Kamu sudah mengajukan '.$label($duplikat).' di ruangan ini, tunggu verifikasi admin.']);
        }

        $terpakai = $slot()->where('status', 'approved')->pluck('sesi')->sort()->values();
        if ($terpakai->isNotEmpty()) {
            return back()->withInput()
                ->withErrors(['sesi' => $label($terpakai).' sudah disetujui untuk kegiatan lain. Pilih sesi atau ruangan lain.']);
        }

        $file = $request->file('surat');
        $suratPath = $file->store('surat', 'local');
        $suratNama = Str::limit($file->getClientOriginalName(), 200, '');
        $grup = (string) Str::uuid();

        foreach ($daftarSesi as $n) {
            $booking = new Booking([
                'user_id' => auth()->id(),
                'room_id' => $data['room_id'],
                'tanggal' => $data['tanggal'],
                'sesi' => $n,
                'keperluan' => $data['keperluan'],
                'status' => 'pending',
            ]);
            $booking->grup = $grup;
            $booking->surat_path = $suratPath;
            $booking->surat_nama = $suratNama;
            $booking->save();
        }

        return redirect()->route('bookings.index')
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu persetujuan admin.');
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');
        if (! in_array($status, self::STATUSES, true)) {
            $status = null;
        }

        $semua = Booking::kelompokkan(
            Booking::with('room')->where('user_id', auth()->id())->latest()->orderBy('sesi')->get()
        );
        $counts = $semua->countBy('status');

        $terfilter = $semua->when($status, fn ($c) => $c->where('status', $status))->values();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $bookings = new LengthAwarePaginator(
            $terfilter->forPage($page, 10)->values(), $terfilter->count(), 10, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('bookings.index', [
            'bookings' => $bookings,
            'status' => $status,
            'counts' => [
                'all' => $semua->count(),
                'pending' => (int) ($counts['pending'] ?? 0),
                'approved' => (int) ($counts['approved'] ?? 0),
                'rejected' => (int) ($counts['rejected'] ?? 0),
            ],
        ]);
    }

    public function surat(Booking $booking): StreamedResponse
    {
        $user = auth()->user();
        abort_unless($user->isAdmin() || $booking->user_id === $user->id, 403);
        abort_unless($booking->surat_path && Storage::disk('local')->exists($booking->surat_path), 404);

        $nama = $booking->surat_nama ?: basename($booking->surat_path);
        $disk = Storage::disk('local');

        return str_ends_with(strtolower($booking->surat_path), '.pdf')
            ? $disk->response($booking->surat_path, $nama)
            : $disk->download($booking->surat_path, $nama);
    }
}
