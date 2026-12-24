<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(): View
    {
        $shops = User::query()
            ->where('role', 'shop_owner')
            ->withCount([
                'printLogs as total_jobs',
                'printLogs as printed_jobs' => fn ($query) => $query->where('status', 'printed'),
                'printLogs as received_jobs' => fn ($query) => $query->where('status', 'received'),
            ])
            ->latest('id')
            ->paginate(20);

        return view('admin.dashboard', compact('shops'));
    }

    public function toggleStatus(Request $request, User $shop): RedirectResponse
    {
        abort_unless($shop->isShopOwner(), 404);

        $shop->update(['is_active' => ! $shop->is_active]);

        return back()->with('status', $shop->is_active ? 'Shop activated.' : 'Shop suspended.');
    }
}
