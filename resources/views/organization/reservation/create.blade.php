@extends('layouts.organization')
@section('title', 'Ajukan Reservasi')
@section('page_title', 'Ajukan Reservasi Fasilitas')

@section('content')
<form method="POST" action="{{ route('organization.reservations.store') }}" class="bg-white rounded-xl border border-slate-200 p-6 space-y-6 max-w-3xl">
    @csrf

    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Jenis Reservasi</label>
            <select name="reservation_type" id="reservationType" class="w-full rounded-lg border-slate-300 text-sm" required>
                <option value="building" @selected(old('reservation_type', $selectedRoomId ? 'room' : 'building') === 'building')>Gedung (Per Hari — Eksklusif)</option>
                <option value="room" @selected(old('reservation_type', $selectedRoomId ? 'room' : 'building') === 'room')>Ruang Kelas (Per Jam)</option>
            </select>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Pilih Gedung</label>
            <select name="building_id" id="buildingSelect" class="w-full rounded-lg border-slate-300 text-sm" required>
                <option value="">-- Pilih Gedung --</option>
                @foreach ($buildings as $b)
                    <option value="{{ $b->id }}" data-capacity="{{ $b->capacity }}" @selected(old('building_id', $selectedBuildingId) == $b->id)>
                        {{ $b->name }} (Kap. {{ $b->capacity }})
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div id="roomWrapper" class="hidden">
        <label class="block text-sm font-semibold text-slate-700 mb-1">Pilih Ruang Kelas</label>
        <select name="room_id" id="roomSelect" class="w-full rounded-lg border-slate-300 text-sm">
            <option value="">-- Pilih Ruang Kelas --</option>
        </select>
    </div>

    {{-- Building Date Range --}}
    <div id="buildingDatesWrapper" class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Mulai (Inklusif)</label>
            <input type="date" name="start_date" value="{{ old('start_date') }}" min="{{ now()->toDateString() }}" class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Selesai (Inklusif)</label>
            <input type="date" name="end_date" value="{{ old('end_date') }}" min="{{ now()->toDateString() }}" class="w-full rounded-lg border-slate-300 text-sm">
        </div>
    </div>

    {{-- Room Hourly Range --}}
    <div id="roomTimeWrapper" class="grid sm:grid-cols-3 gap-4 hidden">
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal</label>
            <input type="date" name="date" value="{{ old('date') }}" min="{{ now()->toDateString() }}" class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Jam Mulai (WIB)</label>
            <input type="time" name="start_time" value="{{ old('start_time', '09:00') }}" class="w-full rounded-lg border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Jam Selesai (WIB)</label>
            <input type="time" name="end_time" value="{{ old('end_time', '11:00') }}" class="w-full rounded-lg border-slate-300 text-sm">
        </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Tujuan Kegiatan</label>
            <input type="text" name="purpose" value="{{ old('purpose') }}" required class="w-full rounded-lg border-slate-300 text-sm" placeholder="Contoh: Seminar Nasional Kepemimpinan">
        </div>
        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Jumlah Peserta</label>
            <input type="number" name="participant_count" value="{{ old('participant_count') }}" min="1" required class="w-full rounded-lg border-slate-300 text-sm">
        </div>
    </div>

    <div>
        <label class="block text-sm font-semibold text-slate-700 mb-1">Catatan Tambahan</label>
        <textarea name="notes" rows="3" class="w-full rounded-lg border-slate-300 text-sm">{{ old('notes') }}</textarea>
    </div>

    <div class="flex justify-end gap-3 pt-2">
        <a href="{{ route('organization.reservations.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700">Batal</a>
        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#0F2544] hover:bg-[#1E3A5F] text-white text-sm font-semibold">
            Kirim Pengajuan Reservasi
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
const roomsByBuilding = @json($buildings->mapWithKeys(fn($b) => [$b->id => $b->activeRooms->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'capacity' => $r->capacity])]));
const preselectedRoom = {{ (int) old('room_id', $selectedRoomId ?? 0) }};

const typeEl = document.getElementById('reservationType');
const bldgEl = document.getElementById('buildingSelect');
const roomWrap = document.getElementById('roomWrapper');
const roomEl = document.getElementById('roomSelect');
const bldgDatesWrap = document.getElementById('buildingDatesWrapper');
const roomTimeWrap = document.getElementById('roomTimeWrapper');

function syncUI() {
    const isRoom = typeEl.value === 'room';
    roomWrap.classList.toggle('hidden', !isRoom);
    roomTimeWrap.classList.toggle('hidden', !isRoom);
    bldgDatesWrap.classList.toggle('hidden', isRoom);

    const rooms = roomsByBuilding[bldgEl.value] || [];
    roomEl.innerHTML = '<option value="">-- Pilih Ruang Kelas --</option>' + rooms.map(r =>
        `<option value="${r.id}" ${r.id === preselectedRoom ? 'selected' : ''}>${r.name} (Kap. ${r.capacity})</option>`
    ).join('');
}

typeEl.addEventListener('change', syncUI);
bldgEl.addEventListener('change', syncUI);
syncUI();
</script>
@endpush