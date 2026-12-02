<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimReviewController extends Controller
{
    public function approve(Claim $claim): RedirectResponse
    {
        return DB::transaction(function () use ($claim) {
            $claim = Claim::whereKey($claim->id)->lockForUpdate()->firstOrFail();

            if ($claim->status !== Claim::STATUS_MENUNGGU) {
                return back()->with('error', 'Klaim ini sudah diproses.');
            }
            // Satu barang hanya boleh punya satu klaim yang disetujui.
            $ada = Claim::where('item_id', $claim->item_id)
                ->where('status', Claim::STATUS_DISETUJUI)->exists();
            if ($ada) {
                return back()->with('error', 'Barang ini sudah punya klaim yang disetujui.');
            }

            $claim->update(['status' => Claim::STATUS_DISETUJUI, 'alasan_penolakan' => null]);

            return back()->with('status', 'Klaim disetujui. Hubungi pengklaim untuk pengambilan barang.');
        });
    }

    public function reject(Request $request, Claim $claim): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:500']]);

        if ($claim->status !== Claim::STATUS_MENUNGGU) {
            return back()->with('error', 'Klaim ini sudah diproses.');
        }

        $claim->update(['status' => Claim::STATUS_DITOLAK, 'alasan_penolakan' => $data['alasan']]);

        return back()->with('status', 'Klaim ditolak.');
    }

    /** Konfirmasi barang sudah diambil pemiliknya. */
    public function markReturned(Claim $claim): RedirectResponse
    {
        return DB::transaction(function () use ($claim) {
            $claim = Claim::whereKey($claim->id)->lockForUpdate()->firstOrFail();

            if ($claim->status !== Claim::STATUS_DISETUJUI || $claim->dikembalikan_at) {
                return back()->with('error', 'Hanya klaim yang disetujui yang bisa dikonfirmasi pengembaliannya.');
            }

            $claim->update(['dikembalikan_at' => now()]);
            $claim->item()->update(['status' => Item::STATUS_DIKEMBALIKAN]);

            // Klaim lain yang masih menunggu untuk barang ini otomatis ditolak.
            Claim::where('item_id', $claim->item_id)
                ->where('status', Claim::STATUS_MENUNGGU)
                ->update([
                    'status' => Claim::STATUS_DITOLAK,
                    'alasan_penolakan' => 'Barang sudah dikembalikan kepada pemiliknya.',
                ]);

            return back()->with('status', 'Pengembalian barang dikonfirmasi.');
        });
    }

    /** Foto bukti kepemilikan (disk privat) — hanya admin. */
    public function proof(Claim $claim): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($claim->bukti_foto), 404);

        return Storage::disk('local')->response($claim->bukti_foto);
    }
}
