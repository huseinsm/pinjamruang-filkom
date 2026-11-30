<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Surat permohonan peminjaman yang diunggah mahasiswa saat mengajukan.
// File disimpan di disk privat (storage/app/private/surat), bukan folder public,
// dan hanya bisa dibuka oleh pemilik pengajuan dan admin lewat route /pengajuan/{booking}/surat.
// Nullable karena peminjaman yang dicatat manual oleh admin tidak punya surat unggahan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('surat_path')->nullable()->after('keperluan');
            $table->string('surat_nama')->nullable()->after('surat_path'); // nama file asli
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['surat_path', 'surat_nama']);
        });
    }
};
