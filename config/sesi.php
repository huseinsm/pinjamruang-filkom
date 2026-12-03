<?php

$sesi = [];
for ($jam = 7, $no = 1; $jam < 18; $jam++, $no++) {
    $sesi[$no] = [
        'mulai' => sprintf('%02d.00', $jam),
        'selesai' => sprintf('%02d.00', $jam + 1),
    ];
}

return $sesi;
