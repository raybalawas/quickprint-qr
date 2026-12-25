<?php

namespace App\Http\Controllers\Customer;

use App\Events\DocumentReceived;
use App\Http\Controllers\Controller;
use App\Models\PrintLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ScanController extends Controller
{
    public function show(string $shop_uuid): View
    {
        $shop = $this->findActiveShop($shop_uuid);

        return view('customer.scan', [
            'shop' => $shop,
            'uploadUrl' => route('scan.upload', ['shop_uuid' => $shop_uuid]),
        ]);
    }

    public function upload(Request $request, string $shop_uuid): JsonResponse
    {
        $shop = $this->findActiveShop($shop_uuid);

        $validated = $request->validate([
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:20480'],
            'document_type' => ['required', 'in:pdf,image'],
        ]);

        $file = $validated['document'];
        $token = Str::random(40);
        $extension = strtolower($file->getClientOriginalExtension());
        $relativePath = "temp_prints/{$shop_uuid}/{$token}.{$extension}";

        Storage::disk('local')->putFileAs(
            "temp_prints/{$shop_uuid}",
            $file,
            "{$token}.{$extension}"
        );

        $log = PrintLog::create([
            'shop_id' => $shop->id,
            'document_type' => $validated['document_type'],
            'status' => 'received',
            'created_at' => now(),
        ]);

        Event::dispatch(new DocumentReceived(
            shopUuid: $shop_uuid,
            token: $token,
            documentType: $validated['document_type'],
            logId: $log->id,
        ));

        return response()->json([
            'message' => 'Document sent to the shop.',
            'token' => $token,
        ]);
    }

    private function findActiveShop(string $shop_uuid): User
    {
        return User::query()
            ->where('role', 'shop_owner')
            ->where('shop_uuid', $shop_uuid)
            ->where('is_active', true)
            ->firstOrFail();
    }
}
