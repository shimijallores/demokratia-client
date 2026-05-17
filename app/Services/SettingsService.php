<?php

namespace App\Services;

use App\Models\Setting;

class SettingsService
{
    public function all(): array
    {
        return [
            'server_url' => Setting::get('server_url', config('services.server.url', '')),
            'precinct_id' => Setting::get('precinct_id', config('services.server.precinct_id', '')),
            'api_key' => Setting::get('api_key', config('services.server.api_key', '')),
            'aes_key' => Setting::get('aes_key', config('services.server.aes_key', '')),
        ];
    }

    public function update(array $data): void
    {
        foreach ($data as $key => $value) {
            Setting::set($key, $value);
        }
    }

    public function getServerUrl(): string
    {
        return Setting::get('server_url', config('services.server.url', ''));
    }

    public function getPrecinctId(): string
    {
        return Setting::get('precinct_id', config('services.server.precinct_id', ''));
    }

    public function getApiKey(): string
    {
        return Setting::get('api_key', config('services.server.api_key', ''));
    }

    public function getAesKey(): string
    {
        return Setting::get('aes_key', config('services.server.aes_key', ''));
    }

    public function isConfigured(): bool
    {
        return (bool) $this->getServerUrl()
            && (bool) $this->getPrecinctId()
            && (bool) $this->getApiKey()
            && (bool) $this->getAesKey();
    }
}
