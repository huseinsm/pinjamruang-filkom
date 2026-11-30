<?php

namespace App\Support;

// Label ringkas untuk satu atau beberapa sesi dalam satu pengajuan.
// [3]       -> "Sesi 3 · 09.00–10.00"
// [3, 4, 5] -> "Sesi 3–5 · 09.00–12.00"
// [3, 5]    -> "Sesi 3, 5 · 09.00–10.00, 11.00–12.00"
class Sesi
{
    public static function ringkas(iterable $nomor): string
    {
        $daftar = collect($nomor)->map(fn ($n) => (int) $n)->unique()->sort()->values();
        $sesi = config('sesi');

        if ($daftar->isEmpty()) {
            return '-';
        }

        $jam = fn (int $n) => ($sesi[$n]['mulai'] ?? '?').'–'.($sesi[$n]['selesai'] ?? '?');
        $awal = $daftar->first();
        $akhir = $daftar->last();

        if ($daftar->count() === 1) {
            return "Sesi {$awal} · ".$jam($awal);
        }

        if ($akhir - $awal + 1 === $daftar->count()) {
            return "Sesi {$awal}–{$akhir} · ".($sesi[$awal]['mulai'] ?? '?').'–'.($sesi[$akhir]['selesai'] ?? '?');
        }

        return 'Sesi '.$daftar->implode(', ').' · '.$daftar->map($jam)->implode(', ');
    }
}
