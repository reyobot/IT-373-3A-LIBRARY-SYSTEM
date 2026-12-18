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
    ];

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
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
}
