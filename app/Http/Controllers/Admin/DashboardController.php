<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Item;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                ['Laporan menunggu', Item::where('status', Item::STATUS_MENUNGGU)->count()],
                ['Klaim menunggu', Claim::where('status', Claim::STATUS_MENUNGGU)->count()],
                ['Terverifikasi', Item::where('status', Item::STATUS_TERVERIFIKASI)->count()],
                ['Dikembalikan', Item::where('status', Item::STATUS_DIKEMBALIKAN)->count()],
            ],
            'pending' => Item::with('pelapor')->where('status', Item::STATUS_MENUNGGU)->oldest()->get(),
            // Klaim menunggu diperiksa + klaim disetujui yang belum dikonfirmasi pengembaliannya.
            'claims' => Claim::with(['item', 'pengklaim'])
                ->whereIn('status', [Claim::STATUS_MENUNGGU, Claim::STATUS_DISETUJUI])
                ->whereNull('dikembalikan_at')
                ->oldest()->get(),
        ]);
    }
}
