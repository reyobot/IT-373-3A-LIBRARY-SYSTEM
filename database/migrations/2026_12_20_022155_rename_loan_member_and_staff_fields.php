<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('book_loans')->whereNull('recorded_by_id')->exists()) {
            $librarianId = DB::table('users')
                ->whereIn('role', ['librarian', 'staff'])
                ->orderBy('id')
                ->value('id');

            if (! $librarianId) {
                throw new RuntimeException('Cannot backfill loan recorders: create a librarian account before running this migration.');
            }

            DB::table('book_loans')
                ->whereNull('recorded_by_id')
                ->update(['recorded_by_id' => $librarianId]);
        }

        Schema::table('book_loans', function (Blueprint $table): void {
            $table->dropForeign(['recorded_by_id']);
            $table->dropForeign(['returned_by_id']);
            $table->dropIndex(['user_id', 'returned_at']);
        });

        Schema::table('book_loans', function (Blueprint $table): void {
            $table->renameColumn('user_id', 'member_id');
            $table->renameColumn('recorded_by_id', 'recorded_by');
            $table->renameColumn('returned_by_id', 'received_by');
        });

        Schema::table('book_loans', function (Blueprint $table): void {
            $table->unsignedBigInteger('recorded_by')->nullable(false)->change();
            $table->foreign('recorded_by')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('received_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['recorded_by', 'member_id', 'returned_at', 'due_at']);
            $table->index(['member_id', 'returned_at']);
        });
    }

    public function down(): void
    {
        Schema::table('book_loans', function (Blueprint $table): void {
            $table->dropIndex(['recorded_by', 'member_id', 'returned_at', 'due_at']);
            $table->dropIndex(['member_id', 'returned_at']);
            $table->dropForeign(['recorded_by']);
            $table->dropForeign(['received_by']);
        });

        Schema::table('book_loans', function (Blueprint $table): void {
            $table->unsignedBigInteger('recorded_by')->nullable()->change();
            $table->renameColumn('member_id', 'user_id');
            $table->renameColumn('recorded_by', 'recorded_by_id');
            $table->renameColumn('received_by', 'returned_by_id');
        });

        Schema::table('book_loans', function (Blueprint $table): void {
            $table->foreign('recorded_by_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('returned_by_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['user_id', 'returned_at']);
        });
    }
};
