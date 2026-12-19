<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    protected $table = 'book_loans';

    protected $fillable = [
        'user_id',
        'book_id',
        'borrowed_at',
        'due_at',
        'returned_at',
        'renewal_count',
        'recorded_by_id',
        'returned_by_id',
        'fine_paid_at',
        'fine_paid_by_id',
    ];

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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by_id');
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
}
