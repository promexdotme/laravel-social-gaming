<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::table('cedar_rounds')->whereIn('status', ['active', 'pending'])->exists()
            || DB::table('cedar_arcade_commands')->whereNull('result')->exists()) {
            throw new RuntimeException('Finish or reconcile outstanding CEDAR rounds on the previous version before switching engines.');
        }
        DB::table('games')->whereIn('source_type', ['cedar_game', 'legacy_compat'])->where('delivery_mode', 'PROMEX_REMOTE')->update(['delivery_mode' => 'LOCAL']);
        Schema::create('cedar_engine_states', function (Blueprint $table) {
            $table->string('game', 100);
            $table->string('scope', 32);
            $table->longText('state');
            $table->primary(['game', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cedar_engine_states');
    }
};
