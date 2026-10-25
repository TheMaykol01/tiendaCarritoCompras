<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store the icon used by the public storefront on the category itself.
     */
    public function up(): void
    {
        if (Schema::hasColumn('categories', 'icon')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table): void {
            $table->string('icon')->default('phone')->after('slug');
        });

        $icons = [
            'Computación' => 'laptop',
            'Audio' => 'headphones',
            'Wearables' => 'watch',
            'Móviles' => 'phone',
            'Fotografía' => 'camera',
        ];

        foreach ($icons as $name => $icon) {
            DB::table('categories')->where('name', $name)->update(['icon' => $icon]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            if (Schema::hasColumn('categories', 'icon')) {
                $table->dropColumn('icon');
            }
        });
    }
};
