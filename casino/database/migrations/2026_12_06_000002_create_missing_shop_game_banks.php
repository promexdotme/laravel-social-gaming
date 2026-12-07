<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $missing = DB::table('shops')->select('id')
            ->whereNotIn('id', DB::table('game_bank')->select('shop_id'));
        DB::table('game_bank')->insertUsing(['shop_id'], $missing);
    }

    public function down(): void
    {
        // A bank can acquire a balance as soon as play resumes.
    }
};
