<?php

namespace VanguardLTE\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Format phone number to E.164 standard
     */
    public static function formatE164(string $phone, string $defaultCountryCode = '961'): string
    {
        $digits = preg_replace('/[^\d]/', '', $phone);

        if (empty($digits)) {
            return '';
        }

        // If phone already starts with +, remove + and format
        if (strpos($phone, '+') === 0) {
            return '+' . $digits;
        }

        // If local number without country code (e.g. 70123456 in Lebanon)
        if (strlen($digits) <= 8) {
            return '+' . $defaultCountryCode . $digits;
        }

        return '+' . $digits;
    }

    /**
     * Generate a 6-digit random OTP code
     */
    public static function generateOtp(): string
    {
        return (string) random_int(100000, 999999);
    }

    /**
     * Send OTP via WhatsApp Cloud API or Log Mode
     */
    public function sendOtp(string $phoneE164, string $otp): bool
    {
        // Backend selection is authoritative, not the retired WHATSAPP_MODE override.
        $mode = DeliveryGatewaySettings::provider('whatsapp');

        if ($mode === 'devmode') {
            return $this->isDevelopmentMode();
        }

        if ($mode === 'meta') return $this->sendMeta($phoneE164, $otp);

        if ($mode === 'custom') {
            return $this->sendCustom($phoneE164, $otp);
        }

        return false;
    }

    public function isDevelopmentMode(): bool
    {
        return DeliveryGatewaySettings::provider('whatsapp') === 'devmode'
            && app()->environment('local', 'testing');
    }

    private function sendMeta(string $phone, string $otp): bool
    {
        $meta = config('whatsapp');
        if (!$meta['token'] || !preg_match('/^[0-9]{5,30}$/D', $meta['phone_id'])
            || !preg_match('/^v[0-9]+\.[0-9]+$/D', $meta['version'])) return false;
        $parameter = [['type' => 'text', 'text' => $otp]];
        $components = [['type' => 'body', 'parameters' => $parameter]];
        if ($meta['url_button']) {
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => $parameter];
        }
        try {
            return Http::withToken($meta['token'])->withoutRedirecting()->timeout(10)
                ->post("https://graph.facebook.com/{$meta['version']}/{$meta['phone_id']}/messages", [
                    'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => ltrim($phone, '+'),
                    'type' => 'template', 'template' => ['name' => $meta['template'],
                        'language' => ['code' => $meta['language']], 'components' => $components],
                ])->successful();
        } catch (\Throwable $e) {
            Log::warning('[WhatsApp OTP] Meta delivery failed.', ['type' => get_class($e)]);
            return false;
        }
    }

    private function sendCustom(string $phoneE164, string $otp): bool
    {
        $endpoint = DeliveryGatewaySettings::customEndpoint('whatsapp');
        $token = DeliveryGatewaySettings::secret('whatsapp');
        if ($endpoint === '' || $token === '') {
            return false;
        }
        try {
            return Http::withToken($token)->acceptJson()->asJson()->timeout(10)->post($endpoint, [
                'phone' => $phoneE164,
                'code' => $otp,
                'purpose' => 'login',
            ])->successful();
        } catch (\Throwable $e) {
            Log::warning('[WhatsApp OTP] Custom delivery failed.', ['type' => get_class($e)]);
            return false;
        }
    }
}
