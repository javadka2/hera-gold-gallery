<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $pieceColumns = array_values(array_filter(
            ['gross_weight_g', 'stone_weight_g', 'location'],
            fn (string $column): bool => Schema::hasColumn('gold_pieces', $column)
        ));
        if ($pieceColumns !== []) {
            Schema::table('gold_pieces', function (Blueprint $table) use ($pieceColumns): void {
                $table->dropColumn($pieceColumns);
            });
        }

        $movementColumns = array_values(array_filter(
            ['from_location', 'to_location'],
            fn (string $column): bool => Schema::hasColumn('gold_inventory_movements', $column)
        ));
        if ($movementColumns !== []) {
            Schema::table('gold_inventory_movements', function (Blueprint $table) use ($movementColumns): void {
                $table->dropColumn($movementColumns);
            });
        }
    }

    public function down(): void
    {
        $pieceColumns = [];
        if (! Schema::hasColumn('gold_pieces', 'gross_weight_g')) {
            $pieceColumns['gross_weight_g'] = fn (Blueprint $table) => $table->decimal('gross_weight_g', 20, 6)->nullable();
        }
        if (! Schema::hasColumn('gold_pieces', 'stone_weight_g')) {
            $pieceColumns['stone_weight_g'] = fn (Blueprint $table) => $table->decimal('stone_weight_g', 20, 6)->default(0);
        }
        if (! Schema::hasColumn('gold_pieces', 'location')) {
            $pieceColumns['location'] = fn (Blueprint $table) => $table->string('location', 120)->default('ویترین');
        }
        if ($pieceColumns !== []) {
            Schema::table('gold_pieces', function (Blueprint $table) use ($pieceColumns): void {
                foreach ($pieceColumns as $addColumn) {
                    $addColumn($table);
                }
            });
        }

        $movementColumns = [];
        if (! Schema::hasColumn('gold_inventory_movements', 'from_location')) {
            $movementColumns['from_location'] = fn (Blueprint $table) => $table->string('from_location', 120)->nullable();
        }
        if (! Schema::hasColumn('gold_inventory_movements', 'to_location')) {
            $movementColumns['to_location'] = fn (Blueprint $table) => $table->string('to_location', 120)->nullable();
        }
        if ($movementColumns !== []) {
            Schema::table('gold_inventory_movements', function (Blueprint $table) use ($movementColumns): void {
                foreach ($movementColumns as $addColumn) {
                    $addColumn($table);
                }
            });
        }
    }
};
