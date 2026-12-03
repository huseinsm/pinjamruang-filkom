<?php

namespace App\Models;

use App\Support\Sesi;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Booking extends Model
{
    public const STATUS_LABEL = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    private const HARI = ['Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab', 'Sun' => 'Min'];

    private const BULAN = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    protected $fillable = [
        'user_id', 'room_id', 'tanggal', 'sesi', 'keperluan', 'status',
        'nama_peminjam', 'kontak_peminjam',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public static function kelompokkan(Collection $rows): Collection
    {
        return $rows->groupBy(fn (self $b) => $b->grup ?: 'id-'.$b->id)
            ->map(function (Collection $grup) {
                $pertama = $grup->sortBy('sesi')->first();
                $pertama->daftar_sesi = $grup->pluck('sesi')->map(fn ($n) => (int) $n)->sort()->values();
                $pertama->label_sesi = Sesi::ringkas($pertama->daftar_sesi);

                return $pertama;
            })
            ->values();
    }

    public static function tanggalPanjang(CarbonInterface $tanggal): string
    {
        return self::HARI[$tanggal->format('D')].', '.self::tanggalPendek($tanggal).' '.$tanggal->format('Y');
    }

    public static function tanggalPendek(CarbonInterface $tanggal): string
    {
        return $tanggal->format('j').' '.self::BULAN[$tanggal->month];
    }

    public function getTanggalLabelAttribute(): string
    {
        return self::tanggalPanjang($this->tanggal);
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS_LABEL[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getJamSesiAttribute(): string
    {
        $s = config('sesi')[$this->sesi] ?? null;

        return $s ? "{$s['mulai']} – {$s['selesai']}" : '-';
    }

    public function getIsManualAttribute(): bool
    {
        return $this->nama_peminjam !== null;
    }

    public function getNamaPemohonAttribute(): string
    {
        return $this->nama_peminjam ?? $this->user->name;
    }

    public function getInisialPemohonAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama_pemohon)) ?: [];

        return strtoupper(collect($kata)->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode(''));
    }
}
