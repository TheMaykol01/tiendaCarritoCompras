<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove the carts that belonged to guest sessions.
     */
    public function up(): void
    {
        DB::table('carts')->whereNull('user_id')->delete();

        if (! Schema::hasColumn('carts', 'session_token')) {
            return;
        }

        Schema::table('carts', function (Blueprint $table): void {
            $table->dropUnique(['session_token']);
            $table->dropColumn('session_token');
        });

        Schema::table('carts', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('carts', 'session_token')) {
            Schema::table('carts', function (Blueprint $table): void {
                $table->string('session_token')->nullable()->unique()->after('user_id');
            });
        }

        Schema::table('carts', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
        });
    }
};
