<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user', string $email = 'alya@student.ub.ac.id'): User
    {
        $user = new User(['name' => 'Alya Putri', 'email' => $email, 'password' => 'rahasia123']);
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function room(): Room
    {
        return Room::create(['gedung' => 'F', 'lantai' => 3, 'ruangan' => 1, 'kapasitas' => 40]);
    }

    private function payload(Room $room, array $ubah = []): array
    {
        return array_merge([
            'room_id' => $room->id,
            'tanggal' => now('Asia/Jakarta')->addDay()->toDateString(),
            'sesi' => 2,
            'keperluan' => 'Rapat koordinasi panitia',
        ], $ubah);
    }

    public function test_halaman_pengajuan_butuh_login(): void
    {
        foreach (['/beranda', '/pengajuan/buat', '/pengajuan'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_user_bisa_membuka_beranda_ajukan_dan_pengajuan_saya(): void
    {
        $user = $this->makeUser();
        $this->room();

        $this->actingAs($user)->get('/beranda')->assertOk()->assertSee('Pengajuan terbaru');
        $this->actingAs($user)->get('/pengajuan/buat')->assertOk()->assertSee('Kirim Pengajuan');
        $this->actingAs($user)->get('/pengajuan')->assertOk()->assertSee('Pengajuan Saya');
    }

    public function test_login_user_diarahkan_ke_beranda(): void
    {
        $this->makeUser();

        $this->post('/login', ['email' => 'alya@student.ub.ac.id', 'password' => 'rahasia123'])
            ->assertRedirect(route('home'));
    }

    public function test_admin_diarahkan_keluar_dari_halaman_pengajuan_user(): void
    {
        $admin = $this->makeUser('admin', 'admin@filkom.ub.ac.id');

        $this->actingAs($admin)->get('/pengajuan/buat')->assertRedirect();
        $this->actingAs($admin)->post('/pengajuan', $this->payload($this->room()))->assertRedirect();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_tautan_dari_jadwal_mengisi_form_otomatis(): void
    {
        $user = $this->makeUser();
        $room = $this->room();
        $besok = now('Asia/Jakarta')->addDay()->toDateString();

        $this->actingAs($user)
            ->get('/pengajuan/buat?'.http_build_query(['room_id' => $room->id, 'tanggal' => $besok, 'sesi' => 3]))
            ->assertOk()
            ->assertSee('value="'.$besok.'"', false)
            ->assertSee('id="sesi3" value="3"', false)
            ->assertSee('name="room_id" id="room_id" value="'.$room->id.'"', false);
    }

    public function test_user_mengajukan_dengan_status_menunggu(): void
    {
        $user = $this->makeUser();
        $room = $this->room();

        $this->actingAs($user)->post('/pengajuan', $this->payload($room))
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', ['user_id' => $user->id, 'room_id' => $room->id, 'sesi' => 2, 'status' => 'pending']);
    }

    public function test_slot_yang_sudah_disetujui_tidak_bisa_diajukan(): void
    {
        $user = $this->makeUser();
        $lain = $this->makeUser('user', 'nadia@student.ub.ac.id');
        $room = $this->room();
        Booking::create($this->payload($room, ['user_id' => $lain->id, 'status' => 'approved']));

        $this->actingAs($user)->post('/pengajuan', $this->payload($room))->assertSessionHasErrors('sesi');
    }

    public function test_pengajuan_ganda_untuk_slot_yang_sama_ditolak(): void
    {
        $user = $this->makeUser();
        $room = $this->room();

        $this->actingAs($user)->post('/pengajuan', $this->payload($room))->assertSessionHasNoErrors();
        $this->actingAs($user)->post('/pengajuan', $this->payload($room))->assertSessionHasErrors('sesi');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_sesi_hari_ini_yang_sudah_lewat_ditolak(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(13, 0));
        $user = $this->makeUser();
        $room = $this->room();

        // Sesi 1 (07.00–09.30) sudah lewat pada pukul 13.00
        $this->actingAs($user)->post('/pengajuan', $this->payload($room, [
            'tanggal' => now('Asia/Jakarta')->toDateString(),
            'sesi' => 1,
        ]))->assertSessionHasErrors('sesi');
    }

    public function test_pengajuan_saya_hanya_menampilkan_milik_sendiri(): void
    {
        $user = $this->makeUser();
        $lain = $this->makeUser('user', 'nadia@student.ub.ac.id');
        $room = $this->room();
        Booking::create($this->payload($room, ['user_id' => $user->id, 'keperluan' => 'Kegiatan milik Alya', 'status' => 'pending']));
        Booking::create($this->payload($room, ['user_id' => $lain->id, 'keperluan' => 'Kegiatan milik Nadia', 'status' => 'pending']));

        $this->actingAs($user)->get('/pengajuan')
            ->assertSee('Kegiatan milik Alya')
            ->assertDontSee('Kegiatan milik Nadia');
    }
}
