@extends($panelAdmin ? 'layouts.admin' : 'layouts.app')
@section('title', 'Jadwal Ruangan')

@push('styles')
<style>
    .sched-filter { padding: 20px; margin-bottom: 16px; }
    .sched-filter-row { display: grid; grid-template-columns: 1.3fr 1fr 1fr 1.4fr auto; gap: 16px; align-items: end; }
    @media (max-width: 991.98px) { .sched-filter-row { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 575.98px) { .sched-filter-row { grid-template-columns: 1fr; } }

    .sched-meta { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px 16px; margin-bottom: 12px; padding-inline: 20px; font-size: 13px; line-height: 20px; color: var(--pr-muted); }
    .sched-legend { display: flex; flex-wrap: wrap; gap: 8px 20px; }
    .sched-legend span { display: inline-flex; align-items: center; gap: 8px; }
    .sched-legend i { width: 14px; height: 14px; border-radius: 4px; display: inline-block; }
    .lg-open { background: #fff; border: 1.5px solid var(--pr-approved-fg); }
    .lg-used { background: var(--pr-border); }
    .lg-past { background: var(--pr-bg); border: 1px dashed var(--pr-border-strong); }

    .sched-card { padding: 8px 0 12px; overflow-x: auto; }
    /* 11 sesi per jam: kolom ringkas, kolom ruangan menempel saat tabel digeser horizontal */
    .sched-table { min-width: calc(228px + var(--n, 11) * 106px); }
    .sched-row { display: grid; grid-template-columns: 200px repeat(var(--n, 11), minmax(96px, 1fr)); gap: 10px; column-gap: 10px; align-items: center; padding: 10px 20px 10px 0; border-bottom: 1px solid var(--pr-border); }
    /* Kolom ruangan menempel di kiri: latar menutup sampai tepi kartu dan celah kolom agar sesi tidak tembus */
    .sched-row > :first-child { position: sticky; left: 0; z-index: 2; background: var(--pr-surface); align-self: stretch; display: flex; flex-direction: column; justify-content: center;
        margin-block: -10px; padding: 10px 12px 10px 20px; border-right: 1px solid var(--pr-border); }
    .sched-row > :nth-child(2) { margin-left: 8px; }
    .sched-row:last-child { border-bottom: 0; }
    .sched-head { padding: 12px 0; }
    .sched-head .sched-sesi { font-size: 14px; line-height: 20px; font-weight: 600; }
    .sched-head .sched-jam { font-size: 13px; line-height: 18px; color: var(--pr-muted); white-space: nowrap; }
    .sched-room-code { font-size: 13px; line-height: 18px; font-weight: 600; }
    .sched-room-sub { font-size: 13px; line-height: 20px; color: var(--pr-muted); }

    .slot { display: flex; align-items: center; justify-content: center; gap: 5px; height: 38px; padding: 0 8px; border-radius: 8px;
        font-size: 13px; line-height: 20px; font-weight: 500; text-decoration: none; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .slot-open { background: #fff; border: 1px solid var(--pr-border-strong); color: var(--pr-approved-fg); }
    .slot-ket { display: inline-flex; align-items: center; gap: 5px; }
    .slot-open .slot-ket::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; flex: none; }
    .slot-sesi { display: none; }
    .slot-open:hover { background: var(--pr-approved-bg); border-color: var(--pr-approved-fg); color: var(--pr-approved-fg); }
    .slot-pantau, .slot-pantau:hover { background: #fff; border-color: var(--pr-border-strong); cursor: default; }
    .slot-used { background: var(--pr-subtle); border: 1px solid transparent; color: var(--pr-muted); }
    .slot-past { background: var(--pr-bg); border: 1px dashed var(--pr-border); color: var(--pr-faint); }
    .sched-empty { padding: 48px 12px; text-align: center; color: var(--pr-muted); }
    .sched-note { display: flex; align-items: center; gap: 8px; margin-top: 12px; font-size: 13px; line-height: 20px; color: var(--pr-faint); }

    /* Mobile: satu kartu per ruangan, sesi tampil sebagai petak (tanpa geser horizontal) */
    @media (max-width: 767.98px) {
        .page-head { flex-direction: column; align-items: stretch; gap: 16px; }
        .page-head .btn { width: 100%; }
        .sched-meta { padding-inline: 4px; }
        .sched-card { padding: 4px 16px 8px; overflow: visible; }
        .sched-table { min-width: 0; }
        .sched-head { display: none; }
        .sched-row { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; padding: 16px 0; }
        .sched-row > :first-child { grid-column: 1 / -1; position: static; margin: 0; padding: 0 0 4px; border-right: 0; }
        .sched-row > :nth-child(2) { margin-left: 0; }
        .sched-room-code { font-size: 15px; line-height: 22px; }
        .slot { flex-direction: column; justify-content: center; gap: 2px; height: auto; min-height: 56px; padding: 8px 4px; white-space: normal; text-align: center; }
        .slot-sesi { display: block; font-size: 12px; line-height: 16px; font-weight: 600; color: var(--pr-text); }
        .slot-sesi small { display: block; font-size: 11px; line-height: 14px; font-weight: 500; color: var(--pr-muted); }
        .slot-ket { font-size: 11px; line-height: 14px; }
        .slot-past .slot-sesi, .slot-past .slot-sesi small { color: var(--pr-faint); }
        .sched-note { align-items: flex-start; }
    }
    @media (max-width: 379.98px) {
        .sched-row { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
</style>
@endpush

@section('content')
<div class="page-head">
    <div>
        <h1 class="t-h1">Jadwal Ruangan</h1>
        <p>{{ $panelAdmin ? 'Pantau ketersediaan ruangan per sesi pada tanggal yang dipilih.' : 'Pilih sel yang masih tersedia untuk langsung mengajukan peminjaman.' }}</p>
    </div>
    @unless ($panelAdmin)
        <a href="{{ url('/pengajuan/buat') }}" class="btn btn-primary">Ajukan Peminjaman</a>
    @endunless
</div>

{{-- Filter --}}
<form method="GET" action="{{ route($ruteJadwal) }}" class="pr-card sched-filter">
    <div class="sched-filter-row">
        <div class="field">
            <label class="field-label" for="fTanggal">Tanggal</label>
            <input type="date" id="fTanggal" name="tanggal" class="form-control" value="{{ $tanggal->toDateString() }}" onchange="this.form.submit()">
        </div>
        <div class="field">
            <label class="field-label" for="fGedung">Gedung</label>
            <select id="fGedung" name="gedung" class="form-select" onchange="this.form.ruang.value = ''; this.form.submit()">
                <option value="">Semua gedung</option>
                @foreach ($gedungList as $g)
                    <option value="{{ $g }}" @selected((string) request('gedung') === (string) $g)>{{ $g }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label class="field-label" for="fLantai">Lantai</label>
            <select id="fLantai" name="lantai" class="form-select" onchange="this.form.ruang.value = ''; this.form.submit()">
                <option value="">Semua lantai</option>
                @foreach ($lantaiList as $l)
                    <option value="{{ $l }}" @selected((string) request('lantai') === (string) $l)>Lantai {{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label class="field-label" for="fRuang">Ruang</label>
            {{-- Isian nomor ruangan (angka); aktif setelah gedung & lantai dipilih, kosong = semua ruang --}}
            <input type="number" id="fRuang" name="ruang" min="1" step="1" inputmode="numeric" class="form-control"
                   value="{{ $ruang }}" placeholder="{{ $bisaPilihRuang ? 'Semua ruang' : 'Pilih gedung & lantai dulu' }}"
                   onchange="this.form.submit()" @disabled(! $bisaPilihRuang)>
        </div>
        <a href="{{ route($ruteJadwal) }}" class="btn btn-secondary-pr">Reset</a>
    </div>
</form>

{{-- Legenda --}}
<div class="sched-meta">
    <div class="sched-legend">
        <span><i class="lg-open"></i>Tersedia</span>
        <span><i class="lg-used"></i>Dipakai</span>
        <span><i class="lg-past"></i>Sudah lewat</span>
    </div>
    <div>{{ $tanggalLabel }} &middot; Menampilkan {{ $rooms->count() }} ruangan</div>
</div>

{{-- Grid jadwal --}}
<div class="pr-card sched-card">
    <div class="sched-table" style="--n: {{ count($sesi) }}">
        <div class="sched-row sched-head">
            <div class="t-overline text-faint">Ruangan</div>
            @foreach ($sesi as $no => $s)
                <div>
                    <div class="sched-sesi">Sesi {{ $no }}</div>
                    <div class="sched-jam">{{ $s['mulai'] }}–{{ $s['selesai'] }}</div>
                </div>
            @endforeach
        </div>

        @forelse ($rooms as $room)
            <div class="sched-row">
                <div>
                    <div class="sched-room-code">{{ $room->kode }}</div>
                    <div class="sched-room-sub">Gedung {{ $room->gedung }}, Lt {{ $room->lantai }} &middot; {{ $room->kapasitas }} org</div>
                </div>
                @foreach ($sesi as $no => $s)
                    @php($c = $slots[$room->id][$no])
                    @if ($c['status'] === 'tersedia')
                        @if ($panelAdmin)
                            <div class="slot slot-open slot-pantau"><span class="slot-sesi">Sesi {{ $no }}<small>{{ $s['mulai'] }}</small></span><span class="slot-ket">Tersedia</span></div>
                        @else
                        <a class="slot slot-open"
                           href="{{ url('/pengajuan/buat') . '?' . http_build_query(['room_id' => $room->id, 'tanggal' => $tanggal->toDateString(), 'sesi' => $no]) }}"
                           aria-label="Ajukan {{ $room->kode }} sesi {{ $no }}"><span class="slot-sesi">Sesi {{ $no }}<small>{{ $s['mulai'] }}</small></span><span class="slot-ket">Tersedia</span></a>
                        @endif
                    @elseif ($c['status'] === 'terpakai')
                        <div class="slot slot-used"><span class="slot-sesi">Sesi {{ $no }}<small>{{ $s['mulai'] }}</small></span><span class="slot-ket">Dipakai</span></div>
                    @else
                        <div class="slot slot-past"><span class="slot-sesi">Sesi {{ $no }}<small>{{ $s['mulai'] }}</small></span><span class="slot-ket">Lewat</span></div>
                    @endif
                @endforeach
            </div>
        @empty
            <div class="sched-empty">Tidak ada ruangan untuk filter ini. Ubah gedung, lantai, atau ruang, atau klik Reset.</div>
        @endforelse
    </div>
</div>

<div class="sched-note">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    @if ($panelAdmin)
        Sel Dipakai berasal dari pengajuan yang sudah disetujui, termasuk peminjaman yang dicatat manual.
    @else
        Sel Dipakai hanya untuk pengajuan yang sudah disetujui. Klik sel Tersedia untuk langsung mengajukan.
    @endif
</div>
@endsection

