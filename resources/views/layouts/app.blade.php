<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'Sportainment Rabbani — satu tempat untuk berbagai pengalaman olahraga di Bandung.')">
    <title>@yield('title', 'Sportainment Rabbani — Play Beyond Limits')</title>

    <link rel="icon" href="{{ asset('assets/img/logo-sportainment-bg.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    {{-- Cache-busting: versi mengikuti waktu ubah file supaya browser tidak
         memakai CSS lama setelah deploy. Dicek di dua lokasi karena sebagian
         server menyajikan dari public/assets, sebagian dari assets di root. --}}
    @php
        $cssFile = collect([
            public_path('assets/css/app.css'),
            base_path('assets/css/app.css'),
        ])->first(fn ($p) => is_file($p));
        $cssVersion = $cssFile ? filemtime($cssFile) : '1';
    @endphp
    <link href="{{ asset('assets/css/app.css') }}?v={{ $cssVersion }}" rel="stylesheet">

    @stack('styles')
</head>
<body>

<div class="announcement">
    <span>YOUR NEXT GAME STARTS HERE</span>
    <span>•</span>
    <span>UJUNGBERUNG, BANDUNG</span>
</div>

@include('layouts.partials.header')

<main>
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif
    @if (session('warning'))
        <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
    @endif
    @if (session('info'))
        <div class="alert alert-info" role="status">{{ session('info') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <span>Periksa kembali isian Anda:</span>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

@include('layouts.partials.footer')

@stack('scripts')
</body>
</html>
