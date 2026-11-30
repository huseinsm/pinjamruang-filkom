@extends('layouts.app')

@section('title', 'Ajukan Peminjaman — PinjamRuang FILKOM')

@push('styles')
<style>
    .ajukan-crumb { font-size: 13px; color: var(--pr-muted); margin-bottom: 8px; display: flex; align-items: center; gap: 6px; }
    .ajukan-crumb a { color: var(--pr-muted); text-decoration: none; }
    .ajukan-crumb a:hover { color: var(--pr-primary); }
    .ajukan-crumb .now { color: var(--pr-text); font-weight: 500; }
    .ajukan-section { display: flex; gap: 12px; align-items: flex-start; margin-bottom: 16px; }
    .ajukan-step { flex: none; width: 24px; height: 24px; border-radius: 50%; background: var(--pr-primary-soft); color: var(--pr-primary); font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
    .ajukan-divider { border: 0; border-top: 1px solid var(--pr-border); margin: 28px 0; opacity: 1; }
    .sesi-chip { position: relative; display: flex; flex-direction: column; gap: 2px; height: 100%; padding: 12px 36px 12px 14px; border: 1px solid var(--pr-border-strong); border-radius: 12px; background: var(--pr-surface); cursor: pointer; }
    .sesi-chip::after { content: ""; position: absolute; top: 12px; right: 12px; width: 16px; height: 16px; border-radius: 4px; border: 1.5px solid var(--pr-border-strong); background: #fff; }
    .sesi-chip .jam { font-size: 13px; color: var(--pr-muted); }
    .sesi-chip .ket { font-size: 13px; font-weight: 500; color: var(--pr-approved-fg); }
    .btn-check:checked + .sesi-chip { border-color: var(--pr-primary); box-shadow: 0 0 0 1px var(--pr-primary); background: var(--pr-primary-soft); }
    .btn-check:checked + .sesi-chip::after { border-color: var(--pr-primary); background: var(--pr-primary) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M4 8.2 6.8 11 12 5.5' fill='none' stroke='%23fff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center / 12px no-repeat; }
    .btn-check:checked + .sesi-chip .ket { color: var(--pr-primary); }
    .btn-check:focus-visible + .sesi-chip { outline: 2px solid var(--pr-primary); outline-offset: 2px; }
    .btn-check:disabled + .sesi-chip { background: var(--pr-subtle); border-color: var(--pr-border); cursor: not-allowed; opacity: 1; }
    .surat-templat { display: flex; align-items: center; gap: 14px; padding: 14px 16px; border: 1px solid var(--pr-border); border-radius: 12px; background: var(--pr-subtle); }
    .surat-ikon { flex: none; width: 40px; height: 40px; border-radius: 10px; background: var(--pr-primary-soft); color: var(--pr-primary); display: inline-flex; align-items: center; justify-content: center; font-size: 20px; }
    .surat-drop { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 24px 16px; border: 1.5px dashed var(--pr-border-strong); border-radius: 12px; background: var(--pr-surface); cursor: pointer; text-align: center; margin: 0; }
    .surat-drop:hover, .surat-drop.drag { border-color: var(--pr-primary); background: var(--pr-primary-soft); }
    .surat-drop.terisi { border-style: solid; border-color: var(--pr-primary); background: var(--pr-primary-soft); }
    .surat-drop.is-invalid { border-color: var(--pr-rejected-fg); }
    .surat-drop-ikon { font-size: 24px; color: var(--pr-primary); }
    #surat:focus-visible + .field-error, .surat-drop:focus-within { outline: 2px solid var(--pr-primary); outline-offset: 2px; }
    @media (max-width: 575.98px) { .surat-templat { flex-wrap: wrap; } .surat-templat .btn { width: 100%; justify-content: center; } }
    .btn-check:disabled + .sesi-chip .ket,.btn-check:disabled + .sesi-chip .jam, .btn-check:disabled + .sesi-chip .t-label { color: var(--pr-faint); }
</style>
@endpush

@section('content')
    @php
        $awalRoom = old('room_id', $prefill['room_id']);
        $awalSesi = collect(old('sesi', $prefill['sesi']))->map(fn ($n) => (string) $n)->all();
    @endphp

    <nav class="ajukan-crumb" aria-label="Breadcrumb">
        <a href="{{ route('schedule.index') }}">Jadwal Ruangan</a>
        <i class="bi bi-chevron-right" style="font-size: 11px;"></i>
        <span class="now">Ajukan Peminjaman</span>
    </nav>
    <div class="page-head">
        <div>
            <h1 class="t-h1">Ajukan Peminjaman</h1>
            <p>Pilih ruangan dan sesi, tulis keperluanmu, lalu unggah surat permohonan. Pengajuan akan ditinjau admin.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('bookings.store') }}" id="formAjukan" class="pr-card p-4 p-md-5" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="hidden" name="room_id" id="room_id" value="{{ $awalRoom }}">

        {{-- 1. Ruangan --}}
        <div class="ajukan-section">
            <span class="ajukan-step">1</span>
            <div>
                <h2 class="t-h3 mb-0">Ruangan</h2>
                <p class="t-small text-muted-pr mb-0">Daftar lantai dan ruangan menyesuaikan gedung yang dipilih.</p>
            </div>
        </div>
        <div class="field-row mb-3">
            <div class="field">
                <label for="gedung" class="field-label">Gedung</label>
                <select id="gedung" class="form-select"></select>
            </div>
            <div class="field">
                <label for="lantai" class="field-label">Lantai</label>
                <select id="lantai" class="form-select"></select>
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="nomor" class="field-label">Ruangan</label>
                <input type="number" id="nomor" min="1" step="1" inputmode="numeric" placeholder="Nomor ruangan, contoh 1"
                       class="form-control @error('room_id') is-invalid @enderror">
                <div class="field-hint" id="ruangInfo">Pilih gedung dan lantai, lalu isi nomor ruangan.</div>
                @error('room_id') <div class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <hr class="ajukan-divider">

        {{-- 2. Waktu --}}
        <div class="ajukan-section">
            <span class="ajukan-step">2</span>
            <div>
                <h2 class="t-h3 mb-0">Waktu</h2>
                <p class="t-small text-muted-pr mb-0">Pilih satu atau beberapa sesi. Sesi yang sudah dipakai kegiatan lain tidak bisa dipilih.</p>
            </div>
        </div>
        <div class="field-row mb-3">
            <div class="field">
                <label for="tanggal" class="field-label">Tanggal</label>
                <input type="date" id="tanggal" name="tanggal" min="{{ $today }}"
                       value="{{ old('tanggal', $prefill['tanggal']) }}"
                       class="form-control @error('tanggal') is-invalid @enderror">
                @error('tanggal') <div class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="row g-2" id="sesiList">
            @foreach ($sesi as $no => $s)
                <div class="col-6 col-sm-4 col-lg-2">
                    <input type="checkbox" class="btn-check" name="sesi[]" id="sesi{{ $no }}" value="{{ $no }}"
                           data-sesi="{{ $no }}" data-selesai="{{ $s['selesai'] }}" {{ in_array((string) $no, $awalSesi, true) ? 'checked' : '' }}>
                    <label class="sesi-chip" for="sesi{{ $no }}">
                        <span class="t-label">Sesi {{ $no }}</span>
                        <span class="jam">{{ $s['mulai'] }} – {{ $s['selesai'] }}</span>
                        <span class="ket">Tersedia</span>
                    </label>
                </div>
            @endforeach
        </div>
        @error('sesi') <div class="field-error mt-2">{{ $message }}</div> @enderror
        @error('sesi.*') <div class="field-error mt-2">{{ $message }}</div> @enderror
        <div class="field-hint mt-2" id="sesiRingkas"></div>

        <hr class="ajukan-divider">

        {{-- 3. Kegiatan --}}
        <div class="ajukan-section">
            <span class="ajukan-step">3</span>
            <div>
                <h2 class="t-h3 mb-0">Kegiatan</h2>
                <p class="t-small text-muted-pr mb-0">Jelaskan singkat kegiatan yang akan dilaksanakan.</p>
            </div>
        </div>
        <div class="field mb-4">
            <label for="keperluan" class="field-label">Keperluan</label>
            <textarea id="keperluan" name="keperluan" rows="3" maxlength="255"
                      class="form-control @error('keperluan') is-invalid @enderror"
                      placeholder="Contoh: Rapat koordinasi panitia Dies Natalis HMIF bersama 25 anggota">{{ old('keperluan') }}</textarea>
            @error('keperluan') <div class="field-error">{{ $message }}</div> @enderror
        </div>

        <hr class="ajukan-divider">

        {{-- 4. Surat Pengajuan --}}
        <div class="ajukan-section">
            <span class="ajukan-step">4</span>
            <div>
                <h2 class="t-h3 mb-0">Surat Pengajuan</h2>
                <p class="t-small text-muted-pr mb-0">Unggah surat permohonan peminjaman ruangan yang sudah ditandatangani.</p>
            </div>
        </div>

        <div class="surat-templat mb-3">
            <span class="surat-ikon"><i class="bi bi-file-earmark-word"></i></span>
            <div class="flex-grow-1">
                <div class="t-label">Contoh templat surat peminjaman ruangan</div>
                <div class="t-small text-muted-pr">Format .docx. Lengkapi isinya, minta tanda tangan penanggung jawab, lalu unggah.</div>
            </div>
            <a href="{{ asset('templates/contoh-templat-surat-peminjaman-ruangan.docx') }}" class="btn btn-secondary-pr btn-sm text-nowrap" download>
                <i class="bi bi-download"></i> Unduh Templat
            </a>
        </div>

        <div class="field mb-4">
            <label for="surat" class="field-label">File surat</label>
            <label for="surat" class="surat-drop @error('surat') is-invalid @enderror" id="suratDrop">
                <i class="bi bi-cloud-arrow-up surat-drop-ikon" id="suratIkon"></i>
                <span class="t-label" id="suratNama">Pilih file atau seret ke sini</span>
                <span class="t-small text-faint" id="suratInfo">PDF, DOC, atau DOCX · maks. 2 MB</span>
            </label>
            <input type="file" id="surat" name="surat" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="visually-hidden">
            @error('surat') <div class="field-error">{{ $message }}</div> @enderror
            @if ($errors->any() && ! $errors->has('surat'))
                <div class="field-hint">Pilih ulang file surat sebelum mengirim, karena file tidak ikut tersimpan saat ada isian yang perlu diperbaiki.</div>
            @endif
        </div>

        <div class="pr-alert mb-4" style="background: var(--pr-primary-soft); color: var(--pr-primary);">
            <i class="bi bi-info-circle"></i>
            <span>Setelah dikirim, status pengajuan menjadi Menunggu sampai admin menyetujui atau menolaknya.</span>
        </div>

        <div class="d-flex flex-column flex-sm-row gap-2">
            <button type="submit" class="btn btn-primary px-4">Kirim Pengajuan</button>
            <a href="{{ route('home') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        const rooms = @json($rooms);
        const taken = @json($taken); // { room_id: { 'YYYY-MM-DD': [sesi, ...] } }
        const today = @json($today);
        const jamSekarang = @json($jamSekarang); // "HH.mm", Asia/Jakarta
        const awalRoom = @json($awalRoom);

        const gedung = document.getElementById('gedung');
        const lantai = document.getElementById('lantai');
        const nomor = document.getElementById('nomor');
        const roomId = document.getElementById('room_id');
        const info = document.getElementById('ruangInfo');
        const tanggal = document.getElementById('tanggal');
        const chips = document.querySelectorAll('#sesiList input[name="sesi[]"]');
        const ringkas = document.getElementById('sesiRingkas');

        const uniq = (arr) => [...new Set(arr)];
        const fill = (el, items, placeholder) => {
            el.innerHTML = '';
            el.add(new Option(placeholder, ''));
            items.forEach(([value, label]) => el.add(new Option(label, value)));
        };

        function loadGedung(selected) {
            fill(gedung, uniq(rooms.map(r => r.gedung)).map(g => [g, g]), 'Pilih gedung');
            if (selected) gedung.value = selected;
        }
        function loadLantai(selected) {
            const list = uniq(rooms.filter(r => r.gedung === gedung.value).map(r => r.lantai)).sort((a, b) => a - b);
            fill(lantai, list.map(l => [l, String(l)]), 'Pilih lantai');
            lantai.disabled = !gedung.value;
            if (selected) lantai.value = String(selected);
        }

        // Nomor ruangan (angka) + gedung + lantai → room_id, sama seperti Kelola Ruangan
        function resolveRoom() {
            nomor.disabled = !lantai.value;
            const r = rooms.find(r => r.gedung === gedung.value && String(r.lantai) === String(lantai.value) && String(r.ruangan) === String(nomor.value));
            roomId.value = r ? r.id : '';
            if (r) {
                info.textContent = `${r.nama} · kapasitas ${r.kapasitas} orang`;
                info.style.color = '';
            } else if (gedung.value && lantai.value && nomor.value) {
                const ada = rooms.filter(x => x.gedung === gedung.value && String(x.lantai) === String(lantai.value)).map(x => x.ruangan);
                info.textContent = 'Ruangan tidak ditemukan. Nomor yang tersedia: ' + ada.join(', ');
                info.style.color = 'var(--pr-rejected-fg)';
            } else {
                info.textContent = 'Pilih gedung dan lantai, lalu isi nomor ruangan.';
                info.style.color = '';
            }
            refreshSesi();
        }

        // Tandai sesi yang Terpakai (sudah disetujui) atau Lewat (hari ini, jam sudah lewat)
        function refreshSesi() {
            const busy = ((taken[roomId.value] || {})[tanggal.value]) || [];
            chips.forEach(chip => {
                const terpakai = busy.includes(Number(chip.dataset.sesi));
                const lewat = tanggal.value === today && chip.dataset.selesai <= jamSekarang;
                chip.disabled = terpakai || lewat;
                if (chip.disabled && chip.checked) chip.checked = false;
                chip.nextElementSibling.querySelector('.ket').textContent =
                    terpakai ? 'Dipakai' : lewat ? 'Lewat' : (chip.checked ? 'Dipilih' : 'Tersedia');
            });

            // Ringkasan sesi terpilih, contoh "3 sesi dipilih: Sesi 3–5 · 09.00–12.00"
            const dipilih = [...chips].filter(c => c.checked).map(c => Number(c.dataset.sesi)).sort((a, b) => a - b);
            if (!dipilih.length) { ringkas.textContent = ''; return; }
            const urut = dipilih.every((n, i) => i === 0 || n === dipilih[i - 1] + 1);
            const jam = n => chips[n - 1].nextElementSibling.querySelector('.jam').textContent.replace(/\s/g, '');
            const mulai = jam(dipilih[0]).split('–')[0], selesai = jam(dipilih[dipilih.length - 1]).split('–')[1];
            ringkas.textContent = dipilih.length + ' sesi dipilih: ' + (dipilih.length === 1
                ? 'Sesi ' + dipilih[0] + ' · ' + mulai + '–' + selesai
                : urut ? 'Sesi ' + dipilih[0] + '–' + dipilih[dipilih.length - 1] + ' · ' + mulai + '–' + selesai
                : 'Sesi ' + dipilih.join(', '));
        }

        gedung.addEventListener('change', () => { loadLantai(); resolveRoom(); });
        lantai.addEventListener('change', resolveRoom);
        nomor.addEventListener('input', resolveRoom);
        tanggal.addEventListener('change', refreshSesi);
        chips.forEach(c => c.addEventListener('change', refreshSesi));

        // Unggah surat: tampilkan nama file terpilih, dukung seret-lepas, cek ukuran & format di sisi klien
        const surat = document.getElementById('surat');
        const drop = document.getElementById('suratDrop');
        const suratNama = document.getElementById('suratNama');
        const suratInfo = document.getElementById('suratInfo');
        const MAX = 2 * 1024 * 1024;
        function tampilSurat() {
            const f = surat.files[0];
            drop.classList.toggle('terisi', !!f);
            document.getElementById('suratIkon').className = 'bi surat-drop-ikon ' + (f ? 'bi-file-earmark-text' : 'bi-cloud-arrow-up');
            if (!f) { suratNama.textContent = 'Pilih file atau seret ke sini'; suratInfo.textContent = 'PDF, DOC, atau DOCX · maks. 2 MB'; suratInfo.style.color = ''; return; }
            const okFormat = /\.(pdf|docx?)$/i.test(f.name);
            suratNama.textContent = f.name;
            suratInfo.textContent = !okFormat ? 'Format harus PDF, DOC, atau DOCX'
                : f.size > MAX ? 'Ukuran file melebihi 2 MB'
                : Math.max(1, Math.round(f.size / 1024)) + ' KB · klik untuk mengganti';
            suratInfo.style.color = (!okFormat || f.size > MAX) ? 'var(--pr-rejected-fg)' : '';
        }
        surat.addEventListener('change', tampilSurat);
        ['dragenter', 'dragover'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.add('drag'); }));
        ['dragleave', 'drop'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.remove('drag'); }));
        drop.addEventListener('drop', ev => { if (ev.dataTransfer.files.length) { surat.files = ev.dataTransfer.files; tampilSurat(); } });

        // Isi awal: dari old() saat validasi gagal, atau dari tautan Jadwal Ruangan
        const current = awalRoom ? rooms.find(r => String(r.id) === String(awalRoom)) : null;
        loadGedung(current ? current.gedung : null);
        loadLantai(current ? current.lantai : null);
        if (current) nomor.value = current.ruangan;
        resolveRoom();
    })();
</script>
@endpush
