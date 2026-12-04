<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gold_piece_categories')) {
            Schema::create('gold_piece_categories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->restrictOnDelete();
                $table->string('name', 80);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['company_id', 'name']);
            });
        }

        if (! Schema::hasColumn('gold_pieces', 'category_id')) {
            Schema::table('gold_pieces', function (Blueprint $table): void {
                $table->foreignId('category_id')->nullable()
                    ->after('company_id')
                    ->constrained('gold_piece_categories')
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasColumn('gold_pieces', 'making_fee_percent')) {
            Schema::table('gold_pieces', function (Blueprint $table): void {
                $table->decimal('making_fee_percent', 5, 2)->default(0)->after('equivalent_750_weight_g');
            });
        }

        $now = now();
        $defaultNames = ['انگشتر', 'گردنبند', 'دستبند', 'گوشواره', 'سایر'];
        foreach (DB::table('companies')->pluck('id') as $companyId) {
            foreach ($defaultNames as $index => $name) {
                DB::table('gold_piece_categories')->updateOrInsert(
                    ['company_id' => $companyId, 'name' => $name],
                    [
                        'sort_order' => ($index + 1) * 10,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );
            }

            $otherCategoryId = DB::table('gold_piece_categories')
                ->where('company_id', $companyId)->where('name', 'سایر')->value('id');
            if ($otherCategoryId) {
                DB::table('gold_pieces')->where('company_id', $companyId)
                    ->whereNull('category_id')->update(['category_id' => $otherCategoryId]);
            }
        }

        // The equivalent-750 value is an internal calculation, not a user-entered weight field.
        DB::table('gold_pieces')->update([
            'equivalent_750_weight_g' => DB::raw('ROUND(net_gold_weight_g * fineness_per_mille / 750, 6)'),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('gold_pieces', 'category_id')) {
            Schema::table('gold_pieces', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('category_id');
            });
        }
        if (Schema::hasColumn('gold_pieces', 'making_fee_percent')) {
            Schema::table('gold_pieces', function (Blueprint $table): void {
                $table->dropColumn('making_fee_percent');
            });
        }
        Schema::dropIfExists('gold_piece_categories');
    }
};
