<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\WeddingSlideshow;
use Carbon\Carbon;
use Illuminate\Support\Str;

class WeddingSlideshowService
{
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
                'badge' => 'Cinematic 16:9 • Xanh Lục Bảo & Vàng Kim',
                'description' => '15 phân cảnh biên đạo theo nhịp phim cưới điện ảnh: mở màn rèm sáng, Song Hỷ vàng kim, hoa hồng nét mảnh, đĩa than Vinyl xoay 360° kèm sóng nhạc, bố cục 2–3–4 ảnh bất đối xứng và khung tạp chí trắng xanh xô thơm.',
                'preview_bg' => 'linear-gradient(135deg, #10251A 0%, #183726 55%, #3B5B45 100%)',
                'accent_color' => '#D7C28D',
                'bg_color' => '#183726',
                'text_color' => '#F4EFE4',
                'particle_style' => 'subtle_dust',
                'transition_style' => 'editorial',
                'default_music' => '/assets/client/audio/beautiful-in-white.mp3',
                'default_duration_ms' => 11000,
                'theme_config' => [
                    'accent_color' => '#D7C28D',
                    'bg_color' => '#183726',
                    'particle_style' => 'subtle_dust',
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
            // Tự nâng cấp nếu dữ liệu cũ từ phiên bản trước chưa dùng scene_type chuẩn 15 phân cảnh
            $slides = is_array($existing->slides_json) ? $existing->slides_json : [];
            $hasCinemaScenes = ! empty($slides) && isset($slides[0]['scene_type']);
            if (! $hasCinemaScenes || $existing->template_key !== 'dinh-menh-co-em') {
                $existing->update([
                    'template_key' => 'dinh-menh-co-em',
                    'transition_style' => 'editorial',
                    'theme_config' => $this->getTemplates()['dinh-menh-co-em']['theme_config'],
                    'slides_json' => $this->buildDefaultSlidesForInvitation($invitation, 'dinh-menh-co-em'),
                ]);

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
            'slide_duration_ms' => 11000,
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

        return array_slice($photos, 0, 24);
    }

    /**
     * 15 phân cảnh biên đạo trung thực theo Storyboard video tham chiếu ocdmupze8bs ("Định Mệnh Có Em").
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildDefaultSlidesForInvitation(Invitation $invitation, string $templateKey = 'dinh-menh-co-em'): array
    {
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
            'duration_ms' => $durationMs,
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
            'photo_focus_y' => 28,
            'photo2_focus_x' => 50,
            'photo2_focus_y' => 28,
            'photo3_focus_x' => 50,
            'photo3_focus_y' => 28,
            'photo4_focus_x' => 50,
            'photo4_focus_y' => 28,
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
        ];

        $sanitized = [];
        foreach (array_slice($rawSlides, 0, 24) as $index => $slide) {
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
                'duration_ms' => max(5000, min(20000, (int) ($slide['duration_ms'] ?? 11000))),
                'eyebrow' => Str::limit(trim(strip_tags((string) ($slide['eyebrow'] ?? ''))), 120, ''),
                'title' => Str::limit(trim(strip_tags((string) ($slide['title'] ?? ''))), 160, ''),
                'subtitle' => Str::limit(trim(strip_tags((string) ($slide['subtitle'] ?? ''))), 160, ''),
                'body' => Str::limit(trim(strip_tags((string) ($slide['body'] ?? ''))), 500, ''),
                'date_text' => Str::limit(trim(strip_tags((string) ($slide['date_text'] ?? ''))), 100, ''),
                'photo_count' => max(1, min(4, (int) ($slide['photo_count'] ?? 1))),
                'photo_url' => $this->sanitizeMediaUrl((string) ($slide['photo_url'] ?? '')),
                'photo_url_2' => $this->sanitizeMediaUrl((string) ($slide['photo_url_2'] ?? '')),
                'photo_url_3' => $this->sanitizeMediaUrl((string) ($slide['photo_url_3'] ?? '')),
                'photo_url_4' => $this->sanitizeMediaUrl((string) ($slide['photo_url_4'] ?? '')),
                'photo_focus_x' => $clampFocus($slide['photo_focus_x'] ?? null, 50),
                'photo_focus_y' => $clampFocus($slide['photo_focus_y'] ?? null, 28),
                'photo2_focus_x' => $clampFocus($slide['photo2_focus_x'] ?? null, 50),
                'photo2_focus_y' => $clampFocus($slide['photo2_focus_y'] ?? null, 28),
                'photo3_focus_x' => $clampFocus($slide['photo3_focus_x'] ?? null, 50),
                'photo3_focus_y' => $clampFocus($slide['photo3_focus_y'] ?? null, 28),
                'photo4_focus_x' => $clampFocus($slide['photo4_focus_x'] ?? null, 50),
                'photo4_focus_y' => $clampFocus($slide['photo4_focus_y'] ?? null, 28),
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
        if (str_starts_with($clean, '/') && ! str_starts_with($clean, '//')) {
            return Str::limit($clean, 500, '');
        }
        if (filter_var($clean, FILTER_VALIDATE_URL) && (str_starts_with($clean, 'https://') || str_starts_with($clean, 'http://'))) {
            return Str::limit($clean, 500, '');
        }

        return '';
    }
}
