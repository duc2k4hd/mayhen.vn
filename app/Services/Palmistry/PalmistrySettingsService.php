<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Models\PalmistryAuditLog;
use App\Models\PalmistryModelConfig;
use App\Models\PalmistryPromptVersion;
use App\Models\PalmistrySetting;
use Illuminate\Support\Facades\Cache;

class PalmistrySettingsService
{
    protected const CACHE_KEY = 'mayhen_palmistry_settings_v1';

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 120, function (): array {
            $rows = PalmistrySetting::query()->get();
            $out = [];
            foreach ($rows as $row) {
                $out[$row->setting_key] = $this->castValue($row->setting_value, $row->value_type);
            }

            return $out;
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        return (bool) $this->get($key, $default);
    }

    public function int(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    public function float(string $key, float $default = 0.0): float
    {
        return (float) $this->get($key, $default);
    }

    public function string(string $key, string $default = ''): string
    {
        return (string) $this->get($key, $default);
    }

    public function set(string $key, mixed $value, string $type = 'string', ?int $actorId = null): void
    {
        $serialized = match ($type) {
            'boolean' => $value ? '1' : '0',
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
            default => (string) $value,
        };

        $existing = PalmistrySetting::query()->where('setting_key', $key)->first();
        $oldVal = $existing?->setting_value;

        PalmistrySetting::query()->updateOrCreate(
            ['setting_key' => $key],
            [
                'setting_value' => $serialized,
                'value_type' => $type,
                'updated_by' => $actorId,
            ]
        );

        Cache::forget(self::CACHE_KEY);

        PalmistryAuditLog::query()->create([
            'actor_id' => $actorId,
            'action' => 'setting.updated',
            'target_type' => 'palmistry_setting',
            'target_id' => $key,
            'changed_fields' => ['old' => $oldVal, 'new' => $serialized],
            'occurred_at' => now(),
        ]);
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function activeModelConfig(string $role): ?PalmistryModelConfig
    {
        return PalmistryModelConfig::query()
            ->where('role', $role)
            ->where('status', 'ACTIVE')
            ->orderByDesc('version')
            ->first();
    }

    public function activePrompt(string $promptKey): ?PalmistryPromptVersion
    {
        return PalmistryPromptVersion::query()
            ->where('prompt_key', $promptKey)
            ->where('status', 'ACTIVE')
            ->orderByDesc('version')
            ->first();
    }

    /**
     * Freeze an immutable configuration snapshot at request start so mid-flight Admin edits never corrupt a running job.
     *
     * @return array<string, mixed>
     */
    public function buildConfigSnapshot(): array
    {
        $visionModel = $this->activeModelConfig('vision');
        $interpModel = $this->activeModelConfig('interpretation');
        $visionSys = $this->activePrompt('PALM_VISION_SYSTEM_V1');
        $visionUsr = $this->activePrompt('PALM_VISION_USER_V1');
        $interpSys = $this->activePrompt('PALM_INTERPRETATION_SYSTEM_V1');
        $interpUsr = $this->activePrompt('PALM_INTERPRETATION_USER_V1');

        return [
            'captured_at' => now()->toIso8601String(),
            'method_version' => 'PALM_METHOD_V2',
            'geometry_version' => 'PALM_GEOMETRY_V2',
            'validator_version' => 'PALM_GATE_V2',
            'vision' => [
                'config_id' => $visionModel?->id,
                'provider' => $visionModel?->provider ?? 'ninerouter',
                'model_alias' => $visionModel?->model_alias ?? 'ag/gemini-4-hydrogen-medium',
                'version' => $visionModel?->version ?? 1,
                'config' => $visionModel?->config_json ?? [],
                'system_prompt_id' => $visionSys?->id,
                'system_prompt_version' => $visionSys ? ($visionSys->prompt_key.'@v'.$visionSys->version) : 'PALM_VISION_SYSTEM_V1@v1',
                'user_prompt_id' => $visionUsr?->id,
                'user_prompt_version' => $visionUsr ? ($visionUsr->prompt_key.'@v'.$visionUsr->version) : 'PALM_VISION_USER_V1@v1',
                'schema_version' => $visionSys?->schema_version ?? '1.0',
            ],
            'interpretation' => [
                'config_id' => $interpModel?->id,
                'provider' => $interpModel?->provider ?? 'ninerouter',
                'model_alias' => $interpModel?->model_alias ?? 'cx/gpt-6-luna',
                'version' => $interpModel?->version ?? 1,
                'config' => $interpModel?->config_json ?? [],
                'system_prompt_id' => $interpSys?->id,
                'system_prompt_version' => $interpSys ? ($interpSys->prompt_key.'@v'.$interpSys->version) : 'PALM_INTERPRETATION_SYSTEM_V1@v1',
                'user_prompt_id' => $interpUsr?->id,
                'user_prompt_version' => $interpUsr ? ($interpUsr->prompt_key.'@v'.$interpUsr->version) : 'PALM_INTERPRETATION_USER_V1@v1',
                'schema_version' => $interpSys?->schema_version ?? '1.0',
            ],
        ];
    }

    protected function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'integer' => (int) $value,
            'float' => (float) $value,
            'boolean' => in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true),
            'json' => json_decode($value, true) ?? [],
            default => $value,
        };
    }
}
