<div>
    <!-- Happiness is not something readymade. It comes from your own actions. - Dalai Lama -->
</div>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — BRMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
<div class="min-h-screen flex">
    {{-- Sidebar --}}
    <aside class="w-64 bg-[#0F2544] text-slate-100 hidden lg:flex lg:flex-col shrink-0">
        <div class="h-16 px-6 flex items-center gap-2.5 border-b border-white/10">
            <span class="h-8 w-8 rounded bg-blue-600 flex items-center justify-center font-bold text-sm">BR</span>
            <div>
                <div class="font-bold text-sm tracking-wide">BRMS</div>
                <div class="text-[11px] text-slate-400">{{ $portalLabel }}</div>
            </div>
        </div>
        <nav class="flex-1 p-4 space-y-1 text-sm">
            {!! $sidebarLinks !!}
        </nav>
        <div class="p-4 border-t border-white/10 text-xs text-slate-400">
            <div class="font-medium text-white truncate">{{ auth()->user()->name }}</div>
            <div class="truncate">{{ auth()->user()->email }}</div>
        </div>
    </aside>

    {{-- Main Area --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between sticky top-0 z-30">
            <h1 class="text-lg font-semibold text-[#0F2544]">@yield('page_title', 'Dashboard')</h1>
            <div class="flex items-center gap-4">
                <a href="{{ route('notifications.index') }}" class="relative text-slate-600 hover:text-[#0F2544] text-sm font-medium">
                    Notifikasi
                    @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
                    @if ($unread > 0)
                        <span class="ml-1 inline-flex items-center justify-center px-1.5 py-0.5 text-[11px] font-bold rounded-full bg-blue-600 text-white">{{ $unread }}</span>
                    @endif
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="p-6 max-w-7xl w-full mx-auto space-y-6">
            @if (session('success'))
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
            @endif
            @if (session('warning'))
                <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm">{{ session('warning') }}</div>
            @endif
            @if ($errors->any())
                <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>