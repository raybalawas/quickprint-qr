<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Print document</title>
    <style>
        html, body { margin: 0; padding: 0; background: #fff; }
        iframe { width: 210mm; height: 297mm; border: 0; }
        @page { size: A4; margin: 0; }
        @media print {
            html, body, iframe { width: 210mm; height: 297mm; }
        }
    </style>
</head>
<body>
<iframe id="print-frame" src="{{ $downloadUrl }}" title="Document to print"></iframe>
<script>
const frame = document.getElementById('print-frame');
const purgeUrl = @json(route('prints.purge', ['token' => $token, 'log' => $logId]));
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

frame.addEventListener('load', () => {
    window.print();
});

window.addEventListener('afterprint', async () => {
    await fetch(purgeUrl, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
        },
    });
});
</script>
</body>
</html>
