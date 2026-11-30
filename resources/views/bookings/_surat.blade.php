{{-- Tautan surat permohonan pengajuan (pemilik & admin). Pakai: @include('bookings._surat', ['booking' => $b]) --}}
@if ($booking->surat_path)
    <a href="{{ url('/pengajuan/'.$booking->id.'/surat') }}" target="_blank" rel="noopener"
       class="text-decoration-none d-inline-flex align-items-center gap-1 text-nowrap" style="color: var(--pr-primary);"
       title="{{ $booking->surat_nama }}">
        <i class="bi bi-file-earmark-text"></i> Lihat surat
    </a>
@else
    <span class="text-faint">—</span>
@endif
