<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->foreignId('assigned_librarian_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['assigned_librarian_id', 'status']);
        });

        $librarianIds = DB::table('users')
            ->whereIn('role', ['librarian', 'staff'])
            ->where('is_active', true)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($librarianIds === []) {
            return;
        }

        $assignments = array_fill_keys($librarianIds, []);
        $pendingReservationIds = DB::table('reservations')
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('id');

        foreach ($pendingReservationIds as $index => $reservationId) {
            $librarianId = $librarianIds[$index % count($librarianIds)];
            $assignments[$librarianId][] = $reservationId;
        }

        foreach ($assignments as $librarianId => $reservationIds) {
            foreach (array_chunk($reservationIds, 500) as $chunk) {
                DB::table('reservations')
                    ->whereIn('id', $chunk)
                    ->update(['assigned_librarian_id' => $librarianId]);
            }
        }

        DB::table('reservations')
            ->where('status', 'approved')
            ->whereNotNull('decided_by')
            ->whereIn('decided_by', DB::table('users')->whereIn('role', ['librarian', 'staff'])->select('id'))
            ->update(['assigned_librarian_id' => DB::raw('decided_by')]);
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropIndex(['assigned_librarian_id', 'status']);
            $table->dropForeign(['assigned_librarian_id']);
            $table->dropColumn('assigned_librarian_id');
        });
    }
};
