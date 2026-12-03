<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('gedung', 30);
            $table->unsignedTinyInteger('lantai');
            $table->string('ruangan', 10);
            $table->unsignedInteger('kapasitas');
            $table->timestamps();

            $table->unique(['gedung', 'ruangan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
