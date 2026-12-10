@props(['status'])
@php
    $value = is_object($status) ? $status->value : (string) $status;
    $label = is_object($status) && method_exists($status, 'label') ? $status->label() : ucfirst($value);
    $classes = match ($value) {
        'approved' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        'pending' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        'rejected' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
        'cancelled' => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
        'completed' => 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp
<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $classes }}">
    {{ $label }}
</span>