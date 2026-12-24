@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $user = auth()->user();
    $ringkasan = [
        'Laporan saya' => $user->items()->count(),
        'Klaim diproses' => $user->claims()->where('status', 'menunggu')->count(),
        'Selesai dikembalikan' => $user->items()->where('status', 'dikembalikan')->count(),
    ];
    $baru = \App\Models\Item::where('status', 'terverifikasi')->where('jenis', 'ditemukan')->latest('tanggal')->limit(3)->get();
@endphp
<x-page-title :title="'Halo, '.$user->name.'.'" subtitle="Mari bantu barang yang hilang menemukan jalan pulang." />
<div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-navy p-6 text-white">
    <p class="text-lg font-bold">Kehilangan atau menemukan sesuatu?</p>
    <a href="{{ route('laporan.create') }}" class="btn-primary">+ Buat laporan</a>
</div>
<div class="mb-8 grid gap-4 sm:grid-cols-3">
    @foreach ($ringkasan as $label => $jumlah)
        <div class="panel"><p class="text-3xl font-bold">{{ $jumlah }}</p><p class="text-sm">{{ $label }}</p></div>
    @endforeach
</div>
<div class="mb-3 flex items-center justify-between">
    <h2 class="text-lg">Baru ditemukan</h2>
    <a href="{{ route('katalog') }}" class="text-sm font-bold text-brand">Lihat semua barang</a>
</div>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($baru as $b)
        <a href="{{ route('katalog.show', $b) }}" class="panel hover:border-brand">
            <p class="font-bold">{{ $b->nama }}</p>
            <p class="mt-1 text-xs">{{ $b->kategori }}<br>{{ $b->lokasi }}<br>{{ $b->tanggal_label }}</p>
        </a>
    @empty
        <p class="text-sm">Belum ada barang temuan.</p>
    @endforelse
</div>
@endsection
