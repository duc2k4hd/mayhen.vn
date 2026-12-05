<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetaverseVenue extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'version',
        'description',
        'thumbnail_url',
        'asset_manifest_json',
        'slot_blueprint_json',
        'default_schedule_json',
        'max_official_tables',
        'max_instance_capacity',
        'is_active',
    ];

    protected $casts = [
        'asset_manifest_json' => 'array',
        'slot_blueprint_json' => 'array',
        'default_schedule_json' => 'array',
        'max_official_tables' => 'integer',
        'max_instance_capacity' => 'integer',
        'is_active' => 'boolean',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(MetaverseEvent::class, 'venue_id');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTableSlots(): array
    {
        $blueprint = $this->slot_blueprint_json ?? [];

        return is_array($blueprint['tables'] ?? null) ? $blueprint['tables'] : [];
    }

    /**
     * Trả về URL GLB tối ưu kèm filemtime cache-bust nếu tệp đã tồn tại trên ổ đĩa, ngược lại dùng GLB v1.
     */
    public function resolvePrimaryGlbUrl(): string
    {
        $manifest = $this->asset_manifest_json ?? [];
        $optimized = (string) ($manifest['glb_optimized_url'] ?? '');
        if ($optimized !== '' && file_exists(public_path(ltrim($optimized, '/')))) {
            return $this->appendFileVersion($optimized);
        }

        $fallback = (string) ($manifest['glb_url'] ?? '/assets/virtual-venues/royal-crimson-marquee/v1/mayhen_royal_crimson_marquee_v1.glb');

        return $this->appendFileVersion($fallback);
    }

    public function resolveCollidersUrl(): string
    {
        $manifest = $this->asset_manifest_json ?? [];
        $v2 = (string) ($manifest['colliders_url'] ?? '');
        if ($v2 !== '' && file_exists(public_path(ltrim($v2, '/')))) {
            return $this->appendFileVersion($v2);
        }

        $fallback = (string) ($manifest['colliders_fallback_url'] ?? '/assets/virtual-venues/royal-crimson-marquee/v1/venue_colliders.json');

        return $this->appendFileVersion($fallback);
    }

    protected function appendFileVersion(string $url): string
    {
        $clean = strtok($url, '?') ?: $url;
        $fullPath = public_path(ltrim($clean, '/'));
        if (file_exists($fullPath)) {
            $ver = (int) filemtime($fullPath);
            if ($ver > 0) {
                return $clean.'?v='.$ver;
            }
        }

        return $url;
    }
}
