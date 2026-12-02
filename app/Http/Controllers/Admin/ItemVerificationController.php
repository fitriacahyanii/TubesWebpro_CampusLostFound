<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ItemVerificationController extends Controller
{
    public function verify(Item $item): RedirectResponse
    {
        if ($item->status !== Item::STATUS_MENUNGGU) {
            return back()->with('error', 'Laporan ini sudah diproses.');
        }

        $item->update(['status' => Item::STATUS_TERVERIFIKASI, 'alasan_penolakan' => null]);

        return back()->with('status', "Laporan \"{$item->nama}\" diverifikasi.");
    }

    public function reject(Request $request, Item $item): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:500']]);

        if ($item->status !== Item::STATUS_MENUNGGU) {
            return back()->with('error', 'Laporan ini sudah diproses.');
        }

        $item->update(['status' => Item::STATUS_DITOLAK, 'alasan_penolakan' => $data['alasan']]);

        return back()->with('status', "Laporan \"{$item->nama}\" ditolak.");
    }
}
