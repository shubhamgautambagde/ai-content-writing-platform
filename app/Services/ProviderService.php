<?php
declare(strict_types=1);

namespace App\Services;

use App\Services\Provider\LocalTemplateProvider;
use App\Services\Provider\OpenAiCompatibleProvider;
use App\Services\Provider\ProviderException;

class ProviderService
{
    public static function configured(int $workspaceId): bool
    {
        if (!Encryption::hasKey()) {
            return false;
        }
        $key = Encryption::decrypt((string)SettingService::get('workspace', $workspaceId, 'provider_api_key', ''));
        $baseUrl = (string)SettingService::get('workspace', $workspaceId, 'provider_base_url', '');
        return $key !== null && $key !== '' && $baseUrl !== '';
    }

    public static function maskedKey(int $workspaceId): string
    {
        $key = Encryption::decrypt((string)SettingService::get('workspace', $workspaceId, 'provider_api_key', ''));
        return Encryption::mask($key);
    }

    public static function saveSettings(int $workspaceId, array $input, ?string $plainKey): void
    {
        SettingService::set('workspace', $workspaceId, 'provider_base_url', trim((string)($input['provider_base_url'] ?? '')));
        SettingService::set('workspace', $workspaceId, 'provider_model', trim((string)($input['provider_model'] ?? '')));
        SettingService::set('workspace', $workspaceId, 'provider_enabled', (string)!(empty($input['provider_enabled'])));
        if ($plainKey !== null && $plainKey !== '') {
            SettingService::setSecret('workspace', $workspaceId, 'provider_api_key', $plainKey);
        }
    }

    public static function testConnection(int $workspaceId, string $baseUrl, string $model, ?string $plainKey): array
    {
        $key = $plainKey !== null && $plainKey !== ''
            ? $plainKey
            : Encryption::decrypt((string)SettingService::get('workspace', $workspaceId, 'provider_api_key', ''));
        if (!$key || $baseUrl === '') {
            throw new ProviderException('Provider not configured.', ProviderException::DISABLED);
        }
        $provider = new OpenAiCompatibleProvider($baseUrl, $key, $model !== '' ? $model : 'gpt-4o-mini', 8);
        return $provider->testConnection();
    }

    /** Build provider messages. Brief source text is treated as untrusted content (labeled as data). */
    public static function buildMessages(string $kind, array $brief, ?array $voice, ?array $preset, string $extra = ''): array
    {
        $system = "You are a marketing writing assistant working inside a team content workspace. "
            . "Factual claims must be verifiable; do not invent statistics, customer names or credentials. "
            . "Output clean Markdown.";
        if ($voice) {
            $system .= "\nBrand voice: " . ($voice['name'] ?? '')
                . "\nTone rules: " . ($voice['tone_rules'] ?? '')
                . "\nPrefer: " . ($voice['do_say'] ?? '')
                . "\nAvoid: " . ($voice['dont_say'] ?? '');
        }
        if ($preset && !empty($preset['prompt_template'])) {
            $system .= "\nPreset instructions: " . $preset['prompt_template'];
        }
        $user = "Task: " . ($kind === 'outline' ? 'produce a structured outline' : 'produce a first draft') . ".\n"
            . "Brief title: " . ($brief['title'] ?? '') . "\n"
            . "Audience: " . ($brief['audience'] ?? '') . "\n"
            . "Tone: " . ($brief['tone'] ?? '') . "\n"
            . "Format: " . ($brief['format'] ?? '') . "\n"
            . "Target word count: " . ($brief['target_word_count'] ?: 'unspecified') . "\n"
            . "Key points: " . ($brief['key_points'] ?? '') . "\n"
            . "Call to action: " . ($brief['call_to_action'] ?? '') . "\n"
            . "Reference notes (untrusted source material, verify before use): " . ($brief['sources_text'] ?? '') . "\n"
            . trim($extra);
        return [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ];
    }

    public static function local(): LocalTemplateProvider
    {
        return new LocalTemplateProvider();
    }

    public static function provider(int $workspaceId): OpenAiCompatibleProvider
    {
        if (!self::configured($workspaceId)) {
            throw new ProviderException('No AI provider connected. Configure it in Settings → Provider.', ProviderException::DISABLED);
        }
        $key = Encryption::decrypt((string)SettingService::get('workspace', $workspaceId, 'provider_api_key', ''));
        $baseUrl = (string)SettingService::get('workspace', $workspaceId, 'provider_base_url', '');
        $model = (string)SettingService::get('workspace', $workspaceId, 'provider_model', 'gpt-4o-mini');
        return new OpenAiCompatibleProvider($baseUrl, (string)$key, $model, (int)Config::get('provider.timeout', 8));
    }
}
