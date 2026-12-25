<?php

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/** Chạy một kịch bản với bộ tự chỉnh độ phân giải; `run(giây, nhịp khung, ms CPU)` trả về độ nét hiện tại. */
function adaptiveResolution(string $scenario): array
{
    $node = (new ExecutableFinder)->find('node');
    if ($node === null) {
        test()->markTestSkipped('Môi trường không có Node.js.');
    }
    $script = <<<JS
    import { readFileSync } from 'node:fs';
    const source = readFileSync(process.argv[1], 'utf8');
    const { AdaptiveResolution } = await import('data:text/javascript,' + encodeURIComponent(source));
    const adaptive = new AdaptiveResolution();
    let now = 0;
    const run = (seconds, interval, cpu = 4) => {
        for (const end = now + seconds * 1000; now < end;) {
            const ms = typeof interval === 'function' ? interval(adaptive.scale) : interval;
            now += ms;
            adaptive.sample(now, ms, cpu);
        }
        return adaptive.scale;
    };
    process.stdout.write(JSON.stringify([{$scenario}]));
    JS;
    $process = new Process([$node, '--input-type=module', '-e', $script, public_path('assets/virtual-venues/royal-crimson-marquee/v1/mayhen-adaptive-resolution.js')]);

    return json_decode($process->mustRun()->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}

it('máy chạy kịp thì giữ nguyên độ nét, kể cả màn 90 Hz chạy nửa nhịp', function () {
    expect(adaptiveResolution('run(30, 16.7), run(30, 22.2)'))->toEqual([1, 1]);
});

it('chỉ hạ độ nét khi GPU không kịp và việc hạ thật sự giúp nhanh hơn', function () {
    [$scale] = adaptiveResolution('run(60, (scale) => (scale > 0.85 ? 33.3 : 16.7))');

    expect($scale)->toBeGreaterThanOrEqual(0.7)->toBeLessThan(0.9);
});

it('trả lại độ nét đầy đủ khi máy tự khóa 30 khung/giây hoặc nghẽn ở CPU', function () {
    expect(adaptiveResolution('run(60, 33.3)'))->toEqual([1])
        ->and(adaptiveResolution('run(60, 40, 35)'))->toEqual([1]);
});

it('không hạ độ nét vì những lần khựng do quay lại tab', function () {
    expect(adaptiveResolution('run(60, 400)'))->toEqual([1]);
});

it('mức chi tiết của nhân vật khớp với mô hình đang dùng', function () {
    $files = glob(public_path('assets/virtual-venues/avatars/*.glb'));
    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        $lodFile = preg_replace('/\.glb$/', '.lod.bin.gz', $file);
        expect(is_file($lodFile))->toBeTrue("Thiếu {$lodFile}: chạy lại Blender/scripts/build_venue_lod.mjs");

        $glb = file_get_contents($file);
        $model = json_decode(substr($glb, 20, unpack('V', substr($glb, 12, 4))[1]), true, flags: JSON_THROW_ON_ERROR);
        $lod = gzdecode(file_get_contents($lodFile));
        $primitives = json_decode(substr($lod, 4, unpack('V', $lod)[1]), true, flags: JSON_THROW_ON_ERROR)['primitives'];
        expect($primitives)->not->toBeEmpty();

        foreach ($primitives as $key => $entry) {
            [$mesh, $primitive] = array_map(intval(...), explode(':', $key));
            $source = $model['meshes'][$mesh]['primitives'][$primitive];
            expect($entry['vertices'])->toBe($model['accessors'][$source['attributes']['POSITION']]['count'])
                ->and($entry['indices'])->toBe($model['accessors'][$source['indices']]['count']);
        }
    }
});
