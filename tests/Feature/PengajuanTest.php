<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengajuanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function surat(string $nama = 'surat-peminjaman.pdf', int $kb = 120, string $mime = 'application/pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($nama, $kb, $mime);
    }

    // Data untuk Booking::create langsung (tanpa file)
    private function data(Room $room, array $ubah = []): array
    {
        return array_merge([
            'room_id' => $room->id,
            'tanggal' => now('Asia/Jakarta')->addDay()->toDateString(),
            'sesi' => 2,
            'keperluan' => 'Rapat koordinasi panitia',
        ], $ubah);
    }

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
            'sesi' => [2],
            'keperluan' => 'Rapat koordinasi panitia',
            'surat' => $this->surat(),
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
        Booking::create($this->data($room, ['user_id' => $lain->id, 'status' => 'approved']));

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

        // Sesi 1 sudah lewat pada pukul 13.00 (berlaku untuk sesi lama maupun sesi per jam)
        $this->actingAs($user)->post('/pengajuan', $this->payload($room, [
            'tanggal' => now('Asia/Jakarta')->toDateString(),
            'sesi' => [1],
        ]))->assertSessionHasErrors('sesi');
    }

    public function test_pengajuan_saya_hanya_menampilkan_milik_sendiri(): void
    {
        $user = $this->makeUser();
        $lain = $this->makeUser('user', 'nadia@student.ub.ac.id');
        $room = $this->room();
        Booking::create($this->data($room, ['user_id' => $user->id, 'keperluan' => 'Kegiatan milik Alya', 'status' => 'pending']));
        Booking::create($this->data($room, ['user_id' => $lain->id, 'keperluan' => 'Kegiatan milik Nadia', 'status' => 'pending']));

        $this->actingAs($user)->get('/pengajuan')
            ->assertSee('Kegiatan milik Alya')
            ->assertDontSee('Kegiatan milik Nadia');
    }

    public function test_surat_wajib_dan_format_dibatasi(): void
    {
        $user = $this->makeUser();
        $room = $this->room();

        $this->actingAs($user)->post('/pengajuan', $this->payload($room, ['surat' => null]))->assertSessionHasErrors('surat');
        $this->actingAs($user)->post('/pengajuan', $this->payload($room, ['surat' => $this->surat('surat.jpg', 50, 'image/jpeg')]))->assertSessionHasErrors('surat');
        $this->actingAs($user)->post('/pengajuan', $this->payload($room, ['surat' => $this->surat('besar.pdf', 3000)]))->assertSessionHasErrors('surat');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_surat_tersimpan_privat_dengan_nama_asli(): void
    {
        $user = $this->makeUser();
        $room = $this->room();

        $this->actingAs($user)->post('/pengajuan', $this->payload($room, [
            'surat' => $this->surat('Surat Peminjaman HMIF.docx', 80, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]))->assertSessionHasNoErrors();

        $booking = Booking::first();
        $this->assertSame('Surat Peminjaman HMIF.docx', $booking->surat_nama);
        $this->assertStringStartsWith('surat/', $booking->surat_path);
        Storage::disk('local')->assertExists($booking->surat_path);
    }

    public function test_surat_hanya_bisa_dibuka_pemilik_dan_admin(): void
    {
        $user = $this->makeUser();
        $lain = $this->makeUser('user', 'nadia@student.ub.ac.id');
        $admin = $this->makeUser('admin', 'admin@filkom.ub.ac.id');
        $room = $this->room();

        $this->actingAs($user)->post('/pengajuan', $this->payload($room))->assertSessionHasNoErrors();
        $booking = Booking::first();

        $this->actingAs($user)->get("/pengajuan/{$booking->id}/surat")->assertOk();
        $this->actingAs($admin)->get("/pengajuan/{$booking->id}/surat")->assertOk();
        $this->actingAs($lain)->get("/pengajuan/{$booking->id}/surat")->assertForbidden();
    }

    public function test_surat_butuh_login(): void
    {
        $user = $this->makeUser();
        $booking = Booking::create($this->data($this->room(), ['user_id' => $user->id, 'status' => 'pending']));

        $this->get("/pengajuan/{$booking->id}/surat")->assertRedirect(route('login'));
    }

    public function test_templat_surat_tersedia_untuk_diunduh(): void
    {
        $this->assertFileExists(public_path('templates/contoh-templat-surat-peminjaman-ruangan.docx'));

        $this->actingAs($this->makeUser())->get('/pengajuan/buat')
            ->assertSee('templates/contoh-templat-surat-peminjaman-ruangan.docx', false)
            ->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_satu_pengajuan_bisa_beberapa_sesi_dengan_satu_surat(): void
    {
        $user = $this->makeUser();
        $room = $this->room();

        $this->actingAs($user)->post('/pengajuan', $this->payload($room, ['sesi' => [4, 2, 3]]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('bookings.index'));

        $rows = Booking::orderBy('sesi')->get();
        $this->assertSame([2, 3, 4], $rows->pluck('sesi')->map(fn ($n) => (int) $n)->all());
        $this->assertCount(1, $rows->pluck('grup')->unique());
        $this->assertNotNull($rows->first()->grup);
        $this->assertCount(1, $rows->pluck('surat_path')->unique());

        // Pengajuan Saya menampilkannya sebagai satu baris
        $this->actingAs($user)->get('/pengajuan')
            ->assertSee(\App\Support\Sesi::ringkas([2, 3, 4]))
            ->assertViewHas('counts', fn ($c) => $c['all'] === 1 && $c['pending'] === 1);
    }

    public function test_pengajuan_beberapa_sesi_ditolak_jika_salah_satu_sudah_dipakai(): void
    {
        $user = $this->makeUser();
        $lain = $this->makeUser('user', 'nadia@student.ub.ac.id');
        $room = $this->room();
        Booking::create($this->data($room, ['user_id' => $lain->id, 'sesi' => 3, 'status' => 'approved']));

        $this->actingAs($user)->post('/pengajuan', $this->payload($room, ['sesi' => [2, 3, 4]]))
            ->assertSessionHasErrors(['sesi' => 'Sesi 3 sudah disetujui untuk kegiatan lain. Pilih sesi atau ruangan lain.']);
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_sesi_wajib_dipilih_minimal_satu(): void
    {
        $this->actingAs($this->makeUser())->post('/pengajuan', $this->payload($this->room(), ['sesi' => []]))
            ->assertSessionHasErrors('sesi');
    }
}
