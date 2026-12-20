<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    protected $fillable = [
        'member_id',
        'book_id',
        'status',
        'member_note',
        'librarian_note',
        'decided_by',
        'decided_at',
        'pickup_until',
        'fulfilled_borrow_id',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'pickup_until' => 'date',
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

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function borrow(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'fulfilled_borrow_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'approved']);
    }
}
