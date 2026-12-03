<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LAMA_KE_BARU = [1 => 1, 2 => 3, 3 => 6, 4 => 9];

    public function up(): void
    {
        $this->petakan(self::LAMA_KE_BARU);
    }

    public function down(): void
    {
        $baruKeLama = [1 => 1, 2 => 1, 3 => 2, 4 => 2, 5 => 2, 6 => 3, 7 => 3, 8 => 3, 9 => 4, 10 => 4, 11 => 4];
        $this->petakan($baruKeLama);
    }

    private function petakan(array $peta): void
    {
        $case = collect($peta)->map(fn ($baru, $lama) => "WHEN {$lama} THEN {$baru}")->implode(' ');
        DB::table('bookings')->whereIn('sesi', array_keys($peta))
            ->update(['sesi' => DB::raw("CASE sesi {$case} END")]);
    }
};
