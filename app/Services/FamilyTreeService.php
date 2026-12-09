<?php

namespace App\Services;

use App\Models\FamilyTree;
use App\Models\User;
use Illuminate\Support\Str;

class FamilyTreeService
{
    public const MAX_MEMBERS = 500;

    public const MAX_REQUEST_BYTES = 2_621_440; // 2.5 MB

    public const MAX_MEMBERS_JSON_BYTES = 2_097_152; // 2 MB

    public const MAX_AVATAR_BYTES = 45_000; // ~45 KB (Canvas Studio 160x160 WebP chỉ ~4-12 KB)

    public const MAX_PARENTS_PER_MEMBER = 2;

    public const MAX_SPOUSES_PER_MEMBER = 5;

    public const ALLOWED_TEMPLATES = [
        'hoang-kim-tu-duong',
        'sac-phong-hoang-trieu',
        'thanh-ngoc-gia-phong',
        'tram-mac-co-dien',
        'thuy-mac-truc-lam',
        'toi-gian-hien-dai',
    ];

    public const ALLOWED_LAYOUTS = [
        'vertical',
        'horizontal',
        'fan',
        'chronicle',
    ];

    public const ALLOWED_LINEAGE_TYPES = [
        'noi_toc',
        'dau_re',
        'ngoai_toc',
        'con_nuoi',
        'con_rieng',
    ];

    public const ALLOWED_CHILD_RELATIONS = [
        'ruot',
        'nuoi',
        'rieng',
    ];

    public const ALLOWED_SPOUSE_TYPES = [
        'chinh_that',
        'ke_that',
        'thu_that',
        'chong',
        'tai_hon',
        'ly_hon',
    ];

    public const ALLOWED_TITLE_ROLES = [
        '',
        'thuy_to',
        'toc_truong',
        'truong_chi',
        'dich_ton',
        'truong_nam',
        'thu_nam',
        'ut_nam',
        'truong_nu',
        'thu_nu',
        'ut_nu',
        'chinh_that',
        'ke_that',
        'thu_that',
        'phu_quan',
    ];

    public function __construct(
        protected PlanAccessService $planAccess
    ) {}

    /**
     * 6 phong cách mẫu Gia Phả Online cao cấp (Chuẩn Phả Học Truyền Thống Việt & Quiet Luxury).
     *
     * @return array<string, array<string, mixed>>
     */
    public function getTemplates(): array
    {
        return [
            'hoang-kim-tu-duong' => [
                'slug' => 'hoang-kim-tu-duong',
                'name' => 'Hoàng Kim Từ Đường',
                'subtitle' => 'Đỏ Son Cổ Truyền & Ánh Nhũ Vàng',
                'badge' => 'Phổ biến nhất',
                'description' => 'Phù hợp cho từ đường dòng họ, đại gia đình nhiều chi nhánh với hoành phi, câu đối, đường viền cổ điển và huy hiệu Thủy Tổ trang nghiêm.',
                'primary_color' => '#85182A',
                'accent_color' => '#CFA860',
                'bg_color' => '#FAF5EB',
                'sample_title' => 'Gia Phả Dòng Họ Nguyễn Văn',
                'sample_surname' => 'Nguyễn Văn',
                'sample_hall' => 'Từ Đường Họ Nguyễn • Làng Cổ Loa, Đông Anh, Hà Nội',
                'sample_chronicle' => 'Dòng họ Nguyễn Văn khởi nguồn từ bậc Thủy Tổ đức độ, lấy chữ Nhân – Lễ – Nghĩa – Trí – Tín làm gốc. Trải qua nhiều thế hệ cần cù gây dựng cơ nghiệp, chia thành hai chi lớn (Chi Trưởng và Chi Nhì), con cháu luôn ghi nhớ công đức tổ tiên, đoàn kết tương trợ và giữ gìn nề nếp gia phong.',
                'sample_rules' => "1. Kính trên nhường dưới, giữ trọn hiếu đạo với ông bà cha mẹ.\n2. Hàng năm vào ngày Giỗ Tổ 15/08 Âm lịch, con cháu các chi hội tụ về Từ Đường dâng hương.\n3. Khuyến học, trọng chữ tín, giữ hòa khí giữa các chi nhánh và hai bên nội ngoại.",
                'sample_settings' => $this->getDefaultSettings('hoang-kim-tu-duong'),
                'sample_members' => $this->getSampleMembersNguyen(),
            ],
            'sac-phong-hoang-trieu' => [
                'slug' => 'sac-phong-hoang-trieu',
                'name' => 'Sắc Phong Hoàng Triều',
                'subtitle' => 'Vàng Long Bào & Đỏ Chu Sa Cung Đình',
                'badge' => 'In A0 Cực Sang',
                'description' => 'Lấy cảm hứng từ sắc phong triều Nguyễn với nền giấy long đằng vàng nhạt, dấu triện chu sa và khung hồi văn mạ vàng chuyên dùng in khổ lớn A0/A1 treo nhà thờ tổ.',
                'primary_color' => '#9B1B20',
                'accent_color' => '#C9962B',
                'bg_color' => '#FBF1D6',
                'sample_title' => 'Đại Tộc Phả Họ Hoàng Gia',
                'sample_surname' => 'Hoàng Gia',
                'sample_hall' => 'Nhà Thờ Đại Tôn Họ Hoàng • Thừa Thiên Huế',
                'sample_chronicle' => 'Ghi chép chính sử từ bậc Khai Cơ Thủy Tổ lập ấp dựng từ đường, lưu giữ tên húy, tên tự, thụy hiệu và công trạng của các thế hệ tiền nhân để muôn đời con cháu soi sáng.',
                'sample_rules' => "1. Bảo vệ từ đường, giữ gìn sắc phong và bia ký tổ tiên.\n2. Con cháu thành đạt đóng góp Quỹ Khuyến Học dòng họ.\n3. Ngày kỵ nhật các cụ tổ, trưởng tộc và trưởng chi chủ lễ dâng hương.",
                'sample_settings' => $this->getDefaultSettings('sac-phong-hoang-trieu'),
                'sample_members' => $this->getSampleMembersNguyen('Hoàng'),
            ],
            'thanh-ngoc-gia-phong' => [
                'slug' => 'thanh-ngoc-gia-phong',
                'name' => 'Thanh Ngọc Gia Phong',
                'subtitle' => 'Xanh Ngọc Bích & Kem Lụa Thanh Nhã',
                'badge' => 'Quiet Luxury',
                'description' => 'Phong cách tối giản sang trọng, thoáng mắt cho phả đồ nhiều đời trên cả điện thoại và màn hình máy tính.',
                'primary_color' => '#1E4D3B',
                'accent_color' => '#C5A059',
                'bg_color' => '#F4F7F4',
                'sample_title' => 'Gia Phả Chi Họ Trần Minh',
                'sample_surname' => 'Trần Minh',
                'sample_hall' => 'Nhà Thờ Chi Nhì Họ Trần • Nam Định',
                'sample_chronicle' => 'Ghi chép lại hành trình từ đời Cụ Tổ Trần Minh Đức lập nghiệp tại đất Thành Nam đến các thế hệ con cháu hôm nay, lưu giữ ký ức đẹp và sợi dây kết nối cội nguồn.',
                'sample_rules' => "1. Tôn trọng sự thật lịch sử gia đình, cập nhật kịp thời khi có thành viên mới.\n2. Giữ gìn hòa khí anh em, gắn kết hai bên nội ngoại.",
                'sample_settings' => $this->getDefaultSettings('thanh-ngoc-gia-phong'),
                'sample_members' => $this->getSampleMembersNguyen('Trần'),
            ],
            'tram-mac-co-dien' => [
                'slug' => 'tram-mac-co-dien',
                'name' => 'Trầm Mặc Cổ Điển',
                'subtitle' => 'Nâu Gỗ Gụ & Giấy Dó Truyền Thống',
                'badge' => 'Giấy Dó Cổ',
                'description' => 'Tái hiện chất liệu giấy dó và gỗ trầm ấm, lý tưởng để xuất file SVG/PDF khổ lớn treo phòng khách hoặc từ đường.',
                'primary_color' => '#4E342E',
                'accent_color' => '#B8860B',
                'bg_color' => '#F5EFE2',
                'sample_title' => 'Tộc Phả Họ Lê Đình',
                'sample_surname' => 'Lê Đình',
                'sample_hall' => 'Nhà Thờ Tổ Họ Lê Đình • Thanh Hóa',
                'sample_chronicle' => 'Trăm năm bia đá cũng mòn, nghìn năm gia phả vẫn còn lưu danh. Cuốn tộc phả này lưu giữ tên húy, ngày giỗ và hành trạng của các bậc tiền nhân họ Lê Đình.',
                'sample_rules' => "1. Giữ gìn bản sắc quê hương, trọng nghĩa tình đồng tộc.\n2. Ghi nhớ ngày giỗ các cụ theo Âm lịch hàng năm.",
                'sample_settings' => $this->getDefaultSettings('tram-mac-co-dien'),
                'sample_members' => $this->getSampleMembersNguyen('Lê'),
            ],
            'thuy-mac-truc-lam' => [
                'slug' => 'thuy-mac-truc-lam',
                'name' => 'Thủy Mặc Trúc Lâm',
                'subtitle' => 'Xanh Tràm Cổ Điển & Bạch Tuyên Thư Pháp',
                'badge' => 'Thư Pháp',
                'description' => 'Bảng màu lam tràm thanh tao trên nền giấy bạch tuyên, nổi bật độ tương phản chữ khi xem phả đồ hàng trăm thành viên.',
                'primary_color' => '#1B3B5A',
                'accent_color' => '#B78C4A',
                'bg_color' => '#F4F6F9',
                'sample_title' => 'Gia Phả Họ Vũ Công',
                'sample_surname' => 'Vũ Công',
                'sample_hall' => 'Từ Đường Họ Vũ • Hải Dương',
                'sample_chronicle' => 'Truyền thống hiếu học và nhân nghĩa họ Vũ Công qua nhiều thế hệ, nối dài dòng chảy văn hóa từ quê tổ đến mọi miền đất nước.',
                'sample_rules' => "1. Lấy học vấn và đức hạnh làm nền tảng dựng nghiệp.\n2. Giữ liên lạc thường xuyên giữa các chi nhánh xa quê.",
                'sample_settings' => $this->getDefaultSettings('thuy-mac-truc-lam'),
                'sample_members' => $this->getSampleMembersNguyen('Vũ'),
            ],
            'toi-gian-hien-dai' => [
                'slug' => 'toi-gian-hien-dai',
                'name' => 'Tối Giản Hiện Đại',
                'subtitle' => 'Than Chì & Trắng Ngà Tinh Gọn',
                'badge' => 'Gia Đình Trẻ',
                'description' => 'Thiết kế biên tập tạp chí hiện đại, dễ đọc cho các gia đình 3–5 thế hệ muốn lưu giữ ảnh chân dung và câu chuyện gia đình.',
                'primary_color' => '#1C1917',
                'accent_color' => '#C5A880',
                'bg_color' => '#FCFBF9',
                'sample_title' => 'Cây Gia Đình Họ Phạm',
                'sample_surname' => 'Phạm',
                'sample_hall' => 'Gia Đình Đa Thế Hệ • TP. Hồ Chí Minh',
                'sample_chronicle' => 'Lưu giữ hành trình yêu thương của đại gia đình qua 4 thế hệ từ ông bà đến cháu chắt, để thế hệ sau luôn biết mình đến từ đâu.',
                'sample_rules' => "1. Mỗi năm họp mặt đại gia đình ít nhất một lần vào dịp Tết.\n2. Chia sẻ niềm vui, nâng đỡ nhau trong học tập và sự nghiệp.",
                'sample_settings' => $this->getDefaultSettings('toi-gian-hien-dai'),
                'sample_members' => $this->getSampleMembersNguyen('Phạm'),
            ],
        ];
    }

    /**
     * Cấu hình mặc định cho Hoành Phi, Câu Đối, Chi/Phái và hiển thị Phả Đồ.
     *
     * @return array<string, mixed>
     */
    public function getDefaultSettings(?string $templateSlug = null): array
    {
        $isModern = $templateSlug === 'toi-gian-hien-dai';

        return [
            'scroll_motto' => $isModern ? 'CỘI NGUỒN YÊU THƯƠNG' : 'ẨM THỦY TƯ NGUYÊN',
            'scroll_sub' => $isModern ? 'Gắn kết đa thế hệ' : 'Uống nước nhớ nguồn • Đức lưu quang',
            'couplet_left' => 'Tổ tông công đức thiên niên thịnh',
            'couplet_right' => 'Tử hiếu tôn hiền vạn đại vinh',
            'ancestral_hall_map' => '',
            'founded_year' => date('Y'),
            'compiler_name' => '',
            'line_style' => 'orthogonal',
            'node_density' => 'standard',
            'show_avatars' => true,
            'show_dates' => true,
            'show_anniversary' => true,
            'show_titles' => true,
            'show_branches' => true,
            'show_gen_ruler' => true,
            'show_scroll_banner' => true,
            'show_couplets' => ! $isModern,
            'branches' => [
                ['name' => 'Chi Trưởng', 'color' => '#85182A'],
                ['name' => 'Chi Nhì', 'color' => '#1E4D3B'],
                ['name' => 'Chi Ba', 'color' => '#1B3B5A'],
                ['name' => 'Chi Ngoại', 'color' => '#7C5A2B'],
            ],
        ];
    }

    /**
     * Làm sạch cấu hình hiển thị, Hoành phi, Câu đối và Chi/Phái trước khi lưu DB.
     *
     * @return array<string, mixed>
     */
    public function sanitizeSettings(mixed $rawSettings, ?string $templateSlug = null): array
    {
        $defaults = $this->getDefaultSettings($templateSlug);
        if (! is_array($rawSettings)) {
            return $defaults;
        }

        $branches = [];
        if (isset($rawSettings['branches']) && is_array($rawSettings['branches'])) {
            foreach (array_slice($rawSettings['branches'], 0, 16) as $br) {
                if (! is_array($br)) {
                    continue;
                }
                $brName = Str::limit(trim(strip_tags((string) ($br['name'] ?? ''))), 60, '');
                if ($brName === '') {
                    continue;
                }
                $brColor = trim((string) ($br['color'] ?? '#85182A'));
                if (preg_match('/^#[0-9A-Fa-f]{6}$/', $brColor) !== 1) {
                    $brColor = '#85182A';
                }
                $branches[] = ['name' => $brName, 'color' => $brColor];
            }
        }
        if ($branches === []) {
            $branches = $defaults['branches'];
        }

        return [
            'scroll_motto' => Str::limit(trim(strip_tags((string) ($rawSettings['scroll_motto'] ?? $defaults['scroll_motto']))), 90, ''),
            'scroll_sub' => Str::limit(trim(strip_tags((string) ($rawSettings['scroll_sub'] ?? $defaults['scroll_sub']))), 140, ''),
            'couplet_left' => Str::limit(trim(strip_tags((string) ($rawSettings['couplet_left'] ?? $defaults['couplet_left']))), 140, ''),
            'couplet_right' => Str::limit(trim(strip_tags((string) ($rawSettings['couplet_right'] ?? $defaults['couplet_right']))), 140, ''),
            'ancestral_hall_map' => $this->sanitizeExternalUrl((string) ($rawSettings['ancestral_hall_map'] ?? '')),
            'founded_year' => Str::limit(trim(strip_tags((string) ($rawSettings['founded_year'] ?? $defaults['founded_year']))), 20, ''),
            'compiler_name' => Str::limit(trim(strip_tags((string) ($rawSettings['compiler_name'] ?? ''))), 100, ''),
            'line_style' => ($rawSettings['line_style'] ?? 'orthogonal') === 'curved' ? 'curved' : 'orthogonal',
            'node_density' => ($rawSettings['node_density'] ?? 'standard') === 'compact' ? 'compact' : 'standard',
            'show_avatars' => array_key_exists('show_avatars', $rawSettings) ? (bool) $rawSettings['show_avatars'] : true,
            'show_dates' => array_key_exists('show_dates', $rawSettings) ? (bool) $rawSettings['show_dates'] : true,
            'show_anniversary' => array_key_exists('show_anniversary', $rawSettings) ? (bool) $rawSettings['show_anniversary'] : true,
            'show_titles' => array_key_exists('show_titles', $rawSettings) ? (bool) $rawSettings['show_titles'] : true,
            'show_branches' => array_key_exists('show_branches', $rawSettings) ? (bool) $rawSettings['show_branches'] : true,
            'show_gen_ruler' => array_key_exists('show_gen_ruler', $rawSettings) ? (bool) $rawSettings['show_gen_ruler'] : true,
            'show_scroll_banner' => array_key_exists('show_scroll_banner', $rawSettings) ? (bool) $rawSettings['show_scroll_banner'] : true,
            'show_couplets' => array_key_exists('show_couplets', $rawSettings) ? (bool) $rawSettings['show_couplets'] : $defaults['show_couplets'],
            'branches' => $branches,
        ];
    }

    public function getTemplate(string $slug): ?array
    {
        $templates = $this->getTemplates();

        return $templates[$slug] ?? null;
    }

    /**
     * Kiểm tra quyền tạo link thật (xuất bản gia phả online):
     * Yêu cầu đã đăng nhập và có gói từ `premium` (Thành Viên) trở lên.
     */
    public function canCreateRealLink(?User $user): bool
    {
        if (! $user || $this->planAccess->isGuestUser($user)) {
            return false;
        }

        return $this->planAccess->hasPlanAtLeast($user, 'premium');
    }

    /**
     * Giới hạn số lượng gia phả thật theo đúng quy chuẩn gói của Mây Hẹn.
     */
    public function getMaxTreesForUser(?User $user): int
    {
        if (! $user || $this->planAccess->isGuestUser($user)) {
            return 0;
        }

        $planSlug = $this->planAccess->getEffectivePlanSlug($user);
        $rule = $this->planAccess->getPlanRule($planSlug);

        return (int) ($rule['max_invitations'] ?? 3);
    }

    /**
     * Tạo slug duy nhất từ tiêu đề gia phả.
     */
    public function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'gia-pha-dong-ho';
        $base = Str::limit($base, 80, '');
        $candidate = $base.'-'.Str::lower(Str::random(5));

        while (FamilyTree::withTrashed()
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = $base.'-'.Str::lower(Str::random(6));
        }

        return $candidate;
    }

    /**
     * Chuẩn hóa và làm sạch mảng thành viên từ Studio trước khi lưu CSDL.
     *
     * @param  array<int, array<string, mixed>>  $rawMembers
     * @return array<int, array<string, mixed>>
     */
    public function sanitizeMembers(array $rawMembers): array
    {
        $cleaned = [];
        $validIds = [];

        foreach (array_slice($rawMembers, 0, self::MAX_MEMBERS) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $id = trim((string) ($item['id'] ?? ''));
            $name = trim(strip_tags((string) ($item['name'] ?? '')));
            if ($id === '' || $name === '') {
                continue;
            }

            $id = preg_replace('/[^a-zA-Z0-9_-]/', '', $id) ?: ('m_'.Str::random(6));
            $id = Str::limit($id, 40, '');
            if (isset($validIds[$id])) {
                continue;
            }
            $validIds[$id] = true;

            $avatar = $this->sanitizeAvatarUrl((string) ($item['avatar_url'] ?? ''));

            $rawParents = array_slice((array) ($item['parent_ids'] ?? []), 0, 10);
            $rawSpouses = array_slice((array) ($item['spouse_ids'] ?? []), 0, 10);
            $rawSpouseRelations = is_array($item['spouse_relations'] ?? null)
                ? array_slice($item['spouse_relations'], 0, 10)
                : [];

            $lineageType = trim((string) ($item['lineage_type'] ?? 'noi_toc'));
            if (! in_array($lineageType, self::ALLOWED_LINEAGE_TYPES, true)) {
                $lineageType = 'noi_toc';
            }

            $childRelation = trim((string) ($item['child_relation'] ?? 'ruot'));
            if (! in_array($childRelation, self::ALLOWED_CHILD_RELATIONS, true)) {
                $childRelation = 'ruot';
            }

            $titleRole = trim((string) ($item['title_role'] ?? ''));
            if (! in_array($titleRole, self::ALLOWED_TITLE_ROLES, true)) {
                $titleRole = '';
            }

            $sanitizedSpouseRels = [];
            foreach ($rawSpouseRelations as $sr) {
                if (! is_array($sr)) {
                    continue;
                }
                $sid = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) ($sr['id'] ?? ''))) ?: '';
                if ($sid === '' || $sid === $id) {
                    continue;
                }
                $srType = trim((string) ($sr['type'] ?? 'chinh_that'));
                if (! in_array($srType, self::ALLOWED_SPOUSE_TYPES, true)) {
                    $srType = 'chinh_that';
                }
                $sanitizedSpouseRels[$sid] = [
                    'id' => Str::limit($sid, 40, ''),
                    'type' => $srType,
                    'year' => Str::limit(trim(strip_tags((string) ($sr['year'] ?? ''))), 20, ''),
                    'note' => Str::limit(trim(strip_tags((string) ($sr['note'] ?? ''))), 100, ''),
                ];
            }

            $cleaned[] = [
                'id' => $id,
                'name' => Str::limit($name, 100, ''),
                'other_name' => Str::limit(trim(strip_tags((string) ($item['other_name'] ?? ''))), 100, ''),
                'courtesy_name' => Str::limit(trim(strip_tags((string) ($item['courtesy_name'] ?? ''))), 80, ''),
                'pseudonym' => Str::limit(trim(strip_tags((string) ($item['pseudonym'] ?? ''))), 80, ''),
                'posthumous_name' => Str::limit(trim(strip_tags((string) ($item['posthumous_name'] ?? ''))), 80, ''),
                'title_role' => $titleRole,
                'lineage_type' => $lineageType,
                'child_relation' => $childRelation,
                'clan_branch' => Str::limit(trim(strip_tags((string) ($item['clan_branch'] ?? ''))), 60, ''),
                'gender' => ($item['gender'] ?? 'M') === 'F' ? 'F' : 'M',
                'generation' => max(1, min(30, (int) ($item['generation'] ?? 1))),
                'birth_order' => max(1, min(self::MAX_MEMBERS, (int) ($item['birth_order'] ?? 1))),
                'is_alive' => (bool) ($item['is_alive'] ?? true),
                'birth_solar' => Str::limit(trim(strip_tags((string) ($item['birth_solar'] ?? ''))), 30, ''),
                'birth_lunar' => Str::limit(trim(strip_tags((string) ($item['birth_lunar'] ?? ''))), 40, ''),
                'death_solar' => Str::limit(trim(strip_tags((string) ($item['death_solar'] ?? ''))), 30, ''),
                'death_lunar' => Str::limit(trim(strip_tags((string) ($item['death_lunar'] ?? ''))), 40, ''),
                'death_anniversary' => Str::limit(trim(strip_tags((string) ($item['death_anniversary'] ?? ''))), 20, ''),
                'hometown' => Str::limit(trim(strip_tags((string) ($item['hometown'] ?? ''))), 120, ''),
                'residence' => Str::limit(trim(strip_tags((string) ($item['residence'] ?? ''))), 140, ''),
                'burial_place' => Str::limit(trim(strip_tags((string) ($item['burial_place'] ?? ''))), 140, ''),
                'burial_maps_url' => $this->sanitizeExternalUrl((string) ($item['burial_maps_url'] ?? '')),
                'phone' => Str::limit(trim(strip_tags((string) ($item['phone'] ?? ''))), 30, ''),
                'education' => Str::limit(trim(strip_tags((string) ($item['education'] ?? ''))), 100, ''),
                'occupation' => Str::limit(trim(strip_tags((string) ($item['occupation'] ?? ''))), 100, ''),
                'achievements' => Str::limit(trim(strip_tags((string) ($item['achievements'] ?? ''))), 260, ''),
                'bio' => Str::limit(trim(strip_tags((string) ($item['bio'] ?? ''))), 1000, ''),
                'avatar_url' => $avatar,
                'parent_ids' => array_values(array_unique(array_filter(array_map('strval', $rawParents)))),
                'spouse_ids' => array_values(array_unique(array_filter(array_map('strval', $rawSpouses)))),
                'spouse_relations' => array_values($sanitizedSpouseRels),
            ];
        }

        // Lọc lại tham chiếu ID hợp lệ, giới hạn số lượng và phá vòng lặp cha-con
        $parentGraph = [];
        foreach ($cleaned as &$member) {
            $member['parent_ids'] = array_slice(array_values(array_unique(array_filter(
                $member['parent_ids'],
                fn (string $pid): bool => $pid !== $member['id'] && isset($validIds[$pid])
            ))), 0, self::MAX_PARENTS_PER_MEMBER);

            $member['spouse_ids'] = array_slice(array_values(array_unique(array_filter(
                $member['spouse_ids'],
                fn (string $sid): bool => $sid !== $member['id'] && isset($validIds[$sid])
            ))), 0, self::MAX_SPOUSES_PER_MEMBER);

            $validSpouseSet = array_flip($member['spouse_ids']);
            $member['spouse_relations'] = array_slice(array_values(array_filter(
                $member['spouse_relations'],
                fn (array $sr): bool => isset($validSpouseSet[$sr['id']])
            )), 0, self::MAX_SPOUSES_PER_MEMBER);

            $parentGraph[$member['id']] = $member['parent_ids'];
        }
        unset($member);

        // Phá vòng lặp cha–con (Cycle breaking) để không bao giờ gây treo thuật toán vẽ cây
        foreach ($cleaned as &$member) {
            $safeParents = [];
            foreach ($member['parent_ids'] as $pid) {
                if (! $this->wouldCreateAncestorCycle($member['id'], $pid, $parentGraph)) {
                    $safeParents[] = $pid;
                }
            }
            $member['parent_ids'] = $safeParents;
            $parentGraph[$member['id']] = $safeParents;
        }
        unset($member);

        return $cleaned;
    }

    /**
     * Chỉ cho phép ảnh raster an toàn (WebP/PNG/JPEG base64 nhỏ gọn) hoặc đường dẫn nội bộ hợp lệ;
     * chặn tuyệt đối SVG (data:image/svg+xml), URL ngoài và bom dung lượng base64.
     */
    protected function sanitizeAvatarUrl(string $raw): string
    {
        $avatar = trim($raw);
        if ($avatar === '' || strlen($avatar) > self::MAX_AVATAR_BYTES) {
            return '';
        }

        if (preg_match('#^data:image/(webp|jpeg|jpg|png);base64,[A-Za-z0-9+/=]+$#', $avatar) === 1) {
            return $avatar;
        }

        if (
            (str_starts_with($avatar, '/storage/') || str_starts_with($avatar, '/assets/'))
            && ! str_contains($avatar, '..')
            && ! str_contains($avatar, '//')
            && preg_match('/[\x00-\x1F\x7F\s"\'<>]/', $avatar) !== 1
        ) {
            return Str::limit($avatar, 255, '');
        }

        return '';
    }

    /**
     * Chỉ cho phép đường dẫn https/http an toàn (ví dụ link Google Maps từ đường / mộ phần).
     */
    protected function sanitizeExternalUrl(string $raw): string
    {
        $url = trim($raw);
        if ($url === '' || strlen($url) > 350) {
            return '';
        }

        if (! preg_match('#^https?://#i', $url) || preg_match('/[\x00-\x1F\x7F\s"\'<>]/', $url) === 1) {
            return '';
        }

        return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    }

    /**
     * Kiểm tra cạnh child -> candidateParent có tạo vòng lặp tổ tiên hay không.
     *
     * @param  array<string, array<int, string>>  $parentGraph
     */
    protected function wouldCreateAncestorCycle(string $childId, string $candidateParentId, array $parentGraph): bool
    {
        $visited = [$childId => true];
        $queue = [$candidateParentId];

        while ($queue !== []) {
            $curr = array_shift($queue);
            if ($curr === $childId) {
                return true;
            }
            if (isset($visited[$curr])) {
                continue;
            }
            $visited[$curr] = true;

            foreach ($parentGraph[$curr] ?? [] as $nextParent) {
                if ($nextParent === $childId) {
                    return true;
                }
                if (! isset($visited[$nextParent])) {
                    $queue[] = $nextParent;
                }
            }
        }

        return false;
    }

    /**
     * Tính thống kê tổng quan cho cây gia phả.
     *
     * @param  array<int, array<string, mixed>>  $members
     * @return array{total_members: int, generations_count: int, living_count: int, memorial_count: int}
     */
    public function computeStats(array $members): array
    {
        $maxGen = 1;
        $living = 0;
        $memorials = 0;

        foreach ($members as $m) {
            $gen = (int) ($m['generation'] ?? 1);
            if ($gen > $maxGen) {
                $maxGen = $gen;
            }
            if (! empty($m['is_alive'])) {
                $living++;
            }
            if (empty($m['is_alive']) && ! empty($m['death_anniversary'])) {
                $memorials++;
            }
        }

        return [
            'total_members' => count($members),
            'generations_count' => $members === [] ? 0 : $maxGen,
            'living_count' => $living,
            'memorial_count' => $memorials,
        ];
    }

    /**
     * Bộ dữ liệu mẫu 4 thế hệ chuẩn Phả Học Việt Nam (15 thành viên: Thủy Tổ, Chính thất + Kế thất, Chi Trưởng/Chi Nhì, Đích Tôn, Dâu/Rể, Con nuôi, Ngày giỗ Âm lịch).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getSampleMembersNguyen(string $surname = 'Nguyễn'): array
    {
        return [
            [
                'id' => 'm1',
                'name' => $surname.' Văn Khang',
                'other_name' => 'Tự Phúc Thiện • Thủy Tổ',
                'courtesy_name' => 'Phúc Thiện',
                'pseudonym' => 'Cổ Loa Cư Sĩ',
                'posthumous_name' => 'Trung Chính Công',
                'title_role' => 'thuy_to',
                'lineage_type' => 'noi_toc',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Trưởng',
                'gender' => 'M',
                'generation' => 1,
                'birth_order' => 1,
                'is_alive' => false,
                'birth_solar' => '1918',
                'birth_lunar' => 'Mậu Ngọ',
                'death_solar' => '1998-09-20',
                'death_lunar' => '15/08 Mậu Dần',
                'death_anniversary' => '15/08',
                'hometown' => 'Cổ Loa, Đông Anh, Hà Nội',
                'residence' => '',
                'burial_place' => 'Nghĩa trang Từ Đường Cổ Loa',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Hán Nôm • Nho học',
                'occupation' => 'Nhà Nho • Thầy Đồ',
                'achievements' => 'Khai cơ dựng Từ Đường dòng họ, sáng lập Quỹ Khuyến Học đầu tiên của làng.',
                'bio' => 'Người đặt nền móng cho Từ Đường dòng họ, nổi tiếng đức độ, trọng học vấn và thương yêu con cháu hai chi.',
                'avatar_url' => '',
                'parent_ids' => [],
                'spouse_ids' => ['m2', 'm2b'],
                'spouse_relations' => [
                    ['id' => 'm2', 'type' => 'chinh_that', 'year' => '1940', 'note' => 'Chính thất'],
                    ['id' => 'm2b', 'type' => 'ke_that', 'year' => '1956', 'note' => 'Kế thất'],
                ],
            ],
            [
                'id' => 'm2',
                'name' => 'Đặng Thị Hạnh',
                'other_name' => 'Hiệu Từ Tâm • Chính Thất',
                'courtesy_name' => '',
                'pseudonym' => 'Từ Tâm',
                'posthumous_name' => 'Từ Hạnh Phu Nhân',
                'title_role' => 'chinh_that',
                'lineage_type' => 'dau_re',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Trưởng',
                'gender' => 'F',
                'generation' => 1,
                'birth_order' => 1,
                'is_alive' => false,
                'birth_solar' => '1922',
                'birth_lunar' => 'Nhâm Tuất',
                'death_solar' => '1955-03-16',
                'death_lunar' => '23/02 Ất Mùi',
                'death_anniversary' => '23/02',
                'hometown' => 'Từ Sơn, Bắc Ninh',
                'residence' => '',
                'burial_place' => 'Nghĩa trang Từ Đường Cổ Loa',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => '',
                'occupation' => 'Nội trợ • Dệt lụa',
                'achievements' => 'Giữ gìn nề nếp gia phong và nuôi dạy các con trưởng thành.',
                'bio' => 'Cụ Bà Chính thất hiền hậu đảm đang, sớm quy tiên để lại đức sáng cho Chi Trưởng.',
                'avatar_url' => '',
                'parent_ids' => [],
                'spouse_ids' => ['m1'],
                'spouse_relations' => [
                    ['id' => 'm1', 'type' => 'chong', 'year' => '1940', 'note' => ''],
                ],
            ],
            [
                'id' => 'm2b',
                'name' => 'Bùi Thị Sen',
                'other_name' => 'Hiệu Diệu Hiền • Kế Thất',
                'courtesy_name' => '',
                'pseudonym' => 'Diệu Hiền',
                'posthumous_name' => 'Từ Hiền Lão Bà',
                'title_role' => 'ke_that',
                'lineage_type' => 'dau_re',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Nhì',
                'gender' => 'F',
                'generation' => 1,
                'birth_order' => 2,
                'is_alive' => false,
                'birth_solar' => '1932',
                'birth_lunar' => 'Nhâm Thân',
                'death_solar' => '2014-06-12',
                'death_lunar' => '15/05 Giáp Ngọ',
                'death_anniversary' => '15/05',
                'hometown' => 'Gia Lâm, Hà Nội',
                'residence' => '',
                'burial_place' => 'Nghĩa trang Từ Đường Cổ Loa',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => '',
                'occupation' => 'Buôn bán nông sản',
                'achievements' => 'Hết lòng chăm lo cả con riêng bà Cả lẫn con ruột, vun đắp Chi Nhì hưng thịnh.',
                'bio' => 'Cụ Bà Kế thất sống thọ 82 tuổi, được con cháu hai chi kính trọng.',
                'avatar_url' => '',
                'parent_ids' => [],
                'spouse_ids' => ['m1'],
                'spouse_relations' => [
                    ['id' => 'm1', 'type' => 'chong', 'year' => '1956', 'note' => ''],
                ],
            ],
            [
                'id' => 'm3',
                'name' => $surname.' Văn Minh',
                'other_name' => 'Trưởng Nam Đời 2',
                'courtesy_name' => 'Minh Đức',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'truong_nam',
                'lineage_type' => 'noi_toc',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Trưởng',
                'gender' => 'M',
                'generation' => 2,
                'birth_order' => 1,
                'is_alive' => false,
                'birth_solar' => '1948-05-10',
                'birth_lunar' => 'Mậu Tý',
                'death_solar' => '2019-11-18',
                'death_lunar' => '22/10 Kỷ Hợi',
                'death_anniversary' => '22/10',
                'hometown' => 'Đông Anh, Hà Nội',
                'residence' => '',
                'burial_place' => 'Viên Minh Viên',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Đại học Giao Thông Vận Tải',
                'occupation' => 'Kỹ sư Cầu Đường',
                'achievements' => 'Chủ trì trùng tu Nhà Thờ Họ năm 2010.',
                'bio' => 'Cả đời cống hiến cho ngành giao thông, là người chủ trì trùng tu Nhà Thờ Họ năm 2010.',
                'avatar_url' => '',
                'parent_ids' => ['m1', 'm2'],
                'spouse_ids' => ['m4'],
                'spouse_relations' => [
                    ['id' => 'm4', 'type' => 'chinh_that', 'year' => '1975', 'note' => ''],
                ],
            ],
            [
                'id' => 'm4',
                'name' => 'Hoàng Thị Lan',
                'other_name' => 'Bà Cả • Chi Trưởng',
                'courtesy_name' => '',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'chinh_that',
                'lineage_type' => 'dau_re',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Trưởng',
                'gender' => 'F',
                'generation' => 2,
                'birth_order' => 1,
                'is_alive' => true,
                'birth_solar' => '1952-08-14',
                'birth_lunar' => 'Nhâm Thìn',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Hà Đông, Hà Nội',
                'residence' => 'Đông Anh, Hà Nội',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Đại học Sư Phạm Hà Nội',
                'occupation' => 'Giáo viên Ngữ Văn (Đã nghỉ hưu)',
                'achievements' => 'Nhà giáo Ưu tú cấp Huyện.',
                'bio' => 'Người giữ lửa truyền thống hiếu học cho cả chi trưởng.',
                'avatar_url' => '',
                'parent_ids' => [],
                'spouse_ids' => ['m3'],
                'spouse_relations' => [
                    ['id' => 'm3', 'type' => 'chong', 'year' => '1975', 'note' => ''],
                ],
            ],
            [
                'id' => 'm5',
                'name' => $surname.' Thị Mai',
                'other_name' => 'Trưởng Nữ Đời 2',
                'courtesy_name' => '',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'truong_nu',
                'lineage_type' => 'noi_toc',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Ngoại',
                'gender' => 'F',
                'generation' => 2,
                'birth_order' => 2,
                'is_alive' => true,
                'birth_solar' => '1954-03-21',
                'birth_lunar' => 'Giáp Ngọ',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Đông Anh, Hà Nội',
                'residence' => 'Cầu Giấy, Hà Nội',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Đại học Y Hà Nội',
                'occupation' => 'Bác sĩ Nhi Khoa',
                'achievements' => 'Thầy thuốc Ưu tú.',
                'bio' => 'Tận tâm với nghề y, thường xuyên tổ chức khám sức khỏe cho người cao tuổi trong họ.',
                'avatar_url' => '',
                'parent_ids' => ['m1', 'm2'],
                'spouse_ids' => ['m5h'],
                'spouse_relations' => [
                    ['id' => 'm5h', 'type' => 'chong', 'year' => '1979', 'note' => ''],
                ],
            ],
            [
                'id' => 'm5h',
                'name' => 'Lê Quang Hải',
                'other_name' => 'Phu Quân',
                'courtesy_name' => '',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'phu_quan',
                'lineage_type' => 'dau_re',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Ngoại',
                'gender' => 'M',
                'generation' => 2,
                'birth_order' => 1,
                'is_alive' => true,
                'birth_solar' => '1952-11-08',
                'birth_lunar' => 'Nhâm Thìn',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Thái Bình',
                'residence' => 'Cầu Giấy, Hà Nội',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Đại học Bách Khoa',
                'occupation' => 'Kỹ sư Cơ khí',
                'achievements' => '',
                'bio' => 'Con rể cả, luôn đồng hành cùng các hoạt động xây dựng nhà thờ họ.',
                'avatar_url' => '',
                'parent_ids' => [],
                'spouse_ids' => ['m5'],
                'spouse_relations' => [
                    ['id' => 'm5', 'type' => 'chinh_that', 'year' => '1979', 'note' => ''],
                ],
            ],
            [
                'id' => 'm6',
                'name' => $surname.' Văn Hùng',
                'other_name' => 'Thứ Nam • Trưởng Chi Nhì',
                'courtesy_name' => 'Hùng Tâm',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'truong_chi',
                'lineage_type' => 'noi_toc',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Nhì',
                'gender' => 'M',
                'generation' => 2,
                'birth_order' => 3,
                'is_alive' => true,
                'birth_solar' => '1958-12-02',
                'birth_lunar' => 'Mậu Tuất',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Đông Anh, Hà Nội',
                'residence' => 'Long Biên, Hà Nội',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Đại học Kinh tế Quốc dân',
                'occupation' => 'Doanh nhân',
                'achievements' => 'Trưởng Ban Quỹ Khuyến Học Dòng Họ.',
                'bio' => 'Con trưởng của Cụ Bà Kế thất Bùi Thị Sen, phụ trách Quỹ Khuyến Học của dòng họ.',
                'avatar_url' => '',
                'parent_ids' => ['m1', 'm2b'],
                'spouse_ids' => ['m7'],
                'spouse_relations' => [
                    ['id' => 'm7', 'type' => 'chinh_that', 'year' => '1985', 'note' => ''],
                ],
            ],
            [
                'id' => 'm7',
                'name' => 'Vũ Thị Ngọc',
                'other_name' => 'Phu Nhân Chi Nhì',
                'courtesy_name' => '',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'chinh_that',
                'lineage_type' => 'dau_re',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Nhì',
                'gender' => 'F',
                'generation' => 2,
                'birth_order' => 1,
                'is_alive' => true,
                'birth_solar' => '1961-06-15',
                'birth_lunar' => 'Tân Sửu',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Hải Phòng',
                'residence' => 'Long Biên, Hà Nội',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Học viện Tài chính',
                'occupation' => 'Kế toán trưởng',
                'achievements' => '',
                'bio' => '',
                'avatar_url' => '',
                'parent_ids' => [],
                'spouse_ids' => ['m6'],
                'spouse_relations' => [
                    ['id' => 'm6', 'type' => 'chong', 'year' => '1985', 'note' => ''],
                ],
            ],
            [
                'id' => 'm8',
                'name' => $surname.' Hoàng Nam',
                'other_name' => 'Trưởng Tộc Đời 3',
                'courtesy_name' => 'Nam Phong',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'toc_truong',
                'lineage_type' => 'noi_toc',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Trưởng',
                'gender' => 'M',
                'generation' => 3,
                'birth_order' => 1,
                'is_alive' => true,
                'birth_solar' => '1978-09-09',
                'birth_lunar' => 'Mậu Ngọ',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Hà Nội',
                'residence' => 'Tây Hồ, Hà Nội',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Đại học Kiến Trúc Hà Nội',
                'occupation' => 'Kiến trúc sư',
                'achievements' => 'Chủ biên số hóa Gia Phả Dòng Họ.',
                'bio' => 'Người khởi xướng số hóa gia phả online để kết nối các thế hệ con cháu ở trong và ngoài nước.',
                'avatar_url' => '',
                'parent_ids' => ['m3', 'm4'],
                'spouse_ids' => ['m9'],
                'spouse_relations' => [
                    ['id' => 'm9', 'type' => 'chinh_that', 'year' => '2006', 'note' => ''],
                ],
            ],
            [
                'id' => 'm9',
                'name' => 'Trần Minh Anh',
                'other_name' => 'Trưởng Tộc Phu Nhân',
                'courtesy_name' => '',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'chinh_that',
                'lineage_type' => 'dau_re',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Trưởng',
                'gender' => 'F',
                'generation' => 3,
                'birth_order' => 1,
                'is_alive' => true,
                'birth_solar' => '1981-02-19',
                'birth_lunar' => 'Tân Dậu',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'TP. Hồ Chí Minh',
                'residence' => 'Tây Hồ, Hà Nội',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Thạc sĩ Ngôn ngữ học',
                'occupation' => 'Giảng viên Đại học',
                'achievements' => '',
                'bio' => '',
                'avatar_url' => '',
                'parent_ids' => [],
                'spouse_ids' => ['m8'],
                'spouse_relations' => [
                    ['id' => 'm8', 'type' => 'chong', 'year' => '2006', 'note' => ''],
                ],
            ],
            [
                'id' => 'm10',
                'name' => $surname.' Thu Hà',
                'other_name' => 'Thứ Nữ Đời 3',
                'courtesy_name' => '',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'thu_nu',
                'lineage_type' => 'noi_toc',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Trưởng',
                'gender' => 'F',
                'generation' => 3,
                'birth_order' => 2,
                'is_alive' => true,
                'birth_solar' => '1983-11-04',
                'birth_lunar' => 'Quý Hợi',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Hà Nội',
                'residence' => 'Quận 1, TP. HCM',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Thạc sĩ Tài chính',
                'occupation' => 'Chuyên gia Tài chính',
                'achievements' => '',
                'bio' => '',
                'avatar_url' => '',
                'parent_ids' => ['m3', 'm4'],
                'spouse_ids' => [],
                'spouse_relations' => [],
            ],
            [
                'id' => 'm11',
                'name' => $surname.' Quốc Bảo',
                'other_name' => 'Trưởng Nam Chi Nhì',
                'courtesy_name' => '',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'truong_nam',
                'lineage_type' => 'noi_toc',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Nhì',
                'gender' => 'M',
                'generation' => 3,
                'birth_order' => 1,
                'is_alive' => true,
                'birth_solar' => '1988-07-22',
                'birth_lunar' => 'Mậu Thìn',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Hà Nội',
                'residence' => 'Long Biên, Hà Nội',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Đại học Công nghệ',
                'occupation' => 'Kỹ sư Phần mềm',
                'achievements' => '',
                'bio' => '',
                'avatar_url' => '',
                'parent_ids' => ['m6', 'm7'],
                'spouse_ids' => [],
                'spouse_relations' => [],
            ],
            [
                'id' => 'm11b',
                'name' => $surname.' Minh Khang',
                'other_name' => 'Dưỡng Tử (Con Nuôi)',
                'courtesy_name' => '',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => '',
                'lineage_type' => 'con_nuoi',
                'child_relation' => 'nuoi',
                'clan_branch' => 'Chi Nhì',
                'gender' => 'M',
                'generation' => 3,
                'birth_order' => 2,
                'is_alive' => true,
                'birth_solar' => '1993-02-14',
                'birth_lunar' => 'Quý Dậu',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Hà Nội',
                'residence' => 'Đà Nẵng',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'Đại học Mỹ thuật Công nghiệp',
                'occupation' => 'Nhà Thiết kế',
                'achievements' => '',
                'bio' => 'Con nuôi của ông Hùng và bà Ngọc, lớn lên trong sự yêu thương của cả dòng họ.',
                'avatar_url' => '',
                'parent_ids' => ['m6', 'm7'],
                'spouse_ids' => [],
                'spouse_relations' => [],
            ],
            [
                'id' => 'm12',
                'name' => $surname.' Gia Huy',
                'other_name' => 'Đích Tôn Đời 4',
                'courtesy_name' => '',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'dich_ton',
                'lineage_type' => 'noi_toc',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Trưởng',
                'gender' => 'M',
                'generation' => 4,
                'birth_order' => 1,
                'is_alive' => true,
                'birth_solar' => '2008-10-15',
                'birth_lunar' => 'Mậu Tý',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Hà Nội',
                'residence' => 'Tây Hồ, Hà Nội',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'THPT Chuyên Tin',
                'occupation' => 'Học sinh Chuyên Tin',
                'achievements' => 'Giải Nhì Tin học Trẻ Thành phố.',
                'bio' => '',
                'avatar_url' => '',
                'parent_ids' => ['m8', 'm9'],
                'spouse_ids' => [],
                'spouse_relations' => [],
            ],
            [
                'id' => 'm13',
                'name' => $surname.' Bảo Ngọc',
                'other_name' => 'Út Nữ Đời 4',
                'courtesy_name' => '',
                'pseudonym' => '',
                'posthumous_name' => '',
                'title_role' => 'ut_nu',
                'lineage_type' => 'noi_toc',
                'child_relation' => 'ruot',
                'clan_branch' => 'Chi Trưởng',
                'gender' => 'F',
                'generation' => 4,
                'birth_order' => 2,
                'is_alive' => true,
                'birth_solar' => '2012-04-06',
                'birth_lunar' => 'Nhâm Thìn',
                'death_solar' => '',
                'death_lunar' => '',
                'death_anniversary' => '',
                'hometown' => 'Hà Nội',
                'residence' => 'Tây Hồ, Hà Nội',
                'burial_place' => '',
                'burial_maps_url' => '',
                'phone' => '',
                'education' => 'THCS',
                'occupation' => 'Học sinh',
                'achievements' => '',
                'bio' => '',
                'avatar_url' => '',
                'parent_ids' => ['m8', 'm9'],
                'spouse_ids' => [],
                'spouse_relations' => [],
            ],
        ];
    }
}
