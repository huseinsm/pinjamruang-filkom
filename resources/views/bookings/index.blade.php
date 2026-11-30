@extends('layouts.app')

@section('title', 'Pengajuan Saya — PinjamRuang FILKOM')

@push('styles')
<style>
    .pr-tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--pr-border); flex-wrap: wrap; }
    .pr-tabs a { padding: 10px 14px; font-size: 13px; line-height: 20px; font-weight: 500; color: var(--pr-muted); text-decoration: none; border-bottom: 2px solid transparent; margin-bottom: -1px; display: inline-flex; align-items: center; gap: 8px; }
    .pr-tabs a.active { color: var(--pr-primary); border-bottom-color: var(--pr-primary); font-weight: 600; }
    .pr-tabs .count { background: var(--pr-subtle); border-radius: 999px; padding: 1px 8px; font-size: 11px; line-height: 16px; font-weight: 600; }
    .pr-tabs a.active .count { background: var(--pr-primary-soft); color: var(--pr-primary); }
    .booking-table thead th { background: var(--pr-subtle); color: var(--pr-muted); font-size: 11px; line-height: 16px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; padding: 10px 16px; border: 0; }
    .booking-table tbody td { padding: 14px 16px; font-size: 13px; }
</style>
@endpush

@section('content')
    <div class="page-head mb-4">
        <div>
            <h1 class="t-h1">Pengajuan Saya</h1>
            <p>Riwayat seluruh pengajuan peminjaman ruangan milikmu.</p>
        </div>
        <a href="{{ route('bookings.create') }}" class="btn btn-primary">Ajukan Peminjaman</a>
    </div>

    {{-- Tab status --}}
    @php
        $tabs = [
            [null, 'Semua', $counts['all']],
            ['pending', 'Menunggu', $counts['pending']],
            ['approved', 'Disetujui', $counts['approved']],
            ['rejected', 'Ditolak', $counts['rejected']],
        ];
    @endphp
    <nav class="pr-tabs mb-3" aria-label="Filter status">
        @foreach ($tabs as [$key, $label, $total])
            <a class="{{ $status === $key ? 'active' : '' }}" @if ($status === $key) aria-current="page" @endif
               href="{{ $key ? route('bookings.index', ['status' => $key]) : route('bookings.index') }}">
                {{ $label }} <span class="count">{{ $total }}</span>
            </a>
        @endforeach
    </nav>

    @if ($bookings->isEmpty())
        <div class="card">
            <div class="card-body text-center text-muted-pr py-5">
                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                <div class="small">
                    {{ $status ? 'Tidak ada pengajuan dengan status ini.' : 'Kamu belum pernah mengajukan peminjaman.' }}
                </div>
            </div>
        </div>
    @else
        {{-- Tabel untuk layar lebar --}}
        <div class="card d-none d-md-block">
            <div class="table-responsive">
                <table class="table align-middle mb-0 booking-table">
                    <thead>
                        <tr class="small text-muted-pr">
                            <th class="fw-semibold ps-3">Ruangan</th>
                            <th class="fw-semibold">Tanggal</th>
                            <th class="fw-semibold">Sesi</th>
                            <th class="fw-semibold">Keperluan</th>
                            <th class="fw-semibold">Surat</th>
                            <th class="fw-semibold">Diajukan</th>
                            <th class="fw-semibold pe-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $b)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold">{{ $b->room->nama }}</div>
                                    <div class="small text-muted-pr">Gedung {{ $b->room->gedung }} · Lt {{ $b->room->lantai }}</div>
                                </td>
                                <td>{{ $b->tanggal->translatedFormat('D, j M Y') }}</td>
                                <td class="text-nowrap">Sesi {{ $b->sesi }} · {{ $b->jam_sesi }}</td>
                                <td class="small">{{ $b->keperluan }}</td>
                                <td class="small">@include('bookings._surat', ['booking' => $b])</td>
                                <td class="small text-muted-pr">{{ $b->created_at->translatedFormat('j M Y') }}</td>
                                <td class="pe-3">@include('bookings._status', ['status' => $b->status])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Kartu untuk layar kecil --}}
        <div class="d-md-none d-grid gap-2">
            @foreach ($bookings as $b)
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div class="fw-bold">{{ $b->room->nama }}</div>
                            @include('bookings._status', ['status' => $b->status])
                        </div>
                        <div class="small text-muted-pr mb-2">{{ $b->tanggal->translatedFormat('D, j M Y') }} · Sesi {{ $b->sesi }}</div>
                        <div class="small">{{ $b->keperluan }}</div>
                        <div class="small mt-1">@include('bookings._surat', ['booking' => $b])</div>
                        <hr class="my-2">
                        <div class="small text-muted-pr">Diajukan {{ $b->created_at->translatedFormat('j M Y') }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mt-3">
            <div class="small text-muted-pr">
                Menampilkan {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} dari {{ $bookings->total() }} pengajuan
            </div>
            @if ($bookings->hasPages())
                {{ $bookings->links('pagination::bootstrap-5') }}
            @endif
        </div>
    @endif
@endsection
