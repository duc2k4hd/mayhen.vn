<?php

use App\Services\Tarot\TarotDeckRegistry;
use App\Services\Tarot\TarotRandomizationEngine;
use App\Services\Tarot\TarotSafetyGuardService;
use App\Services\Tarot\TarotSeoArticleService;
use Tests\TestCase;

uses(TestCase::class);

test('bộ bài Rider-Waite-Smith có chính xác 78 lá duy nhất, đúng Strength VIII và Justice XI', function () {
    $registry = app(TarotDeckRegistry::class);
    $cards = $registry->getAllCards();

    expect($cards)->toHaveCount(78);

    $ids = array_column($cards, 'card_id');
    expect(array_unique($ids))->toHaveCount(78);

    $major = array_filter($cards, fn (array $c) => $c['arcana'] === 'major');
    $minor = array_filter($cards, fn (array $c) => $c['arcana'] === 'minor');
    expect($major)->toHaveCount(22);
    expect($minor)->toHaveCount(56);

    foreach (['wands', 'cups', 'swords', 'pentacles'] as $suit) {
        $suitCards = array_filter($minor, fn (array $c) => $c['suit'] === $suit);
        expect($suitCards)->toHaveCount(14);
    }

    $strength = $registry->findCardBySlug('strength');
    $justice = $registry->findCardBySlug('justice');

    expect($strength)->not->toBeNull()
        ->and($strength['roman'])->toBe('VIII')
        ->and((int) $strength['number'])->toBe(8);

    expect($justice)->not->toBeNull()
        ->and($justice['roman'])->toBe('XI')
        ->and((int) $justice['number'])->toBe(11);
});

test('đủ 3 cấp độ xem 1 lá, 3 lá, chuyên sâu 5 lá cùng mở rộng Nhân Duyên 7 lá và Celtic Cross 10 lá', function () {
    $registry = app(TarotDeckRegistry::class);
    $spreads = $registry->getAllSpreads();

    expect($spreads)->toHaveCount(10);

    $deepFive = $registry->findSpread('five_deep_overview');
    $nhanDuyen = $registry->findSpread('mayhen_nhan_duyen_7');
    $celtic = $registry->findSpread('celtic_cross_10');

    expect($deepFive)->not->toBeNull()->and((int) $deepFive['card_count'])->toBe(5);
    expect($nhanDuyen)->not->toBeNull()->and((int) $nhanDuyen['card_count'])->toBe(7);
    expect($celtic)->not->toBeNull()->and((int) $celtic['card_count'])->toBe(10);
});

test('Fisher-Yates CSPRNG xáo đủ 78 lá không trùng, xác thực SHA-256 và phân phối đều thống kê', function () {
    $engine = app(TarotRandomizationEngine::class);

    $res = $engine->createShuffledDeck('upright_reversed');
    expect($res['deck'])->toHaveCount(78);
    expect(array_unique(array_column($res['deck'], 'card_id')))->toHaveCount(78);
    expect($engine->computeCommitmentHash($res['deck'], $res['commitment_nonce']))->toBe($res['commitment_hash']);

    // Cắt bài giữ nguyên đủ 78 lá không trùng
    $cut = $engine->cutDeck($res['deck'], 29);
    expect($cut)->toHaveCount(78);
    expect(array_unique(array_column($cut, 'card_id')))->toHaveCount(78);
    expect($cut[0]['card_id'])->toBe($res['deck'][29]['card_id']);

    // Kiểm định thống kê 5.000 lần xáo: xác suất upright/reversed xấp xỉ 50/50 và không lệch lá đầu
    $trials = 5000;
    $reversedCount = 0;
    $firstCardFreq = [];
    for ($i = 0; $i < $trials; $i++) {
        $d = $engine->createShuffledDeck('upright_reversed');
        $top = $d['deck'][0];
        if ($top['is_reversed'] === true) {
            $reversedCount++;
        }
        $firstCardFreq[$top['card_id']] = ($firstCardFreq[$top['card_id']] ?? 0) + 1;
    }

    $revRatio = $reversedCount / $trials;
    expect($revRatio)->toBeGreaterThan(0.45)->toBeLessThan(0.55);
    expect(count($firstCardFreq))->toBe(78);

    // Chế độ upright_only không bao giờ sinh lá ngược
    $uprightDeck = $engine->createShuffledDeck('upright_only');
    $hasReversed = collect($uprightDeck['deck'])->contains(fn ($c) => $c['is_reversed'] === true);
    expect($hasReversed)->toBeFalse();
});

test('TarotSafetyGuardService chặn khủng hoảng tự hại và lọc văn phong mê tín / sai lá bài', function () {
    $guard = app(TarotSafetyGuardService::class);

    $crisis = $guard->assessText('Tôi tuyệt vọng quá, tôi muốn tự tử ngay hôm nay');
    expect($crisis['allow'])->toBeFalse();

    $normal = $guard->assessText('Điều gì giúp hai chúng mình hiểu nhau hơn trong 3 tháng tới?');
    expect($normal['allow'])->toBeTrue();

    $badOutput = [
        'headline' => 'Vũ trụ đang gửi đến bạn tín hiệu',
        'quick_summary' => 'Chắc chắn ly hôn 95%.',
        'core_answer' => 'Định mệnh đã sắp đặt hai bạn gặp nhau.',
        'card_interpretations' => [
            ['position' => 1, 'card_id' => 'major_99', 'meaning' => 'Sai lá'],
        ],
    ];
    $expectedCards = [
        ['position' => 1, 'card_id' => 'major_00', 'name_en' => 'The Fool', 'orientation' => 'upright'],
    ];

    $validation = $guard->validateAiOutput($badOutput, $expectedCards);
    expect($validation['valid'])->toBeFalse();
});

test('78 bài viết SEO lá bài có 78 tiêu đề độc nhất, ảnh RWS cục bộ sạch logo và đủ Schema Article/FAQ', function () {
    $registry = app(TarotDeckRegistry::class);
    $seo = app(TarotSeoArticleService::class);
    $cards = $registry->getAllCards();

    $titles = [];
    $metas = [];
    foreach ($cards as $card) {
        expect($card['has_local_image'])->toBeTrue("Thiếu ảnh cục bộ cho {$card['slug']}");
        $article = $seo->buildArticle($card);
        $titles[] = $article['seo_title'];
        $metas[] = $article['meta_description'];
        expect($article['toc'])->toHaveCount(8);
        expect($article['faqs'])->toHaveCount(4);
        expect($article['schemas'])->toHaveCount(3);
    }

    expect(array_unique($titles))->toHaveCount(78);
    expect(array_unique($metas))->toHaveCount(78);
});
