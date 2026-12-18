<?php

namespace App\Models;

use App\Enums\JobPriority;
use App\Enums\JobStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    /** @use HasFactory<\Database\Factories\JobFactory> */
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'created_by',
        'assigned_to',
        'title',
        'description',
        'status',
        'priority',
        'scheduled_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => JobStatus::class,
            'priority' => JobPriority::class,
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(JobStatusChange::class)->latest('created_at');
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return blank($status) ? $query : $query->where('status', $status);
    }

    public function scopePriority(Builder $query, ?string $priority): Builder
    {
        return blank($priority) ? $query : $query->where('priority', $priority);
    }

    public function scopeAssignedTo(Builder $query, ?int $userId): Builder
    {
        return blank($userId) ? $query : $query->where('assigned_to', $userId);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }
}
