<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Send document to {{ $shop->shop_name }}</title>
    <link rel="preload" href="https://docs.opencv.org/4.7.0/opencv.js" as="script" fetchpriority="high">
    @vite(['resources/css/app.css', 'resources/js/scan.js'])
</head>
<body class="min-h-screen bg-slate-100">
<main id="scan-page" data-upload-url="{{ $uploadUrl }}" class="mx-auto max-w-2xl p-4 md:p-8">
    <section class="rounded-2xl bg-white p-5 shadow-xl">
        <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">QuickPrint QR</p>
        <h1 class="mt-2 text-2xl font-bold">Send to {{ $shop->shop_name }}</h1>
        <p class="mt-2 text-sm text-slate-600">Take a clear photo or upload an already formatted PDF/image.</p>

        <label class="mt-6 block rounded-xl border-2 border-dashed border-indigo-300 p-5 text-center">
            <span class="font-semibold text-indigo-700">Choose photo or PDF</span>
            <input id="document-input" type="file" accept="image/*,.pdf,application/pdf" capture="environment"
                   class="mt-3 block w-full text-sm">
        </label>

        <label class="mt-4 flex items-center gap-3 rounded-lg bg-slate-50 p-3">
            <input id="skip-crop" type="checkbox" class="h-5 w-5">
            <span>
                <strong>Already formatted (skip crop)</strong>
                <small class="block text-slate-500">Send the original file without changing it.</small>
            </span>
        </label>

        <div class="relative mt-5 overflow-hidden rounded-xl bg-slate-900">
            <canvas id="preview-canvas" class="block w-full"></canvas>
            <canvas id="corner-overlay" class="absolute inset-0 h-full w-full touch-none"></canvas>
        </div>

        <div class="mt-4 flex flex-wrap gap-3">
            <button id="process-button" disabled class="rounded-lg border px-4 py-2">Re-format / adjust corners</button>
            <button id="send-button" disabled class="rounded-lg bg-indigo-600 px-5 py-2 font-semibold text-white">
                Send to shop
            </button>
        </div>
        <p id="status" class="mt-4 text-sm text-slate-600">Choose a document to begin.</p>
    </section>
</main>

<script src="https://docs.opencv.org/4.7.0/opencv.js" async fetchpriority="high"
        onload="window.dispatchEvent(new Event('opencv-loaded'))"></script>
<script src="https://cdn.jsdelivr.net/gh/ColonelParrot/jscanify@1.4.0/src/jscanify.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
</body>
</html>
