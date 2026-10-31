<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SettingsService
{
    public function get(string $key, mixed $default = null): mixed
    {
        $row = DB::table('site_settings')->where('key', $key)->first();
        if (! $row) {
            return $default;
        }
        if ($row->is_secret) {
            return $row->encrypted_value ? Crypt::decryptString($row->encrypted_value) : $default;
        }

        return json_decode($row->value ?? 'null', true) ?? $default;
    }

    public function put(string $key, mixed $value, ?int $userId, bool $secret = false): void
    {
        DB::table('site_settings')->updateOrInsert(['key' => $key], [
            'value' => $secret ? null : json_encode($value, JSON_THROW_ON_ERROR),
            'encrypted_value' => $secret ? Crypt::encryptString((string) $value) : null,
            'is_secret' => $secret, 'schema_version' => 1, 'updated_by' => $userId,
            'updated_at' => now(), 'created_at' => DB::table('site_settings')->where('key', $key)->value('created_at') ?? now(),
        ]);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function snapshot(): array
    {
        $values = [];
        foreach (DB::table('site_settings')->where('is_secret', false)->get() as $row) {
            $values[$row->key] = json_decode($row->value ?? 'null', true);
        }

        return $values;
    }

    public function applySmtp(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => $this->get('smtp.host'),
            'mail.mailers.smtp.port' => $this->get('smtp.port', 587),
            'mail.mailers.smtp.username' => $this->get('smtp.username'),
            'mail.mailers.smtp.password' => $this->get('smtp.password'),
            'mail.mailers.smtp.scheme' => $this->get('smtp.encryption') === 'ssl' ? 'smtps' : 'smtp',
            'mail.from.address' => $this->get('smtp.from_address'),
            'mail.from.name' => $this->get('smtp.from_name', 'SIP-TUNTAS')]);
        app('mail.manager')->purge('smtp');
    }
}
