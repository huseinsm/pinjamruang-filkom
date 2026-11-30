<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Sesi peminjaman per jam: 07.00–18.00 = 11 sesi (config/sesi.php)
class SesiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ada_sebelas_sesi_per_jam_dari_jam_tujuh_sampai_enam_sore(): void
    {
        $sesi = config('sesi');

        $this->assertCount(11, $sesi);
        $this->assertSame(range(1, 11), array_keys($sesi));
        $this->assertSame(['mulai' => '07.00', 'selesai' => '08.00'], $sesi[1]);
        $this->assertSame(['mulai' => '17.00', 'selesai' => '18.00'], $sesi[11]);

        foreach ($sesi as $no => $s) {
            if ($no > 1) {
                $this->assertSame($sesi[$no - 1]['selesai'], $s['mulai'], "Sesi {$no} harus menyambung dari sesi sebelumnya");
            }
        }
    }

    public function test_jadwal_menampilkan_semua_sesi(): void
    {
        $user = new User(['name' => 'Alya Putri', 'email' => 'alya@student.ub.ac.id', 'password' => 'rahasia123']);
        $user->save();
        Room::create(['gedung' => 'F', 'lantai' => 3, 'ruangan' => 1, 'kapasitas' => 40]);

        $this->actingAs($user)->get('/jadwal?tanggal='.now()->addDay()->toDateString())
            ->assertOk()
            ->assertSee('Sesi 1')
            ->assertSee('07.00–08.00')
            ->assertSee('Sesi 11')
            ->assertSee('17.00–18.00');
    }

    public function test_slot_terpakai_hanya_bertuliskan_dipakai(): void
    {
        $user = new User(['name' => 'Alya Putri', 'email' => 'alya@student.ub.ac.id', 'password' => 'rahasia123']);
        $user->save();
        $room = Room::create(['gedung' => 'F', 'lantai' => 3, 'ruangan' => 1, 'kapasitas' => 40]);
        $besok = now()->addDay()->toDateString();
        \App\Models\Booking::create(['user_id' => $user->id, 'room_id' => $room->id, 'tanggal' => $besok, 'sesi' => 3, 'keperluan' => 'Rapat rahasia panitia', 'status' => 'approved']);

        $this->actingAs($user)->get('/jadwal?tanggal='.$besok)
            ->assertOk()
            ->assertSee('Dipakai')
            ->assertDontSee('Rapat rahasia panitia');
    }
}
