@section('title', 'Dashboard Admin — PinjamRuang FILKOM')
@extends('layouts.admin')

@push('styles')
<style>
    .pr-table tbody td:nth-child(2),.pr-table tbody td:nth-child(3){white-space:nowrap;}
    .stat-dot{display:inline-block;width:8px;height:8px;border-radius:2px;margin-right:6px;}
</style>
@endpush

@section('content')
@php
    $kartu = [
        ['Menunggu verifikasi', $stats['pending'],  'Perlu ditinjau',                 'var(--pr-pending-fg)'],
        ['Disetujui hari ini',  $stats['approved'], 'Hari ini',                       'var(--pr-approved-fg)'],
        ['Ditolak',             $stats['rejected'], 'Minggu ini',                     'var(--pr-rejected-fg)'],
        ['Total ruangan',       $stats['rooms'],    "di {$stats['gedung']} gedung",   'var(--pr-primary)'],
    ];
@endphp

<div class="page-head">
    <div>
        <h1 class="t-h1">Dashboard</h1>
        <p class="t-body">{{ $now->locale('id')->translatedFormat('l, j F Y') }} · Selamat bertugas, {{ auth()->user()->name }}</p>
    </div>
    <a href="{{ route('admin.verifications.index') }}" class="btn btn-primary btn-sm">Verifikasi Pengajuan</a>
</div>

<div class="row g-3 mb-4">
    @foreach ($kartu as [$label, $nilai, $ket, $warna])
        <div class="col-6 col-xl-3"><div class="pr-card p-4 h-100 d-flex flex-column gap-1">
            <span class="t-small text-muted-pr"><span class="stat-dot" style="background:{{ $warna }}"></span>{{ $label }}</span>
            <span class="t-h1">{{ $nilai }}</span>
            <span class="t-small text-faint">{{ $ket }}</span>
        </div></div>
    @endforeach
</div>

<div class="pr-card">
    <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="t-h3 mb-0">Antrean pengajuan</h2>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.verifications.index') }}">Lihat semua <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0 pr-table">
            <thead><tr><th>Pemohon</th><th>Ruangan</th><th>Jadwal</th><th>Keperluan</th><th></th></tr></thead>
            <tbody>
                @forelse ($queue as $b)
                    <tr>
                        <td>
                            <div class="t-label">{{ $b->nama_pemohon }}</div>
                            @if ($b->is_manual)
                                <span class="pill-manual">Dicatat admin</span>
                            @else
                                <div class="t-small text-muted-pr">{{ $b->user->email }}</div>
                            @endif
                        </td>
                        <td><div class="t-label">{{ $b->room->kode }}</div><div class="t-small text-muted-pr">Gedung {{ $b->room->gedung }} · Lt {{ $b->room->lantai }}</div></td>
                        <td><div class="t-label">{{ $b->tanggal_label }}</div><div class="t-small text-muted-pr">{{ $b->label_sesi }}</div></td>
                        <td>{{ $b->keperluan }}<div class="mt-1">@include('admin.verifikasi._surat', ['booking' => $b])</div></td>
                        <td class="text-end"><a href="{{ route('admin.verifications.index', ['status' => 'menunggu']) }}" class="btn btn-secondary-pr btn-sm">Tinjau</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-5 text-muted-pr">Tidak ada pengajuan yang menunggu verifikasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
