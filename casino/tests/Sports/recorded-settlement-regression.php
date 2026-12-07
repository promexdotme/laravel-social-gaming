<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require __DIR__ . '/../Cedar/fixture-bootstrap.php';

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Console\OutputStyle;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use VanguardLTE\Console\Commands\SettleSportsBets;
use VanguardLTE\Console\Commands\SettleSportsMatches;

$container->instance('anlutro\LaravelSettings\SettingStore', new class {
    public function set($key, $value): void {}
    public function save(): void {}
});
$db->schema()->create('sports_matches', function (Blueprint $table) {
    $table->id();
    $table->string('match_id');
    $table->string('status');
    $table->string('winner')->nullable();
});
$db->schema()->create('sports_bets', function (Blueprint $table) {
    $table->id();
    $table->integer('user_id');
    $table->string('status');
    $table->text('legs_json');
    $table->decimal('potential_win');
    $table->decimal('payout_amount')->default(0);
    $table->timestamps();
});
DB::table('sports_matches')->insert([
    ['match_id' => 'finished', 'status' => 'completed', 'winner' => 'home'],
    ['match_id' => 'started', 'status' => 'upcoming', 'winner' => null],
]);
foreach ([
    [['match_id' => 'finished', 'selection' => 'home']],
    ['legs' => [['match_id' => 'finished', 'selection' => 'home'], ['match_id' => 'started', 'selection' => 'away']]],
    [['match_id' => 'finished', 'selection' => 'away']],
    [['match_id' => 'finished', 'selection' => 'home']],
] as $index => $legs) {
    DB::table('sports_bets')->insert([
        'user_id' => 1,
        'status' => $index === 3 ? 'cashed_out' : 'pending',
        'legs_json' => json_encode($legs, JSON_THROW_ON_ERROR),
        'potential_win' => 20,
    ]);
}
$balance = DB::table('users')->where('id', 1)->value('balance');
foreach ([new SettleSportsMatches(), new SettleSportsBets()] as $command) {
    $command->setOutput(new OutputStyle(new ArrayInput([]), new NullOutput()));
    if ($command->handle() !== 0) {
        throw new RuntimeException('Settlement command failed');
    }
}
$statuses = DB::table('sports_bets')->orderBy('id')->pluck('status')->all();
if ($statuses !== ['won', 'pending', 'lost', 'cashed_out']
    || DB::table('sports_matches')->where('match_id', 'started')->value('winner') !== null
    || (float) DB::table('users')->where('id', 1)->value('balance') !== (float) $balance + 20.0) {
    throw new RuntimeException('Sports settlement or replay changed an unexpected record');
}
echo "PASS: recorded results, pending parlays, cashouts and replay.\n";
