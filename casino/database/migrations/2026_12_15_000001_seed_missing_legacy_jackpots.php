<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $tiers = DB::query()->selectRaw('? as name', ['Mini'])
            ->unionAll(DB::query()->selectRaw('?', ['Minor']))
            ->unionAll(DB::query()->selectRaw('?', ['Major']))
            ->unionAll(DB::query()->selectRaw('?', ['Grand']));

        // The two tier fields store indexes into JPG::$values. Keep new pools
        // at the minimum starting balance with no automatic contribution.
        $missing = DB::table('shops')->crossJoinSub($tiers, 'tiers')
            ->whereNotIn('shops.id', DB::table('jpg')->select('shop_id'))
            ->select('shops.id', 'tiers.name')
            ->selectRaw('1, 11, 0, 0');

        DB::table('jpg')->insertUsing(
            ['shop_id', 'name', 'balance', 'pay_sum', 'start_balance', 'percent'],
            $missing
        );
    }

    public function down(): void
    {
        // These rows may have been configured or funded after installation.
    }
};
