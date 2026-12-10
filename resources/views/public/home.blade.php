@extends('layouts.public')
@section('title', 'BRMS — Sistem Reservasi Gedung & Ruang Kelas')

@section('content')
<section class="bg-gradient-to-br from-[#0F2544] via-[#162E4D] to-[#1E3A5F] text-white py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-12 items-center">
        <div class="space-y-6">
            <span class="inline-block px-3 py-1 rounded-full bg-blue-500/20 border border-blue-400/30 text-blue-200 text-xs font-semibold uppercase tracking-wider">
                Manajemen Fasilitas Terintegrasi
            </span>
            <h1 class="text-4xl lg:text-5xl font-bold leading-tight">
                Reservasi Gedung &amp; Ruang Kelas yang Transparan dan Bebas Konflik.
            </h1>
            <p class="text-slate-300 text-lg">
                Pantau ketersediaan gedung secara real-time, ajukan peminjaman fasilitas untuk organisasi Anda, dan kelola persetujuan dalam satu platform korporat.
            </p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('public.buildings.index') }}" class="px-6 py-3 rounded-lg bg-blue-600 hover:bg-blue-500 font-semibold text-sm transition">
                    Lihat Katalog Gedung
                </a>
                <a href="{{ route('public.applications.create') }}" class="px-6 py-3 rounded-lg bg-white/10 hover:bg-white/20 border border-white/20 font-semibold text-sm transition">
                    Daftarkan Organisasi
                </a>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-4">
            <div class="bg-white/10 backdrop-blur rounded-xl p-6 border border-white/10">
                <div class="text-3xl font-bold">{{ $stats['buildings'] }}</div>
                <div class="text-xs text-slate-300 mt-1">Gedung Aktif</div>
            </div>
            <div class="bg-white/10 backdrop-blur rounded-xl p-6 border border-white/10">
                <div class="text-3xl font-bold">{{ $stats['rooms'] }}</div>
                <div class="text-xs text-slate-300 mt-1">Ruang Kelas</div>
            </div>
            <div class="bg-white/10 backdrop-blur rounded-xl p-6 border border-white/10">
                <div class="text-3xl font-bold">{{ $stats['organizations'] }}</div>
                <div class="text-xs text-slate-300 mt-1">Organisasi Terverifikasi</div>
            </div>
        </div>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="flex items-end justify-between mb-8">
        <div>
            <h2 class="text-2xl font-bold text-[#0F2544]">Katalog Gedung Unggulan</h2>
            <p class="text-slate-600 text-sm mt-1">Pilih gedung untuk melihat rincian ruang kelas dan kalender ketersediaan.</p>
        </div>
        <a href="{{ route('public.buildings.index') }}" class="text-sm font-semibold text-blue-600 hover:underline">Lihat Semua &rarr;</a>
    </div>

    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($buildings as $building)
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col">
                <div class="h-44 bg-slate-200 flex items-center justify-center overflow-hidden">
                    @if ($building->photo_path)
                        <img src="{{ asset('storage/'.$building->photo_path) }}" alt="{{ $building->name }}" class="w-full h-full object-cover">
                    @else
                        <span class="text-slate-400 text-sm font-medium">{{ $building->name }}</span>
                    @endif
                </div>
                <div class="p-5 flex-1 flex flex-col">
                    <h3 class="font-bold text-lg text-[#0F2544]">{{ $building->name }}</h3>
                    <p class="text-xs text-slate-500 mt-1">{{ $building->location }}</p>
                    <div class="mt-4 flex items-center gap-4 text-xs text-slate-600">
                        <span>Kapasitas: <strong>{{ $building->capacity }}</strong> orang</span>
                        <span>Ruang: <strong>{{ $building->active_rooms_count }}</strong></span>
                    </div>
                    <div class="mt-auto pt-5">
                        <a href="{{ route('public.buildings.show', $building) }}" class="block text-center w-full py-2.5 rounded-lg bg-[#0F2544] hover:bg-[#1E3A5F] text-white text-sm font-semibold transition">
                            Lihat Detail &amp; Jadwal
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-slate-500 col-span-3">Belum ada gedung aktif yang terdaftar.</p>
        @endforelse
    </div>
</section>
@endsection