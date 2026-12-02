<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    /** Katalog publik: hanya laporan terverifikasi / dikembalikan. */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'nama' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', Rule::in(Item::KATEGORI)],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in([Item::JENIS_HILANG, Item::JENIS_DITEMUKAN])],
        ]);

        $items = Item::publik()
            ->filter($filters)
            ->latest('tanggal')->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('items.index', [
            'items' => $items,
            'total' => Item::publik()->count(),
        ]);
    }

    public function show(Request $request, Item $item): View
    {
        $user = $request->user();

        // Laporan yang belum/tidak lolos verifikasi hanya boleh dilihat pemilik dan admin.
        abort_unless(
            $item->isPublik() || ($user && ($user->isAdmin() || $user->id === $item->user_id)),
            404
        );

        $sudahMengklaim = $user && ! $user->isAdmin()
            && $item->claims()->where('user_id', $user->id)
                ->whereIn('status', ['menunggu', 'disetujui'])->exists();

        return view('items.show', [
            'item' => $item,
            'bisaKlaim' => $item->bisaDiklaim()
                && $user?->role === 'mahasiswa'
                && $user->id !== $item->user_id
                && ! $sudahMengklaim,
            'sudahMengklaim' => $sudahMengklaim,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in([Item::JENIS_HILANG, Item::JENIS_DITEMUKAN])],
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::in(Item::KATEGORI)],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'lokasi' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'ciri_rahasia' => ['nullable', 'string', 'max:500'],
        ]);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('barang', 'public');
        }

        $request->user()->items()->create($data + ['status' => Item::STATUS_MENUNGGU]);

        return redirect()->route('status.index')
            ->with('status', 'Laporan terkirim dan menunggu verifikasi admin.');
    }

    /** "Status Laporan": semua laporan milik user yang login. */
    public function status(Request $request): View
    {
        return view('reports.status', [
            'reports' => $request->user()->items()->latest()->get(),
        ]);
    }
}
