<?php

use App\Models\Wedding;
use App\Support\VietnameseLunarLabel;
use Carbon\Carbon;

dataset('invitation templates', function () {
    $paths = glob(__DIR__.'/../../resources/views/client/invitations/*/schema.json');

    foreach ($paths as $path) {
        $slug = basename(dirname($path));
        yield $slug => [$slug];
    }
});

function renderTemplateForCustomWedding(string $slug): string
{
    $names = ['groom_name' => 'Lâm Quốc Khải', 'bride_name' => 'Đỗ Ngọc Diễm'];
    $venue = 'Sảnh Kiểm Thử Sao Mai';
    $address = '7 Đường Kiểm Thử, Cần Thơ';

    $wedding = new Wedding($names + [
        'wedding_date' => '2027-03-01',
        'venue_name' => $venue,
        'venue_address' => $address,
        'extra_data' => $names + [
            'party_venue' => $venue,
            'venue_name' => $venue,
            'event_party_address' => $address,
            'venue_address' => $address,
        ],
    ]);

    return view("client.invitations.{$slug}.template", [
        'template' => null,
        'wedding' => $wedding,
        'invitation' => null,
        'wishes' => collect(),
        'wishSubmitUrl' => '',
        'rsvpSubmitUrl' => '',
        'isPreview' => true,
        'isEmbed' => false,
        'isStudioEditor' => false,
        'isCuratedSeven' => false,
    ])->render();
}

test('template shows event data derived from the wedding', function (string $slug) {
    $html = renderTemplateForCustomWedding($slug);

    $lunarDay = VietnameseLunarLabel::fromSolarDate('2027-03-01', '');
    expect(mb_strtolower($html))->toContain(mb_strtolower($lunarDay));

    preg_match_all('#https://calendar\.google\.com/[^"\']+#', $html, $links);

    foreach ($links[0] as $link) {
        parse_str((string) parse_url(html_entity_decode($link, ENT_QUOTES), PHP_URL_QUERY), $query);

        if (! isset($query['dates'])) {
            continue;
        }

        expect($query['text'])->toContain('Khải')
            ->and($query['text'])->toContain('Diễm')
            ->and($query['location'])->toContain('7 Đường Kiểm Thử');

        [$start] = explode('/', $query['dates']);
        $startAt = str_ends_with($start, 'Z')
            ? Carbon::createFromFormat('Ymd\THis\Z', $start, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')
            : Carbon::createFromFormat('Ymd\THis', $start, 'Asia/Ho_Chi_Minh');

        expect($startAt->format('Y-m-d'))->toBe('2027-03-01')
            ->and($startAt->format('H:i'))->not->toBe('00:00');
    }

    preg_match_all('#data-(?:countdown|target-iso|wedding-target|countdown-target)="(\d{4}-\d{2}-\d{2}T[^"]*)"#', $html, $targets);

    foreach ($targets[1] as $target) {
        expect($target)->toStartWith('2027-03-01T')
            ->and($target)->toEndWith('+07:00')
            ->and($target)->not->toContain('T00:00');
    }
})->with('invitation templates');
