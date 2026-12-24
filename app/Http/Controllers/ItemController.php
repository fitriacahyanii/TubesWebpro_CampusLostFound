<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    /**
     * Katalog publik. Halaman ini hanya "kerangka"; daftar barang diambil dari
     * GET /api/katalog dan dirender di browser (resources/js/pages/katalog.js).
     */
    public function index(): View
    {
        return view('items.index', ['kategori' => Item::KATEGORI]);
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
        $data = $this->validated($request);

        $request->user()->items()->create($data + ['status' => Item::STATUS_MENUNGGU]);

        return redirect()->route('status.index')
            ->with('status', 'Laporan terkirim dan menunggu verifikasi admin.');
    }

    public function edit(Request $request, Item $item): View
    {
        $this->pastikanBolehUbah($request, $item);

        return view('items.create', compact('item'));
    }

    /** Laporan yang diubah harus diverifikasi ulang. */
    public function update(Request $request, Item $item): RedirectResponse
    {
        $this->pastikanBolehUbah($request, $item);
        $data = $this->validated($request);
        $lama = $item->foto;

        $item->update($data + ['status' => Item::STATUS_MENUNGGU, 'alasan_penolakan' => null]);

        if ($lama && isset($data['foto'])) {
            Storage::disk('public')->delete($lama);
        }

        return redirect()->route('status.index')->with('status', 'Laporan diperbarui dan menunggu verifikasi ulang.');
    }

    public function destroy(Request $request, Item $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        // Riwayat klaim tidak boleh ikut terhapus.
        if ($item->status === Item::STATUS_DIKEMBALIKAN || $item->claims()->exists()) {
            return back()->with('error', 'Laporan yang sudah punya klaim tidak bisa dihapus.');
        }

        if ($item->foto) {
            Storage::disk('public')->delete($item->foto);
        }
        $item->delete();

        return redirect()->route('status.index')->with('status', 'Laporan dihapus.');
    }

    private function pastikanBolehUbah(Request $request, Item $item): void
    {
        abort_unless($item->user_id === $request->user()->id, 403);
        abort_unless(in_array($item->status, [Item::STATUS_MENUNGGU, Item::STATUS_DITOLAK], true), 403);
    }

    private function validated(Request $request): array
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

        return $data;
    }

    /** "Status Laporan": daftar diambil dari GET /api/laporan-saya (client-side rendering). */
    public function status(): View
    {
        return view('reports.status');
    }
}
