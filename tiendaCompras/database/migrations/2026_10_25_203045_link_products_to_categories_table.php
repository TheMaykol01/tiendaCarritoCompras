<?php

use App\Models\Category;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Link every product to a category row and drop the legacy columns.
     *
     * The production schema keeps the old string categories until this
     * migration backfills the new relation from the stored names.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'category_id')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->foreignId('category_id')->nullable()->after('sku')->constrained('categories')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('products', 'category')) {
            return;
        }

        foreach (DB::table('products')->select('category')->distinct()->pluck('category') as $name) {
            Category::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug((string) $name), 'parent_id' => null, 'is_active' => true],
            );
        }

        DB::update(
            'UPDATE products INNER JOIN categories ON categories.name = products.category '
            .'SET products.category_id = categories.id WHERE products.category_id IS NULL',
        );

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['category', 'stock', 'icon']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('products', 'category') || ! Schema::hasColumn('products', 'category_id')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->string('category')->after('sku');
            $table->unsignedInteger('stock')->default(0)->after('category');
            $table->string('icon')->default('phone')->after('stock');
            $table->index('category');
            $table->dropConstrainedForeignId('category_id');
        });
    }
};
