<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Satu pengajuan bisa berisi beberapa sesi: tiap sesi satu baris booking dengan kode grup yang sama.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->uuid('grup')->nullable()->after('user_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['grup']);
            $table->dropColumn('grup');
        });
    }
};
