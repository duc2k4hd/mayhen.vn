<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class AuditLogger
{
    /**
     * Path to audit log file.
     */
    protected static string $logPath = 'logs/admin_audit.jsonl';

    /** Đường dẫn tệp nhật ký. Test ghi vào tệp riêng để không cắt ngắn nhật ký thật. */
    public static function path(): string
    {
        $path = storage_path(self::$logPath);

        return app()->runningUnitTests() ? str_replace('.jsonl', '_testing'.getenv('TEST_TOKEN').'.jsonl', $path) : $path;
    }

    /**
     * Keys that must always be masked in audit logs.
     */
    protected const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'secret',
        'token',
        'api_key',
        'webhook_secret',
        'card_number',
        'cvv',
        'bank_account',
    ];

    /**
     * Redact sensitive fields recursively.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function sanitizeDetails(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            $isSensitive = false;
            foreach (self::SENSITIVE_KEYS as $sensitive) {
                if (str_contains($normalizedKey, $sensitive)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $sanitized[$key] = '***REDACTED***';
            } elseif (is_array($value)) {
                $sanitized[$key] = self::sanitizeDetails($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * Record an administrative action into the audit log.
     *
     * @param  array<string, mixed>  $details
     */
    public static function log(string $action, string $targetType, int|string $targetId, string $description, array $details = []): void
    {
        try {
            $user = Auth::user();
            $path = self::path();
            $dir = dirname($path);

            if (! File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            $entry = json_encode([
                'timestamp' => now()->toIso8601String(),
                'admin_id' => $user?->id,
                'admin_name' => $user?->name ?? 'System',
                'admin_email' => $user?->email ?? 'system@mayhen.vn',
                'action' => $action,
                'target_type' => $targetType,
                'target_id' => (string) $targetId,
                'description' => $description,
                'details' => self::sanitizeDetails($details),
                'ip' => request()->ip(),
            ], JSON_UNESCAPED_UNICODE);

            File::append($path, $entry."\n");
        } catch (\Throwable) {
            // Fail silently to never interrupt admin operations
        }
    }

    /**
     * Retrieve recent audit logs with optional filtering.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getRecentLogs(int $limit = 100, ?string $filterAction = null, ?string $search = null): array
    {
        $path = self::path();
        $searchLower = $search ? mb_strtolower($search, 'UTF-8') : null;

        return LogTailReader::readJsonLines(
            $path,
            $limit,
            static function (array $data) use ($filterAction, $searchLower): bool {
                if ($filterAction && ($data['action'] ?? '') !== $filterAction) {
                    return false;
                }

                if ($searchLower !== null && $searchLower !== '') {
                    return str_contains(mb_strtolower((string) ($data['admin_name'] ?? ''), 'UTF-8'), $searchLower)
                        || str_contains(mb_strtolower((string) ($data['description'] ?? ''), 'UTF-8'), $searchLower)
                        || str_contains(mb_strtolower((string) ($data['target_id'] ?? ''), 'UTF-8'), $searchLower);
                }

                return true;
            }
        );
    }

    /**
     * Đếm nhanh số sự kiện hiện có trong tệp nhật ký quản trị (O(n) nhẹ, không chạm DB).
     */
    public static function countEntries(): int
    {
        $path = self::path();
        if (! is_file($path)) {
            return 0;
        }

        $count = 0;
        $fh = @fopen($path, 'rb');
        if ($fh === false) {
            return 0;
        }

        while (! feof($fh)) {
            $line = fgets($fh);
            if ($line !== false && trim($line) !== '') {
                $count++;
            }
        }
        fclose($fh);

        return $count;
    }

    /**
     * Xoay vòng và cắt gọn tệp admin_audit.jsonl, chỉ giữ lại $maxLines sự kiện gần nhất để không phình ổ đĩa.
     */
    public static function pruneFile(int $maxLines = 2000): int
    {
        $maxLines = max(1, $maxLines);
        $path = self::path();
        if (! is_file($path)) {
            return 0;
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines) || count($lines) <= $maxLines) {
            return 0;
        }

        $removed = count($lines) - $maxLines;
        $kept = array_slice($lines, -$maxLines);
        File::put($path, implode("\n", $kept)."\n");

        return $removed;
    }
}
