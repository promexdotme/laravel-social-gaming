<?php
declare(strict_types=1);
require_once __DIR__ . '/CedarMath.php';
require_once __DIR__ . '/CedarTables.php';
use VanguardLTE\Cedar\Arcade\CedarMath;
use VanguardLTE\Cedar\Arcade\CedarTables;

/** Private, wallet-free version of the established cedar-v2 mechanics. */
final class CedarArcadeInput {
    public function __construct(private array $values) {}
    public function input(string $key, $default = null) { return $this->values[$key] ?? $default; }
}
final class CedarArcadeEngine {
    public const GAMES = ['CedarCrash','CedarPlinko','CedarMines','CedarTower','CedarKeno','CedarWheel','CedarDice','CedarLimbo','CedarBlackjack','CedarHiLo'];
    private array $state;
    private array $rounds;
    private array $rules = ['min_bet'=>10,'max_bet'=>50000,'house_edge'=>5.0,'max_multiplier'=>1000,'max_payout'=>1000000];
    public function __construct(private string $game, array $saved = []) {
        if (!in_array($game, self::GAMES, true)) throw new DomainException('Unknown arcade game.');
        $this->state = $saved['state'] ?? ['server_seed'=>bin2hex(random_bytes(32)), 'client_seed'=>bin2hex(random_bytes(8)), 'nonce'=>1, 'active'=>null];
        $this->rounds = $saved['rounds'] ?? [];
    }
    public function export(): array { return ['state'=>$this->state, 'rounds'=>$this->rounds]; }
    private function commitment(): array { return ['server_seed_hash'=>hash('sha256',$this->state['server_seed']), 'client_seed'=>$this->state['client_seed'], 'nonce'=>$this->state['nonce']]; }
    private function active(): ?array { return $this->rounds[$this->state['active'] ?? ''] ?? null; }
    private function findRound(string $id): ?array { return $this->rounds[$id] ?? null; }
    private function saveRound(array $round, bool $insert=false): void {
        // One active and one most recent settled round; command ledger retains past replies.
        foreach ($this->rounds as $id=>$old) if ($id !== $round['id'] && $old['status']==='settled') unset($this->rounds[$id]);
        $this->rounds[$round['id']] = $round;
    }
    public function handle(array $input): array {
        $request = new CedarArcadeInput($input);
        $action = $request->input('action','init');
        if ($action === 'init') {
            $active = $this->active(); $view = null;
            if ($active) $view = match($this->game) {
                'CedarCrash'=>$this->crashAction($active,'status'),
                'CedarBlackjack'=>$this->blackjackView($active),
                'CedarTower'=>$this->pathView($active),
                default=>$this->minesView($active)
            };
            $last = null;
            foreach ($this->rounds as $round) if ($round['status']==='settled') $last = $round['data']['result'];
            $data = array_merge($this->rules,$this->commitment(),[
                'status'=>'success','configurations'=>CedarMath::wheel(),'multipliers'=>CedarTables::PLINKO,
                'keno_table'=>CedarMath::kenoTable(), 'default_rows'=>16,
                'tower_ladder'=>CedarMath::pathLadder(3,7,$this->rules['house_edge']),
                'active_game'=>$this->state['active'] ? $view : null, 'last_result'=>$last,
                'last_proof'=>$last['proof'] ?? null,'math_version'=>CedarMath::VERSION
            ]);
            if ($this->game==='CedarHiLo') $data['preview_card']=$this->card($this->state['server_seed'],$this->state['client_seed'],$this->state['nonce'],0);
            return $data;
        }
        if (in_array($action,['roll','spin','drop','bet','play'],true)) return $this->bet($request,$action);
        $round = $this->findRound($this->roundId($request));
        if (!$round) throw new DomainException('Round not found.');
        if ($round['status']==='settled') return $round['data']['result'];
        return match(true) {
            $this->game==='CedarCrash' && in_array($action,['status','cashout'],true) => $this->crashAction($round,$action),
            $this->game==='CedarMines' && in_array($action,['reveal','cashout'],true) => $this->minesAction($round,$request,$action),
            $this->game==='CedarTower' && in_array($action,['choose','cashout','status'],true) => $this->pathAction($round,$request,$action),
            $this->game==='CedarBlackjack' && in_array($action,['hit','stand','status'],true) => $this->blackjackAction($round,$action),
            default => throw new DomainException('Invalid action.')
        };
    }
    private function bet(CedarArcadeInput $request, string $action): array
    {
        $expected = ['CedarDice' => 'roll', 'CedarWheel' => 'spin', 'CedarPlinko' => 'drop', 'CedarMines' => 'bet', 'CedarCrash' => 'bet', 'RoyalSteps' => 'bet',
            'CedarLimbo' => 'play', 'CedarKeno' => 'play', 'CedarCoinFlip' => 'flip', 'CedarTower' => 'bet', 'CedarGoal' => 'bet', 'CedarTreasure' => 'bet',
            'CedarHiLo' => 'bet', 'CedarBlackjack' => 'bet'];
        if ($expected[$this->game] !== $action) throw new \DomainException('Invalid bet action.');
        $id = $request->input('request_id');
        if (!is_string($id) || !preg_match('/^[a-zA-Z0-9_-]{16,64}$/D', $id)) throw new \DomainException('Missing request ID. Reload the game.');
        if ($this->active()) throw new \DomainException('Finish the current round first.');
        $commit = $request->input('server_seed_hash');
        if (!is_string($commit) || !hash_equals(hash('sha256', $this->state['server_seed']), $commit)) {
            throw new \DomainException('Seed changed. Reload the game before betting.');
        }
        $wager = $this->number($request->input('wager'), $this->rules['min_bet'], $this->rules['max_bet']);
        if (abs($wager * 100 - round($wager * 100)) > 0.00001) throw new \DomainException('Use at most two decimal places for wagers.');
        $client = $request->input('client_seed', $this->state['client_seed']);
        if (!is_string($client) || !preg_match('/^[a-zA-Z0-9_-]{1,128}$/D', $client)) throw new \DomainException('Client seed must contain 1–128 letters, numbers, underscores or hyphens.');
        $d = ['server_seed' => $this->state['server_seed'], 'client_seed' => $client, 'nonce' => $this->state['nonce'],
            'rules' => $this->rules, 'math_version' => CedarMath::VERSION];
        $sample = fn ($size, $cursor = 0) => CedarMath::integer($d['server_seed'], $client, $d['nonce'], $size, $cursor);
        $result = ['status' => 'success'];
        $win = 0;
        $edge = $this->rules['house_edge'];
        switch ($this->game) {
            case 'CedarHiLo':
                if ($client !== $this->state['client_seed']) throw new \DomainException('Use the committed preview card seed.');
                $choice = $request->input('choice', 'higher');
                if (!in_array($choice, ['higher', 'lower'], true)) throw new \DomainException('Choose higher or lower.');
                $up = $this->card($d['server_seed'], $client, $d['nonce'], 0);
                $draw = $this->card($d['server_seed'], $client, $d['nonce'], 1);
                $winningRanks = $choice === 'higher' ? 12 - $up['rank'] : $up['rank'];
                if ($winningRanks < 1) throw new \DomainException('That choice cannot win from this card.');
                $probability = $winningRanks / 13;
                $multiplier = floor(((1 - $edge / 100) / $probability + 1e-10) * 10000) / 10000;
                $won = $choice === 'higher' ? $draw['rank'] > $up['rank'] : $draw['rank'] < $up['rank'];
                $win = $won ? $this->payout($wager, $multiplier) : 0;
                $result += ['choice' => $choice, 'up_card' => $up, 'draw_card' => $draw, 'is_win' => $won, 'multiplier' => $multiplier];
                $d['parameters'] = ['choice' => $choice];
                break;
            case 'CedarBlackjack':
                $deck = [];
                for ($i = 0; $i < 16; $i++) $deck[] = $this->card($d['server_seed'], $client, $d['nonce'], $i);
                $d += ['deck' => $deck, 'deck_cursor' => 4, 'player_cards' => [$deck[0], $deck[2]], 'dealer_cards' => [$deck[1], $deck[3]]];
                $d['parameters'] = ['deck_size' => 16, 'dealer_hits' => 16, 'win_multiplier' => 1.9, 'push_multiplier' => 1.0];
                $result = array_merge($result, $this->blackjackViewData($d, false));
                break;
            case 'CedarTower':
            case 'CedarGoal':
            case 'CedarTreasure':
                $choices = $this->game === 'CedarTreasure' ? 4 : 3;
                $levels = $this->game === 'CedarTreasure' ? 8 : ($this->game === 'CedarGoal' ? 5 : 7);
                $hazards = [];
                for ($i = 0; $i < $levels; $i++) $hazards[] = $sample($choices, $i);
                $ladder = CedarMath::pathLadder($choices, $levels, $edge);
                $d += ['level' => 0, 'choices' => $choices, 'levels' => $levels, 'hazards' => $hazards, 'ladder' => $ladder, 'route' => []];
                $d['parameters'] = ['choices' => $choices, 'levels' => $levels, 'ladder' => $ladder];
                $result += ['level' => 0, 'choices' => $choices, 'levels' => $levels, 'ladder' => $ladder, 'route' => [], 'multiplier' => 1, 'current_win' => 0];
                break;
            case 'CedarLimbo':
                $target = $this->number($request->input('target', 2), 1.01, 1000);
                if (abs($target * 100 - round($target * 100)) > 0.00001) throw new \DomainException('Target requires two decimal places.');
                $draw = $sample(10000); $threshold = (int) floor((100 - $edge) * 100 / $target);
                $won = $draw < $threshold; $win = $won ? $this->payout($wager, $target) : 0;
                $result += ['target' => $target, 'draw' => $draw, 'is_win' => $won, 'multiplier' => $won ? $target : 0];
                $d['parameters'] = ['target' => $target];
                break;
            case 'CedarCoinFlip':
                $choice = $request->input('choice', 'heads');
                if (!in_array($choice, ['heads', 'tails'], true)) throw new \DomainException('Choose heads or tails.');
                $outcome = $sample(2) ? 'tails' : 'heads'; $multiplier = floor((2 * (1 - $edge / 100)) * 10000) / 10000;
                $won = $choice === $outcome; $win = $won ? $this->payout($wager, $multiplier) : 0;
                $result += ['choice' => $choice, 'outcome' => $outcome, 'is_win' => $won, 'multiplier' => $multiplier];
                $d['parameters'] = ['choice' => $choice];
                break;
            case 'CedarKeno':
                $picks = $request->input('picks', []);
                if (!is_array($picks) || count($picks) !== 5) throw new \DomainException('Choose exactly five numbers.');
                $picks = array_values(array_unique(array_map(fn ($v) => $this->integer($v, 1, 40), $picks)));
                if (count($picks) !== 5) throw new \DomainException('Choose five different numbers.');
                $pool = range(1, 40); $drawn = [];
                for ($i = 0; $i < 10; $i++) { $j = $sample(40 - $i, $i); $drawn[] = $pool[$j]; array_splice($pool, $j, 1); }
                $drawOrder = $drawn;
                sort($drawn); sort($picks); $hits = count(array_intersect($picks, $drawn)); $table = CedarMath::kenoTable($edge); $multiplier = $table[$hits];
                $win = $this->payout($wager, $multiplier); $result += ['picks' => $picks, 'drawn' => $drawn, 'draw_order' => $drawOrder, 'hits' => $hits, 'multiplier' => $multiplier];
                $d['parameters'] = ['picks' => $picks, 'draws' => 10, 'table' => $table];
                break;
            case 'RoyalSteps':
                $d += ['step' => 0, 'trap_step' => CedarMath::stepsTrap($d['server_seed'], $client, $d['nonce'], $edge)];
                $d['parameters'] = ['ladder' => CedarMath::STEPS];
                $result += ['step' => 0, 'multiplier' => 1, 'current_win' => 0];
                break;
            case 'CedarDice':
                $condition = $request->input('condition', 'under');
                if (!in_array($condition, ['under', 'over'], true)) throw new \DomainException('Invalid dice condition.');
                $target = $this->number($request->input('target'), $condition === 'under' ? 1 : 1.99, $condition === 'under' ? 98 : 98.99);
                if (abs($target * 100 - round($target * 100)) > 0.00001) throw new \DomainException('Target requires two decimal places.');
                $target = (int) round($target * 100);
                $chance = ($condition === 'under' ? $target : 9999 - $target) / 100;
                $roll = $sample(10000);
                $won = $condition === 'under' ? $roll < $target : $roll > $target;
                $multiplier = floor((100 - $edge) / $chance * 10000) / 10000;
                $win = $won ? $this->payout($wager, $multiplier) : 0;
                $result += ['roll' => number_format($roll / 100, 2, '.', ''), 'is_win' => $won, 'win' => $won,
                    'target' => $target / 100, 'condition' => $condition, 'multiplier' => $multiplier];
                $d['parameters'] = ['target' => $target / 100, 'condition' => $condition];
                break;
            case 'CedarWheel':
                $count = $this->integer($request->input('segments', 10), 10, 50);
                $risk = $this->risk($request);
                $tables = CedarMath::wheel();
                if (!isset($tables[$count])) throw new \DomainException('Invalid segment count.');
                $index = $sample($count);
                $table = $tables[$count][$risk];
                $multiplier = $table[$index];
                $edge = 100 * (1 - array_sum($table) / $count);
                $win = $this->payout($wager, $multiplier);
                $result += ['winning_index' => $index, 'multiplier' => $multiplier, 'is_win' => $win > $wager,
                    'segments_count' => $count, 'risk' => $risk, 'segments_table' => $table];
                $d['parameters'] = ['segments' => $count, 'risk' => $risk];
                break;
            case 'CedarPlinko':
                $rows = $this->integer($request->input('rows', 16), 8, 16);
                $risk = $this->risk($request);
                $directions = [];
                for ($i = 0; $i < $rows; $i++) $directions[] = $sample(2, $i);
                $index = array_sum($directions);
                $multiplier = CedarTables::PLINKO[$rows][$risk][$index];
                $edge = 100 * (1 - CedarMath::plinkoRtp($rows, $risk));
                $win = $this->payout($wager, $multiplier);
                $result += ['rows' => $rows, 'risk' => $risk, 'directions' => $directions, 'slot_index' => $index, 'multiplier' => $multiplier];
                $d['parameters'] = ['rows' => $rows, 'risk' => $risk];
                break;
            case 'CedarMines':
                $count = $this->integer($request->input('mines', 3), 1, 24);
                $d += ['mines_count' => $count, 'mine_positions' => CedarMath::mines($d['server_seed'], $client, $d['nonce'], $count), 'revealed' => []];
                $d['parameters'] = ['mines' => $count];
                $next = CedarMath::minesMultiplier($count, 1, $edge);
                $result += ['mines_count' => $count, 'next_multiplier' => $next, 'next_win' => $this->payout($wager, $next), 'diamonds_left' => 25 - $count];
                break;
            case 'CedarCrash':
                $auto = $this->number($request->input('auto_cashout', 0), 0, $this->rules['max_multiplier']);
                if ($auto > 0 && $auto < 1.01) throw new \DomainException('Auto cashout must be at least 1.01.');
                $d += ['crash_multiplier' => CedarMath::crash($d['server_seed'], $client, $d['nonce'], $edge, $this->rules['max_multiplier']),
                    'start_time' => microtime(true), 'auto_cashout' => $auto];
                $d['parameters'] = ['auto_cashout' => $auto];
                $result += ['elapsed' => 0, 'multiplier' => 1.0];
                break;
        }
        $round = ['id' => bin2hex(random_bytes(16)), 'game' => $this->game,
            'request_id' => $id, 'status' => 'active', 'wager' => $wager, 'win' => 0, 'data' => $d];
        $this->state = ['server_seed' => bin2hex(random_bytes(32)), 'client_seed' => $client, 'nonce' => $d['nonce'] + 1, 'active' => $round['id']];
        $result += ['bet_id' => $round['id'], 'wager' => $wager, 'server_seed_hash' => hash('sha256', $d['server_seed']),
            'client_seed' => $client, 'nonce' => $d['nonce'], 'next_server_seed_hash' => hash('sha256', $this->state['server_seed']),
             'max_payout' => $d['rules']['max_payout']];
        $round['data']['bet_result'] = $result;
        $this->saveRound($round, true);
        if (in_array($this->game, ['CedarMines', 'CedarCrash', 'RoyalSteps', 'CedarTower', 'CedarGoal', 'CedarTreasure', 'CedarBlackjack'])) return $result;
        return $this->settle($round, $win, $result);
    }

    private function number($value, float $min, float $max): float
    {
        if (!is_scalar($value) || is_bool($value) || !is_numeric($value) || !is_finite((float) $value) || (float) $value < $min || (float) $value > $max) {
            throw new \DomainException("Enter a number between $min and $max.");
        }
        return (float) $value;
    }
    private function roundId(CedarArcadeInput $request): string
    {
        $id = $request->input('bet_id', '');
        if (!is_string($id) || strlen($id) > 64) throw new \DomainException('Invalid round ID.');
        return $id;
    }
    private function integer($value, int $min, int $max): int
    {
        $n = $this->number($value, $min, $max);
        if (floor($n) !== $n) throw new \DomainException('A whole number is required.');
        return (int) $n;
    }
    private function risk(CedarArcadeInput $request): string
    {
        $risk = $request->input('risk', 'medium');
        if (!in_array($risk, ['low', 'medium', 'high'], true)) throw new \DomainException('Invalid risk.');
        return $risk;
    }
    private function payout(float $wager, float $multiplier, ?array $rules = null): float
    {
        return min(($rules ?? $this->rules)['max_payout'], floor(($wager * $multiplier + 1e-8) * 100) / 100);
    }
    private function settle(array $round, float $win, array $result): array
    {
        foreach (['revealed','mines_count','route','levels','choices','ladder'] as $field) {
            if (isset($round['data'][$field])) $result[$field] = $round['data'][$field];
        }
        $this->state['active'] = null;
        $round['status'] = 'settled';
        $round['win'] = $win;
        $result = array_merge($result, [
            'bet_id' => $round['id'], 'wager' => (float) $round['wager'], 'win_amount' => number_format($win, 2, '.', ''),
            'net_profit' => round($win - $round['wager'], 2), 'profit' => round($win - $round['wager'], 2),
            'server_seed' => $round['data']['server_seed'], 'revealed_server_seed' => $round['data']['server_seed'],
            'server_seed_hash' => hash('sha256', $round['data']['server_seed']),
            'next_server_seed_hash' => hash('sha256', $this->state['server_seed']),
            'client_seed' => $round['data']['client_seed'], 'nonce' => $round['data']['nonce'],
            'math_version' => CedarMath::VERSION,
        ]);
        $round['data']['result'] = $result;
        $result['proof'] = $this->proof($round);
        $round['data']['result'] = $result;
        $this->saveRound($round);
        return $result;
    }
    private function proof(array $round): array
    {
        $d = $round['data'];
        return ['bet_id' => $round['id'], 'game' => $this->game, 'math_version' => $d['math_version'],
            'server_seed' => $d['server_seed'], 'server_seed_hash' => hash('sha256', $d['server_seed']),
            'client_seed' => $d['client_seed'], 'nonce' => $d['nonce'], 'parameters' => $d['parameters'],
            'rules' => $d['rules'], 'wager' => (float) $round['wager'], 'win' => (float) $round['win'],
            'outcome' => array_intersect_key($d['result'] ?? [], array_flip(['roll', 'winning_index', 'slot_index', 'directions', 'multiplier', 'mine_positions', 'crash_multiplier', 'trap_step', 'step',
                'draw', 'outcome', 'drawn', 'hits', 'hazards', 'level', 'choice', 'up_card', 'draw_card', 'deck', 'player_cards', 'dealer_cards']))];
    }

    private function card(string $server, string $client, int $nonce, int $index): array
    {
        $rank = CedarMath::integer($server, $client, $nonce, 13, $index * 2);
        $suit = CedarMath::integer($server, $client, $nonce, 4, $index * 2 + 1);
        return ['rank' => $rank, 'suit' => $suit];
    }

    private function blackjackTotal(array $cards): int
    {
        $total = 0; $aces = 0;
        foreach ($cards as $card) {
            $rank = (int) $card['rank'];
            if ($rank === 12) { $total += 11; $aces++; }
            else $total += min(10, $rank + 2);
        }
        while ($total > 21 && $aces-- > 0) $total -= 10;
        return $total;
    }

    private function blackjackViewData(array $d, bool $revealDealer): array
    {
        return ['status' => 'active', 'player_cards' => $d['player_cards'],
            'dealer_cards' => $revealDealer ? $d['dealer_cards'] : [$d['dealer_cards'][0]],
            'player_total' => $this->blackjackTotal($d['player_cards']),
            'dealer_total' => $revealDealer ? $this->blackjackTotal($d['dealer_cards']) : null];
    }

    private function blackjackView(array $round): array
    {
        return array_merge(['bet_id' => $round['id'], 'wager' => (float) $round['wager']],
            $this->blackjackViewData($round['data'], false));
    }

    private function blackjackAction(array $round, string $action): array
    {
        if ($action === 'status') return $this->blackjackView($round);
        $d = $round['data'];
        if ($action === 'hit') {
            if ($d['deck_cursor'] >= count($d['deck'])) throw new \DomainException('Deck exhausted. Stand to finish the hand.');
            $round['data']['player_cards'][] = $d['deck'][$d['deck_cursor']];
            $round['data']['deck_cursor']++;
            $total = $this->blackjackTotal($round['data']['player_cards']);
            if ($total < 21) { $this->saveRound($round); return $this->blackjackView($round); }
            if ($total > 21) return $this->settle($round, 0, array_merge($this->blackjackViewData($round['data'], true),
                ['status' => 'bust', 'deck' => $d['deck'], 'multiplier' => 0]));
            $action = 'stand';
        }
        $d = $round['data'];
        while ($this->blackjackTotal($d['dealer_cards']) < 17 && $d['deck_cursor'] < count($d['deck'])) {
            $d['dealer_cards'][] = $d['deck'][$d['deck_cursor']++];
        }
        $round['data'] = $d;
        $player = $this->blackjackTotal($d['player_cards']); $dealer = $this->blackjackTotal($d['dealer_cards']);
        $push = $player === $dealer; $won = $player <= 21 && ($dealer > 21 || $player > $dealer);
        $multiplier = $push ? 1.0 : ($won ? 1.9 : 0.0);
        $status = $push ? 'push' : ($won ? 'won' : 'lost');
        return $this->settle($round, $this->payout($round['wager'], $multiplier, $d['rules']),
            array_merge($this->blackjackViewData($d, true), ['status' => $status, 'deck' => $d['deck'], 'multiplier' => $multiplier]));
    }
    private function stepsView(array $round): array
    {
        $d = $round['data'];
        $step = $d['step'];
        $mult = $step ? $d['parameters']['ladder'][$step - 1] : 1;
        return ['status' => 'climbing', 'bet_id' => $round['id'], 'step' => $step,
            'wager' => (float) $round['wager'], 'multiplier' => $mult,
            'current_win' => $step ? $this->payout($round['wager'], $mult, $d['rules']) : 0,
             'server_seed_hash' => hash('sha256', $d['server_seed'])];
    }

    private function stepsAction(array $round, CedarArcadeInput $request, string $action): array
    {
        $d = $round['data'];
        if ($action === 'step') {
            $step = $this->integer($request->input('step'), 1, 10);
            // Repeated delivery of an acknowledged step never climbs again.
            if ($step <= $d['step']) return $this->stepsView($round);
            if ($step !== $d['step'] + 1) throw new \DomainException('Climb one step at a time. Reload to recover your round.');
            if ($step >= $d['trap_step']) return $this->settle($round, 0,
                ['status' => 'bust', 'step' => $step, 'trap_step' => $d['trap_step'], 'multiplier' => 0]);
            $round['data']['step'] = $step;
        }
        $view = $this->stepsView($round);
        if ($action === 'cashout' || $round['data']['step'] === 10) {
            if (!$round['data']['step']) throw new \DomainException('Climb a safe step before collecting.');
            return $this->settle($round, $view['current_win'], array_merge($view,
                ['status' => 'cashed_out', 'trap_step' => $d['trap_step']]));
        }
        $this->saveRound($round);
        return $view;
    }

    private function minesView(array $round): array
    {
        $d = $round['data'];
        $n = count($d['revealed']);
        $mult = CedarMath::minesMultiplier($d['mines_count'], $n, $d['rules']['house_edge']);
        $next = CedarMath::minesMultiplier($d['mines_count'], min($n + 1, 25 - $d['mines_count']), $d['rules']['house_edge']);
        return ['bet_id' => $round['id'], 'wager' => (float) $round['wager'], 'mines_count' => $d['mines_count'], 'revealed' => $d['revealed'],
            'house_edge' => $d['rules']['house_edge'], 'max_payout' => $d['rules']['max_payout'],
            'revealed_count' => $n, 'current_multiplier' => $mult, 'multiplier' => $mult,
            'current_win' => $this->payout($round['wager'], $mult, $d['rules']), 'next_multiplier' => $next,
            'next_win' => $this->payout($round['wager'], $next, $d['rules']), 'diamonds_left' => 25 - $d['mines_count'] - $n,
            'server_seed_hash' => hash('sha256', $d['server_seed']), 'client_seed' => $d['client_seed'], 'nonce' => $d['nonce']];
    }
    private function minesAction(array $round, CedarArcadeInput $request, string $action): array
    {
        $d = $round['data'];
        if ($action === 'cashout') {
            if (!$d['revealed']) throw new \DomainException('Reveal a safe tile before cashing out.');
            $view = $this->minesView($round);
            return $this->settle($round, $view['current_win'], ['status' => 'cashed_out', 'multiplier' => $view['multiplier'], 'mine_positions' => $d['mine_positions']]);
        }
        $tile = $this->integer($request->input('tile'), 0, 24);
        if (in_array($tile, $d['mine_positions'], true)) {
            return $this->settle($round, 0, ['status' => 'bust', 'tile' => $tile, 'mine_positions' => $d['mine_positions']]);
        }
        if (!in_array($tile, $d['revealed'], true)) $round['data']['revealed'][] = $tile;
        $view = $this->minesView($round);
        if ($view['diamonds_left'] === 0) {
            return $this->settle($round, $view['current_win'], ['status' => 'cleared', 'tile' => $tile, 'multiplier' => $view['multiplier'], 'mine_positions' => $d['mine_positions']]);
        }
        $this->saveRound($round);
        return array_merge($view, ['status' => 'diamond', 'tile' => $tile]);
    }
    private function pathView(array $round): array
    {
        $d = $round['data']; $level = $d['level']; $mult = $level ? $d['ladder'][$level - 1] : 1;
        return ['status' => 'active', 'bet_id' => $round['id'], 'wager' => (float) $round['wager'], 'level' => $level,
            'levels' => $d['levels'], 'choices' => $d['choices'], 'ladder' => $d['ladder'], 'route' => $d['route'], 'multiplier' => $mult,
            'current_win' => $level ? $this->payout($round['wager'], $mult, $d['rules']) : 0,
             'server_seed_hash' => hash('sha256', $d['server_seed'])];
    }
    private function pathAction(array $round, CedarArcadeInput $request, string $action): array
    {
        $d = $round['data'];
        if ($action === 'cashout') {
            if (!$d['level']) throw new \DomainException('Complete one safe level before collecting.');
            $view = $this->pathView($round);
            return $this->settle($round, $view['current_win'], array_merge($view, ['status' => 'cashed_out', 'hazards' => $d['hazards']]));
        }
        if ($action === 'status') return $this->pathView($round);
        $choice = $this->integer($request->input('choice'), 0, $d['choices'] - 1);
        $level = $d['level'];
        if ((int) $request->input('level', -1) !== $level) throw new \DomainException('Level changed. Recover the current round.');
        $round['data']['route'][] = $choice;
        if ($choice === $d['hazards'][$level]) {
            return $this->settle($round, 0, ['status' => 'bust', 'choice' => $choice, 'level' => $level + 1, 'hazards' => $d['hazards'], 'multiplier' => 0]);
        }
        $round['data']['level'] = ++$level; $view = $this->pathView($round);
        if ($level === $d['levels']) {
            return $this->settle($round, $view['current_win'], array_merge($view, ['status' => 'cleared', 'choice' => $choice, 'hazards' => $d['hazards']]));
        }
        $this->saveRound($round);
        return array_merge($view, ['status' => 'safe', 'choice' => $choice]);
    }
    private function crashAction(array $round, string $action): array
    {
        $d = $round['data'];
        $elapsed = max(0, microtime(true) - $d['start_time']);
        $crash = (float) $d['crash_multiplier'];
        $auto = $d['auto_cashout'];
        // Auto-cashout is committed with the wager and remains valid through disconnects.
        if ($auto > 0 && $auto < $crash && $elapsed >= CedarMath::flightSeconds($auto)) {
            return $this->settle($round, $this->payout($round['wager'], $auto, $d['rules']), ['status' => 'success', 'multiplier' => $auto, 'crash_multiplier' => $crash]);
        }
        if ($crash === (float) $d['rules']['max_multiplier'] && $elapsed >= CedarMath::flightSeconds($crash)) {
            return $this->settle($round, $this->payout($round['wager'], $crash, $d['rules']), ['status' => 'success', 'multiplier' => $crash, 'crash_multiplier' => $crash]);
        }
        if ($elapsed >= CedarMath::flightSeconds($crash)) {
            return $this->settle($round, 0, ['status' => 'crashed', 'multiplier' => $crash, 'crash_multiplier' => $crash]);
        }
        $mult = CedarMath::flight($elapsed);
        if ($action === 'cashout') {
            return $this->settle($round, $this->payout($round['wager'], $mult, $d['rules']), ['status' => 'success', 'multiplier' => $mult, 'crash_multiplier' => $crash]);
        }
        return ['status' => 'flying', 'bet_id' => $round['id'], 'elapsed' => $elapsed, 'multiplier' => $mult, 'auto_cashout' => $auto, 'wager' => (float) $round['wager']];
    }
}
