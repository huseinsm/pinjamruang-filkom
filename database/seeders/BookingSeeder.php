<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $roomIds = Room::pluck('id');

        // Tanggal relatif terhadap hari ini agar data contoh selalu di masa depan (16 = hari ini).
        $hari = fn (int $tgl) => now()->addDays($tgl - 16)->toDateString();

        if ($roomIds->isEmpty()) {
            $this->command->warn('Ruangan kosong. Jalankan: php artisan db:seed --class=RoomSeeder');
            return;
        }

        $orang = [
            ['name' => 'Alya Putri',   'email' => 'alya.putri@student.ub.ac.id'],
            ['name' => 'Nadia Kusuma', 'email' => 'nadia.k@student.ub.ac.id'],
            ['name' => 'Bima Saputra', 'email' => 'bima.saputra@student.ub.ac.id'],
            ['name' => 'Raka Pratama', 'email' => 'raka.p@student.ub.ac.id'],
        ];

        foreach ($orang as $i => $o) {
            $users[$i] = User::firstOrCreate(['email' => $o['email']], [
                'name' => $o['name'],
                'password' => 'password123',
            ]);
        }

        $data = [
            [0, 0, $hari(18), 3, 'Latihan tim Gemastik', 'approved'],
            [1, 1, $hari(19), 3, 'Rapat pleno BEM FILKOM', 'approved'],
            [2, 2, $hari(19), 1, 'Kelas pengganti Basis Data', 'approved'],
            [3, 3, $hari(20), 2, 'Asistensi praktikum PBO', 'approved'],
            [2, 3, $hari(20), 2, 'Try out persiapan CP', 'pending'],
            [0, 1, $hari(21), 1, 'Briefing panitia hackathon', 'pending'],
            [1, 2, $hari(21), 2, 'Study club UI/UX', 'pending'],
            [2, 0, $hari(22), 4, 'Simulasi kompetisi CP', 'pending'],
            [0, 2, $hari(23), 3, 'Rapat divisi media', 'pending'],
            [1, 2, $hari(23), 3, 'Kelas inspirasi himpunan', 'pending'],
            [3, 0, $hari(17), 1, 'Latihan debat mahasiswa', 'rejected'],
        ];

        foreach ($data as [$u, $r, $tanggal, $sesi, $keperluan, $status]) {
            Booking::create([
                'user_id'   => $users[$u]->id,
                'room_id'   => $roomIds[$r] ?? $roomIds[0],
                'tanggal'   => $tanggal,
                'sesi'      => $sesi,
                'keperluan' => $keperluan,
                'status'    => $status,
            ]);
        }

        // Contoh peminjaman manual (dicatat admin, langsung approved, slot tidak bentrok)
        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            Booking::create([
                'user_id'         => $admin->id,
                'room_id'         => $roomIds[0],
                'tanggal'         => $hari(24),
                'sesi'            => 2,
                'keperluan'       => 'Rapat kerja Himpunan Mahasiswa TI',
                'status'          => 'approved',
                'nama_peminjam'   => 'Himpunan Mahasiswa TI',
                'kontak_peminjam' => '0812-3456-7890',
            ]);
            Booking::create([
                'user_id'         => $admin->id,
                'room_id'         => $roomIds[1] ?? $roomIds[0],
                'tanggal'         => $hari(25),
                'sesi'            => 1,
                'keperluan'       => 'Pelatihan administrasi TU',
                'status'          => 'approved',
                'nama_peminjam'   => 'Bagian Tata Usaha',
                'kontak_peminjam' => 'tu@filkom.ub.ac.id',
            ]);
        }
    }
}