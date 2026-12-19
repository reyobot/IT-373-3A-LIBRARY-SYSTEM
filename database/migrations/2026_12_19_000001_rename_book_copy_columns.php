<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->renameColumn('copies_total', 'copies');
            $table->renameColumn('copies_available', 'available_copies');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->renameColumn('copies', 'copies_total');
            $table->renameColumn('available_copies', 'copies_available');
        });
    }
};
