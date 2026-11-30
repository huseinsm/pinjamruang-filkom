<?php

// Daftar sesi peminjaman: per jam, 07.00 sampai 18.00 (11 sesi).
// Dipakai di semua fitur (Jadwal, Ajukan, Verifikasi) agar jam selalu konsisten.
// Nomor sesi disimpan di kolom bookings.sesi (1 sampai 11).
$sesi = [];
for ($jam = 7, $no = 1; $jam < 18; $jam++, $no++) {
    $sesi[$no] = [
        'mulai' => sprintf('%02d.00', $jam),
        'selesai' => sprintf('%02d.00', $jam + 1),
    ];
}

return $sesi;
