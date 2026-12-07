<?php

namespace VanguardLTE\Services;

use RuntimeException;

final class PromexGameDeliveryService
{
    public const LOCAL = 'LOCAL';
    public const REMOTE = 'PROMEX_REMOTE';

    public function __construct(private readonly ?PromexCedarCatalogService $catalog = null) {}

    public function catalogById(): array
    {
        $payload = ($this->catalog ?? new PromexCedarCatalogService())->catalog();
        $games = [];
        foreach ($payload['games'] as $game) $games[$game['id']] = $game;
        return $games;
    }

    public function assertSelectable(object $game, string $mode, ?array $catalog = null): void
    {
        if ($mode !== self::LOCAL) throw new RuntimeException('Game packages run on this installation.');
        if (($game->source_type ?? '') === LegacyCompatibilityService::SOURCE_TYPE) {
            if (empty($game->legacy_rights_attested_at)) {
                throw new RuntimeException('Legacy game rights have not been attested.');
            }
            return;
        }
        if (($game->source_type ?? '') !== CedarGameRegistry::SOURCE_TYPE) {
            if ($mode === self::REMOTE) throw new RuntimeException('Only Promex Cedar games can use Promex Remote delivery.');
            return;
        }
        if ($mode === self::LOCAL && !CedarGameRegistry::supportsLocalMath((string) $game->name)) {
            throw new RuntimeException('This protected Cedar game has no local math package.');
        }

    }

    public function effectivelyAvailable(object $game, array $catalog): bool
    {
        if ((int) ($game->view ?? 0) !== 1) return false;
        if (($game->source_type ?? '') === LegacyCompatibilityService::SOURCE_TYPE) {
            return !empty($game->legacy_rights_attested_at);
        }
        return ($game->source_type ?? '') !== CedarGameRegistry::SOURCE_TYPE || isset($catalog[$game->name]);
    }
}
