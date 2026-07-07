<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-stone-50 font-sans antialiased min-h-screen flex items-center justify-center p-4">
    <div class="bg-white border border-stone-200/70 rounded-lg p-10 text-center max-w-sm w-full">
        <p class="text-xs uppercase tracking-[0.2em] text-amber-800 font-medium">Error 403</p>
        <h1 class="mt-4 text-4xl font-semibold text-stone-900 tracking-tight">Akses ditolak</h1>
        <p class="mt-4 text-stone-500 text-sm leading-relaxed">Anda tidak punya izin untuk membuka halaman ini. Hubungi Super Admin kalau butuh akses.</p>
        <a href="{{ url('/') }}" class="inline-block mt-8 rounded-lg bg-stone-900 text-white px-6 py-3 text-sm font-medium hover:bg-stone-800 transition">
            Kembali ke beranda
        </a>
    </div>
</body>
</html>
