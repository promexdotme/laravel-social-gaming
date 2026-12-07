<?php
declare(strict_types=1);
use VanguardLTE\Games\SugarRush\PragmaticLib\WinChecker;

if (PHP_SAPI !== 'cli') {
    exit;
}

$root = dirname(__DIR__, 2) . '/app/Games/SugarRush';
require $root . '/PragmaticLib/WinChecker.php';
$settings = [];
foreach (require $root . '/init.php' as $pair) {
    [$key, $value] = explode('=', $pair, 2);
    $settings[$key] = $value;
}
$checker = new WinChecker($settings);
$fixtures = [
    [[0, 1, 2, 3], 0],
    [[0, 1, 2, 3, 4], 20],
    [[0, 1, 2, 7, 8, 9], 30],
    [[4, 5, 6, 7, 8], 0],
    [range(0, 48), 3000],
];
foreach ($fixtures as [$positions, $basePayout]) {
    for ($seed = 1; $seed <= 40; ++$seed) {
        mt_srand($seed);
        $grid = array_fill(0, 49, '0');
        foreach ($positions as $position) {
            $grid[$position] = '3';
        }
        $area = ['SlotArea' => $grid];
        ob_start();
        $result = $checker->getWin(0.5, $area);
        $output = ob_get_clean();
        $marked = array_intersect($area['slm_mp'] ?? [], $positions);
        $expected = $basePayout * 0.5 * (2 ** count($marked));
        if ($output !== '' || $result['TotalWin'] != $expected || count($result['WinLines']) !== (int) ($expected > 0)) {
            throw new RuntimeException("Incorrect payout or output for seed $seed, cluster " . implode(',', $positions));
        }
        if ($expected > 0) {
            $paid = $result['WinLines'][0]['Positions'];
            sort($paid);
            if ($paid !== $positions) {
                throw new RuntimeException('Incorrect cluster positions');
            }
        }
    }
}
echo "Passed 200 SugarRush payout, edge and multiplier cases.\n";
require $root . '/PragmaticLib/SlotArea.php';
for ($set = 0; $set <= 4; ++$set) {
    $initial = \VanguardLTE\Games\SugarRush\PragmaticLib\SlotArea::getSlotArea($settings, $set, null);
    $before = $initial['SlotArea'];
    if (count($before) !== 49 || array_filter($before, static fn ($value) => !ctype_digit($value))) {
        throw new RuntimeException('Invalid configured reel symbols');
    }
    $checker->getWin(0.5, $initial);
    $log = ['State' => 'FirstRespin', 'SlotArea' => $before, 'WinLines' => [['Positions' => [14, 21]]]];
    $after = \VanguardLTE\Games\SugarRush\PragmaticLib\SlotArea::getSlotArea($settings, $set, $log)['SlotArea'];
    foreach ($before as $position => $symbol) {
        if ($position % 7 !== 0 || $position >= 28) {
            if ($after[$position] !== $symbol) {
                throw new RuntimeException('Cascade moved an unaffected symbol');
            }
        }
    }
    if ($after[14] !== $before[0] || $after[21] !== $before[7]) {
        throw new RuntimeException('Cascade lost surviving symbols');
    }
}
echo "Passed all five configured reel sets and cascade checks.\n";
