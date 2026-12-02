@extends('layouts.app')
@section('title', 'Klaim Barang')
@section('content')
<x-page-title title="Klaim Barang" subtitle="Pantau klaim kepemilikan yang kamu ajukan" />
<section class="panel mx-auto max-w-3xl">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg">Klaim Saya</h2>
        <a href="{{ route('katalog', ['status' => 'ditemukan']) }}" class="btn-primary">Cari barang untuk diklaim</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr class="border-b border-neutral-300 font-display italic"><th class="py-2">Barang</th><th>Tanggal klaim</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($claims as $c)
                <tr class="border-b border-neutral-200">
                    <td class="py-3 font-semibold">{{ $c->item->nama }}</td>
                    <td>{{ $c->tanggal_label }}</td>
                    <td><x-badge :type="$c->dikembalikan_at ? 'dikembalikan' : $c->status" />
                        @if ($c->status === 'ditolak' && $c->alasan_penolakan)<p class="mt-1 text-xs text-red-700">Alasan: {{ $c->alasan_penolakan }}</p>@endif</td>
                    <td class="text-right text-xs">
                        @if ($c->status === 'disetujui' && ! $c->dikembalikan_at) Hubungi admin untuk pengambilan barang @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center">Belum ada klaim yang kamu ajukan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
