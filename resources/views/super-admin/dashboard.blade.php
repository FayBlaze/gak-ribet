@extends('layouts.super-admin')
@section('title', 'Super Admin Dashboard')
@section('page_title', 'Ringkasan Sistem BRMS')

@section('content')
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-5"><div class="text-xs text-slate-500">Total Gedung</div><div class="text-2xl font-bold text-[#0F2544] mt-1">{{ $stats['buildings'] }}</div></div>
    <div class="bg-white rounded-xl border border-slate-200 p-5"><div class="text-xs text-slate-500">Total Ruang Kelas</div><div class="text-2xl font-bold text-[#0F2544] mt-1">{{ $stats['rooms'] }}</div></div>
    <div class="bg-white rounded-xl border border-slate-200 p-5"><div class="text-xs text-slate-500">Organisasi Terverifikasi</div><div class="text-2xl font-bold text-[#0F2544] mt-1">{{ $stats['organizations'] }}</div></div>
    <div class="bg-white rounded-xl border border-slate-200 p-5"><div class="text-xs text-slate-500">Pengajuan Pending</div><div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['pending_applications'] }}</div></div>
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <h2 class="font-bold text-[#0F2544]">Statistik Status Reservasi</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm">
            @foreach (['pending', 'approved', 'rejected', 'cancelled', 'completed'] as $st)
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <div class="text-xs text-slate-500 uppercase">{{ $st }}</div>
                    <div class="text-xl font-bold text-[#0F2544]">{{ $statusBreakdown[$st] ?? 0 }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <h2 class="font-bold text-[#0F2544]">Grafik Penggunaan Gedung (Approved)</h2>
        @php $maxCount = max(1, (int) $facilityUsage->max('approved_reservations_count')); @endphp
        <div class="space-y-3">
            @foreach ($facilityUsage as $item)
                @php $pct = round(($item->approved_reservations_count / $maxCount) * 100); @endphp
                <div>
                    <div class="flex justify-between text-xs font-medium text-slate-700 mb-1">
                        <span>{{ $item->name }}</span>
                        <span>{{ $item->approved_reservations_count }} reservasi</span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-blue-600 rounded-full" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection