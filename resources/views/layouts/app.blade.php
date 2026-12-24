<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'QuickPrint QR' }}</title>
    <script>
        window.quickprintReverbKey = @json(config('broadcasting.connections.reverb.key'));
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    @yield('content')
    @stack('scripts')
</body>
</html>
