<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gold_crm_followups', function (Blueprint $table): void {
            $table->date('due_date')->nullable()->change();
            $table->unsignedTinyInteger('event_month')->nullable()->after('due_date');
            $table->unsignedTinyInteger('event_day')->nullable()->after('event_month');
            $table->boolean('recurs_annually')->default(false)->after('event_day');
        });
    }

    public function down(): void
    {
        DB::table('gold_crm_followups')->whereNull('due_date')->update(['due_date' => now()->toDateString()]);
        Schema::table('gold_crm_followups', function (Blueprint $table): void {
            $table->dropColumn(['event_month', 'event_day', 'recurs_annually']);
            $table->date('due_date')->nullable(false)->change();
        });
    }
};
