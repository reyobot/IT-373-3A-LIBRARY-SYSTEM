<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;          // Laravel wrote this line - keep it

    protected $fillable = [
        'title',
        'author',
        'year',
        'cover',
        'category_id',
        'isbn',
        'copies_total',
        'copies_available',
        'description',
        'shelf_location',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'copies_total' => 'integer',
            'copies_available' => 'integer',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'book_favorites')->withTimestamps();
    }
}
