<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->timestamp('borrowed_at');
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable();
            $table->unsignedTinyInteger('renewal_count')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'returned_at']);
            $table->index(['book_id', 'returned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_loans');
    }
};
