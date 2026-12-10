<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use App\Enums\ReservationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference_code',
        'organization_id',
        'user_id',
        'building_id',
        'room_id',
        'reservation_type',
        'purpose',
        'notes',
        'participant_count',
        'start_at',
        'end_at',
        'status',
        'decided_by',
        'decided_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'reservation_type' => ReservationType::class,
            'status' => ReservationStatus::class,
            'participant_count' => 'integer',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class)->withTrashed();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ReservationLog::class)->orderByDesc('created_at');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ReservationStatus::APPROVED);
    }

    public function scopeOverlapping(Builder $query, \DateTimeInterface $startAt, \DateTimeInterface $endAt): Builder
    {
        return $query->where('start_at', '<', $endAt)
            ->where('end_at', '>', $startAt);
    }

    public function facilityLabel(): string
    {
        if ($this->reservation_type === ReservationType::ROOM && $this->room) {
            return "{$this->building->name} — {$this->room->name}";
        }

        return "{$this->building->name} (Seluruh Gedung)";
    }

    public function formattedSchedule(): string
    {
        if ($this->reservation_type === ReservationType::BUILDING) {
            $inclusiveEnd = $this->end_at->copy()->subSecond();
            if ($this->start_at->isSameDay($inclusiveEnd)) {
                return $this->start_at->translatedFormat('d M Y').' (Seharian)';
            }

            return $this->start_at->translatedFormat('d M Y').' s.d. '.$inclusiveEnd->translatedFormat('d M Y');
        }

        return $this->start_at->translatedFormat('d M Y, H:i').' - '.$this->end_at->format('H:i').' WIB';
    }
}