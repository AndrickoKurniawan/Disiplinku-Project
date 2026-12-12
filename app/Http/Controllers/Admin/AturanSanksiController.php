<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AturanSanksiPoin;
use App\Models\AturanSp;
use Illuminate\View\View;

class AturanSanksiController extends Controller
{
    public function index(): View
    {
        return view('admin.aturan-sanksi.index', [
            'daftarSp' => AturanSp::query()->orderBy('tingkat_sp')->get(),
            'daftarSanksiPoin' => AturanSanksiPoin::query()->orderBy('batas_poin')->get(),
        ]);
    }
}
