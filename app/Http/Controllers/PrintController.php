<?php

namespace App\Http\Controllers;

use App\Models\PrintLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PrintController extends Controller
{
    public function show(Request $request, string $token, int $log): View
    {
        $shop = $request->user();
        $this->assertOwnedLog($shop, $log);
        $path = $this->findTempPath($shop, $token);

        return view('print.document', [
            'token' => $token,
            'logId' => $log,
            'downloadUrl' => route('prints.download', ['token' => $token]),
        ]);
    }

    public function download(Request $request, string $token): Response
    {
        $path = $this->findTempPath($request->user(), $token);
        $contents = Storage::disk('local')->get($path);

        return response($contents, 200, [
            'Content-Type' => Storage::disk('local')->mimeType($path) ?: 'application/octet-stream',
            'Cache-Control' => 'no-store, private',
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
        ]);
    }

    public function purge(Request $request, string $token, int $log): JsonResponse
    {
        $shop = $request->user();
        $path = $this->findTempPath($shop, $token);
        $this->assertOwnedLog($shop, $log);

        Storage::disk('local')->delete($path);
        $this->updateLog($shop, $log, 'printed');

        return response()->json(['message' => 'Document printed and purged.']);
    }

    public function dismiss(Request $request, string $token, int $log): JsonResponse
    {
        $shop = $request->user();
        $path = $this->findTempPath($shop, $token);
        $this->assertOwnedLog($shop, $log);

        Storage::disk('local')->delete($path);
        $this->updateLog($shop, $log, 'expired');

        return response()->json(['message' => 'Document dismissed and purged.']);
    }

    private function findTempPath(User $shop, string $token): string
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', $token) === 1, 404);

        $directory = "temp_prints/{$shop->shop_uuid}";
        $path = collect(Storage::disk('local')->files($directory))
            ->first(fn (string $file): bool => basename($file) === "{$token}.pdf"
                || basename($file) === "{$token}.jpg"
                || basename($file) === "{$token}.jpeg"
                || basename($file) === "{$token}.png");

        abort_unless($path !== null && Storage::disk('local')->exists($path), 404);

        return $path;
    }

    private function assertOwnedLog(User $shop, int $logId): void
    {
        abort_unless(
            PrintLog::whereKey($logId)
                ->where('shop_id', $shop->id)
                ->where('status', 'received')
                ->exists(),
            404
        );
    }

    private function updateLog(User $shop, int $logId, string $status): void
    {
        PrintLog::whereKey($logId)
            ->where('shop_id', $shop->id)
            ->where('status', 'received')
            ->update(['status' => $status]);
    }
}
