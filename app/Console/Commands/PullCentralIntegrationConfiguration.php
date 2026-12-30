<?php

namespace App\Console\Commands;

use App\Models\CentralIntegrationCache;
use App\Models\IntegrationPartner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PullCentralIntegrationConfiguration extends Command
{
    protected $signature = 'integration:pull-central-config';

    protected $description = 'Pull and safely cache integration configuration from PenjualanApp Central Hub';

    private const SYSTEM_NAMES = [
        'penjualan' => 'PenjualanApp',
        'rentaladhijasa' => 'RentalAdhijasa',
        'rentaldhyas' => 'RentalDhyas',
        'rentaldnd' => 'RentalDND',
    ];

    public function handle(): int
    {
        $hubUrl = rtrim((string) config('services.central_hub.url'), '/');
        $hubKey = (string) config('services.central_hub.key');
        $systemCode = (string) config('services.central_hub.system_code');

        if ($hubUrl === '' || $hubKey === '' || $systemCode === '') {
            $this->warn('Central Hub is not configured. Set CENTRAL_INTEGRATION_HUB_URL, CENTRAL_INTEGRATION_HUB_KEY, and CENTRAL_INTEGRATION_SYSTEM.');
            return self::FAILURE;
        }

        $cache = CentralIntegrationCache::firstOrNew(['system_code' => $systemCode]);
        $cache->last_attempt_at = now();
        $cache->save();

        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-Integration-Key' => $hubKey])
                ->timeout(20)
                ->get($hubUrl.'/api/integration/v1/hub/configuration');

            if (!$response->successful()) {
                throw new \RuntimeException('Central Hub returned HTTP '.$response->status().'.');
            }

            $configuration = $response->json();
            if (($configuration['system_code'] ?? null) !== $systemCode) {
                throw new \RuntimeException('Central Hub returned a configuration for a different system.');
            }

            $version = (int) ($configuration['config_version'] ?? 0);
            $managementEnabled = (bool) ($configuration['central_management_enabled'] ?? false);
            $hubActive = (bool) ($configuration['active'] ?? false);

            if ($hubActive && $managementEnabled) {
                $this->applyPeerConnections($configuration['connections'] ?? [], $systemCode);
            }

            $cache->fill([
                'config_version' => $version,
                'management_enabled' => $managementEnabled,
                'hub_active' => $hubActive,
                'status' => !$hubActive ? 'hub_inactive' : ($managementEnabled ? 'applied' : 'legacy'),
                'configuration' => $configuration,
                'pulled_at' => now(),
                'last_error' => null,
            ])->save();

            $appliedVersion = $hubActive && $managementEnabled ? $version : 0;
            $heartbeat = Http::acceptJson()
                ->withHeaders(['X-Integration-Key' => $hubKey])
                ->timeout(15)
                ->post($hubUrl.'/api/integration/v1/hub/heartbeat', [
                    'applied_config_version' => $appliedVersion,
                    'app_version' => (string) config('app.version', 'unknown'),
                    'health' => 'healthy',
                ]);

            if (!$heartbeat->successful()) {
                throw new \RuntimeException('Configuration was cached, but heartbeat returned HTTP '.$heartbeat->status().'.');
            }

            if ($appliedVersion > 0) {
                $ack = Http::acceptJson()
                    ->withHeaders(['X-Integration-Key' => $hubKey])
                    ->timeout(15)
                    ->post($hubUrl.'/api/integration/v1/hub/acknowledge', [
                        'config_version' => $appliedVersion,
                    ]);

                if (!$ack->successful()) {
                    throw new \RuntimeException('Configuration was applied, but acknowledgement returned HTTP '.$ack->status().'.');
                }
            }

            $this->info('Central configuration synchronized. Version: '.$version.'; mode: '.$cache->status.'.');
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $cache->forceFill([
                'last_attempt_at' => now(),
                'last_error' => Str::limit($exception->getMessage(), 2000),
            ])->save();

            Log::warning('Central integration configuration pull failed; cached/local configuration retained.', [
                'system_code' => $systemCode,
                'exception' => $exception->getMessage(),
            ]);

            $this->error('Pull failed. Existing cached and local integration settings were retained: '.$exception->getMessage());
            return self::FAILURE;
        }
    }

    private function applyPeerConnections(array $connections, string $systemCode): void
    {
        $seen = [];

        foreach ($connections as $connection) {
            $target = (string) ($connection['target_system'] ?? '');
            if ($target === '' || $target === $systemCode || !array_key_exists($target, self::SYSTEM_NAMES)) {
                continue;
            }

            $seen[] = $target;
            $baseUrl = isset($connection['base_url']) ? rtrim((string) $connection['base_url'], '/') : null;
            $apiKey = $connection['api_key'] ?? null;
            $active = (bool) ($connection['active'] ?? false) && filled($baseUrl) && filled($apiKey);

            IntegrationPartner::updateOrCreate(
                ['system_code' => $target],
                [
                    'name' => self::SYSTEM_NAMES[$target],
                    'base_url' => $baseUrl,
                    'remote_api_key' => $apiKey,
                    'permissions' => (array) ($connection['permissions'] ?? []),
                    'is_active' => $active,
                ]
            );
        }

        // Once central mode is explicitly enabled, missing peer rows mean disabled connections.
        IntegrationPartner::query()
            ->where('system_code', '!=', $systemCode)
            ->whereNotIn('system_code', $seen ?: ['__no_central_connections__'])
            ->update(['is_active' => false]);
    }
}
