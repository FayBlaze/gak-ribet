<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $buildingId = (int) $this->input('building_id');

        return $this->user()?->managesBuilding($buildingId) ?? false;
    }

    public function rules(): array
    {
        $roomId = $this->route('room')?->id;

        return [
            'building_id' => ['required', 'integer', 'exists:buildings,id'],
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('rooms', 'name')
                    ->where('building_id', $this->input('building_id'))
                    ->ignore($roomId),
            ],
            'code' => ['nullable', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'facilities_text' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function facilitiesArray(): array
    {
        $raw = (string) $this->input('facilities_text', '');

        return collect(explode(',', $raw))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }
}