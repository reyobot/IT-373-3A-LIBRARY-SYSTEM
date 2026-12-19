<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_loans', function (Blueprint $table) {
            $table->foreignId('recorded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('returned_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fine_paid_at')->nullable();
            $table->foreignId('fine_paid_by_id')->nullable()->constrained('users')->nullOnDelete();
        });

    }

    public function down(): void
    {
        Schema::table('book_loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recorded_by_id');
            $table->dropConstrainedForeignId('returned_by_id');
            $table->dropColumn('fine_paid_at');
            $table->dropConstrainedForeignId('fine_paid_by_id');
        });
    }
};
