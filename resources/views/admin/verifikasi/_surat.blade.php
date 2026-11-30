{{-- Tautan surat permohonan yang diunggah pemohon (kolom surat_path dari fitur Pengajuan).
     Peminjaman yang dicatat manual oleh admin tidak punya surat. --}}
@if ($booking->surat_path)
    <a href="{{ url('/pengajuan/'.$booking->id.'/surat') }}" target="_blank" rel="noopener" class="link-surat" title="{{ $booking->surat_nama }}">
        <i class="bi bi-file-earmark-text"></i> Lihat surat
    </a>
@elseif (! $booking->is_manual)
    <span class="t-small text-faint">Belum ada surat</span>
@endif
