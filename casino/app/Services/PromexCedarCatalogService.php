<?php

namespace VanguardLTE\Services;

/** Catalog of game packages installed by this operator. */
final class PromexCedarCatalogService
{
    public function catalog(): array
    {
        $games = [];
        foreach (glob(CedarGameRegistry::root() . '/*/game.json') ?: [] as $path) {
            $name = basename(dirname($path));
            $manifest = CedarGameRegistry::manifest($name);
            if (!$manifest || !CedarGameRegistry::supportsLocalMath($name)) continue;
            $games[] = [
                'id' => $name, 'title' => $manifest['title'] ?? $name,
                'version' => $manifest['version'] ?? '1.0.0', 'availability' => 'active',
                'entry_path' => '/CedarGames/' . $name . '/' . $manifest['entry'],
                'manifest' => $manifest,
            ];
        }
        return ['games' => $games];
    }
}
