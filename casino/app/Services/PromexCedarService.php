<?php

namespace VanguardLTE\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** Executes the original CEDAR engines under the wallet transaction. */
class PromexCedarService
{
    private function engine(): \PromexCedarOutcomeEngine
    {
        $root = dirname(__DIR__, 2) . '/resources/cedar';
        require_once $root . '/outcome.php';
        return new \PromexCedarOutcomeEngine(new \PromexCedarMathRepository($root . '/math'));
    }

    private function states(string $game, string $scope)
    {
        return DB::table('cedar_engine_states')->where('game', $game)->where('scope', $scope);
    }

    private function save(string $game, string $scope, array $state): void
    {
        DB::table('cedar_engine_states')->updateOrInsert(
            ['game' => $game, 'scope' => $scope],
            ['state' => Crypt::encryptString(json_encode($state, JSON_THROW_ON_ERROR))]
        );
    }

    private function load(string $game, string $scope): ?array
    {
        $value = $this->states($game, $scope)->lockForUpdate()->value('state');
        return $value === null ? null : json_decode(Crypt::decryptString($value), true, 128, JSON_THROW_ON_ERROR);
    }

    public function init(string $game, string $scopeId): array
    {
        $presentation = $this->engine()->presentation($game);
        $state = $this->load($game, $scopeId);
        if ($state === null) {
            $state = ['seed' => bin2hex(random_bytes(32)), 'nonce' => 1];
            $this->save($game, $scopeId, $state);
        }
        return ['server_seed_hash' => hash('sha256', $state['seed']), 'nonce' => $state['nonce'], 'presentation' => $presentation];
    }

    public function spin(string $game, string $scopeId, string $wager, string $clientSeed, string $serverSeedHash, ?string $requestId = null): array
    {
        $state = $this->load($game, $scopeId);
        if (!$state || !hash_equals(hash('sha256', $state['seed']), $serverSeedHash)) {
            throw new RuntimeException('The seed commitment changed. Initialize the game again.');
        }
        $outcome = $this->engine()->spin($game, $wager, $state['seed'], $clientSeed, $state['nonce']);
        $seed = bin2hex(random_bytes(32));
        $this->save($game, $scopeId, ['seed' => $seed, 'nonce' => $state['nonce'] + 1]);
        return ['round_id' => (string) Str::uuid(), 'outcome' => $outcome, 'proof' => $outcome['proof'],
            'next_server_seed_hash' => hash('sha256', $seed)];
    }

    public function arcade(string $game, string $scope, string $command, array $payload): array
    {
        require_once dirname(__DIR__, 2) . '/resources/cedar/arcade/Engine.php';
        $state = $this->load($game, $scope);
        if ($state === null && ($payload['action'] ?? 'init') !== 'init') {
            throw new RuntimeException('Initialize the local arcade game before continuing.');
        }
        $engine = new \CedarArcadeEngine($game, $state ?? []);
        try {
            $result = $engine->handle($payload);
        } catch (\DomainException $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
        $this->save($game, $scope, $engine->export());
        return $result;
    }
}
