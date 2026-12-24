<?php

declare(strict_types=1);

use App\Services\Numerology\NumerologyCalculationEngine;
use App\Services\Numerology\NumerologyMethodRegistry;
use App\Services\Numerology\VietnameseNameNormalizer;
use Tests\TestCase;

uses(TestCase::class);

it('maps all 26 Latin letters accurately in Pythagorean table', function (): void {
    $expected = [
        'A' => 1, 'J' => 1, 'S' => 1,
        'B' => 2, 'K' => 2, 'T' => 2,
        'C' => 3, 'L' => 3, 'U' => 3,
        'D' => 4, 'M' => 4, 'V' => 4,
        'E' => 5, 'N' => 5, 'W' => 5,
        'F' => 6, 'O' => 6, 'X' => 6,
        'G' => 7, 'P' => 7, 'Y' => 7,
        'H' => 8, 'Q' => 8, 'Z' => 8,
        'I' => 9, 'R' => 9,
    ];

    expect(NumerologyMethodRegistry::PYTHAGOREAN_MAP)->toBe($expected);
    expect(NumerologyMethodRegistry::PYTHAGOREAN_MAP)->toHaveCount(26);
});

it('calculates Life Path deterministically and transparently compares Decoz vs Phillips Master Numbers', function (): void {
    $engine = new NumerologyCalculationEngine;

    // Ví dụ kiểm chứng 15/08/1995: Ngày 15->6, Tháng 8->8, Năm 1995->24->6 => 6+8+6=20->2
    $calc1 = $engine->calculate([
        'birth_day' => 15,
        'birth_month' => 8,
        'birth_year' => 1995,
        'viewed_year' => 2026,
    ]);
    expect($calc1['core_numbers']['life_path']['display'])->toBe('2');
    expect($calc1['core_numbers']['birthday']['display'])->toBe('15');
    expect($calc1['extended_numbers']['attitude']['display'])->toBe('5');
    expect($calc1['personal_cycles']['personal_year']['year'])->toBe(2026);
    expect($calc1['personal_cycles']['personal_year']['value'])->toBe(6); // 15+8+2026 = 2049 -> 15 -> 6

    // Ví dụ đối chiếu Master 11/11/2009: Decoz = 11+11+11=33/6; Cộng thẳng = 1+1+1+1+2+0+0+9=15->6
    $calc2 = $engine->calculate([
        'birth_day' => 11,
        'birth_month' => 11,
        'birth_year' => 2009,
        'method_id' => NumerologyMethodRegistry::DEFAULT_METHOD,
    ]);
    expect($calc2['core_numbers']['life_path']['display'])->toBe('33/6');
    expect($calc2['core_numbers']['life_path']['is_master'])->toBeTrue();
    expect($calc2['core_numbers']['life_path_comparison']['decoz_display'])->toBe('33/6');
    expect($calc2['core_numbers']['life_path_comparison']['phillips_display'])->toBe('6');
    expect($calc2['core_numbers']['life_path_comparison']['differs_by_method'])->toBeTrue();

    // Khi chọn phương pháp Phillips trực tiếp
    $calcPhillips = $engine->calculate([
        'birth_day' => 11,
        'birth_month' => 11,
        'birth_year' => 2009,
        'method_id' => NumerologyMethodRegistry::PHILLIPS_METHOD,
    ]);
    expect($calcPhillips['core_numbers']['life_path']['display'])->toBe('6');
});

it('normalizes Vietnamese NFC and NFD names identically, maps Đ to D, handles Y modes, and rejects non-Latin', function (): void {
    $normalizer = new VietnameseNameNormalizer;
    $engine = new NumerologyCalculationEngine;

    $nfc = Normalizer::normalize('Đỗ Minh Đức', Normalizer::FORM_C);
    $nfd = Normalizer::normalize('Đỗ Minh Đức', Normalizer::FORM_D);

    expect($normalizer->normalizeToLatin((string) $nfc))->toBe('DO MINH DUC');
    expect($normalizer->normalizeToLatin((string) $nfd))->toBe('DO MINH DUC');

    $cNfc = $engine->calculate(['full_birth_name' => (string) $nfc, 'birth_day' => 15, 'birth_month' => 8, 'birth_year' => 1995]);
    $cNfd = $engine->calculate(['full_birth_name' => (string) $nfd, 'birth_day' => 15, 'birth_month' => 8, 'birth_year' => 1995]);
    expect($cNfc['core_numbers']['expression']['display'])->toBe($cNfd['core_numbers']['expression']['display']);
    expect($cNfc['core_numbers']['soul_urge']['display'])->toBe($cNfd['core_numbers']['soul_urge']['display']);
    expect($cNfc['core_numbers']['personality']['display'])->toBe($cNfd['core_numbers']['personality']['display']);

    // Kiểm tra tên ngắn AN: A(1) + N(5) = 6; Nguyên âm A=1; Phụ âm N=5
    $an = $engine->calculate(['full_birth_name' => 'An', 'birth_day' => 15, 'birth_month' => 8, 'birth_year' => 1995]);
    expect($an['core_numbers']['expression']['display'])->toBe('6');
    expect($an['core_numbers']['soul_urge']['display'])->toBe('1');
    expect($an['core_numbers']['personality']['display'])->toBe('5');

    // Quy ước chữ Y: VN mode coi Y đầu từ là nguyên âm, EN mode coi Y đầu từ trước nguyên âm (Yuri) là phụ âm
    $yVn = $normalizer->analyze('Yuri', VietnameseNameNormalizer::Y_MODE_VN);
    $yEn = $normalizer->analyze('Yuri', VietnameseNameNormalizer::Y_MODE_EN);
    expect($yVn['letters'][0]['type'])->toBe('vowel');
    expect($yEn['letters'][0]['type'])->toBe('consonant');

    // Từ chối ký tự ngoài hệ Latin
    expect(fn (): string => $normalizer->normalizeToLatin('山田 太郎'))
        ->toThrow(InvalidArgumentException::class);
});

it('supports birthday-only mode without fabricating name indicators and builds 3x3 Birth Chart accurately', function (): void {
    $engine = new NumerologyCalculationEngine;

    $calc = $engine->calculate([
        'birth_day' => 29,
        'birth_month' => 2,
        'birth_year' => 2000, // Năm nhuận hợp lệ
    ]);

    expect($calc['has_full_name'])->toBeFalse();
    expect($calc['core_numbers']['expression'])->toBeNull();
    expect($calc['core_numbers']['soul_urge'])->toBeNull();
    expect($calc['core_numbers']['personality'])->toBeNull();

    // Biểu đồ ngày sinh 29/02/2000: chuỗi chữ số 29022000 -> có ba số 2, một số 9, bốn số 0 (bỏ 0 khỏi lưới)
    expect($calc['birth_chart']['zero_count_in_birth_date'])->toBe(4);
    expect($calc['birth_chart']['cells'][2]['count'])->toBe(3);
    expect($calc['birth_chart']['cells'][9]['count'])->toBe(1);
    expect($calc['birth_chart']['cells'][1]['count'])->toBe(0);
    expect($calc['birth_chart']['arrows'])->toHaveCount(8);
});

it('rejects invalid calendar dates and future birth dates', function (): void {
    $engine = new NumerologyCalculationEngine;

    expect(fn (): array => $engine->calculate(['birth_day' => 29, 'birth_month' => 2, 'birth_year' => 2023]))
        ->toThrow(InvalidArgumentException::class);

    expect(fn (): array => $engine->calculate(['birth_day' => 1, 'birth_month' => 1, 'birth_year' => 2099]))
        ->toThrow(InvalidArgumentException::class);
});
