<?php

declare(strict_types=1);

namespace App\Services\Chatbot;

use App\Models\AiKnowledgeEntry;
use App\Models\AiKnowledgeVersion;
use App\Models\AiResearchClaim;
use App\Models\InvitationTemplate;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dữ liệu cho chức năng Nhập / Xuất Excel kho kiến thức đang chạy.
 * File .xlsx được tạo và đọc hoàn toàn trên trình duyệt; server chỉ trả và nhận JSON theo lô.
 */
class KnowledgeExcelService
{
    public const DATE_FORMAT = 'Y-m-d H:i';

    /** Thứ tự cột cố định, dùng chung cho cả file xuất, file mẫu và file nhập. */
    public const COLUMNS = [
        ['key' => 'id', 'label' => 'ID', 'width' => 10, 'type' => 'number', 'locked' => true],
        ['key' => 'category', 'label' => 'Chủ đề', 'width' => 30, 'type' => 'text'],
        ['key' => 'title', 'label' => 'Câu hỏi khách hàng', 'width' => 50, 'type' => 'text'],
        ['key' => 'answer', 'label' => 'Câu trả lời', 'width' => 90, 'type' => 'text'],
        ['key' => 'keywords', 'label' => 'Từ khóa', 'width' => 40, 'type' => 'text'],
        ['key' => 'template_slug', 'label' => 'Mã mẫu thiệp', 'width' => 28, 'type' => 'text'],
        ['key' => 'doc_url', 'label' => 'Link hướng dẫn', 'width' => 30, 'type' => 'text'],
        ['key' => 'priority', 'label' => 'Độ ưu tiên', 'width' => 13, 'type' => 'number'],
        ['key' => 'is_active', 'label' => 'Đang bật', 'width' => 11, 'type' => 'text'],
        ['key' => 'effective_from', 'label' => 'Hiệu lực từ', 'width' => 19, 'type' => 'date'],
        ['key' => 'effective_until', 'label' => 'Hiệu lực đến', 'width' => 19, 'type' => 'date'],
    ];

    public function __construct(private readonly ChatbotSecurityGuard $securityGuard) {}

    /**
     * Một trang dữ liệu xuất, phân trang theo ID để không chậm dần khi bảng rất lớn.
     *
     * @return array{rows: list<list<mixed>>, next: int|null}
     */
    public function page(int $afterId, int $limit = 2000): array
    {
        $rows = $this->rowsQuery()->where('id', '>', $afterId)->orderBy('id')->limit($limit)->get();

        return [
            'rows' => $rows->map(fn (object $row) => $this->toRow($row))->all(),
            'next' => $rows->count() === $limit ? (int) $rows->last()->id : null,
        ];
    }

    /**
     * Giá trị hiện tại của các ID, để trình duyệt chỉ gửi những ô đã thay đổi.
     *
     * @param  list<int>  $ids
     * @return list<list<mixed>>
     */
    public function lookup(array $ids): array
    {
        return $this->rowsQuery()->whereIn('id', $ids)->get()->map(fn (object $row) => $this->toRow($row))->all();
    }

    /**
     * Nhập một lô: có ID thì cập nhật đúng các ô được gửi, không có ID thì thêm mới.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{created: int, updated: int, unchanged: int, errors: list<array{row: int, message: string}>}
     */
    public function import(array $rows, ?int $adminId): array
    {
        $result = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'errors' => []];
        $collection = collect($rows);

        $entries = AiKnowledgeEntry::query()
            ->where('status', AiKnowledgeEntry::STATUS_APPROVED)
            ->whereIn('id', $collection->pluck('id')->filter()->all())
            ->get()
            ->keyBy('id');
        $maxVersions = AiKnowledgeVersion::query()
            ->whereIn('knowledge_entry_id', $entries->keys())
            ->groupBy('knowledge_entry_id')
            ->selectRaw('knowledge_entry_id, MAX(version) AS max_version')
            ->pluck('max_version', 'knowledge_entry_id');
        $slugs = InvitationTemplate::query()
            ->whereIn('slug', $collection->pluck('template_slug')->filter()->all())
            ->pluck('slug')
            ->flip();
        $hasSpace = Schema::hasColumn('ai_knowledge_entries', 'knowledge_space');

        DB::transaction(function () use ($rows, $adminId, $entries, $maxVersions, $slugs, $hasSpace, &$result): void {
            // Tắt sự kiện model để không xóa cache sau từng dòng; xóa một lần ở cuối lô.
            AiKnowledgeEntry::withoutEvents(function () use ($rows, $adminId, $entries, $maxVersions, $slugs, $hasSpace, &$result): void {
                $pending = [];
                foreach ($rows as $row) {
                    $line = (int) ($row['row'] ?? 0);
                    $id = (int) ($row['id'] ?? 0);
                    $entry = $id > 0 ? $entries->get($id) : null;

                    if ($id > 0 && $entry === null) {
                        $result['errors'][] = ['row' => $line, 'message' => "ID {$id} không có trong kho đang chạy (để trống ô ID nếu muốn thêm mới)."];

                        continue;
                    }

                    [$attributes, $error] = $this->attributes($row, $slugs->all(), $entry === null);
                    if ($error !== null) {
                        $result['errors'][] = ['row' => $line, 'message' => $error];

                        continue;
                    }

                    if ($entry === null) {
                        $pending[] = $this->newRow($attributes, $adminId, $hasSpace);
                        $result['created']++;

                        continue;
                    }

                    $entry->fill($attributes);
                    if (! $entry->isDirty()) {
                        $result['unchanged']++;

                        continue;
                    }

                    $maxVersion = (int) ($maxVersions[$id] ?? 0);
                    if ($maxVersion === 0) {
                        // Chụp bản gốc trước khi ghi đè để còn khôi phục được.
                        (clone $entry)->setRawAttributes($entry->getRawOriginal())->recordVersion($adminId, 'Bản gốc trước khi nhập Excel');
                        $maxVersion = (int) ($entry->getRawOriginal('version') ?: 1);
                    }

                    if ($entry->isDirty(['category', 'title', 'answer'])) {
                        $entry->content_hash = AiKnowledgeEntry::computeContentHash((string) $entry->category, (string) $entry->title, (string) $entry->answer);
                    }
                    $entry->version = max((int) ($entry->version ?: 1), $maxVersion) + 1;
                    $entry->save();
                    $entry->recordVersion($adminId, "Cập nhật bằng Excel lên v{$entry->version}");
                    $result['updated']++;
                }

                // Thêm mới gộp một câu INSERT cho cả lô; bản gốc được chụp ở lần sửa đầu tiên.
                if ($pending !== []) {
                    AiKnowledgeEntry::query()->insert($pending);
                }
            });
        });

        if ($result['created'] + $result['updated'] > 0) {
            AiKnowledgeEntry::clearKnowledgeCache();
        }

        return $result;
    }

    private function rowsQuery(): Builder
    {
        return DB::table('ai_knowledge_entries')
            ->where('status', AiKnowledgeEntry::STATUS_APPROVED)
            ->select(array_column(self::COLUMNS, 'key'));
    }

    /**
     * @return list<mixed>
     */
    private function toRow(object $row): array
    {
        return array_map(function (array $column) use ($row): mixed {
            $key = $column['key'];
            $value = $row->{$key};

            return match (true) {
                $key === 'category' => AiKnowledgeEntry::CATEGORIES[$value] ?? (string) $value,
                $key === 'is_active' => $value ? 'Có' : 'Không',
                $column['type'] === 'date' => $value ? Carbon::parse($value)->format(self::DATE_FORMAT) : '',
                $column['type'] === 'number' => (int) $value,
                default => (string) $value,
            };
        }, self::COLUMNS);
    }

    /**
     * Kiểm tra và làm sạch các ô được gửi lên, cùng giới hạn với form thêm/sửa trong admin.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $slugs
     * @return array{0: array<string, mixed>, 1: string|null}
     */
    private function attributes(array $row, array $slugs, bool $isNew): array
    {
        $out = [];
        $text = fn (string $key): string => trim((string) ($row[$key] ?? ''));
        $has = fn (string $key): bool => array_key_exists($key, $row);

        foreach (['category' => 'Chủ đề', 'title' => 'Câu hỏi khách hàng', 'answer' => 'Câu trả lời'] as $key => $label) {
            if ($isNew && $text($key) === '') {
                return [[], "Thêm mới cần có cột {$label}."];
            }
        }

        if ($has('category')) {
            $value = $text('category');
            $category = array_key_exists($value, AiKnowledgeEntry::CATEGORIES) ? $value : array_search($value, AiKnowledgeEntry::CATEGORIES, true);
            if ($category === false) {
                return [[], "Chủ đề \"{$value}\" không hợp lệ."];
            }
            $out['category'] = $category;
        }

        $limits = ['title' => [3, 190, 'Câu hỏi khách hàng'], 'answer' => [5, 2000, 'Câu trả lời'], 'keywords' => [0, 500, 'Từ khóa']];
        foreach ($limits as $key => [$min, $max, $label]) {
            if (! $has($key)) {
                continue;
            }
            $value = $key === 'answer'
                ? $this->securityGuard->sanitizeMultilineText($text($key), $max + 1)
                : $this->securityGuard->sanitizePlainText($text($key), $max + 1);
            $length = mb_strlen($value);
            if ($length < $min || $length > $max) {
                return [[], "{$label} phải dài từ {$min} đến {$max} ký tự."];
            }
            $out[$key] = $value === '' ? null : $value;
        }

        if ($has('template_slug')) {
            $value = $text('template_slug');
            if ($value !== '' && ! isset($slugs[$value])) {
                return [[], "Mã mẫu thiệp \"{$value}\" không tồn tại."];
            }
            $out['template_slug'] = $value ?: null;
        }

        if ($has('doc_url')) {
            $value = $text('doc_url');
            if ($value !== '' && (mb_strlen($value) > 190 || ! preg_match('/^\/docs(\/[a-zA-Z0-9\-_]+)*$/', $value))) {
                return [[], 'Link hướng dẫn phải bắt đầu bằng /docs/...'];
            }
            $out['doc_url'] = $value ?: null;
        }

        if ($has('priority') && ($text('priority') !== '' || ! $isNew)) {
            $value = filter_var($text('priority'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
            if ($value === false) {
                return [[], 'Độ ưu tiên phải là số từ 1 đến 10.'];
            }
            $out['priority'] = $value;
        }

        if ($has('is_active') && ($text('is_active') !== '' || ! $isNew)) {
            $value = mb_strtolower($text('is_active'));
            if (! in_array($value, ['có', 'không', '1', '0', 'true', 'false'], true)) {
                return [[], 'Cột Đang bật chỉ nhận "Có" hoặc "Không".'];
            }
            $out['is_active'] = in_array($value, ['có', '1', 'true'], true);
        }

        foreach (['effective_from' => 'Hiệu lực từ', 'effective_until' => 'Hiệu lực đến'] as $key => $label) {
            if (! $has($key)) {
                continue;
            }
            $value = $text($key);
            if ($value !== '' && ! Carbon::hasFormat($value, self::DATE_FORMAT) && ! Carbon::hasFormat($value, 'Y-m-d')) {
                return [[], "{$label} phải theo dạng năm-tháng-ngày giờ:phút, ví dụ 2026-12-31 08:00."];
            }
            $out[$key] = $value === '' ? null : Carbon::parse($value);
        }

        return [$out, null];
    }

    /**
     * Một dòng đầy đủ cột để chèn hàng loạt (mọi dòng trong lô phải cùng bộ cột).
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function newRow(array $attributes, ?int $adminId, bool $hasSpace): array
    {
        $evidence = ['admin_verified'];
        if (! empty($attributes['template_slug'])) {
            $evidence[] = 'template:'.$attributes['template_slug'];
        }
        if (! empty($attributes['doc_url'])) {
            $evidence[] = 'doc:'.$attributes['doc_url'];
        }

        $attributes += [
            'priority' => 7,
            'is_active' => true,
        ];
        $attributes += [
            'knowledge_layer' => AiKnowledgeEntry::LAYER_OFFICIAL_MAYHEN,
            'source' => AiKnowledgeEntry::SOURCE_ADMIN,
            'status' => AiKnowledgeEntry::STATUS_APPROVED,
            'is_outdated' => false,
            'version' => 1,
            'trust_score' => 100,
            'evidence_refs' => json_encode($evidence, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'keywords' => null,
            'template_slug' => null,
            'doc_url' => null,
            'effective_from' => null,
            'effective_until' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'approved_by_user_id' => $adminId,
            'approved_at' => now(),
            'content_hash' => AiKnowledgeEntry::computeContentHash($attributes['category'], $attributes['title'], $attributes['answer']),
        ];
        if ($hasSpace) {
            $attributes['knowledge_space'] = AiResearchClaim::SPACE_OFFICIAL_MAYHEN;
            $attributes['ontology_domain'] = 'mayhen_product';
        }

        ksort($attributes);

        return $attributes;
    }
}
