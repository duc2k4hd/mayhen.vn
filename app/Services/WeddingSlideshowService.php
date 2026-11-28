<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\WeddingSlideshow;
use Carbon\Carbon;
use Illuminate\Support\Str;

class WeddingSlideshowService
{
    /**
     * 5 mẫu Slide Trình Chiếu 16:9 được biên đạo từ 5 phong cách video chiếu màn hình LED đám cưới chuẩn mực.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getTemplates(): array
    {
        return [
            'dinh-menh-co-em' => [
                'key' => 'dinh-menh-co-em',
                'name' => 'Định Mệnh Có Em',
                'badge' => 'Lãng Mạn • Champagne',
                'description' => 'Ánh vàng champagne ấm áp, hạt bụi sáng bay chậm, chữ thư pháp tinh tế & hiệu ứng Ken Burns dịu êm như thước phim ngôn tình.',
                'preview_bg' => 'linear-gradient(135deg, #2B211A 0%, #523D2E 45%, #C5A880 100%)',
                'accent_color' => '#D8B98A',
                'bg_color' => '#1E1813',
                'text_color' => '#FAF6F0',
                'particle_style' => 'gold_dust',
                'transition_style' => 'cinematic',
                'default_music' => '/assets/client/audio/beautiful-in-white.mp3',
                'default_duration_ms' => 6500,
                'theme_config' => [
                    'accent_color' => '#D8B98A',
                    'particle_style' => 'gold_dust',
                    'show_letterbox' => false,
                    'film_grain' => true,
                    'ken_burns' => 'gentle',
                    'font_style' => 'editorial',
                ],
            ],
            'den-khi-bac-dau' => [
                'key' => 'den-khi-bac-dau',
                'name' => 'Đến Khi Bạc Đầu',
                'badge' => 'Điện Ảnh • Hoài Niệm',
                'description' => 'Khung hình điện ảnh 2.35:1 trong tỷ lệ 16:9, hạt film mờ tinh tế, bokeh bạc-vàng và chuyển cảnh chậm sâu lắng cho câu chuyện tình yêu.',
                'preview_bg' => 'linear-gradient(135deg, #121418 0%, #2C3038 55%, #9B886C 100%)',
                'accent_color' => '#E2C99E',
                'bg_color' => '#101215',
                'text_color' => '#F5F2EB',
                'particle_style' => 'bokeh',
                'transition_style' => 'fade_zoom',
                'default_music' => '/assets/client/audio/a-thousand-years.mp3',
                'default_duration_ms' => 7000,
                'theme_config' => [
                    'accent_color' => '#E2C99E',
                    'particle_style' => 'bokeh',
                    'show_letterbox' => true,
                    'film_grain' => true,
                    'ken_burns' => 'slow_cinematic',
                    'font_style' => 'cinema',
                ],
            ],
            've-nha-cung-anh' => [
                'key' => 've-nha-cung-anh',
                'name' => 'Về Nhà Cùng Anh',
                'badge' => 'Tối Giản • Hàn Quốc',
                'description' => 'Nền kem lụa & xanh xô thơm thanh thoát, cánh hoa trắng rơi nhẹ, bố cục tạp chí đương đại trẻ trung cho tiệc cưới hiện đại.',
                'preview_bg' => 'linear-gradient(135deg, #F6F1E9 0%, #E7DFD2 50%, #C6D1C2 100%)',
                'accent_color' => '#8A6F4D',
                'bg_color' => '#F7F3EC',
                'text_color' => '#26211C',
                'particle_style' => 'petals',
                'transition_style' => 'slide_soft',
                'default_music' => '/assets/client/audio/until-i-found-you.mp3',
                'default_duration_ms' => 6000,
                'theme_config' => [
                    'accent_color' => '#8A6F4D',
                    'particle_style' => 'petals',
                    'show_letterbox' => false,
                    'film_grain' => false,
                    'ken_burns' => 'gentle',
                    'font_style' => 'minimal',
                ],
            ],
            'dem-tiec-anh-sao' => [
                'key' => 'dem-tiec-anh-sao',
                'name' => 'Đêm Tiệc Ánh Sao',
                'badge' => 'Sân Khấu LED • Sang Trọng',
                'description' => 'Nền nhung đen huyền & vàng ánh kim nổi bật tuyệt đối trên màn hình LED sảnh tiệc, hiệu ứng spotlight & vì sao lấp lánh đẳng cấp.',
                'preview_bg' => 'linear-gradient(135deg, #090A0F 0%, #1C1A24 55%, #B89146 100%)',
                'accent_color' => '#E8C57B',
                'bg_color' => '#0A0B10',
                'text_color' => '#FFFBF2',
                'particle_style' => 'starlight',
                'transition_style' => 'spotlight',
                'default_music' => '/assets/client/audio/golden-hour.mp3',
                'default_duration_ms' => 6500,
                'theme_config' => [
                    'accent_color' => '#E8C57B',
                    'particle_style' => 'starlight',
                    'show_letterbox' => false,
                    'film_grain' => false,
                    'ken_burns' => 'dramatic',
                    'font_style' => 'royal',
                ],
            ],
            'le-vu-quy' => [
                'key' => 'le-vu-quy',
                'name' => 'Lễ Vu Quy Hoàng Gia',
                'badge' => 'Á Đông • Đỏ Son Vàng Kim',
                'description' => 'Sắc đỏ nhung truyền thống phối chỉ vàng cổ điển & dấu ấn Song Hỷ trang trọng, lý tưởng cho Lễ Vu Quy, Lễ Thành Hôn & tiệc gia tiên.',
                'preview_bg' => 'linear-gradient(135deg, #4B0E14 0%, #7B1922 55%, #D9B36C 100%)',
                'accent_color' => '#E5C07B',
                'bg_color' => '#490D13',
                'text_color' => '#FFF7EA',
                'particle_style' => 'gold_leaf',
                'transition_style' => 'curtain',
                'default_music' => '/assets/client/audio/canon-in-d.mp3',
                'default_duration_ms' => 7000,
                'theme_config' => [
                    'accent_color' => '#E5C07B',
                    'particle_style' => 'gold_leaf',
                    'show_letterbox' => false,
                    'film_grain' => false,
                    'ken_burns' => 'gentle',
                    'font_style' => 'heritage',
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
     * Lấy hoặc khởi tạo tự động bản Slide Trình Chiếu từ dữ liệu thiệp cưới đã tạo.
     */
    public function getOrCreateForInvitation(Invitation $invitation, ?int $userId = null): WeddingSlideshow
    {
        $existing = $invitation->slideshow;
        if ($existing) {
            return $existing;
        }

        $templateKey = 'dinh-menh-co-em';
        $templates = $this->getTemplates();
        $tpl = $templates[$templateKey];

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
            'template_key' => $templateKey,
            'title' => "Slide Trình Chiếu — {$groomName} & {$brideName}",
            'is_published' => true,
            'music_url' => $musicUrl,
            'music_volume' => 70,
            'loop_mode' => true,
            'slide_duration_ms' => (int) $tpl['default_duration_ms'],
            'transition_style' => (string) $tpl['transition_style'],
            'theme_config' => $tpl['theme_config'],
            'slides_json' => $this->buildDefaultSlidesForInvitation($invitation, $templateKey),
        ]);
    }

    /**
     * Trích xuất toàn bộ ảnh hợp lệ đang có trong thiệp cưới để người dùng chọn nhanh hoặc tự đổ vào slide.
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
     * Tự động biên đạo 7 slide 16:9 giàu cảm xúc từ thông tin thực tế của thiệp cưới.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildDefaultSlidesForInvitation(Invitation $invitation, string $templateKey = 'dinh-menh-co-em'): array
    {
        $wedding = $invitation->wedding;
        $groomName = trim((string) ($wedding?->groom_name ?: 'Chú Rể'));
        $brideName = trim((string) ($wedding?->bride_name ?: 'Cô Dâu'));
        $groomParents = trim((string) ($wedding?->groom_parents ?: 'Gia đình Nhà Trai'));
        $brideParents = trim((string) ($wedding?->bride_parents ?: 'Gia đình Nhà Gái'));
        $venueName = trim((string) ($wedding?->venue_name ?: 'Trung Tâm Tiệc Cưới & Hội Nghị'));
        $venueAddress = trim((string) ($wedding?->venue_address ?: 'Trân trọng đón tiếp quý khách'));
        $story = trim((string) ($wedding?->story ?: 'Giữa muôn vạn khoảnh khắc của cuộc đời, điều tuyệt vời nhất là chúng ta đã tìm thấy nhau và cùng nhau viết tiếp chương mới mang tên gia đình.'));

        $dateFormatted = 'SAVE THE DATE';
        $dateFull = 'Ngày chung đôi hạnh phúc';
        if ($wedding?->wedding_date) {
            $carbon = Carbon::parse($wedding->wedding_date);
            $dateFormatted = $carbon->format('d . m . Y');
            $dateFull = 'Ngày '.$carbon->format('d').' tháng '.$carbon->format('m').' năm '.$carbon->format('Y');
        }

        $photos = $this->extractInvitationPhotos($invitation);
        $pickPhoto = fn (int $idx): string => $photos[$idx % count($photos)];

        $isVuQuy = $templateKey === 'le-vu-quy';
        $eyebrowIntro = $isVuQuy ? 'LỄ THÀNH HÔN • LỄ VU QUY' : 'TRÂN TRỌNG KÍNH MỜI • SAVE THE DATE';
        $endingTitle = $isVuQuy ? 'Trăm Năm Hạnh Phúc' : 'Welcome To Our Wedding';
        $endingBody = $isVuQuy
            ? 'Sự hiện diện của Quý Khách là niềm vinh hạnh lớn lao cho hai bên gia đình chúng tôi.'
            : 'Cảm ơn gia đình và những người thương yêu đã hiện diện, chung vui trong ngày hạnh phúc nhất của chúng mình.';

        return [
            [
                'id' => 'slide-1',
                'type' => 'intro',
                'label' => '1. Mở màn & Save The Date',
                'enabled' => true,
                'duration_ms' => 6500,
                'layout' => 'hero_center',
                'text_align' => 'center',
                'vertical_align' => 'center',
                'eyebrow' => $eyebrowIntro,
                'title' => "{$groomName} & {$brideName}",
                'subtitle' => $dateFormatted,
                'body' => 'Hân hoan chào đón Quý Khách đến chung vui ngày trọng đại',
                'date_text' => $dateFull,
                'venue_text' => $venueName,
                'photo_url' => $pickPhoto(0),
                'photo_url_2' => '',
                'photo_url_3' => '',
                'photo_focus_x' => 50,
                'photo_focus_y' => 35,
                'photo_zoom' => 108,
                'title_size' => 100,
                'overlay_opacity' => 48,
                'animation' => 'ken_burns_in',
            ],
            [
                'id' => 'slide-2',
                'type' => 'couple',
                'label' => '2. Chân dung Cô Dâu & Chú Rể',
                'enabled' => true,
                'duration_ms' => 6500,
                'layout' => 'split_editorial',
                'text_align' => 'left',
                'vertical_align' => 'center',
                'eyebrow' => 'THE GROOM & THE BRIDE',
                'title' => "{$groomName}\n& {$brideName}",
                'subtitle' => 'Hai trái tim, một hành trình',
                'body' => 'Từ những ngày đầu gặp gỡ cho đến khoảnh khắc nắm tay nhau bước vào lễ đường.',
                'date_text' => $dateFormatted,
                'venue_text' => '',
                'photo_url' => $pickPhoto(1),
                'photo_url_2' => $pickPhoto(2),
                'photo_url_3' => '',
                'photo_focus_x' => 50,
                'photo_focus_y' => 30,
                'photo_zoom' => 105,
                'title_size' => 96,
                'overlay_opacity' => 36,
                'animation' => 'pan_left',
            ],
            [
                'id' => 'slide-3',
                'type' => 'story',
                'label' => '3. Câu chuyện tình yêu',
                'enabled' => true,
                'duration_ms' => 7500,
                'layout' => 'story_quote',
                'text_align' => 'left',
                'vertical_align' => 'center',
                'eyebrow' => 'OUR LOVE STORY',
                'title' => 'Định mệnh gọi tên chúng mình',
                'subtitle' => $dateFull,
                'body' => Str::limit($story, 240),
                'date_text' => '',
                'venue_text' => '',
                'photo_url' => $pickPhoto(2),
                'photo_url_2' => '',
                'photo_url_3' => '',
                'photo_focus_x' => 50,
                'photo_focus_y' => 35,
                'photo_zoom' => 110,
                'title_size' => 94,
                'overlay_opacity' => 52,
                'animation' => 'ken_burns_out',
            ],
            [
                'id' => 'slide-4',
                'type' => 'gallery_duo',
                'label' => '4. Khoảnh khắc đôi (2 ảnh)',
                'enabled' => true,
                'duration_ms' => 6500,
                'layout' => 'gallery_duo',
                'text_align' => 'center',
                'vertical_align' => 'bottom',
                'eyebrow' => 'SWEET MOMENTS',
                'title' => 'Nơi bình yên bắt đầu',
                'subtitle' => "{$groomName} & {$brideName}",
                'body' => 'Mỗi bức ảnh là một nhịp tim lưu giữ thanh xuân rực rỡ nhất của hai ta.',
                'date_text' => $dateFormatted,
                'venue_text' => '',
                'photo_url' => $pickPhoto(3),
                'photo_url_2' => $pickPhoto(4),
                'photo_url_3' => '',
                'photo_focus_x' => 50,
                'photo_focus_y' => 32,
                'photo_zoom' => 106,
                'title_size' => 92,
                'overlay_opacity' => 34,
                'animation' => 'pan_right',
            ],
            [
                'id' => 'slide-5',
                'type' => 'gallery_triptych',
                'label' => '5. Bộ ba kỷ niệm (3 ảnh)',
                'enabled' => true,
                'duration_ms' => 7000,
                'layout' => 'gallery_triptych',
                'text_align' => 'center',
                'vertical_align' => 'top',
                'eyebrow' => 'WEDDING ALBUM',
                'title' => 'Gói trọn yêu thương',
                'subtitle' => 'Forever & Always',
                'body' => '',
                'date_text' => $dateFormatted,
                'venue_text' => '',
                'photo_url' => $pickPhoto(5),
                'photo_url_2' => $pickPhoto(6),
                'photo_url_3' => $pickPhoto(7),
                'photo_focus_x' => 50,
                'photo_focus_y' => 30,
                'photo_zoom' => 104,
                'title_size' => 92,
                'overlay_opacity' => 32,
                'animation' => 'ken_burns_in',
            ],
            [
                'id' => 'slide-6',
                'type' => 'ceremony',
                'label' => '6. Hai bên gia đình & Địa điểm',
                'enabled' => true,
                'duration_ms' => 7500,
                'layout' => 'ceremony_card',
                'text_align' => 'center',
                'vertical_align' => 'center',
                'eyebrow' => $isVuQuy ? 'HAI BÊN GIA ĐÌNH KÍNH BÁO' : 'THE WEDDING CELEBRATION',
                'title' => $venueName,
                'subtitle' => $dateFull,
                'body' => "Nhà Trai: {$groomParents}  •  Nhà Gái: {$brideParents}",
                'date_text' => $dateFormatted,
                'venue_text' => $venueAddress,
                'photo_url' => $pickPhoto(0),
                'photo_url_2' => '',
                'photo_url_3' => '',
                'photo_focus_x' => 50,
                'photo_focus_y' => 40,
                'photo_zoom' => 106,
                'title_size' => 90,
                'overlay_opacity' => 58,
                'animation' => 'ken_burns_out',
            ],
            [
                'id' => 'slide-7',
                'type' => 'ending',
                'label' => '7. Lời cảm ơn & Chào đón',
                'enabled' => true,
                'duration_ms' => 7000,
                'layout' => 'ending_finale',
                'text_align' => 'center',
                'vertical_align' => 'center',
                'eyebrow' => 'THANK YOU FOR COMING',
                'title' => $endingTitle,
                'subtitle' => "{$groomName} & {$brideName} — {$dateFormatted}",
                'body' => $endingBody,
                'date_text' => $dateFull,
                'venue_text' => $venueName,
                'photo_url' => $pickPhoto(1),
                'photo_url_2' => '',
                'photo_url_3' => '',
                'photo_focus_x' => 50,
                'photo_focus_y' => 35,
                'photo_zoom' => 110,
                'title_size' => 100,
                'overlay_opacity' => 54,
                'animation' => 'ken_burns_in',
            ],
        ];
    }

    /**
     * Chuẩn hóa & lọc an toàn mảng slides do người dùng chỉnh sửa trước khi lưu DB.
     *
     * @param  array<int, mixed>  $rawSlides
     * @return array<int, array<string, mixed>>
     */
    public function sanitizeSlides(array $rawSlides): array
    {
        $allowedLayouts = ['hero_center', 'split_editorial', 'story_quote', 'gallery_duo', 'gallery_triptych', 'ceremony_card', 'ending_finale'];
        $allowedAligns = ['left', 'center', 'right'];
        $allowedVAligns = ['top', 'center', 'bottom'];
        $allowedAnims = ['ken_burns_in', 'ken_burns_out', 'pan_left', 'pan_right', 'static'];

        $sanitized = [];
        foreach (array_slice($rawSlides, 0, 20) as $index => $slide) {
            if (! is_array($slide)) {
                continue;
            }

            $layout = in_array($slide['layout'] ?? '', $allowedLayouts, true) ? $slide['layout'] : 'hero_center';
            $textAlign = in_array($slide['text_align'] ?? '', $allowedAligns, true) ? $slide['text_align'] : 'center';
            $vAlign = in_array($slide['vertical_align'] ?? '', $allowedVAligns, true) ? $slide['vertical_align'] : 'center';
            $animation = in_array($slide['animation'] ?? '', $allowedAnims, true) ? $slide['animation'] : 'ken_burns_in';

            $sanitized[] = [
                'id' => Str::slug((string) ($slide['id'] ?? 'slide-'.($index + 1))) ?: 'slide-'.($index + 1),
                'type' => Str::slug((string) ($slide['type'] ?? 'custom')) ?: 'custom',
                'label' => Str::limit(trim(strip_tags((string) ($slide['label'] ?? 'Slide '.($index + 1)))), 80, ''),
                'enabled' => (bool) ($slide['enabled'] ?? true),
                'duration_ms' => max(3000, min(20000, (int) ($slide['duration_ms'] ?? 6500))),
                'layout' => $layout,
                'text_align' => $textAlign,
                'vertical_align' => $vAlign,
                'eyebrow' => Str::limit(trim(strip_tags((string) ($slide['eyebrow'] ?? ''))), 120, ''),
                'title' => Str::limit(trim(strip_tags((string) ($slide['title'] ?? ''))), 160, ''),
                'subtitle' => Str::limit(trim(strip_tags((string) ($slide['subtitle'] ?? ''))), 160, ''),
                'body' => Str::limit(trim(strip_tags((string) ($slide['body'] ?? ''))), 420, ''),
                'date_text' => Str::limit(trim(strip_tags((string) ($slide['date_text'] ?? ''))), 100, ''),
                'venue_text' => Str::limit(trim(strip_tags((string) ($slide['venue_text'] ?? ''))), 180, ''),
                'photo_url' => $this->sanitizeMediaUrl((string) ($slide['photo_url'] ?? '')),
                'photo_url_2' => $this->sanitizeMediaUrl((string) ($slide['photo_url_2'] ?? '')),
                'photo_url_3' => $this->sanitizeMediaUrl((string) ($slide['photo_url_3'] ?? '')),
                'photo_focus_x' => max(0, min(100, (int) ($slide['photo_focus_x'] ?? 50))),
                'photo_focus_y' => max(0, min(100, (int) ($slide['photo_focus_y'] ?? 35))),
                'photo_zoom' => max(100, min(140, (int) ($slide['photo_zoom'] ?? 108))),
                'title_size' => max(70, min(140, (int) ($slide['title_size'] ?? 100))),
                'overlay_opacity' => max(0, min(85, (int) ($slide['overlay_opacity'] ?? 45))),
                'animation' => $animation,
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
