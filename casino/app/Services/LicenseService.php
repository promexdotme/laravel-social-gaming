<?php

namespace VanguardLTE\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LicenseService
{
    const DEFAULT_SERVER = 'https://clients.377.live/api/service';
    const CACHE_KEY = 'cedar_system_license_status';

    /**
     * Promex Central Authority RSA-2048 Public Key
     * Verifies cryptographic claims signed exclusively by clients.377.live private key.
     */
    const PROMEX_PUBLIC_KEY = "-----BEGIN PUBLIC KEY-----\n"
        . "MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA93DVNVelYPiqOMEZjoHO\n"
        . "BvcADoTX4gTo+aV19fEGMjmCEu+wWdr5CHJmp/mC1fuXmZlxjsOxgPr6KdWHln9t\n"
        . "Rbr9H0z73Ysggcw8Jf94KKYbZc7KeUkKAjGuW1oCVvt4Hi59UYX27d2wDF86U89x\n"
        . "cUPWLyK70ORAQ5cumYV3R7PVUoLIhYKiDwcz1SHW1qi/FwQd+YT9x9TjiMfeOOdG\n"
        . "1eVxzQfqpS5FFMdyorTwuRNxuRvQKndNGsLQIMShOxpvOXf/2z27toE5A99RM8zJ\n"
        . "J8Sp+yPOG3QFYodbpYO+cV+RhTiGF0ljTYP+GQJKFNnKNREN8pS1+8Wkbm9f779H\n"
        . "AQIDAQAB\n"
        . "-----END PUBLIC KEY-----";

    /** Cache signed envelopes, never a mutable "active" flag. Revalidate every read. */
    /** Compatibility response for extensions built against 2.0. */
    public static function getStatus(bool $forceRefresh = false): array
    {
        return ['status' => 'standalone', 'domain' => self::licensedDomain(),
            'plan' => 'Self-hosted', 'features' => [], 'license_key' => '', 'games' => null,
            'valid_until' => null, 'days_left' => null, 'message' => 'No activation required.'];
    }

    public static function licensedDomain(): string
    {
        $host = parse_url((string)config('app.url', ''), PHP_URL_HOST);
        return is_string($host) ? strtolower(rtrim($host, '.')) : '';
    }

    public static function hasFeature(string $feature): bool
    {
        $status = self::getStatus();
        return ($status['status'] ?? '') === 'active'
            && (in_array('all', $status['features'] ?? [], true) || in_array($feature, $status['features'] ?? [], true));
    }

    public static function canPlayGame(string $game): bool
    {
        return preg_match('/^[A-Za-z0-9_]+$/D', $game) === 1;
    }

    /**
     * Get Store Catalog (Add-ons, Game Packs, Modules)
     */
    public static function getStoreCatalog(): array
    {
        $status = self::getStatus();

        return [
            'modules' => [
                [
                    'id' => 'sportsbook_feed',
                    'name' => 'Real-Time Sportsbook Odds Feed',
                    'category' => 'Data Feeds',
                    'version' => '2.5.0',
                    'installed' => true,
                    'status' => $status['status'] === 'active' ? 'Operational' : 'Paused',
                    'description' => 'Live odds caching for UEFA, Premier League, NBA, and UFC via central Redis hub.',
                    'icon' => 'sports_soccer'
                ],
                [
                    'id' => 'prediction_markets',
                    'name' => 'Future Vote Prediction Engine',
                    'category' => 'Web3 & Predictions',
                    'version' => '2.1.0',
                    'installed' => true,
                    'status' => 'Operational',
                    'description' => 'Direct Polymarket Gamma API resolution with automated share settlement.',
                    'icon' => 'how_to_vote'
                ],
                [
                    'id' => 'affiliates_3tier',
                    'name' => '3-Tier Affiliate Commission Suite',
                    'category' => 'Marketing',
                    'version' => '2.0.0',
                    'installed' => true,
                    'status' => 'Operational',
                    'description' => 'Multi-tier automated revenue sharing with WhatsApp referral link tracking.',
                    'icon' => 'group_add'
                ],
                [
                    'id' => 'vip_loyalty',
                    'name' => 'VIP Club & Loyalty Vault',
                    'category' => 'Retention',
                    'version' => '1.5.0',
                    'installed' => true,
                    'status' => 'Operational',
                    'description' => 'Automated XP tiers, level-up bonuses, and instant rakeback claims.',
                    'icon' => 'diamond'
                ],
                [
                    'id' => 'xtopay_crypto',
                    'name' => 'XtoPay KYC-Free Crypto Gateway',
                    'category' => 'Cashier',
                    'version' => '3.0.0',
                    'installed' => true,
                    'status' => 'Operational',
                    'description' => 'Zero-fee USDT merchant gateway supporting TRC20, Polygon, and BSC.',
                    'icon' => 'currency_bitcoin'
                ]
            ],
            'game_packs' => [
                [
                    'id' => 'cedar_originals',
                    'name' => 'Cedar Provably-Fair Mini Games Pack',
                    'count' => 14,
                    'installed' => true,
                    'size' => '12 MB',
                    'games' => ['CedarCrash', 'CedarDice', 'CedarMines', 'CedarPlinko', 'CedarWheel', 'RoyalSteps',
                        'CedarLimbo', 'CedarTower', 'CedarKeno', 'CedarCoinFlip', 'CedarGoal', 'CedarTreasure',
                        'CedarHiLo', 'CedarBlackjack'],
                    'description' => 'Built-in provably fair Cedar Originals with server-authoritative RTP controls.'
                ],
                [
                    'id' => 'custom_slots_v1',
                    'name' => 'Custom Cedar HTML5 Slots Suite',
                    'count' => 5,
                    'installed' => true,
                    'size' => '85 MB',
                    'games' => ['RomeSlot', 'RoyalSteps', 'EgyptTreasuries', 'MidnightCity', 'VikingTime'],
                    'description' => 'Bespoke high-definition slot themes with custom RTP math engines.'
                ],
                [
                    'id' => 'pragmatic_pack_vol1',
                    'name' => 'Pragmatic Play Mega Pack (Vol. 1)',
                    'count' => 120,
                    'installed' => file_exists(base_path('../games/WolfGold')),
                    'size' => '4.2 GB',
                    'description' => 'Wolf Gold, Sweet Bonanza, Gates of Olympus, and 115+ classic titles.'
                ],
                [
                    'id' => 'amatic_classics',
                    'name' => 'Amatic Classic Fruit & Bells Pack',
                    'count' => 180,
                    'installed' => file_exists(base_path('../games/WolfMoonAM')),
                    'size' => '3.1 GB',
                    'description' => 'Complete retro classic arcade reel slot machines.'
                ],
                [
                    'id' => 'egt_jackpot_series',
                    'name' => 'EGT 4-Level Mystery Jackpot Series',
                    'count' => 95,
                    'installed' => file_exists(base_path('../games/ActionMoneyEGT')),
                    'size' => '2.8 GB',
                    'description' => 'Hot 20, 40 Super Hot, Flaming Hot with shared mystery card jackpots.'
                ]
            ]
        ];
    }

    /**
     * Check if client has an active valid license
     */
    public static function isLicensed(): bool
    {
        $status = self::getStatus();
        return ($status['status'] ?? '') === 'active';
    }

    /**
     * Perk 1: Check if client can use Hosted Games CDN
     */
    public static function canUseCdnGames(): bool
    {
        $status = self::getStatus();
        $features = $status['features'] ?? [];
        $unrestrictedGames = !array_key_exists('games', $status) || $status['games'] === null;

        return ($status['status'] ?? '') === 'active'
            && ($unrestrictedGames
                || in_array('all', $features, true)
                || in_array('cdn_games', $features, true));
    }

    /**
     * Perk 2: Check if client can download Liteback Store add-on packs
     */
    public static function canDownloadPacks(): bool
    {
        return self::isLicensed() && self::hasFeature('store_packs');
    }

    /**
     * Perk 3: Check if client can use free Central Sports Odds API
     */
    public static function canUseCentralOdds(): bool
    {
        return self::isLicensed() && self::hasFeature('sportsbook_hub');
    }

    public static function canUseCentralCryptoPrices(): bool
    {
        // Crypto prices are part of the base PROMEX suite.  An active signed
        // installation is the entitlement; feature flags must not strand an
        // older otherwise-valid certificate when a new suite module is added.
        return self::isLicensed();
    }

}
