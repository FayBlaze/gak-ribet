<?php

namespace App\Http\Requests;

use App\Enums\ReservationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\Reservation::class) ?? false;
    }

    public function rules(): array
    {
        $isBuilding = $this->input('reservation_type') === ReservationType::BUILDING->value;

        return [
            'reservation_type' => ['required', Rule::in([ReservationType::BUILDING->value, ReservationType::ROOM->value])],
            'building_id' => ['required', 'integer', 'exists:buildings,id'],
            'room_id' => [Rule::requiredIf(! $isBuilding), 'nullable', 'integer', 'exists:rooms,id'],
            'purpose' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'participant_count' => ['required', 'integer', 'min:1'],
            // Building per-day
            'start_date' => [Rule::requiredIf($isBuilding), 'nullable', 'date'],
            'end_date' => [Rule::requiredIf($isBuilding), 'nullable', 'date', 'after_or_equal:start_date'],
            // Room per-hour
            'date' => [Rule::requiredIf(! $isBuilding), 'nullable', 'date'],
            'start_time' => [Rule::requiredIf(! $isBuilding), 'nullable', 'date_format:H:i'],
            'end_time' => [Rule::requiredIf(! $isBuilding), 'nullable', 'date_format:H:i', 'after:start_time'],
        ];
    }
}