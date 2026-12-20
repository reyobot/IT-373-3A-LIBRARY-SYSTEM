<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->unsignedInteger('reserved_copies')->default(0);
        });

        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('pending');
            $table->string('member_note', 255)->nullable();
            $table->text('librarian_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->date('pickup_until')->nullable();
            $table->foreignId('fulfilled_borrow_id')->nullable()->constrained('book_loans')->nullOnDelete();
            $table->timestamps();

            $table->index(['member_id', 'status']);
            $table->index(['book_id', 'status']);
            $table->index('status');
        });

        DB::table('book_reservations')->orderBy('id')->chunkById(100, function ($legacyReservations): void {
            foreach ($legacyReservations as $legacyReservation) {
                $status = $legacyReservation->fulfilled_at
                    ? 'fulfilled'
                    : ($legacyReservation->cancelled_at
                        ? 'cancelled'
                        : ($legacyReservation->notified_at ? 'approved' : 'pending'));
                $pickupUntil = $status === 'approved'
                    ? Carbon::parse($legacyReservation->notified_at)->addDays(2)->toDateString()
                    : null;

                DB::table('reservations')->insert([
                    'id' => $legacyReservation->id,
                    'member_id' => $legacyReservation->user_id,
                    'book_id' => $legacyReservation->book_id,
                    'status' => $status,
                    'member_note' => null,
                    'librarian_note' => null,
                    'decided_by' => null,
                    'decided_at' => $legacyReservation->notified_at,
                    'pickup_until' => $pickupUntil,
                    'fulfilled_borrow_id' => null,
                    'created_at' => $legacyReservation->created_at,
                    'updated_at' => $legacyReservation->updated_at,
                ]);
            }
        });

        $heldCopies = DB::table('reservations')
            ->where('status', 'approved')
            ->select('book_id', DB::raw('COUNT(*) AS reserved_count'))
            ->groupBy('book_id')
            ->get();

        foreach ($heldCopies as $heldCopy) {
            DB::table('books')->where('id', $heldCopy->book_id)->update([
                'reserved_copies' => $heldCopy->reserved_count,
            ]);
        }

        Schema::drop('book_reservations');
    }

    public function down(): void
    {
        Schema::create('book_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['book_id', 'cancelled_at', 'fulfilled_at', 'id']);
            $table->index(['user_id', 'cancelled_at', 'fulfilled_at']);
        });

        DB::table('reservations')->orderBy('id')->chunkById(100, function ($reservations): void {
            foreach ($reservations as $reservation) {
                $inactiveAt = $reservation->updated_at ?? $reservation->created_at;

                DB::table('book_reservations')->insert([
                    'id' => $reservation->id,
                    'user_id' => $reservation->member_id,
                    'book_id' => $reservation->book_id,
                    'notified_at' => $reservation->status === 'approved'
                        ? ($reservation->decided_at ?? $reservation->created_at)
                        : null,
                    'fulfilled_at' => $reservation->status === 'fulfilled' ? $inactiveAt : null,
                    'cancelled_at' => in_array($reservation->status, ['cancelled', 'rejected', 'expired'], true)
                        ? $inactiveAt
                        : null,
                    'created_at' => $reservation->created_at,
                    'updated_at' => $reservation->updated_at,
                ]);
            }
        });

        Schema::drop('reservations');

        Schema::table('books', function (Blueprint $table): void {
            $table->dropColumn('reserved_copies');
        });
    }
};
