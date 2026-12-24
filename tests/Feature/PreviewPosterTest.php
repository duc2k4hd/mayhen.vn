<?php

namespace Tests\Feature;

use App\Console\Commands\OptimizeClientAssetsCommand;
use Illuminate\Support\Facades\File;
use ReflectionMethod;
use Tests\TestCase;

class PreviewPosterTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('app/public/templates/zz-poster-test/preview');
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->dir));
        parent::tearDown();
    }

    public function test_poster_is_top_crop_and_url_falls_back_when_missing(): void
    {
        $file = $this->dir.'/tall.webp';
        $image = imagecreatetruecolor(340, 4000);
        imagewebp($image, $file, 72);
        imagedestroy($image);

        $url = '/storage/templates/zz-poster-test/preview/other.webp';
        $this->assertSame($url, preview_poster_url($url));
        $remote = 'https://media.example.com/storage/templates/zz-poster-test/preview/tall.webp';
        $this->assertSame($remote, preview_poster_url($remote));

        $command = app(OptimizeClientAssetsCommand::class);
        $method = new ReflectionMethod($command, 'createPreviewPoster');
        $this->assertTrue($method->invoke($command, $file));
        $this->assertFalse($method->invoke($command, $file));
        $this->assertSame([340, 1020], array_slice(getimagesize($this->dir.'/tall-poster.webp'), 0, 2));

        $this->assertSame(
            '/storage/templates/zz-poster-test/preview/tall-poster.webp',
            preview_poster_url('/storage/templates/zz-poster-test/preview/tall.webp'),
        );
    }
}
