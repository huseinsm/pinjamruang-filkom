<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = ['gedung', 'lantai', 'ruangan', 'kapasitas'];

    protected function casts(): array
    {
        return ['lantai' => 'integer', 'ruangan' => 'integer', 'kapasitas' => 'integer'];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getKodeAttribute(): string
    {
        return "{$this->gedung} {$this->lantai}.{$this->ruangan}";
    }

    public function getNamaAttribute(): string
    {
        return $this->kode;
    }
}
