@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
<x-page-title title="Dashboard Admin" subtitle="Verifikasi laporan, periksa klaim, dan konfirmasi pengembalian" />

<div class="mx-auto mb-6 grid max-w-5xl gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ($stats as [$label, $n])
        <div class="rounded-2xl bg-white p-5"><p class="font-display text-3xl font-bold italic">{{ $n }}</p><p class="text-sm">{{ $label }}</p></div>
    @endforeach
</div>

<section class="panel mx-auto mb-6 max-w-5xl">
    <h2 class="mb-4 text-lg">Laporan menunggu verifikasi</h2>
    <div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-neutral-300 font-display italic"><th class="py-2">Barang</th><th>Jenis</th><th>Pelapor</th><th>Ciri rahasia</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        @forelse ($pending as $p)
            <tr class="border-b border-neutral-200 align-top">
                <td class="py-3 font-semibold">{{ $p->nama }}</td>
                <td><x-badge :type="$p->jenis" /></td>
                <td>{{ $p->pelapor->name }}{{ $p->pelapor->nim ? " ({$p->pelapor->nim})" : '' }}</td>
                <td>{{ $p->ciri_rahasia ?: '-' }}</td>
                <td class="whitespace-nowrap text-right">
                    <form method="POST" action="{{ route('admin.laporan.verifikasi', $p) }}" class="mb-2 inline">@csrf
                        <button class="btn-ok">Verifikasi</button>
                    </form>
                    <form method="POST" action="{{ route('admin.laporan.tolak', $p) }}" class="mt-2 flex items-center justify-end gap-2">@csrf
                        <input name="alasan" required maxlength="500" placeholder="Alasan penolakan" aria-label="Alasan penolakan {{ $p->nama }}" class="input w-44 py-1 text-xs">
                        <button class="btn-danger">Tolak</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-8 text-center">Tidak ada laporan yang menunggu verifikasi.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</section>

<section class="panel mx-auto max-w-5xl">
    <h2 class="mb-4 text-lg">Klaim menunggu pemeriksaan</h2>
    <div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead><tr class="border-b border-neutral-300 font-display italic"><th class="py-2">Barang</th><th>Pengklaim</th><th>Bukti klaim</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        @forelse ($claims as $c)
            <tr class="border-b border-neutral-200 align-top">
                <td class="py-3">
                    <p class="font-semibold">{{ $c->item->nama }}</p>
                    <p class="text-xs">Ciri rahasia pelapor: {{ $c->item->ciri_rahasia ?: '-' }}</p>
                </td>
                <td>{{ $c->pengklaim->name }}{{ $c->pengklaim->nim ? " ({$c->pengklaim->nim})" : '' }}</td>
                <td>
                    {{ $c->bukti_teks }}
                    <a href="{{ route('admin.klaim.bukti', $c) }}" target="_blank" rel="noopener" class="mt-1 block text-xs font-bold underline">Lihat foto bukti</a>
                </td>
                <td class="whitespace-nowrap text-right">
                    @if ($c->status === 'menunggu')
                        <form method="POST" action="{{ route('admin.klaim.setujui', $c) }}" class="mb-2 inline">@csrf
                            <button class="btn-ok">Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('admin.klaim.tolak', $c) }}" class="mt-2 flex items-center justify-end gap-2">@csrf
                            <input name="alasan" required maxlength="500" placeholder="Alasan penolakan" aria-label="Alasan penolakan klaim {{ $c->item->nama }}" class="input w-44 py-1 text-xs">
                            <button class="btn-danger">Tolak</button>
                        </form>
                    @else
                        <x-badge type="disetujui" class="mb-2" />
                        <form method="POST" action="{{ route('admin.klaim.kembalikan', $c) }}">@csrf
                            <button class="btn-primary">Konfirmasi pengembalian</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="py-8 text-center">Tidak ada klaim yang perlu diperiksa.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</section>
@endsection
