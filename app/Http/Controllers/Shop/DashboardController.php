<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $shop = $request->user();

        return view('shop.dashboard', [
            'shop' => $shop,
            'scanUrl' => route('scan.show', ['shop_uuid' => $shop->shop_uuid]),
        ]);
    }

    public function downloadQr(Request $request): Response
    {
        $shop = $request->user();
        $svg = QrCode::format('svg')
            ->size(360)
            ->margin(2)
            ->generate(route('scan.show', ['shop_uuid' => $shop->shop_uuid]));

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="quickprint-qr.svg"',
        ]);
    }
}
