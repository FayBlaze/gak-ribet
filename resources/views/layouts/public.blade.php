<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'BRMS — Building Reservation Management System')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">
    <header class="bg-[#0F2544] text-white shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('public.home') }}" class="flex items-center gap-2.5 font-bold tracking-tight text-lg">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded bg-blue-600 text-white text-sm font-extrabold">BR</span>
                <span>BRMS</span>
            </a>
            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-200">
                <a href="{{ route('public.home') }}" class="hover:text-white transition">Beranda</a>
                <a href="{{ route('public.buildings.index') }}" class="hover:text-white transition">Katalog Gedung</a>
                <a href="{{ route('public.applications.create') }}" class="hover:text-white transition">Registrasi Organisasi</a>
            </nav>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route(auth()->user()->role->dashboardRoute()) }}" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-sm font-semibold transition">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-sm font-semibold transition">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if (session('success'))
            <div class="max-w-7xl mx-auto px-4 mt-4">
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                    {{ session('success') }}
                </div>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="bg-[#09182E] text-slate-400 py-8 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-4 text-sm">
            <p>&copy; {{ date('Y') }} Building Reservation Management System (BRMS).</p>
            <p>Zona Waktu Sistem: Asia/Jakarta (WIB)</p>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>