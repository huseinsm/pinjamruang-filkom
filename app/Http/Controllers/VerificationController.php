<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Support\Sesi;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VerificationController extends Controller
{
    public function dashboard()
    {
        $now = now();

        // Sesuai Figma: menunggu (total), disetujui hari ini, ditolak minggu ini, total ruangan
        $stats = [
            'pending'  => Booking::where('status', 'pending')->count(),
            'approved' => Booking::where('status', 'approved')->whereDate('updated_at', $now->toDateString())->count(),
            'rejected' => Booking::where('status', 'rejected')
                ->whereBetween('updated_at', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()])->count(),
            'rooms'    => Room::count(),
            'gedung'   => Room::distinct()->count('gedung'),
        ];

        // Antrean: pengajuan yang masih menunggu, jadwal terdekat lebih dulu
        $queue = $this->kelompokkan(
            Booking::with('user', 'room')->where('status', 'pending')
                ->orderBy('tanggal')->orderBy('sesi')->limit(60)->get()
        )->take(8);

        return view('admin.dashboard', compact('stats', 'queue', 'now'));
    }

    public function index(Request $request)
    {
        $tab = $request->query('status', 'menunggu');
        if (! in_array($tab, ['menunggu', 'disetujui', 'ditolak', 'semua'])) {
            $tab = 'menunggu';
        }

        $search = trim((string) $request->query('q', ''));

        $query = Booking::with('user', 'room');

        if ($tab !== 'semua') {
            $query->where('status', $this->mapStatus($tab));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                  ->orWhere('nama_peminjam', 'like', "%{$search}%")
                  ->orWhereHas('room', function ($r) use ($search) {
                      $s = trim($search);
                      if (preg_match('/^(\D+?)\s*(\d+)\.(\d+)$/', $s, $m)) {
                          $r->where('gedung', $m[1])
                            ->where('lantai', (int) $m[2])
                            ->where('ruangan', (int) $m[3]);
                      } else {
                          $r->where('gedung', 'like', "%{$s}%");
                      }
                  });
            });
        }

        // Tab Menunggu: jadwal terdekat dulu (antrean). Tab lain: terbaru dulu.
        if ($tab === 'menunggu') {
            $query->orderBy('tanggal')->orderBy('sesi')->orderBy('created_at');
        } else {
            $query->orderBy('tanggal', 'desc')->orderBy('sesi');
        }

        // Satu pengajuan bisa berisi beberapa sesi (baris dengan grup sama) -> satu baris di tabel
        $grup = $this->kelompokkan($query->get());
        $page = LengthAwarePaginator::resolveCurrentPage();
        $bookings = new LengthAwarePaginator(
            $grup->forPage($page, 8)->values(), $grup->count(), 8, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Jumlah pengajuan menunggu per slot (ruangan + tanggal + sesi) untuk penanda bentrok
        // ("2 pengajuan di slot ini"); untuk pengajuan beberapa sesi dipakai nilai terbesar.
        $slotPending = Booking::where('status', 'pending')
            ->whereIn('room_id', $bookings->getCollection()->pluck('room_id')->unique())
            ->selectRaw('room_id, tanggal, sesi, count(*) as total')
            ->groupBy('room_id', 'tanggal', 'sesi')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->room_id.'|'.substr((string) $r->tanggal, 0, 10).'|'.$r->sesi => (int) $r->total]);
        foreach ($bookings as $b) {
            $b->bentrok = $b->daftar_sesi
                ->map(fn ($n) => $slotPending[$b->room_id.'|'.$b->tanggal->toDateString().'|'.$n] ?? 0)
                ->max();
        }

        $semua = $this->kelompokkan(Booking::get())
            ->countBy('status');
        $counts = [
            'menunggu'  => (int) ($semua['pending'] ?? 0),
            'disetujui' => (int) ($semua['approved'] ?? 0),
            'ditolak'   => (int) ($semua['rejected'] ?? 0),
            'semua'     => (int) $semua->sum(),
        ];

        $rooms = Room::orderBy('gedung')->orderBy('lantai')->orderBy('ruangan')
            ->get(['id', 'gedung', 'lantai', 'ruangan', 'kapasitas']);

        return view('admin.verifikasi.index', compact('bookings', 'tab', 'search', 'counts', 'rooms'));
    }

    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $rows = $this->satuPengajuan($booking);
        $ids = $rows->pluck('id')->all();

        if ($data['status'] === 'approved') {
            return DB::transaction(function () use ($booking, $rows, $ids) {
                $bentrok = $rows->filter(fn ($b) => $this->slotTerpakai($b->room_id, $b->tanggal, (int) $b->sesi, $ids));
                if ($bentrok->isNotEmpty()) {
                    return back()->with('error', 'Sesi '.$bentrok->pluck('sesi')->sort()->implode(', ').' di ruangan ini sudah dipakai pengajuan lain yang disetujui, jadi pengajuan ini tidak bisa disetujui.');
                }

                foreach ($rows as $b) {
                    $this->tolakPendingLain($b->room_id, $b->tanggal, (int) $b->sesi, $ids);
                }
                Booking::whereIn('id', $ids)->update(['status' => 'approved']);

                return back()->with('success', "Pengajuan atas nama {$booking->nama_pemohon} berhasil disetujui.");
            });
        }

        Booking::whereIn('id', $ids)->update(['status' => 'rejected']);

        return back()->with('success', "Pengajuan atas nama {$booking->nama_pemohon} berhasil ditolak.");
    }

    public function storeManual(Request $request)
    {
        $data = $request->validate([
            'gedung'          => ['required', 'string'],
            'lantai'          => ['required', 'integer', 'min:1'],
            'ruangan'         => ['required', 'integer', 'min:1'],
            'tanggal'         => ['required', 'date', 'after_or_equal:today'],
            'sesi'            => ['required', 'array', 'min:1'],
            'sesi.*'          => ['integer', 'distinct', Rule::in(array_keys(config('sesi')))],
            'nama_peminjam'   => ['required', 'string', 'max:100'],
            'kontak_peminjam' => ['nullable', 'string', 'max:100'],
            'keperluan'       => ['required', 'string', 'max:255'],
        ]);

        $room = Room::where('gedung', $data['gedung'])
            ->where('lantai', (int) $data['lantai'])
            ->where('ruangan', (int) $data['ruangan'])
            ->first();

        if (! $room) {
            return back()->withErrors([
                'ruangan' => "Ruangan {$data['gedung']} {$data['lantai']}.{$data['ruangan']} tidak ditemukan.",
            ])->withInput();
        }

        $daftarSesi = collect($data['sesi'])->map(fn ($n) => (int) $n)->sort()->values();

        return DB::transaction(function () use ($data, $room, $daftarSesi) {
            $terpakai = $daftarSesi->filter(fn ($n) => $this->slotTerpakai($room->id, $data['tanggal'], $n));
            if ($terpakai->isNotEmpty()) {
                return back()->withErrors(['sesi' => 'Sesi '.$terpakai->implode(', ').' sudah terpakai. Pilih sesi atau ruangan lain.'])->withInput();
            }

            // Kolom grup ditambahkan oleh fitur Pengajuan (beberapa sesi per pengajuan)
            $grup = Schema::hasColumn('bookings', 'grup') ? (string) Str::uuid() : null;
            $ids = [];
            foreach ($daftarSesi as $n) {
                $booking = new Booking([
                    'user_id'         => auth()->id(),
                    'room_id'         => $room->id,
                    'tanggal'         => $data['tanggal'],
                    'sesi'            => $n,
                    'keperluan'       => $data['keperluan'],
                    'status'          => 'approved',
                    'nama_peminjam'   => $data['nama_peminjam'],
                    'kontak_peminjam' => $data['kontak_peminjam'] ?? null,
                ]);
                if ($grup) {
                    $booking->grup = $grup;
                }
                $booking->save();
                $ids[] = $booking->id;
            }

            foreach ($daftarSesi as $n) {
                $this->tolakPendingLain($room->id, $data['tanggal'], $n, $ids);
            }

            return redirect()->route('admin.verifications.index', ['status' => 'disetujui'])
                ->with('success', "Slot {$room->kode} ".Sesi::ringkas($daftarSesi).' ('.$this->tanggalIndo($booking->tanggal).") ditandai terpakai untuk {$data['nama_peminjam']}.");
        });
    }

    public function usedSessions(Request $request)
    {
        $room = Room::where('gedung', $request->query('gedung'))
            ->where('lantai', (int) $request->query('lantai'))
            ->where('ruangan', (int) $request->query('ruangan'))
            ->first();

        if (! $room) {
            return response()->json(['ditemukan' => false, 'nama' => null, 'kapasitas' => null, 'terpakai' => []]);
        }

        $terpakai = [];
        $tanggal = $request->query('tanggal');
        if ($tanggal && strtotime($tanggal) !== false) {
            $terpakai = Booking::where('room_id', $room->id)
                ->whereDate('tanggal', $tanggal)
                ->where('status', 'approved')
                ->orderBy('sesi')
                ->pluck('sesi')
                ->map(fn ($s) => (int) $s)
                ->values()
                ->all();
        }

        return response()->json([
            'ditemukan' => true,
            'nama'      => $room->kode,
            'kapasitas' => (int) $room->kapasitas,
            'terpakai'  => $terpakai,
        ]);
    }

    private function slotTerpakai(int $roomId, $tanggal, int $sesi, array $kecuali = []): bool
    {
        return Booking::where('room_id', $roomId)
            ->whereDate('tanggal', $tanggal)
            ->where('sesi', $sesi)
            ->where('status', 'approved')
            ->when($kecuali, fn ($q) => $q->whereNotIn('id', $kecuali))
            ->exists();
    }

    // Tolak pengajuan lain yang masih menunggu di slot ini, termasuk semua sesi lain dalam pengajuan tersebut
    private function tolakPendingLain(int $roomId, $tanggal, int $sesi, array $kecuali): void
    {
        $lain = Booking::where('room_id', $roomId)
            ->whereDate('tanggal', $tanggal)
            ->where('sesi', $sesi)
            ->where('status', 'pending')
            ->whereNotIn('id', $kecuali)
            ->get();

        foreach ($lain as $b) {
            Booking::whereIn('id', $this->satuPengajuan($b)->pluck('id'))
                ->where('status', 'pending')
                ->update(['status' => 'rejected']);
        }
    }

    // Semua baris booking dalam satu pengajuan (grup sama), atau baris itu sendiri
    // Hapus satu pengajuan (semua sesi dalam grupnya) secara permanen
    public function destroy(Booking $booking)
    {
        $nama = $booking->nama_pemohon;
        $this->hapus($this->satuPengajuan($booking));

        return back()->with('success', "Pengajuan atas nama {$nama} berhasil dihapus.");
    }

    // Hapus semua pengajuan dengan status disetujui atau ditolak
    public function destroyStatus(string $status)
    {
        $rows = Booking::where('status', $this->mapStatus($status))->get();
        $jumlah = $this->kelompokkan($rows)->count();
        $this->hapus($rows);

        return redirect()->route('admin.verifications.index', ['status' => $status])
            ->with('success', "{$jumlah} pengajuan {$status} berhasil dihapus.");
    }

    // Hapus baris booking beserta file surat yang tidak dipakai pengajuan lain
    private function hapus(Collection $rows): void
    {
        $surat = $rows->pluck('surat_path')->filter()->unique();

        DB::transaction(fn () => Booking::whereIn('id', $rows->pluck('id'))->delete());

        foreach ($surat as $path) {
            if (! Booking::where('surat_path', $path)->exists()) {
                Storage::disk('local')->delete($path);
            }
        }
    }

    private function satuPengajuan(Booking $booking): Collection
    {
        return $booking->grup
            ? Booking::where('grup', $booking->grup)->get()
            : collect([$booking]);
    }

    // Gabungkan baris satu pengajuan menjadi satu model untuk tampilan (sesi diringkas)
    private function kelompokkan(Collection $rows): Collection
    {
        return $rows->groupBy(fn (Booking $b) => $b->grup ?: 'id-'.$b->id)
            ->map(function (Collection $g) {
                $first = $g->sortBy('sesi')->first();
                $first->daftar_sesi = $g->pluck('sesi')->map(fn ($n) => (int) $n)->sort()->values();
                $first->label_sesi = Sesi::ringkas($first->daftar_sesi);

                return $first;
            })
            ->values();
    }

    private function mapStatus(string $tab): string
    {
        return ['menunggu' => 'pending', 'disetujui' => 'approved', 'ditolak' => 'rejected'][$tab];
    }

    private function tanggalIndo($tanggal): string
    {
        $hari  = ['Mon'=>'Sen','Tue'=>'Sel','Wed'=>'Rab','Thu'=>'Kam','Fri'=>'Jum','Sat'=>'Sab','Sun'=>'Min'];
        $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        return $hari[$tanggal->format('D')] . ', ' . $tanggal->format('j') . ' ' . $bulan[$tanggal->month] . ' ' . $tanggal->format('Y');
    }
}