<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseAuditLog;
use App\Models\MetaverseEvent;
use App\Services\AuditLogger;

class MetaverseAuditService
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        MetaverseEvent $event,
        string $action,
        string $description,
        string $actorType = 'host',
        ?int $actorId = null,
        ?string $targetType = null,
        ?string $targetId = null,
        array $metadata = [],
        ?string $ipAddress = null
    ): MetaverseAuditLog {
        $log = MetaverseAuditLog::create([
            'metaverse_event_id' => $event->id,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'description' => $description,
            'metadata_json' => $this->redactSecrets($metadata),
            'ip_address' => $ipAddress ?? request()?->ip(),
            'created_at' => now(),
        ]);

        AuditLogger::log(
            'metaverse.'.$action,
            'MetaverseEvent',
            $event->id,
            $description,
            array_merge($this->redactSecrets($metadata), [
                'event_slug' => $event->slug,
                'actor_type' => $actorType,
                'actor_id' => $actorId,
            ])
        );

        return $log;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function redactSecrets(array $payload): array
    {
        $redacted = [];
        foreach ($payload as $key => $value) {
            $lower = strtolower((string) $key);
            if (preg_match('/(secret|token|password|plain_code|jwt)/i', $lower)) {
                $redacted[$key] = '***REDACTED***';
            } elseif (is_array($value)) {
                $redacted[$key] = $this->redactSecrets($value);
            } else {
                $redacted[$key] = $value;
            }
        }

        return $redacted;
    }
}
