<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalAdminTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        $user = new User(['name' => 'Akun '.$role, 'email' => $role.'@filkom.ub.ac.id', 'password' => 'rahasia123']);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_admin_melihat_jadwal_di_panel_admin_tanpa_tombol_ajukan(): void
    {
        Room::create(['gedung' => 'F', 'lantai' => 3, 'ruangan' => 1, 'kapasitas' => 40]);

        $this->actingAs($this->makeUser('admin'))
            ->get('/admin/jadwal?tanggal='.now()->addDay()->toDateString())
            ->assertOk()
            ->assertSee('Panel Admin')
            ->assertSee('F 3.1')
            ->assertSee('name="gedung"', false)
            ->assertSee('name="lantai"', false)
            ->assertDontSee('Ajukan Peminjaman')
            ->assertDontSee('/pengajuan/buat');
    }

    public function test_admin_yang_membuka_jadwal_user_diarahkan_ke_panel_admin(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->get('/jadwal?gedung=F')
            ->assertRedirect(route('admin.jadwal', ['gedung' => 'F']));
    }

    public function test_pengguna_tidak_bisa_membuka_jadwal_admin(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user)->get('/admin/jadwal')->assertForbidden();
        $this->actingAs($user)->get('/jadwal')->assertOk()->assertSee('Ajukan Peminjaman');
    }
}
