<?php

namespace App\Support;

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
