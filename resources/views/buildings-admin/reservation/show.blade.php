@extends(auth()->user()->isSuperAdmin() ? 'layouts.super-admin' : 'layouts.building-admin')
@section('title', 'Detail Reservasi '.$reservation->reference_code)
@section('page_title', 'Detail Reservasi — '.$reservation->reference_code)

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <div class="text-xs text-slate-500">Kode Referensi</div>
                <div class="text-lg font-bold text-[#0F2544]">{{ $reservation->reference_code }}</div>
            </div>
            <x-status-badge :status="$reservation->status" />
        </div>

        <dl class="grid sm:grid-cols-2 gap-4 text-sm">
            <div><dt class="text-slate-500">Organisasi</dt><dd class="font-semibold">{{ $reservation->organization->name }}</dd></div>
            <div><dt class="text-slate-500">Pemohon</dt><dd class="font-semibold">{{ $reservation->requester->name }} ({{ $reservation->requester->email }})</dd></div>
            <div><dt class="text-slate-500">Fasilitas</dt><dd class="font-semibold">{{ $reservation->facilityLabel() }}</dd></div>
            <div><dt class="text-slate-500">Jadwal</dt><dd class="font-semibold">{{ $reservation->formattedSchedule() }}</dd></div>
            <div><dt class="text-slate-500">Jumlah Peserta</dt><dd class="font-semibold">{{ $reservation->participant_count }} orang</dd></div>
            <div><dt class="text-slate-500">Tujuan</dt><dd class="font-semibold">{{ $reservation->purpose }}</dd></div>
        </dl>

        @if ($hasLiveConflict)
            <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium">
                Peringatan Konflik: Terdapat reservasi berstatus APPROVED yang bertabrakan dengan jadwal ini. Persetujuan akan diblokir oleh sistem.
            </div>
        @endif

        @if ($approvedRoomsInRange->isNotEmpty())
            <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                <strong>Catatan Admin:</strong> Terdapat {{ $approvedRoomsInRange->count() }} reservasi ruang kelas berstatus approved di gedung ini pada tanggal tersebut.
            </div>
        @endif

        @can('decide', $reservation)
            <div class="flex flex-wrap gap-3 pt-4 border-t border-slate-100">
                <form method="POST" action="{{ route('manage.reservations.approve', $reservation) }}">
                    @csrf
                    <button type="submit" @disabled($hasLiveConflict) class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white text-sm font-semibold">
                        Setujui Reservasi
                    </button>
                </form>

                <button type="button" onclick="document.getElementById('rejectModal').classList.remove('hidden')" class="px-5 py-2.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-sm font-semibold">
                    Tolak Reservasi
                </button>
            </div>
        @endcan
    </div>

    {{-- Riwayat Keputusan --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <h3 class="font-bold text-[#0F2544]">Riwayat Status &amp; Audit</h3>
        <div class="space-y-3 text-sm">
            @foreach ($reservation->logs as $log)
                <div class="border-l-2 border-blue-600 pl-3">
                    <div class="font-semibold text-slate-800">{{ strtoupper($log->to_status) }}</div>
                    <div class="text-xs text-slate-500">{{ $log->actor?->name ?? 'Sistem' }} &bull; {{ $log->created_at->format('d M Y H:i') }}</div>
                    @if ($log->note)
                        <p class="text-xs text-slate-600 mt-1">{{ $log->note }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Reject Modal --}}
<div id="rejectModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-md w-full p-6 space-y-4 shadow-xl">
        <h3 class="font-bold text-lg text-[#0F2544]">Alasan Penolakan Reservasi</h3>
        <form method="POST" action="{{ route('manage.reservations.reject', $reservation) }}" class="space-y-4">
            @csrf
            <textarea name="rejection_reason" rows="4" required minlength="5" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Tuliskan alasan penolakan secara jelas..."></textarea>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('rejectModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 text-white text-sm font-semibold">Konfirmasi Penolakan</button>
            </div>
        </form>
    </div>
</div>
@endsection