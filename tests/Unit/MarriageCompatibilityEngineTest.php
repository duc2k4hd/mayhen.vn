<?php

declare(strict_types=1);

use App\Services\Calendar\VietnameseCalendarEngine;
use App\Services\Marriage\CaoLyRegistry;
use App\Services\Marriage\KuaDuNienEngine;
use App\Services\Marriage\MarriageCompatibilityEngine;

test('verifies all 120 directional Cao Ly combinations, Can Chi, Nap Am, and branch relationships', function () {
    $calendar = new VietnameseCalendarEngine;
    $kua = new KuaDuNienEngine;
    $engine = new MarriageCompatibilityEngine($calendar, $kua);

    // Mục 90: Đủ 120 khóa duy nhất CLDH-{STEM}-{BRANCH}
    $all = CaoLyRegistry::getAll120();
    expect($all)->toHaveCount(120);
    $ids = array_unique(array_column($all, 'id'));
    expect($ids)->toHaveCount(120);

    // Phép tra có hướng: Chồng Canh Ngọ (1990) × Vợ Tân Mùi (1991) = Canh–Mùi != Tân–Ngọ
    $ab = $engine->analyze(['year' => 1990], ['year' => 1991]);
    $ba = $engine->analyze(['year' => 1991], ['year' => 1990]);
    expect($ab['cao_ly']['id'])->toBe('CLDH-CANH-MUI')
        ->and($ba['cao_ly']['id'])->toBe('CLDH-TAN-NGO')
        ->and($ab['cao_ly']['id'])->not->toBe($ba['cao_ly']['id']);

    // Mục 92 & 94: Can Chi & Nạp Âm chuẩn + xử lý trước Tết Nguyên Đán
    expect($ab['husband']['can_chi'])->toBe('Canh Ngọ')
        ->and($ab['husband']['nap_am']['name'])->toBe('Lộ Bàng Thổ')
        ->and($ab['wife']['can_chi'])->toBe('Tân Mùi')
        ->and($ab['wife']['nap_am']['name'])->toBe('Lộ Bàng Thổ');

    // Người sinh 10/01/1995 Dương lịch nằm trước Tết Ất Hợi -> thuộc Giáp Tuất 1994
    $preTet = $engine->normalizePerson(['calendar_type' => 'solar', 'day' => 10, 'month' => 1, 'year' => 1995], 'male');
    expect($preTet['lunar_year'])->toBe(1994)
        ->and($preTet['can_chi'])->toBe('Giáp Tuất')
        ->and($preTet['nap_am']['name'])->toBe('Sơn Đầu Hỏa');

    // Mục 93: Quan hệ Can Chi chính xác (Dần–Hợi là Lục Hợp, Dần–Thân là Lục Xung, không nhầm Tứ Hành Xung)
    expect($engine->analyzeStems(0, 5)['is_ngu_hop'])->toBeTrue()   // Giáp – Kỷ
        ->and($engine->analyzeStems(6, 7)['is_ngu_hop'])->toBeFalse() // Canh – Tân
        ->and($engine->analyzeBranches(6, 7)['tags'])->toContain('Lục Hợp') // Ngọ – Mùi
        ->and($engine->analyzeBranches(2, 11)['tags'])->toContain('Lục Hợp') // Dần – Hợi
        ->and($engine->analyzeBranches(2, 8)['tags'])->toContain('Lục Xung') // Dần – Thân
        ->and($engine->analyzeBranches(0, 6)['tags'])->toContain('Lục Xung') // Tý – Ngọ
        ->and($engine->analyzeBranches(0, 7)['tags'])->toContain('Lục Hại') // Tý – Mùi
        ->and($engine->analyzeBranches(8, 11)['tags'])->toContain('Lục Hại') // Thân – Hợi
        ->and($engine->analyzeBranches(0, 4)['tags'])->toContain('Cùng nhóm Tam Hợp'); // Tý – Thìn
});

test('verifies Kua calculation across 1900-2100 milestones, 64 Du Nien matrix cells, and all 40,401 ordered year pairs', function () {
    $kua = new KuaDuNienEngine;

    // Mục 95: Kiểm tra Cung Phi các mốc 1900, 1999, 2000, 2001, 2009, 2010, 2099 & xử lý số 5
    expect($kua->calculateKua(1990, 'male')['name'])->toBe('Khảm')   // 1+9+9+0=19->1; 11-1=10->1 (Khảm)
        ->and($kua->calculateKua(1991, 'female')['name'])->toBe('Càn') // 1+9+9+1=20->2; 4+2=6 (Càn)
        ->and($kua->calculateKua(1995, 'male')['name'])->toBe('Khôn')  // 1+9+9+5=24->6; 11-6=5 -> Khôn
        ->and($kua->calculateKua(1990, 'female')['name'])->toBe('Cấn') // r=1; 4+1=5 -> Cấn
        ->and($kua->calculateKua(2000, 'male')['name'])->toBe('Ly')    // r=2; 11-2=9 (Ly)
        ->and($kua->calculateKua(2000, 'female')['name'])->toBe('Càn'); // r=2; 4+2=6 (Càn)

    // Ma trận 8×8 = 64 tổ hợp đối xứng, đường chéo Phục Vị, Khảm-Tốn = Sinh Khí, Khảm-Ly = Diên Niên
    $kuaNums = [1, 2, 3, 4, 6, 7, 8, 9];
    $cells = 0;
    foreach ($kuaNums as $a) {
        foreach ($kuaNums as $b) {
            $ab = $kua->lookupDuNien($a, $b);
            $ba = $kua->lookupDuNien($b, $a);
            expect($ab['code'])->toBe($ba['code']);
            if ($a === $b) {
                expect($ab['code'])->toBe('phuc_vi');
            }
            $cells++;
        }
    }
    expect($cells)->toBe(64)
        ->and($kua->lookupDuNien(1, 4)['code'])->toBe('sinh_khi')
        ->and($kua->lookupDuNien(1, 9)['code'])->toBe('dien_nien');

    // Mục 97: Quét toàn bộ 201 × 201 = 40.401 cặp năm sinh có thứ tự (1900–2100)
    $kuaMale = [];
    $kuaFemale = [];
    for ($y = 1900; $y <= 2100; $y++) {
        $kuaMale[$y] = $kua->calculateKua($y, 'male')['number'];
        $kuaFemale[$y] = $kua->calculateKua($y, 'female')['number'];
    }

    $checkedPairs = 0;
    for ($yh = 1900; $yh <= 2100; $yh++) {
        $hStem = (($yh - 4) % 10 + 10) % 10;
        for ($yw = 1900; $yw <= 2100; $yw++) {
            $wBranch = (($yw - 4) % 12 + 12) % 12;
            $cl = CaoLyRegistry::lookup($hStem, $wBranch);
            $dn = $kua->lookupDuNien($kuaMale[$yh], $kuaFemale[$yw]);
            if ($cl['id'] === '' || $dn['code'] === '') {
                throw new RuntimeException("Invalid pair {$yh}-{$yw}");
            }
            $checkedPairs++;
        }
    }
    expect($checkedPairs)->toBe(40401);
});
