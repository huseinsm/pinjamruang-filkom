<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HapusPengajuanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'admin'])->save();

        return $u;
    }

    private function booking(string $status, int $sesi = 2): Booking
    {
        $room = Room::firstOrCreate(['gedung' => 'G', 'lantai' => 1, 'ruangan' => 2], ['kapasitas' => 40]);

        return Booking::create([
            'user_id' => User::factory()->create()->id,
            'room_id' => $room->id,
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'sesi' => $sesi,
            'keperluan' => 'Kegiatan '.$status,
            'status' => $status,
        ]);
    }

    public function test_admin_menghapus_satu_pengajuan(): void
    {
        $hapus = $this->booking('approved', 1);
        $sisa = $this->booking('approved', 2);

        $this->actingAs($this->admin())
            ->delete(route('admin.verifications.destroy', $hapus))
            ->assertSessionHas('success');

        $this->assertModelMissing($hapus);
        $this->assertModelExists($sisa);
    }

    public function test_hapus_semua_hanya_status_yang_dipilih(): void
    {
        $this->booking('rejected', 1);
        $this->booking('rejected', 2);
        $disetujui = $this->booking('approved', 3);
        $menunggu = $this->booking('pending', 4);

        $this->actingAs($this->admin())
            ->delete(route('admin.verifications.destroyStatus', 'ditolak'))
            ->assertRedirect(route('admin.verifications.index', ['status' => 'ditolak']));

        $this->assertSame(0, Booking::where('status', 'rejected')->count());
        $this->assertModelExists($disetujui);
        $this->assertModelExists($menunggu);
    }

    public function test_hapus_semua_menunggu_tidak_diizinkan(): void
    {
        $this->booking('pending');

        $this->actingAs($this->admin())->delete('/admin/verifikasi/status/menunggu')->assertNotFound();
        $this->assertSame(1, Booking::count());
    }

    public function test_pengguna_biasa_tidak_bisa_menghapus(): void
    {
        $b = $this->booking('approved');

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.verifications.destroy', $b))
            ->assertForbidden();
        $this->assertModelExists($b);
    }

    public function test_tombol_hapus_tampil_di_tab_disetujui(): void
    {
        $this->booking('approved');

        $this->actingAs($this->admin())->get(route('admin.verifications.index', ['status' => 'disetujui']))
            ->assertOk()
            ->assertSee('Hapus semua')
            ->assertSee('aria-label="Hapus pengajuan"', false);

        $this->actingAs($this->admin())->get(route('admin.verifications.index', ['status' => 'semua']))
            ->assertDontSee(route('admin.verifications.destroyStatus', 'disetujui'));
    }

    public function test_slot_di_jadwal_kembali_tersedia_setelah_pengajuan_dihapus(): void
    {
        $b = $this->booking('approved', 2);
        $admin = $this->admin();
        $url = '/jadwal?tanggal='.$b->tanggal->toDateString();

        $this->actingAs($admin)->followingRedirects()->get($url)->assertSee('slot slot-used', false);

        $this->actingAs($admin)->delete(route('admin.verifications.destroy', $b));

        $this->actingAs($admin)->followingRedirects()->get($url)->assertDontSee('slot slot-used', false);
        $this->assertSame(0, Booking::count());
    }

    public function test_hapus_semua_disetujui_membuka_kembali_slot_jadwal(): void
    {
        $b = $this->booking('approved', 1);
        $this->booking('approved', 3);
        $admin = $this->admin();
        $url = '/jadwal?tanggal='.$b->tanggal->toDateString();

        $this->actingAs($admin)->delete(route('admin.verifications.destroyStatus', 'disetujui'));

        $this->actingAs($admin)->followingRedirects()->get($url)->assertDontSee('slot slot-used', false);
    }
}
