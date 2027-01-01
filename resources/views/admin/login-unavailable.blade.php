<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">@include('partials.favicon')@include('partials.theme')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layanan tidak tersedia — FARREL. Control Center</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:1.25rem;box-sizing:border-box;background:var(--t-bg-08080b,#08080b);color:var(--t-tx-d4d4d8,#d4d4d8);font:1rem/1.6 system-ui,sans-serif;text-align:center}
        a{color:var(--t-tx-fff,#fff)}
    </style>
</head>
<body>
    <main>
        <h1>FARREL<span style="color:var(--t-tx-e50914,#e50914)">.</span> Control Center</h1>
        <p role="alert">Layanan sedang tidak dapat dihubungi. Tunggu sebentar lalu coba lagi.</p>
        <p><a href="/admin/login">Coba lagi</a></p>
    </main>
@include('partials.theme-toggle', ['class' => 'theme-toggle-float'])
</body>
</html>
