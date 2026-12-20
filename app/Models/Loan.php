<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    protected $table = 'book_loans';

    protected $fillable = [
        'member_id',
        'book_id',
        'borrowed_at',
        'due_at',
        'notes',
        'returned_at',
        'renewal_count',
        'recorded_by',
        'received_by',
        'fine_paid_at',
        'fine_paid_by_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $loan): void {
            if ($loan->recorded_by) {
                return;
            }

            $actorId = auth()->id();
            if (! $actorId) {
                $actorId = User::whereIn('role', ['librarian', 'staff'])->orderBy('id')->value('id');
            }
            if (! $actorId) {
                $actorId = User::query()->orderBy('id')->value('id');
            }
            $loan->recorded_by = $actorId;
        });
    }

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'fine_paid_at' => 'datetime',
            'renewal_count' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function user(): BelongsTo
    {
        return $this->member();
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function returnedBy(): BelongsTo
    {
        return $this->receivedBy();
    }

    public function finePaidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fine_paid_by_id');
    }

    public function overdueDays(): int
    {
        if ($this->returned_at || ! $this->due_at || ! $this->due_at->isBefore(today())) {
            return 0;
        }

        return max(0, (int) $this->due_at->copy()->startOfDay()->diffInDays(today(), false));
    }

    public function fine(): int
    {
        return $this->overdueDays() * 5;
    }

    public function lateDays(): int
    {
        $dueDate = $this->due_at->copy()->startOfDay();
        $endDate = ($this->returned_at ?? now())->copy()->startOfDay();

        if ($dueDate->greaterThanOrEqualTo($endDate)) {
            return 0;
        }

        return max(0, (int) $dueDate->diffInDays($endDate, false));
    }

    public function fineAtReturn(): int
    {
        return $this->lateDays() * 5;
    }

    public function statusLabel(): string
    {
        if (! $this->returned_at) {
            return $this->overdueDays() > 0 ? 'Overdue' : 'Active';
        }

        return $this->lateDays() > 0 ? 'Returned late' : 'Returned';
    }

    public function scopeForLibrarian(Builder $query, User $librarian): Builder
    {
        return $query->where('recorded_by', $librarian->id);
    }

    public function scopeForMember(Builder $query, User $member): Builder
    {
        return $query->where('member_id', $member->id);
    }
}
