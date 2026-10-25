<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Register the user that performed each inventory movement.
     */
    public function up(): void
    {
        if (Schema::hasColumn('inventory_logs', 'user_id')) {
            return;
        }

        Schema::table('inventory_logs', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->after('batch_id')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_logs', function (Blueprint $table): void {
            if (Schema::hasColumn('inventory_logs', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
        });
    }
};
