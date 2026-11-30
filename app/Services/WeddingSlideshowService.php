<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\WeddingSlideshow;
use Carbon\Carbon;
use Illuminate\Support\Str;

class WeddingSlideshowService
{
    /** Thời lượng mặc định của mỗi màn ảnh (5 giây) và biên cho phép khi chỉnh tay. */
    public const DEFAULT_SLIDE_DURATION_MS = 5000;

    public const MIN_SLIDE_DURATION_MS = 2000;

    public const MAX_SLIDE_DURATION_MS = 20000;

    /** @var array<string, string> */
    protected array $dataUriCache = [];

    /**
     * Hiện tại tập trung duy nhất 1 mẫu chuẩn điện ảnh After Effects:
     * "Định Mệnh Có Em" — tái hiện trung thực 15 phân cảnh từ video tham chiếu ocdmupze8bs
     * (Xanh Ngọc Lục Bảo #183726 • Vàng Kim Cổ Điển #D7C28D • Hoa Hồng Nét Mảnh • Đĩa Than Vinyl Xoay • Khung Tạp Chí Trắng-Xô Thơm).
     *
     * @return array<string, array<string, mixed>>
     */
    public function getTemplates(): array
    {
        return [
            'dinh-menh-co-em' => [
                'key' => 'dinh-menh-co-em',
                'name' => 'Định Mệnh Có Em',
                'badge' => '15 Cảnh • Xanh Lục Bảo & Vàng Kim',
                'description' => '15 phân cảnh biên đạo theo nhịp phim cưới điện ảnh: mở màn rèm sáng, Song Hỷ vàng kim, hoa hồng nét mảnh, đĩa than Vinyl xoay 360° kèm sóng nhạc và khung tạp chí trắng xanh xô thơm.',
                'preview_bg' => 'linear-gradient(135deg, #10251A 0%, #183726 55%, #3B5B45 100%)',
                'accent_color' => '#D7C28D',
                'bg_color' => '#183726',
                'text_color' => '#F4EFE4',
                'particle_style' => 'celebration',
                'transition_style' => 'editorial',
                'default_music' => '/assets/client/audio/beautiful-in-white.mp3',
                'default_duration_ms' => self::DEFAULT_SLIDE_DURATION_MS,
                'theme_config' => [
                    'accent_color' => '#D7C28D',
                    'bg_color' => '#183726',
                    'particle_style' => 'celebration',
                    'show_letterbox' => false,
                    'film_grain' => false,
                ],
            ],
            'den-khi-bac-dau' => [
                'key' => 'den-khi-bac-dau',
                'name' => 'Đến Khi Bạc Đầu',
                'badge' => '24 Cảnh • Đỏ Burgundy, Kem Hồng & Tạp Chí',
                'description' => '24 phân cảnh (3:45) kết hợp Á Đông truyền thống (đỏ Burgundy #641419, Song Hỷ, thiệp cắt góc, khung tem thư) và tạp chí cưới tối giản (bóng cửa sổ, bóng lá cây, typography KHỞI ĐẦU, 3 cột ngày cưới & dải filmstrip 5 ảnh).',
                'preview_bg' => 'linear-gradient(135deg, #4F1013 0%, #641419 52%, #D3B280 100%)',
                'accent_color' => '#D3B280',
                'bg_color' => '#641419',
                'text_color' => '#FAE9DF',
                'particle_style' => 'celebration',
                'transition_style' => 'editorial',
                'default_music' => '/assets/client/audio/a-thousand-years.mp3',
                'default_duration_ms' => self::DEFAULT_SLIDE_DURATION_MS,
                'theme_config' => [
                    'accent_color' => '#D3B280',
                    'bg_color' => '#641419',
                    'particle_style' => 'celebration',
                    'show_letterbox' => false,
                    'film_grain' => false,
                ],
            ],
            'sage-dinh-menh' => [
                'key' => 'sage-dinh-menh',
                'name' => 'Xanh Rừng • Định Mệnh',
                'badge' => '16 Cảnh • Sage Green Editorial & Hàn Quốc',
                'description' => '16 phân cảnh (3:20) mang phong cách Xanh Rừng Trầm (#3D5341) & Kem Ngà (#F9F3E5): mở màn đen dọc, Song Hỷ xanh tròn, khung Polaroid, album ngày cưới 3 chữ số, cụm Polaroid kẹp giấy, khối chim bồ câu nét trắng và màn kết gradient xanh.',
                'preview_bg' => 'linear-gradient(135deg, #344838 0%, #3F5038 55%, #F9F3E5 100%)',
                'accent_color' => '#3D5341',
                'bg_color' => '#3D5341',
                'text_color' => '#F5F5EC',
                'particle_style' => 'celebration',
                'transition_style' => 'editorial',
                'default_music' => '/assets/client/audio/until-i-found-you.mp3',
                'default_duration_ms' => self::DEFAULT_SLIDE_DURATION_MS,
                'theme_config' => [
                    'accent_color' => '#3D5341',
                    'bg_color' => '#3D5341',
                    'particle_style' => 'celebration',
                    'show_letterbox' => false,
                    'film_grain' => false,
                ],
            ],
        ];
    }

    /**
     * Danh sách nhạc nền cục bộ 100% có sẵn trong hệ thống Mây Hẹn.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public function getBuiltInMusicTracks(?Invitation $invitation = null): array
    {
        $tracks = [];

        $invitationMusic = trim((string) ($invitation?->wedding?->music_url ?? ''));
        if ($invitationMusic !== '') {
            $tracks[] = [
                'label' => 'Nhạc nền của thiệp cưới hiện tại',
                'url' => $invitationMusic,
            ];
        }

        return array_merge($tracks, [
            ['label' => 'Beautiful In White — Piano & Strings', 'url' => '/assets/client/audio/beautiful-in-white.mp3'],
            ['label' => 'A Thousand Years — Romantic', 'url' => '/assets/client/audio/a-thousand-years.mp3'],
            ['label' => 'Until I Found You — Warm Acoustic', 'url' => '/assets/client/audio/until-i-found-you.mp3'],
            ['label' => 'Golden Hour — Cinematic', 'url' => '/assets/client/audio/golden-hour.mp3'],
            ['label' => 'Canon In D — Classical Wedding', 'url' => '/assets/client/audio/canon-in-d.mp3'],
            ['label' => 'Marry Me — Gentle Ballad', 'url' => '/assets/client/audio/marry-me.mp3'],
            ['label' => 'River Flows In You — Piano Solo', 'url' => '/assets/client/audio/river-flows-in-you.mp3'],
            ['label' => 'Can\'t Help Falling In Love', 'url' => '/assets/client/audio/cant-help-falling-in-love.mp3'],
        ]);
    }

    /**
     * Lấy hoặc khởi tạo tự động bản Slide Trình Chiếu 15 phân cảnh từ dữ liệu thiệp cưới.
     */
    public function getOrCreateForInvitation(Invitation $invitation, ?int $userId = null): WeddingSlideshow
    {
        $existing = $invitation->slideshow;
        if ($existing) {
            $templates = $this->getTemplates();
            $slides = is_array($existing->slides_json) ? $existing->slides_json : [];
            $hasCinemaScenes = ! empty($slides) && isset($slides[0]['scene_type']);
            $validKey = array_key_exists($existing->template_key, $templates);
            if (! $hasCinemaScenes || ! $validKey) {
                $targetKey = $validKey ? $existing->template_key : 'dinh-menh-co-em';
                $existing->update([
                    'template_key' => $targetKey,
                    'transition_style' => 'editorial',
                    'theme_config' => $templates[$targetKey]['theme_config'],
                    'slides_json' => $this->buildDefaultSlidesForInvitation($invitation, $targetKey),
                ]);

                return $existing->fresh();
            }

            // Tự động bật hiệu ứng cánh hoa / bokeh / ánh sao cho các bản lưu cũ của Đến Khi Bạc Đầu & Xanh Rừng
            $cfg = is_array($existing->theme_config) ? $existing->theme_config : [];
            if (($cfg['particle_style'] ?? '') === 'none' && empty($cfg['user_disabled_particles'])) {
                $cfg['particle_style'] = 'celebration';
                $existing->update(['theme_config' => $cfg]);

                return $existing->fresh();
            }

            return $existing;
        }

        $tpl = $this->getTemplates()['dinh-menh-co-em'];
        $wedding = $invitation->wedding;
        $groomName = trim((string) ($wedding?->groom_name ?: 'Chú Rể'));
        $brideName = trim((string) ($wedding?->bride_name ?: 'Cô Dâu'));

        $musicUrl = trim((string) ($wedding?->music_url ?? ''));
        if ($musicUrl === '') {
            $musicUrl = $tpl['default_music'];
        }

        return WeddingSlideshow::create([
            'invitation_id' => $invitation->id,
            'user_id' => $userId ?? $invitation->owner_user_id ?? $wedding?->user_id,
            'template_key' => 'dinh-menh-co-em',
            'title' => "Định Mệnh Có Em — {$groomName} & {$brideName}",
            'is_published' => true,
            'music_url' => $musicUrl,
            'music_volume' => 75,
            'loop_mode' => true,
            'slide_duration_ms' => self::DEFAULT_SLIDE_DURATION_MS,
            'transition_style' => 'editorial',
            'theme_config' => $tpl['theme_config'],
            'slides_json' => $this->buildDefaultSlidesForInvitation($invitation, 'dinh-menh-co-em'),
        ]);
    }

    /**
     * Trích xuất toàn bộ ảnh hợp lệ đang có trong thiệp cưới.
     *
     * @return array<int, string>
     */
    public function extractInvitationPhotos(Invitation $invitation): array
    {
        $photos = [];
        $wedding = $invitation->wedding;

        $addPhoto = function (?string $url) use (&$photos): void {
            $clean = trim((string) $url);
            if ($clean === '') {
                return;
            }
            if (! str_starts_with($clean, '/') && ! str_starts_with($clean, 'http://') && ! str_starts_with($clean, 'https://')) {
                return;
            }
            if (! in_array($clean, $photos, true)) {
                $photos[] = $clean;
            }
        };

        $addPhoto($wedding?->cover_photo_url);

        $config = is_array($invitation->custom_config) ? $invitation->custom_config : [];
        $candidateKeys = [
            'cover_photo', 'hero_photo', 'main_photo', 'groom_photo', 'bride_photo',
            'couple_photo', 'story_photo', 'ending_photo', 'banner_photo',
        ];
        foreach ($candidateKeys as $key) {
            if (is_string($config[$key] ?? null)) {
                $addPhoto($config[$key]);
            }
        }

        $arrayKeys = ['album', 'gallery', 'photos', 'album_photos', 'gallery_photos', 'wedding_photos'];
        foreach ($arrayKeys as $arrKey) {
            $items = $config[$arrKey] ?? null;
            if (! is_array($items)) {
                continue;
            }
            foreach ($items as $item) {
                if (is_string($item)) {
                    $addPhoto($item);
                } elseif (is_array($item)) {
                    $addPhoto($item['url'] ?? $item['src'] ?? $item['photo_url'] ?? null);
                }
            }
        }

        if (is_array($wedding?->extra_data)) {
            foreach ($arrayKeys as $arrKey) {
                $items = $wedding->extra_data[$arrKey] ?? null;
                if (! is_array($items)) {
                    continue;
                }
                foreach ($items as $item) {
                    if (is_string($item)) {
                        $addPhoto($item);
                    } elseif (is_array($item)) {
                        $addPhoto($item['url'] ?? $item['src'] ?? null);
                    }
                }
            }
        }

        if ($invitation->template?->thumbnail_url) {
            $addPhoto($invitation->template->thumbnail_url);
        }

        if (empty($photos)) {
            $photos[] = '/assets/client/images/hero-default.webp';
        }

        $photos = array_slice($photos, 0, 24);

        return array_map(fn (string $url): string => $this->toOptimizedDataUri($url), $photos);
    }

    /**
     * Chuyển đổi ảnh nội bộ (/storage/..., /assets/...) sang data:image/webp;base64,...
     * nén nhẹ dung lượng (tối đa 1280px, chất lượng 78%) giúp giảm tải lưu trữ và hiển thị tức thì.
     */
    public function toOptimizedDataUri(string $url, int $maxDimension = 1280, int $quality = 78): string
    {
        $clean = trim($url);
        if ($clean === '') {
            return '';
        }

        if ($this->isSafeRasterDataUri($clean)) {
            return $clean;
        }

        if (isset($this->dataUriCache[$clean])) {
            return $this->dataUriCache[$clean];
        }

        $localPath = $this->resolveLocalImagePath($clean);
        if ($localPath === null || ! is_file($localPath) || ! is_readable($localPath)) {
            return $clean;
        }

        $raw = @file_get_contents($localPath);
        if ($raw === false || $raw === '') {
            return $clean;
        }

        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($raw);
            if ($src !== false) {
                $origW = imagesx($src);
                $origH = imagesy($src);

                if ($origW > 0 && $origH > 0) {
                    $scale = min(1.0, $maxDimension / max($origW, $origH));
                    $targetW = max(1, (int) round($origW * $scale));
                    $targetH = max(1, (int) round($origH * $scale));

                    $dst = imagecreatetruecolor($targetW, $targetH);
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
                    imagedestroy($src);

                    ob_start();
                    $mime = 'image/jpeg';
                    if (function_exists('imagewebp')) {
                        imagewebp($dst, null, $quality);
                        $mime = 'image/webp';
                    } else {
                        imagejpeg($dst, null, $quality);
                    }
                    $encoded = (string) ob_get_clean();
                    imagedestroy($dst);

                    if ($encoded !== '') {
                        $dataUri = 'data:'.$mime.';base64,'.base64_encode($encoded);
                        if (strlen($dataUri) <= 450000) {
                            return $this->dataUriCache[$clean] = $dataUri;
                        }
                    }
                } else {
                    imagedestroy($src);
                }
            }
        }

        // Fallback nếu GD không đọc được định dạng (nhưng file vẫn nhỏ gọn)
        $ext = strtolower(pathinfo($localPath, PATHINFO_EXTENSION));
        $mimeMap = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        if (isset($mimeMap[$ext]) && strlen($raw) <= 320000) {
            $dataUri = 'data:'.$mimeMap[$ext].';base64,'.base64_encode($raw);

            return $this->dataUriCache[$clean] = $dataUri;
        }

        return $clean;
    }

    protected function resolveLocalImagePath(string $url): ?string
    {
        $path = $url;
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            $parsedPath = parse_url($url, PHP_URL_PATH);
            $path = is_string($parsedPath) ? $parsedPath : '';
        }

        if (! str_starts_with($path, '/') || str_contains($path, '..')) {
            return null;
        }

        $relative = ltrim($path, '/');
        if (! str_starts_with($relative, 'assets/') && ! str_starts_with($relative, 'storage/')) {
            return null;
        }

        $publicFull = public_path($relative);
        if (is_file($publicFull)) {
            return $publicFull;
        }

        if (str_starts_with($relative, 'storage/')) {
            $storageFull = storage_path('app/public/'.substr($relative, strlen('storage/')));
            if (is_file($storageFull)) {
                return $storageFull;
            }
        }

        return null;
    }

    protected function isSafeRasterDataUri(string $value): bool
    {
        if (strlen($value) > 450000) {
            return false;
        }

        return (bool) preg_match('/^data:image\/(webp|jpeg|jpg|png);base64,[A-Za-z0-9+\/=]+$/', $value);
    }

    /**
     * 15 phân cảnh biên đạo trung thực theo Storyboard video tham chiếu ocdmupze8bs ("Định Mệnh Có Em").
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildDefaultSlidesForInvitation(Invitation $invitation, string $templateKey = 'dinh-menh-co-em'): array
    {
        if ($templateKey === 'den-khi-bac-dau') {
            return $this->buildDenKhiBacDauSlides($invitation);
        }
        if ($templateKey === 'sage-dinh-menh') {
            return $this->buildSageDinhMenhSlides($invitation);
        }

        $wedding = $invitation->wedding;
        $groomName = trim((string) ($wedding?->groom_name ?: 'Minh Duy'));
        $brideName = trim((string) ($wedding?->bride_name ?: 'Thu Thảo'));
        $story = trim((string) ($wedding?->story ?? ''));

        $dateSlash = '01/05/2026';
        $dateDot = '01.05.2026';
        if ($wedding?->wedding_date) {
            $c = Carbon::parse($wedding->wedding_date);
            $dateSlash = $c->format('d/m/Y');
            $dateDot = $c->format('d.m.Y');
        }

        $photos = $this->extractInvitationPhotos($invitation);
        $p = fn (int $idx): string => $photos[$idx % count($photos)];

        $storyBody = $story !== ''
            ? Str::limit($story, 220)
            : "Chúng mình đã từng là hai người xa lạ,\nđi trên hai hành trình khác nhau.\nCho đến một ngày, chúng mình gặp nhau\nvà từ đó, câu chuyện mang tên \"Chúng ta\" bắt đầu.";

        $mkScene = fn (
            string $id,
            string $sceneType,
            string $label,
            int $durationMs,
            string $eyebrow,
            string $title,
            string $subtitle,
            string $body,
            string $dateText,
            array $scenePhotos,
            int $photoCount = 1
        ): array => [
            'id' => $id,
            'scene_type' => $sceneType,
            'label' => $label,
            'enabled' => true,
            'duration_ms' => self::DEFAULT_SLIDE_DURATION_MS,
            'eyebrow' => $eyebrow,
            'title' => $title,
            'subtitle' => $subtitle,
            'body' => $body,
            'date_text' => $dateText,
            'photo_count' => $photoCount,
            'photo_url' => $scenePhotos[0] ?? $p(0),
            'photo_url_2' => $scenePhotos[1] ?? '',
            'photo_url_3' => $scenePhotos[2] ?? '',
            'photo_url_4' => $scenePhotos[3] ?? '',
            'photo_focus_x' => 50,
            'photo_focus_y' => 52,
            'photo2_focus_x' => 50,
            'photo2_focus_y' => 52,
            'photo3_focus_x' => 50,
            'photo3_focus_y' => 52,
            'photo4_focus_x' => 50,
            'photo4_focus_y' => 52,
        ];

        return [
            $mkScene(
                'scene-01',
                'intro_split',
                '01. Mở màn Song Hỷ & Tên cặp đôi',
                11000,
                'NGÀY CHUNG ĐÔI',
                $groomName,
                $brideName,
                '',
                $dateSlash,
                [$p(0)],
                1
            ),
            $mkScene(
                'scene-02',
                'greeting_left_photo',
                '02. Lời chào mở đầu',
                11000,
                '',
                'Lời chào',
                '',
                "Chúng con xin gửi lời chào và lời cảm ơn chân thành đến gia đình cùng những người thân yêu đã hiện diện trong ngày đặc biệt này.\n\nXin mời mọi người cùng chúng con nhìn lại hành trình yêu thương, trước khi một chương mới chính thức bắt đầu.",
                $dateSlash,
                [$p(1)],
                1
            ),
            $mkScene(
                'scene-03',
                'story_right_framed',
                '03. Câu chuyện (Khung vàng bên phải)',
                12000,
                '',
                'Câu chuyện',
                '',
                $storyBody,
                '',
                [$p(2)],
                1
            ),
            $mkScene(
                'scene-04',
                'home_left_photo',
                '04. Một nhà (Ảnh đứng bên trái)',
                12000,
                '',
                'Một nhà',
                '',
                "Chúng mình đã từng đi qua những tháng năm của riêng mình, để rồi gặp nhau, thương nhau và chọn ở lại.\n\nHôm nay, hai hành trình cùng chung một lối, hai trái tim cùng gọi một nơi là nhà.",
                '',
                [$p(3)],
                1
            ),
            $mkScene(
                'scene-05',
                'promise_fullbleed',
                '05. Lời hứa (Toàn khung & thẻ kính)',
                11000,
                '',
                'Lời hứa',
                '',
                "Không hứa một đời thênh thang ngày đẹp trời.\nChỉ hứa qua bao nhiêu mùa nắng mưa, chúng mình vẫn giữ chặt tay nhau.",
                '',
                [$p(4)],
                1
            ),
            $mkScene(
                'scene-06',
                'memories_duo_box',
                '06. Kỷ niệm đôi ta (2 ảnh khung vàng)',
                11000,
                '',
                "Kỷ niệm\nđôi ta",
                '',
                '',
                '',
                [$p(5), $p(6)],
                2
            ),
            $mkScene(
                'scene-07',
                'vinyl_record',
                '07. Bản nhạc tình yêu (Đĩa than Vinyl)',
                12000,
                'NGÀY CHUNG ĐÔI • THƯƠNG NHAU TRỌN ĐỜI',
                "Bản nhạc\ntình yêu",
                '',
                '',
                $dateDot,
                [$p(7)],
                1
            ),
            $mkScene(
                'scene-08',
                'gratitude_left_framed',
                '08. Lời tri ân ba mẹ',
                12000,
                '',
                'Lời tri ân',
                '',
                "Cảm ơn ba mẹ đã cho chúng con một mái nhà để lớn lên, dạy chúng con biết yêu thương để hôm nay có thể tự xây nên một mái ấm.\n\nDẫu mai này đi qua bao nhiêu chặng đường, gia đình vẫn luôn là nơi chúng con muốn trở về.",
                '',
                [$p(0)],
                1
            ),
            $mkScene(
                'scene-09',
                'duo_rings_asymmetric',
                '09. Từ nay có nhau (2 ảnh & Nhẫn cưới)',
                11000,
                '',
                'Từ nay có nhau',
                '',
                '',
                '',
                [$p(8), $p(9)],
                2
            ),
            $mkScene(
                'scene-10',
                'triptych_row',
                '10. Đến khi bạc đầu (Hàng ngang 3 ảnh)',
                11000,
                '',
                'Đến khi bạc đầu',
                '',
                '',
                '',
                [$p(1), $p(2), $p(3)],
                3
            ),
            $mkScene(
                'scene-11',
                'staggered_triptych',
                '11. Thương nhau • Trọn một đời (3 ảnh lệch tầng)',
                12000,
                '',
                'Thương nhau',
                'Trọn một đời',
                '',
                '',
                [$p(4), $p(5), $p(6)],
                3
            ),
            $mkScene(
                'scene-12',
                'editorial_duotone',
                '12. Thanh xuân (Bố cục Trắng & Xanh xô thơm)',
                12000,
                '',
                '',
                '',
                "Mai này khi thanh xuân đã ở lại phía sau,\nmong người anh nắm tay vẫn là em.",
                $dateDot,
                [$p(7), $p(8)],
                2
            ),
            $mkScene(
                'scene-13',
                'magazine_white_card',
                '13. Khung tạp chí trắng 3 ảnh',
                12000,
                "Wedding   •   {$brideName}   •   {$groomName}",
                '',
                '',
                "Thanh xuân này thật đẹp vì có em, và những năm tháng về sau,\nanh vẫn mong người bên cạnh mình là em.",
                $dateDot,
                [$p(9), $p(10), $p(11)],
                3
            ),
            $mkScene(
                'scene-14',
                'thanks_collage_4',
                '14. Lời cảm ơn (Cụm 4 ảnh kỷ niệm)',
                12000,
                '',
                'Lời cảm ơn',
                '',
                "Chúng con xin chân thành cảm ơn gia đình, người thân và bạn bè đã hiện diện, sẻ chia niềm vui và dành những lời chúc phúc tốt đẹp cho chúng con.\n\nSự hiện diện của mọi người là món quà quý giá trong ngày đặc biệt này.",
                '',
                [$p(1), $p(2), $p(3), $p(4)],
                4
            ),
            $mkScene(
                'scene-15',
                'finale_crest',
                '15. Màn kết Trọn đời yêu em',
                11000,
                '',
                'Trọn đời',
                'yêu em',
                "{$groomName} & {$brideName}",
                $dateSlash,
                [$p(0)],
                1
            ),
        ];
    }

    /**
     * 24 phân cảnh biên đạo theo Master Prompt video tham chiếu aXjH6s-9eno ("Đến Khi Bạc Đầu" — 3:44.9).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildDenKhiBacDauSlides(Invitation $invitation): array
    {
        $wedding = $invitation->wedding;
        $groomName = trim((string) ($wedding?->groom_name ?: 'Minh Quân'));
        $brideName = trim((string) ($wedding?->bride_name ?: 'Ngọc Anh'));
        $story = trim((string) ($wedding?->story ?? ''));

        $carbon = $wedding?->wedding_date ? Carbon::parse($wedding->wedding_date) : now()->addMonths(2);
        $weekdayMap = [
            0 => 'Chủ Nhật', 1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư',
            4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy',
        ];
        $weekday = $weekdayMap[$carbon->dayOfWeek] ?? 'Chủ Nhật';
        $day = $carbon->format('d');
        $month = $carbon->format('m');
        $yearFull = $carbon->format('Y');
        $yearShort = $carbon->format('y');
        $startYear = (string) max(2016, ((int) $yearFull) - 4);
        $dateFull = "{$day} . {$month} . {$yearFull}";
        $dateSlash = "{$day}/{$month}/{$yearFull}";
        $monthYear = "{$month} . {$yearFull}";

        $photos = $this->extractInvitationPhotos($invitation);
        $p = fn (int $idx): string => $photos[$idx % count($photos)];

        $mk = fn (
            string $id,
            string $sceneType,
            string $label,
            int $durationMs,
            string $eyebrow,
            string $title,
            string $subtitle,
            string $body,
            string $dateText,
            array $scenePhotos,
            int $photoCount = 1
        ): array => [
            'id' => $id,
            'scene_type' => $sceneType,
            'label' => $label,
            'enabled' => true,
            'duration_ms' => self::DEFAULT_SLIDE_DURATION_MS,
            'eyebrow' => $eyebrow,
            'title' => $title,
            'subtitle' => $subtitle,
            'body' => $body,
            'date_text' => $dateText,
            'photo_count' => $photoCount,
            'photo_url' => $scenePhotos[0] ?? $p(0),
            'photo_url_2' => $scenePhotos[1] ?? '',
            'photo_url_3' => $scenePhotos[2] ?? '',
            'photo_url_4' => $scenePhotos[3] ?? '',
            'photo_url_5' => $scenePhotos[4] ?? '',
            'photo_url_6' => $scenePhotos[5] ?? '',
            'photo_focus_x' => 50,
            'photo_focus_y' => 45,
            'photo2_focus_x' => 50,
            'photo2_focus_y' => 45,
            'photo3_focus_x' => 50,
            'photo3_focus_y' => 45,
            'photo4_focus_x' => 50,
            'photo4_focus_y' => 45,
            'photo5_focus_x' => 50,
            'photo5_focus_y' => 45,
            'photo6_focus_x' => 50,
            'photo6_focus_y' => 45,
        ];

        $storyLine = $story !== ''
            ? Str::limit($story, 170)
            : 'Từ những lần tình cờ lướt qua nhau giữa phố đông, đến ngày hai trái tim chọn ở lại cùng một nhịp đập.';

        return [
            $mk('dkbd-01', 'dkbd_01_happy_wedding', '01. Happy Wedding & Song Hỷ', 9000, 'HAPPY WEDDING', $groomName, $brideName, '', $dateFull, [$p(0)], 1),
            $mk('dkbd-02', 'dkbd_02_groom', '02. Giới thiệu Chú Rể', 10000, 'Chú rể', $groomName, 'NGƯỜI BẠN ĐỜI VỮNG CHÃI', "Ấm áp, chân thành và luôn là điểm tựa bình yên trong mọi khoảnh khắc.\n\nHôm nay, anh chính thức nắm tay người thương bước sang chương mới của cuộc đời.", 'Forever Yours', [$p(1)], 1),
            $mk('dkbd-03', 'dkbd_03_bride', '03. Giới thiệu Cô Dâu', 9000, 'Cô dâu', $brideName, 'NÀNG THƠ CỦA MÙA HẠNH PHÚC', "Dịu dàng, rạng rỡ và mang theo nụ cười làm bừng sáng những ngày bình thường nhất.\n\nTừ hôm nay, em là nhà, là bình yên và là điều đẹp đẽ nhất anh nâng niu.", 'Always With You', [$p(2)], 1),
            $mk('dkbd-04', 'dkbd_04_time_stamp', '04. Thời gian & Khung tem thư', 9000, $weekday, 'Thời gian', $dateSlash, "11:00 — Trân trọng đón tiếp\n".($wedding?->venue_name ?: 'Trung Tâm Tiệc Cưới & Hội Nghị'), $dateFull, [$p(3)], 1),
            $mk('dkbd-05', 'dkbd_05_wedding_date', '05. Ngày cưới & Hòa nền kem', 8500, $groomName, $dateFull, $brideName, 'Một ngày thật đẹp để hai trái tim chính thức chung một mái nhà, viết tiếp câu chuyện trăm năm.', $dateFull, [$p(4)], 1),
            $mk('dkbd-06', 'dkbd_06_meeting', '06. Gặp gỡ (Collage 4 ảnh)', 10000, 'Written With Care', 'Gặp gỡ', '', 'Giữa muôn vạn người qua lại, khoảnh khắc ánh mắt chạm nhau đã lặng lẽ mở ra cả một hành trình thương nhớ.', '', [$p(5), $p(6), $p(7), $p(8)], 4),
            $mk('dkbd-07', 'dkbd_07_love_story', '07. Chuyện tình (3 ảnh tạp chí)', 9000, 'A Story Worth Telling', 'Chuyện tình', '', $storyLine, '', [$p(1), $p(2), $p(3)], 3),
            $mk('dkbd-08', 'dkbd_08_youth', '08. Thanh xuân (3 ảnh & nét vẽ)', 10000, "Side by Side\nThrough Every Season", 'Thanh xuân', '', 'Cảm ơn vì đã cùng nhau đi qua những năm tháng rực rỡ nhất, biến từng ngày bình dị thành kỷ niệm không quên.', '', [$p(4), $p(5), $p(6)], 3),
            $mk('dkbd-09', 'dkbd_09_family', '09. Gia đình (Thiệp lưới 2×2)', 9000, 'Filled With Happiness', 'Gia đình', '', "Nơi mọi yêu thương bắt đầu và cũng là điểm tựa vững vàng nhất.\nHôm nay, hai gia đình cùng chung một niềm vui trọn vẹn.", '', [$p(0), $p(7), $p(8), $p(9), $p(10)], 5),
            $mk('dkbd-10', 'dkbd_10_journey', '10. Hành trình (Song Hỷ & 2 ảnh ngang)', 10000, '', 'Hành trình', '', 'Từng bước đi nhỏ bé bên nhau đã ghép nên con đường rộng lớn dẫn tới ngày hôm nay.', '', [$p(1), $p(2)], 2),
            $mk('dkbd-11', 'dkbd_11_beginning', '11. KHỞI ĐẦU (Chữ lớn sau cặp đôi)', 10000, 'CHUYỆN CỦA CHÚNG MÌNH BẮT ĐẦU TỪ NGÀY ẤY', 'KHỞI ĐẦU', '', '', $monthYear, [$p(3)], 1),
            $mk('dkbd-12', 'dkbd_12_together_day', '12. NGÀY MÌNH CÓ NHAU (3 ảnh)', 9000, '', "NGÀY MÌNH\nCÓ NHAU", '', 'Khoảnh khắc trao nhau ánh nhìn dịu dàng và lời hẹn ước bền lâu trước sự chứng kiến của gia đình hai bên.', '', [$p(4), $p(5), $p(6)], 3),
            $mk('dkbd-13', 'dkbd_13_promise', '13. Hẹn ước (Tạp chí sáng 3 ảnh)', 9000, '', 'Hẹn ước', '', "Lễ đính hôn ấm áp dưới ánh nắng nhẹ.\nLời hẹn của hai người nay có thêm phúc lành từ hai bên gia đình.", '', [$p(7), $p(8), $p(9)], 3),
            $mk('dkbd-14', 'dkbd_14_curved_wall', '14. Lời hẹn hai gia đình (Dải 3 ảnh cong)', 10000, "Chúng mình đã đi qua những ngày yêu để đến hôm nay,\nkhi lời hẹn của hai người trở thành niềm vui của hai gia đình.", '', '', "Một lễ thành ước, một lời chúc phúc,\nmột hành trình trăm năm từ đây bắt đầu.", '', [$p(0), $p(1), $p(2)], 3),
            $mk('dkbd-15', 'dkbd_15_couple_day', '15. Ngày chung đôi (Toàn màn hình)', 8500, $dateFull, 'Ngày chung đôi', '', '', $dateFull, [$p(3)], 1),
            $mk('dkbd-16', 'dkbd_16_three_digits', '16. Ba cột ngày cưới (Ngày / Tháng / Năm)', 10000, $day, $month, $yearShort, '', $dateFull, [$p(4), $p(5), $p(6)], 3),
            $mk('dkbd-17', 'dkbd_17_peace', '17. Bình yên (Bóng lá cây & 3 ảnh)', 10000, '', 'Bình yên', '', 'Bình yên không phải nơi không có gió, mà là khi trở về luôn có một người mỉm cười chờ ta.', '', [$p(7), $p(8), $p(9)], 3),
            $mk('dkbd-18', 'dkbd_18_sincerity', '18. Chân thành (Bóng cửa sổ & 4 ảnh)', 10000, '', 'Chân Thành', '', 'Tình yêu đẹp nhất không phải là hoàn hảo, mà là luôn chân thành với nhau qua từng ngày tháng.', '', [$p(0), $p(1), $p(2), $p(3)], 4),
            $mk('dkbd-19', 'dkbd_19_bond', '19. Gắn kết (Studio toàn thân & 2 ảnh)', 9000, '', 'Gắn Kết', '', 'Chẳng cần lời hoa mỹ, chỉ cần mỗi sáng thức dậy và mỗi chiều trở về, chúng mình vẫn chọn ở bên nhau.', '', [$p(4), $p(5), $p(6)], 3),
            $mk('dkbd-20', 'dkbd_20_story_grid', '20. Câu chuyện tình yêu (6 ảnh & mốc năm)', 9000, $startYear, 'Câu chuyện tình yêu', $yearFull, '', '', [$p(0), $p(1), $p(2), $p(3), $p(4), $p(5)], 6),
            $mk('dkbd-21', 'dkbd_21_forever_begins', '21. And So, Our Forever Begins (3 lớp)', 10000, '', 'And So, Our Forever Begins', '', '', '', [$p(6), $p(7), $p(8)], 3),
            $mk('dkbd-22', 'dkbd_22_love_laughter', '22. Love, Laughter (Ảnh lớn & cột 3 ảnh)', 9000, '', 'Love, laughter, happily ever after', '', '', '', [$p(9), $p(0), $p(1), $p(2)], 4),
            $mk('dkbd-23', 'dkbd_23_filmstrip', '23. Những ngày có nhau (Filmstrip 5 ảnh)', 9000, '', 'Những Ngày Có Nhau', '', "24 giờ một ngày, 365 ngày một năm\nVà một đời để thương nhau.", '', [$p(3), $p(4), $p(5), $p(6), $p(7)], 5),
            $mk('dkbd-24', 'dkbd_24_thank_you', '24. Xin cảm ơn (Gradient Burgundy)', 10000, '', 'Xin Cảm Ơn', '', 'Chúng con biết ơn vì trên hành trình bắt đầu một mái ấm mới, luôn có gia đình ở phía sau yêu thương, chứng kiến và chúc phúc. Cảm ơn mọi người đã cùng chúng con làm nên một ngày thật trọn vẹn.', '', [$p(8)], 1),
        ];
    }

    /**
     * 16 phân cảnh mẫu Sage Green Wedding Editorial — "Xanh Rừng • Định Mệnh" (3:20).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildSageDinhMenhSlides(Invitation $invitation): array
    {
        $wedding = $invitation->wedding;
        $groomName = trim((string) ($wedding?->groom_name ?: 'Minh Quân'));
        $brideName = trim((string) ($wedding?->bride_name ?: 'Ngọc Anh'));
        $story = trim((string) ($wedding?->story ?? ''));

        $carbon = $wedding?->wedding_date ? Carbon::parse($wedding->wedding_date) : now()->addMonths(2);
        $day = $carbon->format('d');
        $month = $carbon->format('m');
        $yearFull = $carbon->format('Y');
        $yearShort = $carbon->format('y');
        $dateSpaced = "{$day} . {$month} . {$yearFull}";

        $photos = $this->extractInvitationPhotos($invitation);
        $p = fn (int $idx): string => $photos[$idx % count($photos)];

        $mk = fn (
            string $id,
            string $sceneType,
            string $label,
            int $durationMs,
            string $eyebrow,
            string $title,
            string $subtitle,
            string $body,
            string $dateText,
            array $scenePhotos,
            int $photoCount = 1
        ): array => [
            'id' => $id,
            'scene_type' => $sceneType,
            'label' => $label,
            'enabled' => true,
            'duration_ms' => self::DEFAULT_SLIDE_DURATION_MS,
            'eyebrow' => $eyebrow,
            'title' => $title,
            'subtitle' => $subtitle,
            'body' => $body,
            'date_text' => $dateText,
            'photo_count' => $photoCount,
            'photo_url' => $scenePhotos[0] ?? $p(0),
            'photo_url_2' => $scenePhotos[1] ?? '',
            'photo_url_3' => $scenePhotos[2] ?? '',
            'photo_url_4' => $scenePhotos[3] ?? '',
            'photo_url_5' => '',
            'photo_url_6' => '',
            'photo_focus_x' => 50,
            'photo_focus_y' => 45,
            'photo2_focus_x' => 50,
            'photo2_focus_y' => 45,
            'photo3_focus_x' => 50,
            'photo3_focus_y' => 45,
            'photo4_focus_x' => 50,
            'photo4_focus_y' => 45,
            'photo5_focus_x' => 50,
            'photo5_focus_y' => 45,
            'photo6_focus_x' => 50,
            'photo6_focus_y' => 45,
        ];

        $destinyBody = $story !== ''
            ? Str::limit($story, 210)
            : 'Anh từng nghĩ những cuộc gặp gỡ đều là tình cờ, cho đến ngày gặp em. Khi ấy anh mới hiểu, có những người xuất hiện trong đời là để ở lại.';

        return [
            $mk('sg-01', 'sg_01_song_hy', '01. Song Hỷ xanh & Ngày chung đôi', 13000, 'Ngày chung đôi', $brideName, $groomName, '', $dateSpaced, [$p(0)], 1),
            $mk('sg-02', 'sg_02_polaroid', '02. Chúng ta cùng nhau già đi (Polaroid)', 12000, '', 'Chúng ta cùng nhau già đi', '', '', '', [$p(1), $p(2)], 2),
            $mk('sg-03', 'sg_03_full_walk', '03. Thương nhau trọn một đời', 12000, 'THƯƠNG NHAU', 'TRỌN MỘT ĐỜI', 'Wedding', '', '', [$p(3)], 1),
            $mk('sg-04', 'sg_04_split_triptych', '04. Khoảnh khắc của chúng ta (3 ảnh dọc)', 13000, '', 'Khoảnh khắc của chúng ta', '', '', '', [$p(4), $p(5), $p(6)], 3),
            $mk('sg-05', 'sg_05_grid_4', '05. Những ngày có nhau (Lưới 2×2)', 12500, '', "Những ngày\ncó nhau", '', 'Những điều tuyệt vời nhất thường không thể chạm tới, ngoại trừ trái tim anh chạm vào em. Hãy giữ chặt tay anh, chúng ta sẽ cùng nhau vượt qua mọi thử thách.', '', [$p(7), $p(8), $p(9), $p(10)], 4),
            $mk('sg-06', 'sg_06_album_date', '06. Ngày mình thành đôi (Album 3 chữ số)', 12500, "{$day}|{$month}|{$yearShort}", "Ngày mình\nthành đôi", '', '', $dateSpaced, [$p(0), $p(1), $p(2)], 3),
            $mk('sg-07', 'sg_07_destiny', '07. Định mệnh có em', 12500, '', "Định mệnh\ncó em", '', $destinyBody, '', [$p(3)], 1),
            $mk('sg-08', 'sg_08_future', '08. Dù tương lai có ra sao', 12500, '', '', '', "Dù tương lai có ra sao, anh vẫn tự hào vì\nđã từng có em trong đời", '', [$p(4), $p(5)], 2),
            $mk('sg-09', 'sg_09_bloom_album', '09. Hoa nở cho một lời hẹn ước (Khung trắng)', 12500, '', '', '', "Ngày hôm nay, hoa nở cho một lời hẹn ước,\nvà chúng ta bước về phía nhau để bắt đầu câu chuyện của một đời.", '', [$p(6), $p(7), $p(8)], 3),
            $mk('sg-10', 'sg_10_our_day', '10. Ngày chúng mình', 12500, '', 'Ngày chúng mình', '', 'Ngày hôm nay trở nên trọn vẹn, không chỉ vì chúng con có nhau, mà còn vì có những người thương yêu cùng hiện diện và chúc phúc.', '', [$p(9)], 1),
            $mk('sg-11', 'sg_11_today_gradient', '11. Ngày hôm nay (Gradient Kem – Sage)', 12500, '', 'Ngày hôm nay', '', 'Từ hai cuộc đời riêng, hôm nay chúng ta cùng chung một mái nhà, một hành trình và một tương lai.', '', [$p(10)], 1),
            $mk('sg-12', 'sg_12_lifetime', '12. Một đời bên nhau (2 ảnh studio lớn)', 12500, '', 'Một đời bên nhau', '', 'Từ hôm nay, mình cùng chung một mái nhà, chung những tháng năm và chung cả những ước mơ. Chỉ mong sau tất cả, chúng ta vẫn là người nắm tay nhau đến cuối con đường.', '', [$p(0), $p(1)], 2),
            $mk('sg-13', 'sg_13_happy_day', '13. Ngày hạnh phúc (2 ảnh dọc sát mép)', 13000, '', 'Ngày hạnh phúc', '', 'Ngày hôm nay sẽ trở thành một trong những ký ức đẹp nhất của chúng ta. Ngày hai người cùng nắm tay, cùng chung một mái nhà và bắt đầu những tháng năm có nhau.', '', [$p(2), $p(3)], 2),
            $mk('sg-14', 'sg_14_parents_polaroid', '14. Lời cảm ơn ba mẹ (Polaroid kẹp giấy)', 12000, '', 'Lời cảm ơn ba mẹ', '', 'Cảm ơn ba mẹ đã yêu thương, chở che và nuôi chúng con khôn lớn. Hôm nay chúng con có thể nắm tay nhau bước vào một hành trình mới, là bởi phía sau luôn có tình yêu và sự hy sinh của ba mẹ.', '', [$p(4), $p(5)], 2),
            $mk('sg-15', 'sg_15_guests_doves', '15. Lời cảm ơn khách mời (Chim bồ câu)', 12500, '', '', '', 'Chúng con xin chân thành cảm ơn ông bà, cô dì, chú bác, anh chị em, bạn bè và những người thân yêu đã dành thời gian đến chung vui và chúc phúc. Sự hiện diện của mọi người chính là món quà quý giá, giúp ngày vui của chúng con thêm trọn vẹn và đáng nhớ.', '', [$p(6), $p(7)], 2),
            $mk('sg-16', 'sg_16_ending_gradient', '16. Cảm ơn vì đã đến bên nhau', 12500, 'Ngày chung đôi', $brideName, $groomName, "Cảm ơn vì đã đến\nbên nhau", $dateSpaced, [$p(8)], 1),
        ];
    }

    /**
     * Lọc an toàn dữ liệu 15 phân cảnh khi người dùng chỉnh sửa nội dung / ảnh / căn ảnh.
     *
     * @param  array<int, mixed>  $rawSlides
     * @return array<int, array<string, mixed>>
     */
    public function sanitizeSlides(array $rawSlides): array
    {
        $allowedSceneTypes = [
            'intro_split',
            'greeting_left_photo',
            'story_right_framed',
            'home_left_photo',
            'promise_fullbleed',
            'memories_duo_box',
            'vinyl_record',
            'gratitude_left_framed',
            'duo_rings_asymmetric',
            'triptych_row',
            'staggered_triptych',
            'editorial_duotone',
            'magazine_white_card',
            'thanks_collage_4',
            'finale_crest',
            'dkbd_01_happy_wedding',
            'dkbd_02_groom',
            'dkbd_03_bride',
            'dkbd_04_time_stamp',
            'dkbd_05_wedding_date',
            'dkbd_06_meeting',
            'dkbd_07_love_story',
            'dkbd_08_youth',
            'dkbd_09_family',
            'dkbd_10_journey',
            'dkbd_11_beginning',
            'dkbd_12_together_day',
            'dkbd_13_promise',
            'dkbd_14_curved_wall',
            'dkbd_15_couple_day',
            'dkbd_16_three_digits',
            'dkbd_17_peace',
            'dkbd_18_sincerity',
            'dkbd_19_bond',
            'dkbd_20_story_grid',
            'dkbd_21_forever_begins',
            'dkbd_22_love_laughter',
            'dkbd_23_filmstrip',
            'dkbd_24_thank_you',
            'sg_01_song_hy',
            'sg_02_polaroid',
            'sg_03_full_walk',
            'sg_04_split_triptych',
            'sg_05_grid_4',
            'sg_06_album_date',
            'sg_07_destiny',
            'sg_08_future',
            'sg_09_bloom_album',
            'sg_10_our_day',
            'sg_11_today_gradient',
            'sg_12_lifetime',
            'sg_13_happy_day',
            'sg_14_parents_polaroid',
            'sg_15_guests_doves',
            'sg_16_ending_gradient',
        ];

        $sanitized = [];
        foreach (array_slice($rawSlides, 0, 30) as $index => $slide) {
            if (! is_array($slide)) {
                continue;
            }

            $sceneType = in_array($slide['scene_type'] ?? '', $allowedSceneTypes, true)
                ? $slide['scene_type']
                : 'intro_split';

            $clampFocus = fn (mixed $v, int $fallback): int => max(0, min(100, (int) ($v ?? $fallback)));

            $sanitized[] = [
                'id' => Str::slug((string) ($slide['id'] ?? 'scene-'.($index + 1))) ?: 'scene-'.($index + 1),
                'scene_type' => $sceneType,
                'label' => Str::limit(trim(strip_tags((string) ($slide['label'] ?? 'Cảnh '.($index + 1)))), 90, ''),
                'enabled' => (bool) ($slide['enabled'] ?? true),
                'duration_ms' => max(self::MIN_SLIDE_DURATION_MS, min(self::MAX_SLIDE_DURATION_MS, (int) ($slide['duration_ms'] ?? self::DEFAULT_SLIDE_DURATION_MS))),
                'eyebrow' => Str::limit(trim(strip_tags((string) ($slide['eyebrow'] ?? ''))), 180, ''),
                'title' => Str::limit(trim(strip_tags((string) ($slide['title'] ?? ''))), 160, ''),
                'subtitle' => Str::limit(trim(strip_tags((string) ($slide['subtitle'] ?? ''))), 160, ''),
                'body' => Str::limit(trim(strip_tags((string) ($slide['body'] ?? ''))), 500, ''),
                'date_text' => Str::limit(trim(strip_tags((string) ($slide['date_text'] ?? ''))), 100, ''),
                'photo_count' => max(1, min(6, (int) ($slide['photo_count'] ?? 1))),
                'photo_url' => $this->sanitizeMediaUrl((string) ($slide['photo_url'] ?? '')),
                'photo_url_2' => $this->sanitizeMediaUrl((string) ($slide['photo_url_2'] ?? '')),
                'photo_url_3' => $this->sanitizeMediaUrl((string) ($slide['photo_url_3'] ?? '')),
                'photo_url_4' => $this->sanitizeMediaUrl((string) ($slide['photo_url_4'] ?? '')),
                'photo_url_5' => $this->sanitizeMediaUrl((string) ($slide['photo_url_5'] ?? '')),
                'photo_url_6' => $this->sanitizeMediaUrl((string) ($slide['photo_url_6'] ?? '')),
                'photo_focus_x' => $clampFocus($slide['photo_focus_x'] ?? null, 50),
                'photo_focus_y' => $clampFocus($slide['photo_focus_y'] ?? null, 48),
                'photo2_focus_x' => $clampFocus($slide['photo2_focus_x'] ?? null, 50),
                'photo2_focus_y' => $clampFocus($slide['photo2_focus_y'] ?? null, 48),
                'photo3_focus_x' => $clampFocus($slide['photo3_focus_x'] ?? null, 50),
                'photo3_focus_y' => $clampFocus($slide['photo3_focus_y'] ?? null, 48),
                'photo4_focus_x' => $clampFocus($slide['photo4_focus_x'] ?? null, 50),
                'photo4_focus_y' => $clampFocus($slide['photo4_focus_y'] ?? null, 48),
                'photo5_focus_x' => $clampFocus($slide['photo5_focus_x'] ?? null, 50),
                'photo5_focus_y' => $clampFocus($slide['photo5_focus_y'] ?? null, 48),
                'photo6_focus_x' => $clampFocus($slide['photo6_focus_x'] ?? null, 50),
                'photo6_focus_y' => $clampFocus($slide['photo6_focus_y'] ?? null, 48),
            ];
        }

        return $sanitized;
    }

    public function sanitizeMediaUrl(string $url): string
    {
        $clean = trim($url);
        if ($clean === '') {
            return '';
        }
        if ($this->isSafeRasterDataUri($clean)) {
            return $clean;
        }
        if (str_starts_with($clean, '/') && ! str_starts_with($clean, '//')) {
            $converted = $this->toOptimizedDataUri($clean);

            return $this->isSafeRasterDataUri($converted) ? $converted : Str::limit($clean, 500, '');
        }
        if (filter_var($clean, FILTER_VALIDATE_URL) && (str_starts_with($clean, 'https://') || str_starts_with($clean, 'http://'))) {
            $converted = $this->toOptimizedDataUri($clean);

            return $this->isSafeRasterDataUri($converted) ? $converted : Str::limit($clean, 500, '');
        }

        return '';
    }
}
