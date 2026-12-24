<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\TarotReading;
use App\Models\TarotReadingFollowup;
use App\Models\TarotReadingJournal;
use App\Models\User;
use App\Services\AiQuotaConfigService;
use App\Services\AiUsageLedger;
use App\Services\FeatureAccess;
use App\Services\PlanAccessService;
use App\Services\Tarot\TarotAiInterpreterService;
use App\Services\Tarot\TarotDeckRegistry;
use App\Services\Tarot\TarotInterpretationRuleEngine;
use App\Services\Tarot\TarotRandomizationEngine;
use App\Services\Tarot\TarotSafetyGuardService;
use App\Services\Tarot\TarotSeoArticleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Controller Mây Hẹn – The Art of Tarot (/tarot).
 *
 * - Hỗ trợ trải bài miễn phí thực chất cho cả khách (1 lá, 3 lá) và thành viên đăng nhập (AI 6 tầng, Celtic Cross 10 lá, Mây Hẹn Nhân Duyên 7 lá, Sổ Bài Tarot).
 * - Fisher–Yates CSPRNG chạy phía máy chủ; người dùng chọn từng vị trí thật từ 78 lá đã xáo (rút không hoàn lại).
 * - Trang kết quả cá nhân riêng tư tuyệt đối (403 với người lạ, noindex).
 */
class TarotController extends Controller
{
    public const CATEGORIES = [
        'general' => 'Tổng quan & Định hướng',
        'love' => 'Tình yêu & Nhân duyên',
        'marriage' => 'Chuẩn bị kết hôn & Hôn nhân',
        'family' => 'Gia đình & Tổ ấm',
        'work' => 'Công việc & Sự nghiệp',
        'finance' => 'Tài chính & Quản trị',
        'growth' => 'Phát triển bản thân',
    ];

    public const RELATIONSHIP_STAGES = [
        'single' => 'Độc thân',
        'dating' => 'Đang tìm hiểu / Đang yêu',
        'long_distance' => 'Yêu xa',
        'pre_marriage' => 'Chuẩn bị kết hôn',
        'married' => 'Vợ chồng',
        'breakup' => 'Sau chia tay / Chữa lành',
    ];

    public const TIER_LIMITS = [
        'free' => [
            'label' => 'Free (Chỉ xem cơ bản)',
            'daily_limit' => 0,
            'cooldown_seconds' => 0,
            'cooldown_label' => 'Chỉ xem cơ bản',
            'max_card_count' => 3,
            'allow_manual_physical' => false,
            'max_followups' => 0,
        ],
        'premium' => [
            'label' => 'Premium (0đ)',
            'daily_limit' => 1,
            'cooldown_seconds' => 300,
            'cooldown_label' => '5 phút/lượt',
            'max_card_count' => 3,
            'allow_manual_physical' => false,
            'max_followups' => 3,
        ],
        'plus' => [
            'label' => 'Plus',
            'daily_limit' => 3,
            'cooldown_seconds' => 300,
            'cooldown_label' => '5 phút/lượt',
            'max_card_count' => 5,
            'allow_manual_physical' => true,
            'max_followups' => 6,
        ],
        'pro' => [
            'label' => 'Pro',
            'daily_limit' => 10,
            'cooldown_seconds' => 300,
            'cooldown_label' => '5 phút/lượt',
            'max_card_count' => 10,
            'allow_manual_physical' => true,
            'max_followups' => 8,
        ],
    ];

    public function __construct(
        protected TarotDeckRegistry $registry,
        protected TarotRandomizationEngine $randomizer,
        protected TarotInterpretationRuleEngine $ruleEngine,
        protected TarotAiInterpreterService $interpreter,
        protected TarotSafetyGuardService $safetyGuard,
        protected PlanAccessService $planAccess
    ) {}

    /**
     * Landing page chính (/tarot) & các điểm vào theo chủ đề (/tarot/tinh-yeu, /tarot/hom-nay, /tarot/celtic-cross).
     */
    public function index(Request $request, ?string $presetSpread = null, ?string $presetCategory = null): View
    {
        $user = $request->user();
        $canUseTarot = $this->canUseWithPremiumLogin($user);
        $currentPlanSlug = $user
            ? ($user->isAdmin() ? 'pro' : $this->planAccess->getEffectivePlanSlug($user))
            : 'guest';
        $currentPlanLabel = $user
            ? $this->planAccess->getTierLabel($currentPlanSlug)
            : 'Chưa đăng nhập';
        $tarotQuota = $this->getUserQuota($canUseTarot ? $user : null);
        $canUseAi = $canUseTarot;
        $spreads = $this->registry->getAllSpreads();
        $manifest = $this->registry->getManifest();
        $cardsLight = array_map(fn (array $c): array => [
            'card_id' => $c['card_id'],
            'slug' => $c['slug'],
            'roman' => $c['roman'],
            'name_en' => $c['name_en'],
            'name_vi' => $c['name_vi'],
            'arcana' => $c['arcana'],
            'suit' => $c['suit'],
            'element' => $c['element'],
        ], $this->registry->getAllCards());

        $recentReadings = $user
            ? TarotReading::where('user_id', $user->id)
                ->where('status', 'COMPLETED')
                ->latest('id')
                ->limit(4)
                ->get()
            : collect();

        $todayKey = now('Asia/Ho_Chi_Minh')->format('Y-m-d');
        $todayDaily = $user
            ? TarotReading::where('user_id', $user->id)
                ->where('spread_id', 'daily_one')
                ->where('daily_key', $todayKey)
                ->where('status', 'COMPLETED')
                ->first()
            : null;

        $pageMeta = match ($presetSpread) {
            'celtic_cross_10' => [
                'variant' => 'celtic',
                'title' => 'Trải Bài Tarot Celtic Cross 10 Lá Online — Giải Mã Chuyên Sâu',
                'h1' => 'Trải Bài Tarot Celtic Cross 10 Lá Online',
                'eyebrow' => '✦ MÂY HẸN – THE ART OF TAROT · CELTIC CROSS 10 LÁ',
                'subtitle' => 'Kiểu trải bài cổ điển toàn diện nhất của hệ thống Rider–Waite–Smith: soi chiếu đủ 10 tầng từ hoàn cảnh trung tâm, thách thức cắt ngang 90°, nền tảng tiềm thức đến hướng kết quả có điều kiện.',
                'meta_description' => 'Trải bài Tarot Celtic Cross 10 lá online miễn phí chuẩn Rider–Waite–Smith tại Mây Hẹn. Công bố minh bạch 10 vị trí, lá số 2 cắt ngang 90° giữ nguyên chiều Xuôi/Ngược và luận giải 6 tầng.',
                'canonical' => route('tarot.celtic'),
            ],
            'five_love' => [
                'variant' => 'love',
                'title' => 'Xem Tarot Tình Yêu Online Miễn Phí — Nhân Duyên & Hôn Nhân',
                'h1' => 'Xem Tarot Tình Yêu Online Miễn Phí',
                'eyebrow' => '✦ MÂY HẸN – THE ART OF TAROT · TÌNH YÊU & NHÂN DUYÊN',
                'subtitle' => 'Soi chiếu trung thực tâm thế bản thân, nhịp kết nối giữa hai người và những điều cần vun đắp cho tình yêu, chuẩn bị kết hôn và đời sống gia đình — không đọc trộm suy nghĩ, không chấm % vô căn cứ.',
                'meta_description' => 'Xem Tarot Tình Yêu online miễn phí chuẩn 78 lá Rider–Waite–Smith tại Mây Hẹn: trải bài 3 lá, 5 lá chuyên sâu và Hành Trình Nhân Duyên 7 lá độc quyền cho cặp đôi.',
                'canonical' => route('tarot.love'),
            ],
            'daily_one' => [
                'variant' => 'daily',
                'title' => 'Tarot Hôm Nay 1 Lá Miễn Phí — Thông Điệp Chiêm Nghiệm Mỗi Ngày',
                'h1' => 'Tarot Hôm Nay — Rút 1 Lá Bài Cho Ngày Mới',
                'eyebrow' => '✦ MÂY HẸN – THE ART OF TAROT · TAROT HÔM NAY',
                'subtitle' => 'Dành 1 phút tĩnh tâm mỗi sáng để rút một lá bài Rider–Waite–Smith, nhận từ khóa trọng tâm và một hành động nhỏ giúp ngày hôm nay sáng rõ, điềm tĩnh hơn.',
                'meta_description' => 'Xem Tarot Hôm Nay 1 lá miễn phí chuẩn Rider–Waite–Smith tại Mây Hẹn. Xáo bài CSPRNG Fisher–Yates minh bạch, giữ ổn định lá bài theo ngày cho thành viên.',
                'canonical' => route('tarot.daily'),
            ],
            default => [
                'variant' => 'main',
                'title' => 'Xem Tarot Online & Bói Bài Tarot Online Miễn Phí',
                'h1' => 'Xem Tarot Online & Bói Bài Tarot Online Miễn Phí',
                'eyebrow' => '✦ MÂY HẸN – THE ART OF TAROT · RIDER–WAITE–SMITH 78 LÁ',
                'subtitle' => 'Trải bài chuẩn 78 lá Rider–Waite–Smith (Strength VIII · Justice XI) trên vòng cung nhung 3D. Xáo bài ngẫu nhiên CSPRNG Fisher–Yates, rút không hoàn lại có mã xác thực SHA-256 và luận giải 6 tầng nhân văn.',
                'meta_description' => 'Xem Tarot Online & Bói Bài Tarot Online Miễn Phí theo chuẩn 78 lá Rider–Waite–Smith tại Mây Hẹn – The Art of Tarot. Hỗ trợ 1 lá, 3 lá, chuyên sâu 5 lá và luận giải 6 tầng.',
                'canonical' => route('tarot.index'),
            ],
        };

        $tierSummary = $this->buildTierEntitlementSummary();
        $seoFaqs = $this->buildSeoFaqs($tierSummary);
        $relatedTools = [
            ['label' => 'Tra Cứu Thần Số Học', 'desc' => 'Đường Đời, Biểu đồ 3×3 & 4 Đỉnh Cao', 'url' => route('numerology.index')],
            ['label' => 'Lập Lá Số Tử Vi', 'desc' => 'Thiên bàn 12 cung chuẩn Nam Phái', 'url' => route('tuvi.index')],
            ['label' => 'Tra Cứu Bát Tự Tứ Trụ', 'desc' => 'Lập trụ theo tiết khí & Giờ Mặt Trời', 'url' => route('bazi.index')],
            ['label' => 'Tra Cao Ly Đầu Hình', 'desc' => '120 tổ hợp Can Chi dân gian', 'url' => route('marriage.caoly.index')],
            ['label' => 'Gieo Quẻ Kinh Dịch', 'desc' => '64 quẻ Chu Dịch & 3 đồng xu', 'url' => route('iching.index')],
            ['label' => 'Xem Lịch Âm Hôm Nay', 'desc' => 'Đổi ngày Âm – Dương chuẩn UTC+7', 'url' => route('calendar.index')],
            ['label' => 'Đếm Ngày Yêu Online', 'desc' => 'Lưu cột mốc & nhật ký cặp đôi', 'url' => route('love_counter.index')],
        ];

        return view('client.pages.tarot.index', [
            'manifest' => $manifest,
            'spreads' => $spreads,
            'categories' => self::CATEGORIES,
            'relationshipStages' => self::RELATIONSHIP_STAGES,
            'cardsLight' => $cardsLight,
            'canUseAi' => $canUseAi,
            'canUseTarot' => $canUseTarot,
            'currentPlanSlug' => $currentPlanSlug,
            'currentPlanLabel' => $currentPlanLabel,
            'tarotQuota' => $tarotQuota,
            'tierSummary' => $tierSummary,
            'seoFaqs' => $seoFaqs,
            'relatedTools' => $relatedTools,
            'presetSpread' => $presetSpread ?: 'three_love',
            'presetCategory' => $presetCategory ?: 'love',
            'pageMeta' => $pageMeta,
            'recentReadings' => $recentReadings,
            'todayDaily' => $todayDaily,
        ]);
    }

    /**
     * Bảng tổng hợp quyền lợi 4 gói từ Single Source of Truth (TIER_LIMITS + AiQuotaConfigService).
     *
     * @return array<string, array{slug: string, label: string, daily_limit: int, cooldown_label: string, max_card_count: int, allow_manual_physical: bool, max_followups: int, quota_text: string}>
     */
    protected function buildTierEntitlementSummary(): array
    {
        $quotaCfg = app(AiQuotaConfigService::class);
        $summary = [];
        foreach (self::TIER_LIMITS as $slug => $base) {
            $merged = array_merge($base, $quotaCfg->getPolicy('tarot', $slug));
            $summary[$slug] = [
                'slug' => $slug,
                'label' => (string) ($merged['label'] ?? $slug),
                'daily_limit' => (int) ($merged['daily_limit'] ?? 0),
                'cooldown_label' => (string) ($merged['cooldown_label'] ?? ''),
                'max_card_count' => (int) ($merged['max_card_count'] ?? 3),
                'allow_manual_physical' => app(FeatureAccess::class)->tierAllows('tarot_manual', (string) $slug),
                'max_followups' => (int) ($merged['max_followups'] ?? 0),
                'quota_text' => $quotaCfg->formatTierSummary($slug, 'tarot'),
            ];
        }

        return $summary;
    }

    /**
     * 10 câu hỏi FAQ chuẩn AEO phản ánh trung thực cấu trúc dữ liệu, thuật toán và quyền lợi thực tế.
     *
     * @param  array<string, array<string, mixed>>  $tierSummary
     * @return list<array{question: string, answer: string}>
     */
    protected function buildSeoFaqs(array $tierSummary): array
    {
        $premiumText = (string) ($tierSummary['premium']['quota_text'] ?? '1 lượt/ngày');
        $plusText = (string) ($tierSummary['plus']['quota_text'] ?? '3 lượt/ngày');
        $proText = (string) ($tierSummary['pro']['quota_text'] ?? '10 lượt/ngày');

        return [
            [
                'question' => 'Tarot là gì và bộ bài Tarot có bao nhiêu lá?',
                'answer' => 'Tarot là hệ thống gồm 78 lá bài biểu tượng xuất hiện tại châu Âu từ thế kỷ XV và chuẩn hóa hiện đại qua bộ Rider–Waite–Smith (1909). Bộ bài gồm 22 lá Ẩn Chính (Major Arcana, Strength ở vị trí VIII và Justice ở vị trí XI) và 56 lá Ẩn Phụ (Minor Arcana) chia đều thành 4 bộ Gậy (Wands), Cốc (Cups), Kiếm (Swords) và Tiền/Xu (Pentacles), mỗi bộ 14 lá.',
            ],
            [
                'question' => 'Xem Tarot online tại Mây Hẹn có miễn phí và cần đăng nhập không?',
                'answer' => "Bạn có thể tra cứu Bách Khoa 78 Lá Bài hoàn toàn miễn phí không cần đăng nhập. Để xáo bài, tự chọn lá trên bàn 3D và nhận luận giải 6 tầng: tài khoản đăng nhập miễn phí (gói Thành Viên Premium 0đ) được mở trải bài 1–3 lá ({$premiumText}); gói Plus mở thêm trải bài 5 lá & nhập bài vật lý ({$plusText}); gói Pro mở khóa Hành Trình Nhân Duyên 7 lá & Celtic Cross 10 lá ({$proText}).",
            ],
            [
                'question' => 'AI có tự chọn lá bài hoặc thay đổi kết quả trải bài không?',
                'answer' => 'Không. Bộ máy xáo bài (Fisher–Yates CSPRNG) và hệ thống luận giải AI tách biệt hoàn toàn. AI chỉ nhận danh sách các lá bạn đã rút cùng chiều Xuôi/Ngược và ý nghĩa chuẩn từ kho dữ liệu để tổng hợp giải thích, tuyệt đối không tự chọn, thêm hoặc đảo chiều lá bài.',
            ],
            [
                'question' => 'Mây Hẹn xáo bài và dùng SHA-256 Commitment Hash như thế nào?',
                'answer' => 'Khi tạo phiên trải bài, máy chủ xáo đủ 78 lá duy nhất bằng hàm CSPRNG random_int theo thuật toán Fisher–Yates, rút không hoàn lại 100%, tạo chuỗi nonce ngẫu nhiên và công bố mã băm SHA-256 trước khi bạn chọn vị trí. Mã cam kết này giúp xác minh bộ bài đã khóa không bị sửa đổi sau thời điểm công bố, tuy nhiên không phải bằng chứng tuyệt đối rằng máy chủ không thể tự chọn trước từ phía vận hành.',
            ],
            [
                'question' => 'Lá bài Tarot Ngược (Reversed) có phải điềm xấu không?',
                'answer' => 'Không. Trong diễn giải Rider–Waite–Smith hiện đại, lá ngược không mang nghĩa xui xẻo hay tai họa. Tùy vị trí và ngữ cảnh, lá ngược thường gợi ý năng lượng đang hướng vào bên trong, cần thêm thời gian, bị chững lại tạm thời hoặc cần điều chỉnh sự cân bằng.',
            ],
            [
                'question' => 'Nên chọn trải bài 1 lá, 3 lá, 5 lá hay Celtic Cross 10 lá?',
                'answer' => 'Trải bài 1 lá (Tarot Hôm Nay hoặc Lời Khuyên) phù hợp để lấy một điểm neo suy ngẫm nhanh; 3 lá phù hợp nhìn mạch Quá khứ – Hiện tại – Hướng phát triển hoặc 3 góc nhìn Tình yêu; 5 lá giúp soi thêm nguyên nhân ẩn và nguồn lực; còn Celtic Cross 10 lá phù hợp bối cảnh nhiều yếu tố tác động. Số lá nhiều hơn giúp mở rộng góc nhìn, không làm Tarot dự đoán chắc chắn hơn.',
            ],
            [
                'question' => 'Tarot Hôm Nay có thay đổi khi tải lại trang không?',
                'answer' => 'Không. Khi thành viên đã đăng nhập hoàn tất trải bài Tarot Hôm Nay, hệ thống gắn khóa ngày theo múi giờ Việt Nam (Asia/Ho_Chi_Minh) nên lá bài được giữ ổn định trong suốt ngày đó và không đổi khi bạn tải lại trang.',
            ],
            [
                'question' => 'Có thể nhập lá bài từ bộ Tarot vật lý để tra cứu không?',
                'answer' => 'Có. Chế độ Nhập Lá Từ Bộ Bài Vật Lý (dành cho thành viên từ gói '.app(FeatureAccess::class)->planName('tarot_manual').' trở lên) cho phép bạn tự chọn kiểu trải bài, từng lá bài và chiều Xuôi/Ngược đã rút ngoài đời thật mà không gọi bộ máy xáo bài trực tuyến.',
            ],
            [
                'question' => 'Xem Tarot online có chính xác và dự đoán được tương lai không?',
                'answer' => 'Về mặt kỹ thuật, bạn có thể kiểm chứng tính ngẫu nhiên của thuật toán xáo bài và sự nhất quán của dữ liệu 78 lá. Tuy nhiên, Tarot là hệ thống biểu tượng chiêm nghiệm truyền thống, chưa có bằng chứng khoa học chứng minh khả năng tiên tri tương lai, đọc suy nghĩ người khác hay thay thế tư vấn y tế, pháp lý và tài chính.',
            ],
            [
                'question' => 'Câu hỏi Tarot và Sổ Bài cá nhân có được bảo mật không?',
                'answer' => 'Mọi phiên trải bài và Sổ Bài đều mặc định ở chế độ riêng tư (trả lỗi 403 với người lạ và gắn thẻ noindex chặn công cụ tìm kiếm). Bạn có thể chọn ẩn câu hỏi khi lưu hoặc chia sẻ, xóa vĩnh viễn bất kỳ lúc nào, và thông tin định danh như họ tên thật hay email không được gửi sang mô hình AI.',
            ],
        ];
    }

    /**
     * Tạo phiên trải bài mới: xáo đủ 78 lá RWS bằng Fisher–Yates CSPRNG và khóa bộ bài trên server.
     */
    public function createSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'spread_id' => ['required', 'string', 'max:60'],
            'orientation_mode' => ['nullable', 'in:upright_only,upright_reversed'],
            'selection_mode' => ['nullable', 'in:interactive,quick'],
            'category' => ['nullable', 'string', 'max:40'],
            'relationship_stage' => ['nullable', 'string', 'max:40'],
            'question' => ['nullable', 'string', 'max:360'],
            'context_note' => ['nullable', 'string', 'max:700'],
            'is_question_redacted' => ['nullable', 'boolean'],
            'cut_index' => ['nullable', 'integer', 'min:1', 'max:77'],
        ]);

        $spread = $this->registry->findSpread($validated['spread_id']);
        if (! $spread) {
            return response()->json(['success' => false, 'message' => 'Kiểu trải bài không tồn tại.'], 422);
        }

        $user = $request->user();
        if (! $this->canUseWithPremiumLogin($user)) {
            return response()->json([
                'success' => false,
                'code' => 'AUTH_REQUIRED',
                'login_url' => route('login', ['redirect' => route('tarot.index')]),
                'message' => 'Vui lòng đăng nhập tài khoản Mây Hẹn (miễn phí 0đ) để xáo bài và xem luận giải Tarot AI 6 tầng.',
            ], 401);
        }

        $question = trim((string) ($validated['question'] ?? ''));
        $contextNote = trim((string) ($validated['context_note'] ?? ''));
        $safety = $this->safetyGuard->assessText($question.' '.$contextNote);
        if (! $safety['allow']) {
            return response()->json([
                'success' => false,
                'code' => 'SAFETY_CRISIS_BLOCK',
                'safety' => $safety,
                'message' => $safety['notice'],
            ], 422);
        }

        $quota = $this->getUserQuota($user);
        $cardCount = (int) ($spread['card_count'] ?? 1);
        if ($cardCount > $quota['max_card_count']) {
            $neededPlan = $cardCount <= 5 ? 'Plus' : 'Pro';

            return response()->json([
                'success' => false,
                'code' => 'PLAN_UPGRADE_REQUIRED',
                'upgrade_url' => route('pricing'),
                'message' => "Trải bài {$spread['name']} ({$cardCount} lá) dành cho thành viên gói {$neededPlan} trở lên. Gói hiện tại của bạn hỗ trợ tối đa {$quota['max_card_count']} lá.",
            ], 403);
        }

        if ($quota['daily_remaining'] <= 0) {
            return response()->json([
                'success' => false,
                'code' => 'DAILY_LIMIT_REACHED',
                'upgrade_url' => route('pricing'),
                'message' => "Bạn đã dùng hết {$quota['daily_limit']} lượt xem Tarot hôm nay của gói {$quota['plan_label']}. Hãy nâng cấp gói hoặc quay lại vào ngày mai.",
            ], 429);
        }

        if ($quota['cooldown_seconds'] > 0) {
            return response()->json([
                'success' => false,
                'code' => 'COOLDOWN_ACTIVE',
                'cooldown_seconds' => $quota['cooldown_seconds'],
                'message' => "Vui lòng đợi thêm {$quota['cooldown_seconds']} giây trước lượt trải bài tiếp theo ({$quota['cooldown_label']}).",
            ], 429);
        }

        $orientationMode = (string) ($validated['orientation_mode'] ?? 'upright_reversed');
        $selectionMode = (string) ($validated['selection_mode'] ?? 'interactive');
        $todayKey = now('Asia/Ho_Chi_Minh')->format('Y-m-d');

        // Tarot Hôm Nay: giữ ổn định 1 lá/ngày cho thành viên (không đổi khi tải lại trang)
        if ($spread['spread_id'] === 'daily_one' && $user) {
            $existingDaily = TarotReading::where('user_id', $user->id)
                ->where('spread_id', 'daily_one')
                ->where('daily_key', $todayKey)
                ->where('status', 'COMPLETED')
                ->first();
            if ($existingDaily) {
                return response()->json([
                    'success' => true,
                    'already_completed_today' => true,
                    'result_url' => route('tarot.show', $existingDaily->slug),
                ]);
            }
        }

        // Chống rút lặp nhẹ nhàng nếu vừa hỏi cùng câu hỏi trong 20 phút gần nhất
        $repeatHint = null;
        if ($user && mb_strlen($question, 'UTF-8') >= 8) {
            $recentSame = TarotReading::where('user_id', $user->id)
                ->where('status', 'COMPLETED')
                ->where('question', $question)
                ->where('created_at', '>=', now()->subMinutes(20))
                ->latest('id')
                ->first();
            if ($recentSame) {
                $repeatHint = 'Bạn đã có một trải bài cho câu hỏi này gần đây. Bạn vẫn có thể tiếp tục hoặc đọc lại trải bài trước để chiêm nghiệm sâu hơn.';
            }
        }

        $shuffled = $this->randomizer->createShuffledDeck($orientationMode);
        $deck = $shuffled['deck'];
        if (! empty($validated['cut_index'])) {
            $deck = $this->randomizer->cutDeck($deck, (int) $validated['cut_index']);
            $shuffled['commitment_hash'] = $this->randomizer->computeCommitmentHash($deck, $shuffled['commitment_nonce']);
        }

        $sessionToken = Str::random(40);
        $slug = 'tarot-'.Str::slug($spread['short_name']).'-'.Str::lower(Str::random(7));

        $reading = TarotReading::create([
            'user_id' => $user?->id,
            'guest_session_id' => $user ? null : $request->session()->getId(),
            'session_token' => $sessionToken,
            'slug' => $slug,
            'status' => 'SHUFFLED',
            'deck_id' => TarotDeckRegistry::DEFAULT_DECK_ID,
            'deck_version' => (string) ($this->registry->getManifest()['deck_version'] ?? '1.0.0'),
            'spread_id' => $spread['spread_id'],
            'spread_version' => '1.0.0',
            'randomization_version' => TarotRandomizationEngine::VERSION,
            'orientation_mode' => $orientationMode,
            'selection_mode' => $selectionMode,
            'category' => (string) ($validated['category'] ?? ($spread['category'] ?? 'general')),
            'relationship_stage' => $validated['relationship_stage'] ?? null,
            'question' => ! empty($validated['is_question_redacted']) ? null : ($question !== '' ? $question : null),
            'is_question_redacted' => (bool) ($validated['is_question_redacted'] ?? false),
            'context_note' => $contextNote !== '' ? $contextNote : null,
            'commitment_hash' => $shuffled['commitment_hash'],
            'commitment_nonce' => $shuffled['commitment_nonce'],
            'shuffled_deck_json' => $deck,
            'selected_cards_json' => [],
            'privacy_mode' => 'private',
            'daily_key' => $spread['spread_id'] === 'daily_one' ? $todayKey : null,
        ]);

        // Nếu chế độ Rút Nhanh: tự lấy N lá đầu tiên từ bộ bài đã xáo Fisher–Yates
        $quickCards = [];
        if ($selectionMode === 'quick') {
            $selected = [];
            for ($i = 0; $i < (int) $spread['card_count']; $i++) {
                $slot = $deck[$i];
                $selected[] = [
                    'position_index' => $i + 1,
                    'slot_index' => $slot['slot_index'],
                    'card_id' => $slot['card_id'],
                    'is_reversed' => $slot['is_reversed'],
                ];
                $cardMeta = $this->registry->findCardById((string) $slot['card_id']) ?? [];
                $quickCards[] = [
                    'card_id' => $slot['card_id'],
                    'slug' => $cardMeta['slug'] ?? '',
                    'roman' => $cardMeta['roman'] ?? '',
                    'name_en' => $cardMeta['name_en'] ?? $slot['card_id'],
                    'name_vi' => $cardMeta['name_vi'] ?? '',
                    'arcana' => $cardMeta['arcana'] ?? 'major',
                    'suit' => $cardMeta['suit'] ?? 'major',
                    'number' => $cardMeta['number'] ?? 1,
                    'orientation' => $slot['is_reversed'] ? 'reversed' : 'upright',
                    'is_reversed' => (bool) $slot['is_reversed'],
                ];
            }
            $reading->update([
                'selected_cards_json' => $selected,
                'status' => 'SELECTED',
            ]);
        }

        return response()->json([
            'success' => true,
            'session_token' => $sessionToken,
            'slug' => $reading->slug,
            'spread' => $spread,
            'total_slots' => count($deck),
            'required_count' => (int) $spread['card_count'],
            'selected_count' => count($reading->selected_cards_json ?? []),
            'selection_mode' => $selectionMode,
            'orientation_mode' => $orientationMode,
            'commitment_hash' => $shuffled['commitment_hash'],
            'quick_cards' => $quickCards,
            'repeat_hint' => $repeatHint,
        ]);
    }

    /**
     * Người dùng chọn thật 1 lá bài từ 78 vị trí úp (rút không hoàn lại, chống chọn trùng).
     */
    public function selectSlot(Request $request, string $sessionToken): JsonResponse
    {
        $validated = $request->validate([
            'slot_index' => ['required', 'integer', 'min:0', 'max:77'],
        ]);

        $reading = TarotReading::where('session_token', $sessionToken)->firstOrFail();
        if ($reading->user_id !== null && ! $this->canAccessReading($request, $reading)) {
            abort(403);
        }
        if ($reading->user_id === null && $reading->guest_session_id !== $request->session()->getId()) {
            $reading->update(['guest_session_id' => $request->session()->getId()]);
        }
        if (in_array($reading->status, ['COMPLETED', 'CANCELLED'], true)) {
            return response()->json(['success' => false, 'message' => 'Phiên trải bài này đã khóa kết quả.'], 409);
        }

        $spread = $this->registry->findSpread($reading->spread_id);
        $requiredCount = (int) ($spread['card_count'] ?? 1);
        $deck = is_array($reading->shuffled_deck_json) ? $reading->shuffled_deck_json : [];
        $selected = is_array($reading->selected_cards_json) ? $reading->selected_cards_json : [];

        if (count($selected) >= $requiredCount) {
            return response()->json([
                'success' => true,
                'selected_count' => count($selected),
                'required_count' => $requiredCount,
                'ready_to_reveal' => true,
            ]);
        }

        $slotIdx = (int) $validated['slot_index'];
        foreach ($selected as $s) {
            if ((int) ($s['slot_index'] ?? -1) === $slotIdx) {
                return response()->json(['success' => false, 'message' => 'Lá bài tại vị trí này đã được rút.'], 409);
            }
        }

        $chosen = $deck[$slotIdx] ?? null;
        if (! $chosen) {
            return response()->json(['success' => false, 'message' => 'Vị trí lá bài không hợp lệ.'], 422);
        }

        $selected[] = [
            'position_index' => count($selected) + 1,
            'slot_index' => $slotIdx,
            'card_id' => $chosen['card_id'],
            'is_reversed' => (bool) $chosen['is_reversed'],
        ];

        $ready = count($selected) >= $requiredCount;
        $reading->update([
            'selected_cards_json' => $selected,
            'status' => $ready ? 'SELECTED' : 'SELECTING',
        ]);

        $cardMeta = $this->registry->findCardById((string) $chosen['card_id']) ?? [];

        return response()->json([
            'success' => true,
            'slot_index' => $slotIdx,
            'position_index' => count($selected),
            'selected_count' => count($selected),
            'required_count' => $requiredCount,
            'ready_to_reveal' => $ready,
            'card' => [
                'card_id' => $chosen['card_id'],
                'slug' => $cardMeta['slug'] ?? '',
                'roman' => $cardMeta['roman'] ?? '',
                'name_en' => $cardMeta['name_en'] ?? $chosen['card_id'],
                'name_vi' => $cardMeta['name_vi'] ?? '',
                'arcana' => $cardMeta['arcana'] ?? 'major',
                'suit' => $cardMeta['suit'] ?? 'major',
                'number' => $cardMeta['number'] ?? 1,
                'orientation' => $chosen['is_reversed'] ? 'reversed' : 'upright',
            ],
        ]);
    }

    /**
     * Khóa kết quả, mở toàn bộ lá bài và thực hiện luận giải 6 tầng (AI cho thành viên, KB chuẩn cho khách).
     */
    public function completeSession(Request $request, string $sessionToken): JsonResponse
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $reading = TarotReading::where('session_token', $sessionToken)->firstOrFail();
        if ($reading->user_id !== null && ! $this->canAccessReading($request, $reading)) {
            abort(403);
        }
        if ($reading->user_id === null && $reading->guest_session_id !== $request->session()->getId()) {
            $reading->update(['guest_session_id' => $request->session()->getId()]);
        }

        $spread = $this->registry->findSpread($reading->spread_id);
        if (! $spread) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy cấu hình trải bài.'], 422);
        }

        // Nếu đã hoàn tất trước đó -> trả về đúng kết quả đã khóa (idempotent)
        if ($reading->status === 'COMPLETED' && ! empty($reading->interpretation_json)) {
            return response()->json([
                'success' => true,
                'result_url' => route('tarot.show', $reading->slug),
                'cards' => $reading->selected_cards_json,
                'interpretation' => $reading->interpretation_json,
            ]);
        }

        $selected = is_array($reading->selected_cards_json) ? $reading->selected_cards_json : [];
        if (count($selected) < (int) $spread['card_count']) {
            return response()->json(['success' => false, 'message' => 'Bạn chưa chọn đủ số lá bài của trải bài này.'], 422);
        }

        // Kiểm tra lại lúc hoàn tất: tạo sẵn nhiều phiên rồi lần lượt hoàn tất không được vượt hạn mức.
        if ($request->user() !== null) {
            $quota = $this->getUserQuota($request->user());
            if ((int) $spread['card_count'] > $quota['max_card_count']) {
                return response()->json(['success' => false, 'code' => 'PLAN_UPGRADE_REQUIRED', 'upgrade_url' => route('pricing'), 'message' => "Gói hiện tại của bạn hỗ trợ tối đa {$quota['max_card_count']} lá."], 403);
            }
            if ($quota['daily_remaining'] <= 0 || $quota['cooldown_seconds'] > 0) {
                return response()->json(['success' => false, 'code' => 'DAILY_LIMIT_REACHED', 'upgrade_url' => route('pricing'), 'message' => 'Bạn đã dùng hết lượt Tarot của gói hiện tại. Vui lòng thử lại sau.'], 429);
            }
        }

        $analysis = $this->ruleEngine->analyzeReading($selected, $spread, (string) $reading->category);
        $allowAi = $request->user() !== null;
        $interpretation = $this->interpreter->interpretReading($spread, $analysis, [
            'orientation_mode' => $reading->orientation_mode,
            'category' => $reading->category,
            'relationship_stage' => $reading->relationship_stage,
            'question' => $reading->question,
            'context_note' => $reading->context_note,
        ], $allowAi);

        $reading->update([
            'selected_cards_json' => $analysis['cards'],
            'interpretation_json' => $interpretation,
            'ai_powered' => (bool) ($interpretation['ai_powered'] ?? false),
            'ai_model' => $interpretation['ai_model'] ?? null,
            'ai_status' => (string) ($interpretation['ai_status'] ?? 'fallback'),
            'status' => 'COMPLETED',
            'completed_at' => now(),
        ]);

        if ($reading->user_id === null) {
            $owned = (array) $request->session()->get('tarot_guest_slugs', []);
            if (! in_array($reading->slug, $owned, true)) {
                $owned[] = $reading->slug;
                $request->session()->put('tarot_guest_slugs', array_slice($owned, -20));
            }
        }

        return response()->json([
            'success' => true,
            'slug' => $reading->slug,
            'result_url' => route('tarot.show', $reading->slug),
            'redirect_url' => route('tarot.show', $reading->slug),
            'cards' => $analysis['cards'],
            'stats' => $analysis['stats'],
            'interpretation' => $interpretation,
        ]);
    }

    /**
     * Chế độ Tự Nhập Bài Tarot Vật Lý (không xáo thêm, kiểm tra trùng lặp).
     */
    public function manualPhysicalReading(Request $request): JsonResponse
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $user = $request->user();
        if (! $this->canUseWithPremiumLogin($user)) {
            return response()->json([
                'success' => false,
                'code' => 'AUTH_REQUIRED',
                'login_url' => route('login', ['redirect' => route('tarot.index')]),
                'message' => 'Vui lòng đăng nhập tài khoản Mây Hẹn để sử dụng tính năng nhập bài Tarot vật lý.',
            ], 401);
        }

        $quota = $this->getUserQuota($user);
        if (! $quota['allow_manual_physical']) {
            return response()->json([
                'success' => false,
                'code' => 'PLAN_UPGRADE_REQUIRED',
                'upgrade_url' => route('pricing'),
                'message' => 'Tính năng Nhập Lá Từ Bộ Bài Vật Lý dành cho thành viên gói '.app(FeatureAccess::class)->planName('tarot_manual').' trở lên.',
            ], 403);
        }

        if ($quota['daily_remaining'] <= 0) {
            return response()->json([
                'success' => false,
                'code' => 'DAILY_LIMIT_REACHED',
                'upgrade_url' => route('pricing'),
                'message' => "Bạn đã dùng hết {$quota['daily_limit']} lượt xem Tarot hôm nay.",
            ], 429);
        }

        $validated = $request->validate([
            'spread_id' => ['required', 'string', 'max:60'],
            'category' => ['nullable', 'string', 'max:40'],
            'relationship_stage' => ['nullable', 'string', 'max:40'],
            'question' => ['nullable', 'string', 'max:360'],
            'context_note' => ['nullable', 'string', 'max:700'],
            'cards' => ['required', 'array', 'min:1', 'max:10'],
            'cards.*.card_id' => ['required', 'string', 'max:40'],
            'cards.*.is_reversed' => ['nullable', 'boolean'],
        ]);

        $spread = $this->registry->findSpread($validated['spread_id']);
        if (! $spread || count($validated['cards']) !== (int) $spread['card_count']) {
            return response()->json(['success' => false, 'message' => 'Số lượng lá nhập vào phải khớp chính xác với trải bài đã chọn.'], 422);
        }
        if ((int) $spread['card_count'] > $quota['max_card_count']) {
            $neededPlan = (int) $spread['card_count'] <= 5 ? 'Plus' : 'Pro';

            return response()->json([
                'success' => false,
                'code' => 'PLAN_UPGRADE_REQUIRED',
                'upgrade_url' => route('pricing'),
                'message' => "Trải bài {$spread['name']} yêu cầu gói {$neededPlan} trở lên.",
            ], 403);
        }

        $question = trim((string) ($validated['question'] ?? ''));
        $safety = $this->safetyGuard->assessText($question.' '.($validated['context_note'] ?? ''));
        if (! $safety['allow']) {
            return response()->json(['success' => false, 'code' => 'SAFETY_CRISIS_BLOCK', 'safety' => $safety, 'message' => $safety['notice']], 422);
        }

        $seenIds = [];
        $selected = [];
        foreach ($validated['cards'] as $idx => $item) {
            $cid = (string) $item['card_id'];
            if (! $this->registry->findCardById($cid)) {
                return response()->json(['success' => false, 'message' => "Mã lá bài {$cid} không tồn tại trong bộ Rider–Waite–Smith."], 422);
            }
            if (in_array($cid, $seenIds, true)) {
                return response()->json(['success' => false, 'message' => 'Trong một bộ bài vật lý tiêu chuẩn, không thể có hai lá bài giống hệt nhau.'], 422);
            }
            $seenIds[] = $cid;
            $selected[] = [
                'position_index' => $idx + 1,
                'card_id' => $cid,
                'is_reversed' => (bool) ($item['is_reversed'] ?? false),
            ];
        }

        $user = $request->user();
        $category = (string) ($validated['category'] ?? ($spread['category'] ?? 'general'));
        $analysis = $this->ruleEngine->analyzeReading($selected, $spread, $category);
        $interpretation = $this->interpreter->interpretReading($spread, $analysis, [
            'orientation_mode' => 'manual_physical',
            'category' => $category,
            'relationship_stage' => $validated['relationship_stage'] ?? null,
            'question' => $question,
            'context_note' => trim((string) ($validated['context_note'] ?? '')),
        ], $user !== null);

        $slug = 'tarot-vat-ly-'.Str::lower(Str::random(8));
        $reading = TarotReading::create([
            'user_id' => $user?->id,
            'guest_session_id' => $user ? null : $request->session()->getId(),
            'session_token' => Str::random(40),
            'slug' => $slug,
            'status' => 'COMPLETED',
            'deck_id' => TarotDeckRegistry::DEFAULT_DECK_ID,
            'deck_version' => (string) ($this->registry->getManifest()['deck_version'] ?? '1.0.0'),
            'spread_id' => $spread['spread_id'],
            'spread_version' => '1.0.0',
            'randomization_version' => 'manual_physical_input',
            'orientation_mode' => 'upright_reversed',
            'selection_mode' => 'manual_physical',
            'category' => $category,
            'relationship_stage' => $validated['relationship_stage'] ?? null,
            'question' => $question !== '' ? $question : null,
            'context_note' => trim((string) ($validated['context_note'] ?? '')) ?: null,
            'selected_cards_json' => $analysis['cards'],
            'interpretation_json' => $interpretation,
            'ai_powered' => (bool) ($interpretation['ai_powered'] ?? false),
            'ai_model' => $interpretation['ai_model'] ?? null,
            'ai_status' => (string) ($interpretation['ai_status'] ?? 'fallback'),
            'privacy_mode' => 'private',
            'completed_at' => now(),
        ]);

        if ($reading->user_id === null) {
            $owned = (array) $request->session()->get('tarot_guest_slugs', []);
            if (! in_array($reading->slug, $owned, true)) {
                $owned[] = $reading->slug;
                $request->session()->put('tarot_guest_slugs', array_slice($owned, -20));
            }
        }

        return response()->json([
            'success' => true,
            'slug' => $reading->slug,
            'result_url' => route('tarot.show', $reading->slug),
            'redirect_url' => route('tarot.show', $reading->slug),
        ]);
    }

    /**
     * Gợi ý làm rõ câu hỏi trước khi rút bài.
     */
    public function suggestQuestion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:4', 'max:360'],
        ]);

        $safety = $this->safetyGuard->assessText($validated['question']);
        if (! $safety['allow']) {
            return response()->json(['success' => false, 'code' => 'SAFETY_CRISIS_BLOCK', 'safety' => $safety, 'message' => $safety['notice']], 422);
        }

        return response()->json(array_merge(
            ['success' => true],
            $this->interpreter->suggestRefinedQuestion($validated['question'])
        ));
    }

    /**
     * Trang kết quả riêng tư (/tarot/ket-qua/{slug}).
     */
    public function show(Request $request, string $slug): View
    {
        $reading = TarotReading::with(['followups', 'journals'])
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $this->canAccessReading($request, $reading)) {
            abort(403, 'Trải bài Tarot này thuộc không gian riêng tư của chủ sở hữu.');
        }

        $spread = $this->registry->findSpread($reading->spread_id) ?? ['spread_id' => $reading->spread_id, 'name' => 'Trải Bài Tarot', 'layout' => 'row_3', 'positions' => []];
        $cards = is_array($reading->selected_cards_json) ? $reading->selected_cards_json : [];
        $analysis = $this->ruleEngine->analyzeReading($cards, $spread, (string) $reading->category);
        $interpretation = is_array($reading->interpretation_json) ? $reading->interpretation_json : [];
        $shareUrl = $reading->isSharedActive() ? route('tarot.shared_card', $reading->share_token) : null;

        return view('client.pages.tarot.show', [
            'reading' => $reading,
            'spread' => $spread,
            'analysis' => $analysis,
            'interpretation' => $interpretation,
            'manifest' => $this->registry->getManifest(),
            'categoryLabel' => self::CATEGORIES[$reading->category] ?? 'Tổng quan',
            'shareUrl' => $shareUrl,
            'endpoints' => [
                'followup' => route('tarot.followup', $reading->slug),
                'journal' => route('tarot.journal.store', $reading->slug),
                'toggle_share' => route('tarot.toggle_share', $reading->slug),
                'reinterpret' => route('tarot.reinterpret', $reading->slug),
                'feedback' => route('tarot.feedback', $reading->slug),
            ],
        ]);
    }

    /**
     * Bách Khoa 78 Lá Bài Tarot (/tarot/78-la-bai).
     */
    public function library(): View
    {
        return view('client.pages.tarot.library', [
            'cards' => $this->registry->getAllCards(),
            'manifest' => $this->registry->getManifest(),
        ]);
    }

    /**
     * Chi tiết 1 lá bài Tarot chuẩn SEO độc lập (/tarot/la-bai/{slug}).
     */
    public function cardDetail(string $slug, TarotSeoArticleService $seoArticle): View
    {
        $card = $this->registry->findCardBySlug($slug);
        if (! $card) {
            abort(404);
        }

        return view('client.pages.tarot.card-detail', [
            'card' => $card,
            'article' => $seoArticle->buildArticle($card),
            'adjacent' => $this->registry->getAdjacentCards($slug),
            'manifest' => $this->registry->getManifest(),
        ]);
    }

    /**
     * Mây Hẹn – Sổ Bài Tarot (/tarot/nhat-ky).
     */
    public function journalIndex(Request $request): View
    {
        $user = $request->user();
        $readings = TarotReading::withCount('journals')
            ->where('user_id', $user->id)
            ->where('status', 'COMPLETED')
            ->latest('id')
            ->get();

        // Thống kê thực tế (không suy diễn mê tín)
        $cardFreq = [];
        foreach ($readings as $r) {
            foreach (($r->selected_cards_json ?? []) as $c) {
                $name = (string) ($c['name_en'] ?? $c['card_id'] ?? '');
                if ($name !== '') {
                    $cardFreq[$name] = ($cardFreq[$name] ?? 0) + 1;
                }
            }
        }
        arsort($cardFreq);

        return view('client.pages.tarot.journal', [
            'readings' => $readings,
            'topCards' => array_slice($cardFreq, 0, 5, true),
            'spreads' => $this->registry->getAllSpreads(),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function followup(Request $request, string $slug): JsonResponse
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $validated = $request->validate([
            'question' => ['required', 'string', 'min:4', 'max:360'],
        ]);

        $reading = TarotReading::with('followups')->where('slug', $slug)->firstOrFail();
        if (! $this->canAccessReading($request, $reading)) {
            abort(403);
        }
        $fuQuota = $this->getUserQuota($request->user());
        if ($reading->followups->count() >= $fuQuota['max_followups']) {
            return response()->json(['success' => false, 'message' => "Bạn đã đạt giới hạn {$fuQuota['max_followups']} lượt hỏi sâu cho trải bài này theo gói hiện tại."], 429);
        }

        $safety = $this->safetyGuard->assessText($validated['question']);
        if (! $safety['allow']) {
            return response()->json(['success' => false, 'code' => 'SAFETY_CRISIS_BLOCK', 'safety' => $safety, 'message' => $safety['notice']], 422);
        }

        $history = $reading->followups->map(fn ($f) => ['question' => $f->question, 'answer' => $f->answer])->all();
        $res = $this->interpreter->answerFollowup($reading, $validated['question'], $history);
        if (! empty($res['blocked'])) {
            return response()->json([
                'success' => false,
                'code' => $res['code'] ?? 'SECURITY_POLICY_BLOCK',
                'message' => $res['answer'],
            ], 422);
        }

        $fu = TarotReadingFollowup::create([
            'tarot_reading_id' => $reading->id,
            'user_id' => $request->user()?->id,
            'question' => $validated['question'],
            'answer' => $res['answer'],
            'ai_powered' => $res['ai_powered'],
            'ai_model' => $res['ai_model'],
        ]);

        return response()->json(['success' => true, 'followup' => $fu]);
    }

    public function saveJournal(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'feeling_note' => ['nullable', 'string', 'max:500'],
            'realization_note' => ['nullable', 'string', 'max:500'],
            'action_note' => ['nullable', 'string', 'max:500'],
            'outcome_note' => ['nullable', 'string', 'max:500'],
        ]);

        $reading = TarotReading::where('slug', $slug)->firstOrFail();
        if (! $this->canAccessReading($request, $reading)) {
            abort(403);
        }

        $jn = TarotReadingJournal::create(array_merge($validated, [
            'tarot_reading_id' => $reading->id,
            'user_id' => $request->user()->id,
        ]));

        return response()->json([
            'success' => true,
            'journal' => [
                'id' => $jn->id,
                'feeling_note' => $jn->feeling_note,
                'realization_note' => $jn->realization_note,
                'action_note' => $jn->action_note,
                'outcome_note' => $jn->outcome_note,
                'created_at' => $jn->created_at?->format('H:i · d/m/Y'),
            ],
        ]);
    }

    public function toggleShare(Request $request, string $slug): JsonResponse
    {
        $reading = TarotReading::where('slug', $slug)->firstOrFail();
        if (! $this->canAccessReading($request, $reading)) {
            abort(403);
        }

        $action = (string) $request->input('action', 'enable');
        if ($action === 'revoke') {
            $reading->update(['privacy_mode' => 'private', 'share_token' => null]);

            return response()->json(['success' => true, 'share_url' => null]);
        }

        $token = $reading->share_token ?: Str::random(24);
        $reading->update(['privacy_mode' => 'shared_card', 'share_token' => $token, 'share_hide_question' => true]);

        return response()->json([
            'success' => true,
            'share_url' => route('tarot.shared_card', $token),
        ]);
    }

    public function sharedCard(string $shareToken): View
    {
        $reading = TarotReading::where('share_token', $shareToken)
            ->where('privacy_mode', 'shared_card')
            ->firstOrFail();

        $spread = $this->registry->findSpread($reading->spread_id) ?? ['name' => 'Trải Bài Tarot', 'layout' => 'row_3'];

        return view('client.pages.tarot.shared-card', [
            'reading' => $reading,
            'spread' => $spread,
            'cards' => is_array($reading->selected_cards_json) ? $reading->selected_cards_json : [],
            'interpretation' => is_array($reading->interpretation_json) ? $reading->interpretation_json : [],
        ]);
    }

    public function reinterpret(Request $request, string $slug): JsonResponse
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $reading = TarotReading::where('slug', $slug)->firstOrFail();
        if (! $this->canAccessReading($request, $reading)) {
            abort(403);
        }

        $actorKey = $request->user()
            ? 'u_'.$request->user()->id
            : 'ip_'.sha1((string) $request->ip());
        $quotaKey = 'mayhen_tarot_reinterpret_'.$actorKey.'_'.now()->format('Ymd');
        $usedToday = (int) Cache::get($quotaKey, 0);
        if ($usedToday >= 5) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn đã đạt giới hạn 5 lượt luận giải lại Tarot bằng AI trong hôm nay. Vui lòng thử lại vào ngày mai.',
            ], 429);
        }
        Cache::put($quotaKey, $usedToday + 1, now()->endOfDay());

        $spread = $this->registry->findSpread($reading->spread_id);
        if (! $spread) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy kiểu trải bài.'], 422);
        }

        $analysis = $this->ruleEngine->analyzeReading($reading->selected_cards_json ?? [], $spread, (string) $reading->category);
        $interpretation = $this->interpreter->interpretReading($spread, $analysis, [
            'orientation_mode' => $reading->orientation_mode,
            'category' => $reading->category,
            'relationship_stage' => $reading->relationship_stage,
            'question' => $reading->question,
            'context_note' => $reading->context_note,
        ], allowAi: true);

        $reading->update([
            'interpretation_json' => $interpretation,
            'ai_powered' => (bool) ($interpretation['ai_powered'] ?? false),
            'ai_model' => $interpretation['ai_model'] ?? null,
            'ai_status' => (string) ($interpretation['ai_status'] ?? 'fallback'),
        ]);

        return response()->json(['success' => true, 'ai_powered' => $reading->ai_powered]);
    }

    public function saveFeedback(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'feedback_rating' => ['nullable', 'in:very_helpful,helpful,unclear,mismatch'],
            'is_favorite' => ['nullable', 'boolean'],
        ]);

        $reading = TarotReading::where('slug', $slug)->firstOrFail();
        if (! $this->canAccessReading($request, $reading)) {
            abort(403);
        }

        $reading->update(array_filter($validated, fn ($v) => $v !== null));

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request, string $slug): JsonResponse
    {
        $reading = TarotReading::where('slug', $slug)->firstOrFail();
        if (! $this->canAccessReading($request, $reading)) {
            abort(403);
        }
        $reading->followups()->delete();
        $reading->journals()->delete();
        $reading->delete();

        return response()->json(['success' => true]);
    }

    protected function canUseWithPremiumLogin(?User $user): bool
    {
        if (! $user || $this->planAccess->isGuestUser($user)) {
            return false;
        }

        return $this->planAccess->hasPlanAtLeast($user, 'premium');
    }

    /**
     * @return array{plan_slug: string, plan_label: string, daily_limit: int, daily_used: int, daily_remaining: int, cooldown_interval_seconds: int, cooldown_label: string, cooldown_seconds: int, max_card_count: int, allow_manual_physical: bool, max_followups: int}
     */
    protected function getUserQuota(?User $user): array
    {
        $planSlug = $user
            ? ($user->isAdmin() ? 'pro' : $this->planAccess->getEffectivePlanSlug($user))
            : 'free';
        $basePolicy = self::TIER_LIMITS[$planSlug] ?? self::TIER_LIMITS['free'];
        $policy = array_merge(
            $basePolicy,
            app(AiQuotaConfigService::class)->getPolicy('tarot', $planSlug)
        );
        $policy['allow_manual_physical'] = app(FeatureAccess::class)->allows($user, 'tarot_manual');

        if (! $user) {
            return [
                'plan_slug' => $planSlug,
                'plan_label' => $policy['label'],
                'daily_limit' => $policy['daily_limit'],
                'daily_used' => 0,
                'daily_remaining' => $policy['daily_limit'],
                'cooldown_interval_seconds' => $policy['cooldown_seconds'],
                'cooldown_label' => $policy['cooldown_label'],
                'cooldown_seconds' => 0,
                'max_card_count' => $policy['max_card_count'],
                'allow_manual_physical' => $policy['allow_manual_physical'],
                'max_followups' => $policy['max_followups'],
            ];
        }

        $startOfVnDay = now('Asia/Ho_Chi_Minh')->startOfDay()->setTimezone((string) config('app.timezone', 'UTC'));
        $resetCutoff = app(AiQuotaConfigService::class)->getUsageResetCutoff('tarot', $user->id);
        $effectiveSince = ($resetCutoff !== null && $resetCutoff->greaterThan($startOfVnDay)) ? $resetCutoff : $startOfVnDay;

        $dailyUsed = TarotReading::where('user_id', $user->id)
            ->where('status', 'COMPLETED')
            // Tính theo lúc HOÀN TẤT: phiên tạo sẵn từ trước không được miễn lượt.
            ->where('completed_at', '>', $effectiveSince)
            ->count() + AiUsageLedger::countSince($user->id, 'tarot', $effectiveSince);

        $latest = TarotReading::where('user_id', $user->id)
            ->where('status', 'COMPLETED')
            ->latest('completed_at')
            ->first();
        $latestAt = AiUsageLedger::latest($user->id, 'tarot', $latest?->completed_at);

        $cooldownSeconds = 0;
        if ($policy['cooldown_seconds'] > 0 && $latestAt && ($resetCutoff === null || $latestAt->greaterThan($resetCutoff))) {
            $nextTime = $latestAt->copy()->addSeconds($policy['cooldown_seconds']);
            if ($nextTime->isFuture()) {
                $cooldownSeconds = max(1, (int) ceil(now()->diffInSeconds($nextTime)));
            }
        }

        return [
            'plan_slug' => $planSlug,
            'plan_label' => $policy['label'],
            'daily_limit' => $policy['daily_limit'],
            'daily_used' => $dailyUsed,
            'daily_remaining' => max(0, $policy['daily_limit'] - $dailyUsed),
            'cooldown_interval_seconds' => $policy['cooldown_seconds'],
            'cooldown_label' => $policy['cooldown_label'],
            'cooldown_seconds' => $cooldownSeconds,
            'max_card_count' => $policy['max_card_count'],
            'allow_manual_physical' => $policy['allow_manual_physical'],
            'max_followups' => $policy['max_followups'],
        ];
    }

    protected function canAccessReading(Request $request, TarotReading $reading): bool
    {
        $user = Auth::user();
        if ($reading->user_id !== null) {
            return $user !== null && ((int) $user->id === (int) $reading->user_id || $user->isAdmin());
        }

        $ownedSlugs = (array) $request->session()->get('tarot_guest_slugs', []);
        if (in_array($reading->slug, $ownedSlugs, true)) {
            return true;
        }

        return $reading->guest_session_id !== null
            && hash_equals((string) $reading->guest_session_id, (string) $request->session()->getId());
    }
}
