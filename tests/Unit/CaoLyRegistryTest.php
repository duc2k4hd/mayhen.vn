<?php

use App\Services\Marriage\CaoLyRegistry;

it('contains exactly 120 unique directional combinations for 10 stems and 12 branches', function (): void {
    $all = CaoLyRegistry::getAll120();

    expect(CaoLyRegistry::STEM_SLUGS)->toHaveCount(10)
        ->and(CaoLyRegistry::BRANCH_SLUGS)->toHaveCount(12)
        ->and($all)->toHaveCount(120);

    $ids = [];
    $slugs = [];
    $pairs = [];
    $sceneCounts = [];

    foreach ($all as $record) {
        expect($record['id'])->toStartWith('CLDH-')
            ->and($record['husband_stem'])->toBeArray()
            ->and($record['wife_branch'])->toBeArray()
            ->and($record['scene'])->toBeArray()
            ->and($record['scene']['short_label'])->not->toBeEmpty()
            ->and($record['tradition_summary'])->not->toBeEmpty()
            ->and($record['modern_guidance'])->not->toBeEmpty()
            ->and($record['verification_status'])->toBe('variant')
            ->and($record['version'])->toBe(CaoLyRegistry::VERSION);

        $ids[] = $record['id'];
        $slugs[] = $record['slug'];
        $pairs[] = $record['husband_stem_index'].'-'.$record['wife_branch_index'];
        $sceneCounts[$record['scene_key']] = ($sceneCounts[$record['scene_key']] ?? 0) + 1;
    }

    expect(array_unique($ids))->toHaveCount(120)
        ->and(array_unique($slugs))->toHaveCount(120)
        ->and(array_unique($pairs))->toHaveCount(120)
        ->and($sceneCounts)->toHaveCount(6)
        ->and(array_sum($sceneCounts))->toBe(120);
});

it('converts lunar years to exact heavenly stem and earthly branch indices', function (int $year, string $expectedStem, string $expectedBranch): void {
    $stemIdx = CaoLyRegistry::yearToStemIndex($year);
    $branchIdx = CaoLyRegistry::yearToBranchIndex($year);
    $rec = CaoLyRegistry::lookup($stemIdx, $branchIdx);

    expect($rec['husband_stem']['name'])->toBe($expectedStem)
        ->and($rec['wife_branch']['name'])->toBe($expectedBranch);
})->with([
    '1984 Giáp Tý' => [1984, 'Giáp', 'Tý'],
    '1990 Canh Ngọ' => [1990, 'Canh', 'Ngọ'],
    '1991 Tân Mùi' => [1991, 'Tân', 'Mùi'],
    '1995 Ất Hợi' => [1995, 'Ất', 'Hợi'],
    '2000 Canh Thìn' => [2000, 'Canh', 'Thìn'],
    '2024 Giáp Thìn' => [2024, 'Giáp', 'Thìn'],
    '2026 Bính Ngọ' => [2026, 'Bính', 'Ngọ'],
]);

it('enforces directional rule Nam dung Can - Nu dung Chi when swapping birth years', function (): void {
    $forward = CaoLyRegistry::lookup(
        CaoLyRegistry::yearToStemIndex(1990),
        CaoLyRegistry::yearToBranchIndex(1991)
    );
    $swapped = CaoLyRegistry::lookup(
        CaoLyRegistry::yearToStemIndex(1991),
        CaoLyRegistry::yearToBranchIndex(1990)
    );

    expect($forward['id'])->toBe('CLDH-CANH-MUI')
        ->and($forward['husband_stem']['name'])->toBe('Canh')
        ->and($forward['wife_branch']['name'])->toBe('Mùi')
        ->and($swapped['id'])->toBe('CLDH-TAN-NGO')
        ->and($swapped['husband_stem']['name'])->toBe('Tân')
        ->and($swapped['wife_branch']['name'])->toBe('Ngọ')
        ->and($forward['id'])->not->toBe($swapped['id']);
});

it('finds valid combinations by slug and returns null for invalid slug', function (): void {
    $found = CaoLyRegistry::findBySlug('canh-mui');

    expect($found)->not->toBeNull()
        ->and($found['id'])->toBe('CLDH-CANH-MUI')
        ->and(CaoLyRegistry::findBySlug('invalid-slug'))->toBeNull();
});

it('exposes dataset summary and clearly flags modern emblem hanzi', function (): void {
    $summary = CaoLyRegistry::getDatasetSummary();

    expect($summary['version'])->toBe(CaoLyRegistry::VERSION)
        ->and($summary['total_combinations'])->toBe(120)
        ->and($summary['unique_keys'])->toBe(120)
        ->and($summary['verification_mode'])->toBe('variant')
        ->and($summary['scene_counts'])->toHaveCount(6)
        ->and(array_sum($summary['scene_counts']))->toBe(120)
        ->and(CaoLyRegistry::LUC_CANH['nhat_phu_quy']['hanzi_is_modern_emblem'])->toBeFalse()
        ->and(CaoLyRegistry::LUC_CANH['nhi_ban_tien']['hanzi_is_modern_emblem'])->toBeTrue()
        ->and(CaoLyRegistry::LUC_CANH['ngu_biet_ly']['hanzi_is_modern_emblem'])->toBeTrue()
        ->and(CaoLyRegistry::LUC_CANH['luc_tuyet_mang']['hanzi_is_modern_emblem'])->toBeTrue();
});
