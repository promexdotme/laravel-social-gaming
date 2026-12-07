<?php

declare(strict_types=1);

final class PromexCedarOutcomeException extends RuntimeException {}

final class PromexCedarMathRepository
{
    public function __construct(private readonly string $root) {}

    public function load(string $game): array
    {
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]{1,99}$/D', $game)) {
            throw new PromexCedarOutcomeException('Invalid Cedar game ID.');
        }
        $path = rtrim($this->root, '/\\') . DIRECTORY_SEPARATOR . $game . '.json';
        if (!is_file($path) || !is_readable($path)) throw new PromexCedarOutcomeException('Cedar math is unavailable.');
        $math = json_decode((string) file_get_contents($path), true, 128, JSON_THROW_ON_ERROR);
        if (!is_array($math) || ($math['game'] ?? null) !== $game
            || !preg_match('/^[a-z0-9._-]{3,64}$/D', (string) ($math['math_version'] ?? ''))
            || (int) ($math['rows'] ?? 0) < 1 || !is_array($math['reel_weights'] ?? null)
            || !is_array($math['paylines'] ?? null) || !is_array($math['paytable'] ?? null)
            || (int) ($math['wild'] ?? 0) < 1 || (float) ($math['published_rtp'] ?? 101) > 95
            || (int) ($math['min_wager_cents'] ?? 0) < 1
            || (int) ($math['max_wager_cents'] ?? 0) < (int) $math['min_wager_cents']
            || (int) ($math['max_payout_cents'] ?? 0) < 1) {
            throw new PromexCedarOutcomeException('Cedar math configuration is invalid.');
        }
        $reels = count($math['reel_weights']);
        if ($reels < 3 || count($math['paylines']) < 1) throw new PromexCedarOutcomeException('Cedar slot dimensions are invalid.');
        foreach ($math['reel_weights'] as $weights) {
            if (!is_array($weights)) throw new PromexCedarOutcomeException('Cedar reel weights are invalid.');
            $total = 0;
            foreach ($weights as $symbol => $weight) {
                if (!ctype_digit((string) $symbol) || !is_int($weight) || $weight < 1) {
                    throw new PromexCedarOutcomeException('Cedar reel weights are invalid.');
                }
                $total += $weight;
            }
            if ($total < 1 || $total > 100000) throw new PromexCedarOutcomeException('Cedar reel total is invalid.');
        }
        foreach ($math['paylines'] as $line) {
            if (!is_array($line) || count($line) !== $reels) throw new PromexCedarOutcomeException('Cedar paylines are invalid.');
            foreach ($line as $row) {
                if (!is_int($row) || $row < 0 || $row >= (int) $math['rows']) {
                    throw new PromexCedarOutcomeException('Cedar payline row is invalid.');
                }
            }
        }
        return $math;
    }
}

final class PromexCedarOutcomeEngine
{
    public function __construct(private readonly PromexCedarMathRepository $repository) {}

    public function assertGameAvailable(string $game): void
    {
        $this->repository->load($game);
    }

    public function presentation(string $game): array
    {
        $math = $this->repository->load($game);
        $symbols = [];
        foreach (array_keys($math['reel_weights'][0]) as $symbol) $symbols[(string) $symbol] = 'S' . $symbol;
        return [
            'math_version' => $math['math_version'],
            'rows' => (int) $math['rows'],
            'reels' => count($math['reel_weights']),
            'lines' => count($math['paylines']),
            'wild' => (int) $math['wild'],
            'symbols' => $symbols,
            'published_rtp' => (float) $math['published_rtp'],
            'min_wager' => number_format((int) $math['min_wager_cents'] / 100, 2, '.', ''),
            'max_wager' => number_format((int) $math['max_wager_cents'] / 100, 2, '.', ''),
        ];
    }

    public function spin(string $game, string $wager, string $serverSeed, string $clientSeed, int $nonce): array
    {
        $math = $this->repository->load($game);
        $wagerCents = self::moneyToCents($wager);
        if ($wagerCents < (int) $math['min_wager_cents'] || $wagerCents > (int) $math['max_wager_cents']) {
            throw new PromexCedarOutcomeException('Wager is outside the configured range.');
        }
        if (!preg_match('/^[a-f0-9]{64}$/D', $serverSeed)
            || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $clientSeed)
            || $nonce < 1 || $nonce > PHP_INT_MAX - 1) {
            throw new PromexCedarOutcomeException('Cedar fairness input is invalid.');
        }

        $cursor = 0;
        $rng = static function (int $low, int $high) use ($serverSeed, $clientSeed, $nonce, &$cursor): int {
            return $low + self::integer($serverSeed, $clientSeed, $nonce, $high - $low + 1, $cursor++);
        };
        $grid = $this->grid($math['reel_weights'], (int) $math['rows'], $rng);
        $wager = $wagerCents / 100;
        $evaluation = $this->evaluate(
            $grid, (int) $math['rows'], $math['paylines'], $math['paytable'],
            (int) $math['wild'], $wager / count($math['paylines'])
        );
        $win = min((int) $math['max_payout_cents'] / 100, (float) $evaluation['TotalWin']);
        $winFormatted = number_format($win, 2, '.', '');

        return [
            'game' => $game,
            'math_version' => (string) $math['math_version'],
            'wager' => number_format($wager, 2, '.', ''),
            'win_amount' => $winFormatted,
            'multiplier' => round($win / $wager, 8),
            'grid' => $grid,
            'line_wins' => $evaluation['WinLines'],
            'proof' => [
                'server_seed' => $serverSeed,
                'server_seed_hash' => hash('sha256', $serverSeed),
                'client_seed' => $clientSeed,
                'nonce' => $nonce,
            ],
        ];
    }

    public static function integer(string $server, string $client, int $nonce, int $size, int $cursor = 0): int
    {
        if ($size < 1 || $size > 100000) throw new PromexCedarOutcomeException('Invalid sample size.');
        $limit = intdiv(4294967296, $size) * $size;
        for ($attempt = 0; ; $attempt++) {
            $hash = hash_hmac('sha256', "{$client}:{$nonce}:{$cursor}:{$attempt}", $server);
            $value = (int) hexdec(substr($hash, 0, 8));
            if ($value < $limit) return $value % $size;
        }
    }

    private function grid(array $reels, int $rows, callable $rng): array
    {
        $columns = [];
        foreach ($reels as $weights) {
            $total = array_sum($weights);
            $column = [];
            for ($row = 0; $row < $rows; $row++) {
                $pick = $rng(1, $total);
                $cursor = 0;
                foreach ($weights as $symbol => $weight) {
                    $cursor += $weight;
                    if ($pick <= $cursor) { $column[] = (string) $symbol; break; }
                }
            }
            $columns[] = $column;
        }
        $grid = [];
        for ($row = 0; $row < $rows; $row++) foreach ($columns as $column) $grid[] = $column[$row];
        return $grid;
    }

    private function evaluate(array $grid, int $rows, array $paylines, array $paytable, int $wild, float $betPerLine): array
    {
        $reels = count($paylines[0]);
        if (count($grid) !== $rows * $reels) throw new PromexCedarOutcomeException('Grid dimensions are invalid.');
        $rowGrid = array_chunk($grid, $reels);
        $total = 0.0;
        $wins = [];
        foreach ($paylines as $lineIndex => $payline) {
            $symbols = [];
            foreach ($payline as $reel => $row) $symbols[] = (int) $rowGrid[$row][$reel];
            $winningSymbol = $symbols[0];
            $count = 1;
            foreach (array_slice($symbols, 1) as $symbol) {
                if ($winningSymbol === $wild && $symbol !== $wild) $winningSymbol = $symbol;
                if ($symbol !== $wild && $winningSymbol !== $wild && $symbol !== $winningSymbol) break;
                $count++;
            }
            $pays = $paytable[$winningSymbol] ?? [];
            $payIndex = count($pays) - $count;
            $multiplier = $payIndex >= 0 ? (float) ($pays[$payIndex] ?? 0) : 0.0;
            $lineWin = round($multiplier * $betPerLine, 2);
            if ($lineWin <= 0) continue;
            $positions = [];
            for ($reel = 0; $reel < $count; $reel++) $positions[] = ((int) $payline[$reel] * $reels) + $reel;
            $wins[] = [
                'WinSymbol' => $winningSymbol, 'CountSymbols' => $count,
                'Pay' => number_format($lineWin, 2, '.', ''), 'Positions' => $positions, 'l' => $lineIndex,
            ];
            $total += $lineWin;
        }
        return ['TotalWin' => number_format($total, 2, '.', ''), 'WinLines' => $wins];
    }

    private static function moneyToCents(string $value): int
    {
        $value = trim($value);
        if (!preg_match('/^(0|[1-9][0-9]{0,8})(?:\.([0-9]{1,2}))?$/D', $value, $match)) {
            throw new PromexCedarOutcomeException('Wager must have at most two decimal places.');
        }
        return ((int) $match[1] * 100) + (int) str_pad((string) ($match[2] ?? ''), 2, '0');
    }
}
