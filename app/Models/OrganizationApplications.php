<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_name',
        'organization_type',
        'email',
        'phone',
        'address',
        'contact_person',
        'description',
        'document_path',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'organization_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}