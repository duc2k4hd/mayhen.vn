<?php

declare(strict_types=1);

use App\Services\TuVi\TuViCalculationEngine;
use App\Services\TuVi\TuViKnowledgeRuleEngine;

it('computes traditional Nam Phai la so metadata accurately', function (): void {
    $engine = new TuViCalculationEngine;
    $ruleEngine = new TuViKnowledgeRuleEngine($engine);

    $chart = $engine->generateChart([
        'nickname' => 'Minh Anh',
        'gender_yin_yang' => 'female',
        'calendar_type' => 'solar',
        'birth_year' => 1995,
        'birth_month' => 8,
        'birth_day' => 15,
        'birth_time_mode' => 'exact_time',
        'birth_hour' => 6,
        'birth_minute' => 30,
        'viewed_year' => 2026,
    ]);

    expect($chart['status'])->toBe('complete');
    expect($chart['palaces_by_branch'])->toHaveCount(12);
    expect($chart['summary'])->toHaveKeys([
        'chu_menh',
        'chu_than',
        'am_duong_ly',
        'cuc_menh_relation',
        'lai_nhan_palace_code',
        'lai_nhan_palace_name',
        'can_luong',
        'zodiac_harmony',
        'tuan_branches',
        'triet_branches',
        'current_tieu_han',
        'current_luu_nien',
    ]);
    expect($chart['summary']['can_luong'])->toHaveKeys(['total_chi', 'luong', 'chi', 'label', 'tier', 'note']);
    expect($chart['summary']['zodiac_harmony']['tam_hop'])->toHaveCount(2);
    expect($chart['summary']['am_duong_ly'])->toBeIn(['Âm Dương Thuận Lý', 'Âm Dương Nghịch Lý']);
    expect($chart['summary']['cuc_menh_relation'])->not->toBeEmpty();

    $tieuHanCount = collect($chart['palaces_by_branch'])->where('is_current_tieu_han', true)->count();
    $luuNienCount = collect($chart['palaces_by_branch'])->where('is_current_luu_nien', true)->count();
    $laiNhanCount = collect($chart['palaces_by_branch'])->where('is_lai_nhan', true)->count();
    expect($tieuHanCount)->toBe(1);
    expect($luuNienCount)->toBe(1);
    expect($laiNhanCount)->toBe(1);

    $analysis = $ruleEngine->analyzeChart($chart);
    expect($analysis['palace_deep_reports'])->toHaveCount(12);
    expect($analysis['career_orientation']['roles'])->not->toBeEmpty();
    expect($analysis['thien_ban_overview'])->toHaveKeys(['nap_am', 'cuc', 'chu_menh', 'chu_than', 'lai_nhan_palace_name', 'can_luong', 'zodiac_harmony']);
});

it('builds normalized candidate metadata for time_window mode', function (): void {
    $engine = new TuViCalculationEngine;

    $chart = $engine->generateChart([
        'nickname' => 'Hoàng Nam',
        'gender_yin_yang' => 'male',
        'calendar_type' => 'solar',
        'birth_year' => 1993,
        'birth_month' => 4,
        'birth_day' => 20,
        'birth_time_mode' => 'time_window',
        'birth_time_window' => 'morning',
        'viewed_year' => 2026,
    ]);

    expect($chart['status'])->toBe('window_candidates');
    expect($chart['candidates'])->not->toBeEmpty();

    $first = $chart['candidates'][0];
    expect($first)->toHaveKeys(['menh_branch_name', 'than_palace_name', 'menh_major_stars_label', 'cuc_name']);
    expect($first['menh_major_stars_label'])->toBeString()->not->toBeEmpty();
});

it('renders the interactive 4x4 la so board on /tu-vi', function (): void {
    $response = $this->get(route('tuvi.index'));

    $response->assertOk()
        ->assertSee('Bảng Lá Số Tử Vi 12 Cung Trực Quan')
        ->assertSee('mayhen_tuvi_chart_board')
        ->assertSee('data-tuvi-board-svg')
        ->assertSee('Chủ Mệnh:')
        ->assertSee('Chủ Thân:')
        ->assertSee('Thuận/Nghịch:')
        ->assertSee('Cục – Mệnh:');
});
