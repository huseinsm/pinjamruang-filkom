<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Sesi berubah dari 4 blok (07.00–09.30, 09.30–12.00, 12.50–15.20, 15.30–18.00)
// menjadi 11 sesi per jam (07.00–08.00 … 17.00–18.00), lihat config/sesi.php.
// Kolom bookings.sesi (unsignedTinyInteger) sudah cukup untuk 1–11, jadi hanya data lama yang dipetakan
// ke sesi per jam yang memuat jam mulainya: 1→1 (07.00), 2→3 (09.00), 3→6 (12.00), 4→9 (15.00).
return new class extends Migration
{
    private const LAMA_KE_BARU = [1 => 1, 2 => 3, 3 => 6, 4 => 9];

    public function up(): void
    {
        $this->petakan(self::LAMA_KE_BARU);
    }

    public function down(): void
    {
        // Sesi per jam lain dikembalikan ke blok lama yang memuat jamnya.
        $baruKeLama = [1 => 1, 2 => 1, 3 => 2, 4 => 2, 5 => 2, 6 => 3, 7 => 3, 8 => 3, 9 => 4, 10 => 4, 11 => 4];
        $this->petakan($baruKeLama);
    }

    private function petakan(array $peta): void
    {
        // Satu UPDATE dengan CASE agar nilai yang sudah dipetakan tidak terpetakan dua kali.
        $case = collect($peta)->map(fn ($baru, $lama) => "WHEN {$lama} THEN {$baru}")->implode(' ');
        DB::table('bookings')->whereIn('sesi', array_keys($peta))
            ->update(['sesi' => DB::raw("CASE sesi {$case} END")]);
    }
};
