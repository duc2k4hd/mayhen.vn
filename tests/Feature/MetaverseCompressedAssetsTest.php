<?php

/*
 * Bản .glb.gz được tạo bằng Blender/scripts/compress_venue_glb.py.
 * Test này bắt trường hợp thay .glb mà quên tạo lại bản nén.
 */
it('bản nén của mô hình 3D khớp cấu trúc với bản gốc', function () {
    $files = array_merge(
        glob(public_path('assets/virtual-venues/royal-crimson-marquee/v1/*.glb')),
        glob(public_path('assets/virtual-venues/avatars/*.glb')),
        glob(public_path('assets/virtual-venues/avatars/*/*.glb')),
    );
    expect($files)->not->toBeEmpty();

    $shape = function (string $glb): array {
        $jsonLength = unpack('V', substr($glb, 12, 4))[1];
        $json = json_decode(substr($glb, 20, $jsonLength), true, flags: JSON_THROW_ON_ERROR);

        return [
            'binary' => unpack('V', substr($glb, 20 + $jsonLength, 4))[1],
            'nodes' => array_column($json['nodes'] ?? [], 'name'),
            'accessors' => array_column($json['accessors'] ?? [], 'count'),
        ];
    };

    foreach ($files as $file) {
        expect(is_file($file.'.gz'))->toBeTrue("Thiếu bản nén: {$file}");
        expect($shape(gzdecode(file_get_contents($file.'.gz'))))->toBe($shape(file_get_contents($file)));
    }
});

it('mọi ảnh bề mặt mà mô hình 3D trỏ tới đều có trên đĩa', function () {
    foreach (glob(public_path('assets/virtual-venues/royal-crimson-marquee/v1/*.glb')) as $file) {
        $glb = file_get_contents($file);
        $json = json_decode(substr($glb, 20, unpack('V', substr($glb, 12, 4))[1]), true, flags: JSON_THROW_ON_ERROR);
        foreach (array_filter(array_column($json['images'] ?? [], 'uri')) as $uri) {
            expect(is_file(dirname($file).'/'.$uri))->toBeTrue("Thiếu ảnh {$uri}");
        }
    }
});
