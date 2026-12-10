<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
        'must_change_password',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function managedBuildings(): BelongsToMany
    {
        return $this->belongsToMany(Building::class, 'building_admins')
            ->withTimestamps();
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function decidedReservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'decided_by');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SUPER_ADMIN;
    }

    public function isBuildingAdmin(): bool
    {
        return $this->role === UserRole::BUILDING_ADMIN;
    }

    public function isOrganizationUser(): bool
    {
        return $this->role === UserRole::ORGANIZATION_USER;
    }

    public function managesBuilding(int $buildingId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->isBuildingAdmin()) {
            return false;
        }

        return $this->managedBuildings()->where('buildings.id', $buildingId)->exists();
    }
}