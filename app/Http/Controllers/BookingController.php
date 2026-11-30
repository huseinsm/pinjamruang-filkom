<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

// Beranda user, Ajukan, Pengajuan Saya — Reno (RS)
class BookingController extends Controller
{
    private const STATUSES = ['pending', 'approved', 'rejected'];

    private const SURAT_MAX_KB = 2048; // 2 MB

    // Beranda User: pengajuan terbaru + jadwal berikutnya yang sudah disetujui
    public function home(): View|RedirectResponse
    {
        if ($redirect = $this->tolakAdmin()) {
            return $redirect;
        }

        $user = auth()->user();
        $now = now('Asia/Jakarta');

        $latest = Booking::with('room')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        $next = Booking::with('room')
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('tanggal', '>=', $now->toDateString())
            ->orderBy('tanggal')
            ->orderBy('sesi')
            ->first();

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

    // Formulir Ajukan Peminjaman
    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->tolakAdmin()) {
            return $redirect;
        }

        $today = now('Asia/Jakarta')->toDateString();

        // 'nama' bukan kolom database (accessor di model Room, contoh "F 3.1"),
        // jadi diambil lewat $room->nama setelah data dimuat.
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

        // Slot yang sudah disetujui: [room_id => [tanggal => [sesi, ...]]]
        $taken = [];
        Booking::where('status', 'approved')
            ->whereDate('tanggal', '>=', $today)
            ->get(['room_id', 'tanggal', 'sesi'])
            ->each(function ($b) use (&$taken) {
                $taken[$b->room_id][$b->tanggal->toDateString()][] = (int) $b->sesi;
            });

        // Isian awal dari tautan sel "Tersedia" di Jadwal Ruangan:
        // /pengajuan/buat?room_id=..&tanggal=..&sesi=..
        $tanggalQuery = (string) $request->query('tanggal');
        $prefill = [
            'room_id' => $request->query('room_id'),
            'tanggal' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalQuery) && $tanggalQuery >= $today ? $tanggalQuery : $today,
            'sesi' => $request->query('sesi'),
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

    // Simpan pengajuan dengan status awal pending
    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->tolakAdmin()) {
            return $redirect;
        }

        $today = now('Asia/Jakarta')->toDateString();

        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'tanggal' => ['required', 'date', 'after_or_equal:'.$today],
            'sesi' => ['required', 'integer', 'in:'.implode(',', array_keys(config('sesi')))],
            'keperluan' => ['required', 'string', 'max:255'],
            // Surat permohonan (templat: public/templates/contoh-templat-surat-peminjaman-ruangan.docx)
            'surat' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:'.self::SURAT_MAX_KB],
        ], [
            'room_id.required' => 'Pilih ruangan terlebih dahulu.',
            'room_id.exists' => 'Ruangan yang dipilih tidak ditemukan.',
            'tanggal.required' => 'Tanggal peminjaman wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal peminjaman tidak boleh di masa lalu.',
            'sesi.required' => 'Pilih salah satu sesi.',
            'sesi.in' => 'Sesi yang dipilih tidak valid.',
            'keperluan.required' => 'Keperluan kegiatan wajib diisi.',
            'keperluan.max' => 'Keperluan maksimal 255 karakter.',
            'surat.required' => 'Unggah surat permohonan peminjaman.',
            'surat.file' => 'Surat gagal diunggah, coba lagi.',
            'surat.uploaded' => 'Surat gagal diunggah, coba lagi.',
            'surat.mimes' => 'Surat harus berformat PDF, DOC, atau DOCX.',
            'surat.max' => 'Ukuran surat maksimal 2 MB.',
        ]);

        // Sesi hari ini yang jamnya sudah lewat tidak bisa diajukan (di Jadwal tampil "Lewat")
        $selesai = config('sesi')[$data['sesi']]['selesai'];
        $akhirSesi = Carbon::parse($data['tanggal'].' '.str_replace('.', ':', $selesai), 'Asia/Jakarta');
        if ($akhirSesi->lt(now('Asia/Jakarta'))) {
            return back()
                ->withInput()
                ->withErrors(['sesi' => 'Sesi ini sudah lewat. Pilih sesi atau tanggal lain.']);
        }

        // User yang sama tidak perlu mengajukan slot yang sama dua kali selama masih menunggu
        $duplikat = Booking::where('user_id', auth()->id())
            ->where('room_id', $data['room_id'])
            ->whereDate('tanggal', $data['tanggal'])
            ->where('sesi', $data['sesi'])
            ->where('status', 'pending')
            ->exists();

        if ($duplikat) {
            return back()
                ->withInput()
                ->withErrors(['sesi' => 'Kamu sudah mengajukan ruangan dan sesi ini, tunggu verifikasi admin.']);
        }

        // Sesi yang sudah disetujui untuk kegiatan lain tidak boleh diajukan lagi
        $taken = Booking::where('room_id', $data['room_id'])
            ->whereDate('tanggal', $data['tanggal'])
            ->where('sesi', $data['sesi'])
            ->where('status', 'approved')
            ->exists();

        if ($taken) {
            return back()
                ->withInput()
                ->withErrors(['sesi' => 'Sesi ini sudah disetujui untuk kegiatan lain. Pilih sesi atau ruangan lain.']);
        }

        $booking = new Booking([
            'user_id' => auth()->id(),
            'room_id' => $data['room_id'],
            'tanggal' => $data['tanggal'],
            'sesi' => $data['sesi'],
            'keperluan' => $data['keperluan'],
            'status' => 'pending',
        ]);

        // Simpan di disk privat dengan nama acak; nama asli hanya untuk ditampilkan/diunduh
        $file = $request->file('surat');
        $booking->surat_path = $file->store('surat', 'local');
        $booking->surat_nama = Str::limit($file->getClientOriginalName(), 200, '');
        $booking->save();

        return redirect()->route('bookings.index')
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu persetujuan admin.');
    }

    // Pengajuan Saya: riwayat milik user yang sedang login
    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->tolakAdmin()) {
            return $redirect;
        }

        $status = $request->query('status');
        if (! in_array($status, self::STATUSES, true)) {
            $status = null;
        }

        $mine = Booking::where('user_id', auth()->id());

        $counts = (clone $mine)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $bookings = (clone $mine)
            ->with('room')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('bookings.index', [
            'bookings' => $bookings,
            'status' => $status,
            'counts' => [
                'all' => $counts->sum(),
                'pending' => (int) ($counts['pending'] ?? 0),
                'approved' => (int) ($counts['approved'] ?? 0),
                'rejected' => (int) ($counts['rejected'] ?? 0),
            ],
        ]);
    }

    // Buka surat permohonan: hanya pemilik pengajuan dan admin.
    // PDF tampil langsung di browser, DOC/DOCX diunduh.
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

    // Halaman pengajuan khusus pengguna. Admin diarahkan ke panelnya
    // (peminjaman oleh admin dicatat lewat "Catat Peminjaman Manual").
    private function tolakAdmin(): ?RedirectResponse
    {
        $user = auth()->user();

        return $user->isAdmin() ? redirect(AuthController::homeFor($user)) : null;
    }
}
