<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);

require __DIR__.'/fixture-bootstrap.php';

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use VanguardLTE\Services\CedarArcadeService;
use VanguardLTE\Services\PromexCedarSettlementService;

$container->instance('encrypter', new Encrypter(random_bytes(32), 'AES-256-CBC'));
$db->schema()->table('games', fn (Blueprint $t) => $t->string('source_type')->default('default'));
(require __DIR__.'/../../database/migrations/2026_09_26_120000_create_cedar_arcade_commands.php')->up();
(require __DIR__.'/../../database/migrations/2026_12_06_000001_create_cedar_engine_states.php')->up();

function checkLocal(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}
$slot = new PromexCedarSettlementService();
$init = $slot->initialize(1, 'Cedarcules');
$balance = (float) DB::table('users')->where('id',1)->value('balance');
$args = [1,'Cedarcules',bin2hex(random_bytes(16)),'1.00',$init['client_seed'],$init['server_seed_hash']];
$result = $slot->settle(...$args);
checkLocal($result === $slot->settle(...$args), 'Slot retry changed the result');
checkLocal(abs((float)DB::table('users')->where('id',1)->value('balance') - ($balance - 1 + (float)$result['win_amount'])) < 0.00001, 'Unexpected slot balance');
checkLocal(hash('sha256',$result['revealed_server_seed']) === $init['server_seed_hash'], 'Invalid slot seed reveal');
$service = new CedarArcadeService();
foreach (CedarArcadeService::GAMES as $game) {
    $init = $service->command(1,$game,['action'=>'init','command_id'=>bin2hex(random_bytes(16))]);
    checkLocal(isset($init['server_seed_hash']), $game.' failed to initialize');
}
$init = $service->command(1,'CedarPlinko',['action'=>'init','command_id'=>bin2hex(random_bytes(16))]);
$bet = ['action'=>'drop','command_id'=>bin2hex(random_bytes(16)),'wager'=>'10.00','rows'=>16,'risk'=>'medium',
    'server_seed_hash'=>$init['server_seed_hash'],'client_seed'=>$init['client_seed']];
$result = $service->command(1,'CedarPlinko',$bet);
checkLocal($result['status'] === 'success' && json_encode($result) === json_encode($service->command(1,'CedarPlinko',$bet)), 'Arcade settlement or replay failed');
echo "PASS: Cedarcules settlement, seed reveal, balance and replay; ten arcade initializations and Plinko replay.\n";
