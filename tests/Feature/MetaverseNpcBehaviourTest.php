<?php

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

it('phục vụ đi thong thả, quay người mượt và không xuyên bàn tiệc', function () {
    $node = (new ExecutableFinder)->find('node');
    if ($node === null) {
        $this->markTestSkipped('Môi trường không có Node.js.');
    }

    // Hai ô bàn phía trước bên trái, giống cấu hình trong trình xem 3D.
    $script = <<<'JS'
    import { pathToFileURL } from 'node:url';
    const { waiterRoutine } = await import(pathToFileURL(process.argv[1]));
    const stop = (x, z) => ({ x, z, faceX: x === -4.9 ? -3.15 : x, faceZ: z + 2 });
    const waiter = { stops: [[-4.9, -3.35], [-3.15, -3.35], [-6.65, -3.35], [-4.9, 0.65], [-3.15, 0.65], [-6.65, 0.65], [-4.9, -3.35]].map(([x, z]) => stop(x, z)) };
    const tables = [[-6.65, -1.3], [-3.15, -1.3], [-6.65, 2.6], [-3.15, 2.6]];
    const result = { speed: 0, turn: 0, clearance: 99, walking: 0 };
    let previous = null;
    let frames = 0;
    for (let time = 0; time < 900; time += 1 / 30) {
        const now = waiterRoutine(waiter, 0, time, 'serving_dishes');
        if (previous) {
            const step = Math.hypot(now.x - previous.x, now.z - previous.z);
            const turn = Math.abs(Math.atan2(Math.sin(now.yaw - previous.yaw), Math.cos(now.yaw - previous.yaw)));
            result.speed = Math.max(result.speed, step * 30);
            result.turn = Math.max(result.turn, (turn * 180) / Math.PI);
            if (step > 0.001) result.walking++;
        }
        for (const [x, z] of tables) result.clearance = Math.min(result.clearance, Math.hypot(now.x - x, now.z - z));
        previous = now;
        frames++;
    }
    result.walking /= frames;
    process.stdout.write(JSON.stringify(result));
    JS;

    $process = new Process([$node, '--input-type=module', '-e', $script, public_path('assets/virtual-venues/royal-crimson-marquee/v1/mayhen-npc-behaviour.js')]);
    $process->mustRun();
    $result = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

    expect($result['speed'])->toBeLessThan(0.8)
        ->and($result['turn'])->toBeLessThan(12.0)
        ->and($result['clearance'])->toBeGreaterThan(1.5)
        ->and($result['walking'])->toBeGreaterThan(0.02)->toBeLessThan(0.3);
});
