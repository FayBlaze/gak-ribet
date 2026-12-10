@extends('layouts.public')
@section('title', $building->name.' — BRMS')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
    <div class="bg-white rounded-xl border border-slate-200 p-6 lg:p-8 grid lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-4">
            <h1 class="text-3xl font-bold text-[#0F2544]">{{ $building->name }}</h1>
            <p class="text-sm text-slate-500">{{ $building->location }}</p>
            <p class="text-slate-700 leading-relaxed">{{ $building->description }}</p>
            <div class="flex flex-wrap gap-2 pt-2">
                @foreach ($building->facilities ?? [] as $facility)
                    <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-medium">{{ $facility }}</span>
                @endforeach
            </div>
        </div>
        <div class="bg-slate-50 rounded-xl p-5 border border-slate-200 space-y-4">
            <div>
                <div class="text-xs text-slate-500">Kapasitas Gedung</div>
                <div class="text-2xl font-bold text-[#0F2544]">{{ $building->capacity }} Orang</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Skema Reservasi Gedung</div>
                <div class="text-sm font-semibold text-slate-800">Per Hari (Inklusif &amp; Eksklusif)</div>
            </div>
            @auth
                @if (auth()->user()->isOrganizationUser())
                    <a href="{{ route('organization.reservations.create', ['building_id' => $building->id]) }}" class="block text-center w-full py-2.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold">
                        Ajukan Reservasi Gedung
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}" class="block text-center w-full py-2.5 rounded-lg bg-[#0F2544] text-white text-sm font-semibold">
                    Masuk untuk Memesan
                </a>
            @endauth
        </div>
    </div>

    {{-- Kalender Ketersediaan --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-[#0F2544]">Kalender Ketersediaan</h2>
                <p class="text-xs text-slate-500">Menampilkan jadwal reservasi yang telah disetujui (WIB).</p>
            </div>
            <div class="flex items-center gap-3">
                <select id="filterRoom" class="rounded-lg border-slate-300 text-sm">
                    <option value="">Semua (Gedung &amp; Ruang)</option>
                    @foreach ($building->activeRooms as $room)
                        <option value="{{ $room->id }}">{{ $room->name }} (Kap. {{ $room->capacity }})</option>
                    @endforeach
                </select>
                <input type="month" id="filterMonth" value="{{ now()->format('Y-m') }}" class="rounded-lg border-slate-300 text-sm">
            </div>
        </div>
        <div id="availabilityList" class="divide-y divide-slate-200 text-sm">
            <p class="py-4 text-slate-500">Memuat jadwal...</p>
        </div>
    </div>

    {{-- Daftar Ruang Kelas --}}
    <div class="space-y-4">
        <h2 class="text-xl font-bold text-[#0F2544]">Daftar Ruang Kelas ({{ $building->activeRooms->count() }})</h2>
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($building->activeRooms as $room)
                <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-[#0F2544]">{{ $room->name }}</h3>
                        <span class="text-xs px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold">Per Jam</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Kapasitas: {{ $room->capacity }} orang</p>
                    <div class="flex flex-wrap gap-1.5 mt-3">
                        @foreach ($room->facilities ?? [] as $f)
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px]">{{ $f }}</span>
                        @endforeach
                    </div>
                    @auth
                        @if (auth()->user()->isOrganizationUser())
                            <a href="{{ route('organization.reservations.create', ['building_id' => $building->id, 'room_id' => $room->id]) }}" class="mt-auto pt-4 block text-center text-sm font-semibold text-blue-600 hover:underline">
                                Pesan Ruang Ini &rarr;
                            </a>
                        @endif
                    @endauth
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const buildingId = {{ $building->id }};
    const roomSelect = document.getElementById('filterRoom');
    const monthInput = document.getElementById('filterMonth');
    const container = document.getElementById('availabilityList');

    async function loadSchedule() {
        const params = new URLSearchParams({
            building_id: buildingId,
            month: monthInput.value,
        });
        if (roomSelect.value) params.append('room_id', roomSelect.value);

        container.innerHTML = '<p class="py-4 text-slate-500">Memuat jadwal...</p>';
        const res = await fetch(`{{ route('public.availability') }}?${params.toString()}`);
        const data = await res.json();

        if (!data.events.length) {
            container.innerHTML = '<p class="py-4 text-emerald-700 font-medium">Tidak ada jadwal terblokir pada bulan ini. Fasilitas tersedia.</p>';
            return;
        }

        container.innerHTML = data.events.map(ev => `
            <div class="py-3 flex items-center justify-between gap-4">
                <div>
                    <div class="font-semibold text-[#0F2544]">${ev.title}</div>
                    <div class="text-xs text-slate-500">${ev.date}${ev.type === 'building' ? ' s.d. ' + ev.inclusive_end_date + ' (Eksklusif Gedung)' : ''}</div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold ${ev.status === 'approved' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700'}">
                    ${ev.status === 'approved' ? 'Terpesan' : 'Pending'}
                </span>
            </div>
        `).join('');
    }

    roomSelect.addEventListener('change', loadSchedule);
    monthInput.addEventListener('change', loadSchedule);
    loadSchedule();
});
</script>
@endpush