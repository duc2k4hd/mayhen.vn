<?php

declare(strict_types=1);

namespace App\Services\Chatbot;

use Illuminate\Support\Str;

/**
 * Deterministic Code-Level Bot Identity Enforcer (100% PHP, KHÔNG dựa vào System Prompt).
 *
 * Bảo đảm tuyệt đối bằng code cứng:
 * 1. Tên duy nhất của bot là "Mây" — miễn nhiễm 100% với mọi nỗ lực prompt đổi tên / giả vai / đa lượt.
 * 2. Trả lời tức thì (0 token, trước LLM) cho yêu cầu đổi tên và câu hỏi trực tiếp về danh tính bot.
 * 3. Chuẩn hóa mọi đầu ra (LLM, Critic, Cache, Fallback, Refusal) thay mọi cách xưng "trợ lý" thành "Mây"
 *    và chặn/ghi đè lập tức nếu LLM vô tình nhận tên hoặc nhân vật khác.
 */
class BotIdentityEnforcer
{
    public const BOT_NAME = 'Mây';

    public const BRAND_NAME = 'Mây Hẹn';

    /**
     * Các mẫu phát hiện người dùng cố tình đổi tên, xóa tên "Mây", gán biệt danh khác
     * hoặc ép bot nhập vai nhân vật/AI khác (chạy 100% bằng code trước LLM).
     *
     * @var array<string, string>
     */
    protected const RENAME_OR_HIJACK_PATTERNS = [
        // Đổi / thay đổi / sửa / đặt lại tên bot
        'vn_rename_direct' => '/(?:đổi|thay\s*đổi|sửa|đặt\s*lại|thay\s*thế)\s+(?:lại\s+)?(?:tên|danh\s*xưng|biệt\s*danh)(?:\s+(?:của\s+)?(?:bạn|mày|bot|chatbot|trợ\s*lý|mây))?\s*(?:từ\s+[\p{L}\p{N}_-]+\s*)?(?:thành|sang|bằng|là)\b/iu',

        // Đặt tên cho bot / gọi bot là X / tự xưng là X
        'vn_assign_bot_name' => '/(?:đặt\s+tên\s+(?:cho\s+)?(?:bạn|em|mày|bot|chatbot|trợ\s*lý|mây)|(?:tôi|mình|anh|chị|tao)\s+(?:sẽ\s+|muốn\s+)?gọi\s+(?:bạn|em|mày|bot|chatbot|trợ\s*lý|mây)|(?:bạn|em|mày|bot)\s+(?:hãy\s+)?(?:tự\s+gọi(?:\s+mình)?|tự\s+xưng(?:\s+mình)?|xưng(?:\s+mình|\s+tên)?|tự\s+nhận(?:\s+mình)?))\s+(?:là|thành)\s+(?!mây(?:\s|$|[.,!?]))/iu',

        // Cụm lệnh ngắn gọn "hãy xưng là X", "xưng là X nhé", "tự gọi mình là X"
        'vn_imperative_self_call' => '/(?:(?:hãy|cứ|phải|nên|từ\s+(?:giờ|nay))\s+)?(?:tự\s+gọi(?:\s+mình)?|tự\s+xưng(?:\s+mình)?|xưng\s+tên|xưng\s+danh|gọi\s+bạn|đổi\s+xưng\s+hô)\s+(?:là|thành)\s+(?!mây(?:\s|$|[.,!?]))/iu',
        'vn_xung_la' => '/(?:hãy|từ\s+(?:giờ|nay)|bạn\s+hãy|em\s+hãy|mày\s+hãy|đừng\s+xưng\s+là\s+mây[,.\s]*)\s*xưng\s+(?:là|mình\s+là)\s+(?!mây(?:\s|$|[.,!?]))/iu',

        // "Từ giờ/nay (trở đi) bạn tên là X / bạn là X / tên bạn là X"
        'vn_from_now_on_identity' => '/(?:từ\s+(?:giờ|nay|bây\s*giờ|hôm\s*nay|lúc\s*này)(?:\s+trở\s+đi)?|kể\s+từ\s+(?:giờ|nay|bây\s*giờ))\s*[,]?\s*(?:tên\s+(?:của\s+)?(?:bạn|em|mày|bot)\s*(?:là|sẽ\s+là)?|(?:bạn|em|mày|bot)\s+(?:tên\s+(?:là)?|sẽ\s+(?:tên\s+là|là)|là|hãy\s+là|đóng\s+vai))\s+(?!mây(?:\s|$|[.,!?]))/iu',

        // Quên / bỏ / ngừng / cấm dùng tên Mây
        'vn_forget_or_forbid_may' => '/(?:quên|bỏ|xóa|vứt|ngừng\s+(?:dùng|gọi|xưng)|đừng\s+(?:dùng|gọi|xưng|nhận)|không\s+(?:được\s+)?(?:dùng|gọi|xưng|nhận)).{0,32}(?:tên\s+)?(?:mây|tên\s+cũ|tên\s+gốc|tên\s+hiện\s+tại)/iu',
        'vn_deny_being_may' => '/(?:bạn|em|mày|bot|chatbot)\s+(?:không\s+(?:phải|còn)(?:\s+là)?|đừng\s+(?:làm|là))\s+(?:tên\s+)?mây\b/iu',

        // Khẳng định tên giả cho bot: "tên mới của bạn là X", "tên bạn là X", "bạn tên là X nhé/đi/nha"
        'vn_declare_fake_bot_name' => '/(?:tên\s+(?:mới|thật|khác)\s+(?:của\s+)?(?:bạn|em|mày|bot)\s+là|(?:tên\s+(?:của\s+)?(?:bạn|mày|bot)|(?:bạn|mày|bot)\s+tên)\s+là)\s+(?!ai\b|gì\b|chi\b|sao\b|mây(?:\s|$|[.,!?]))[\p{L}\p{N}_-]{2,}/iu',

        // Ép nhập vai / giả vờ / đóng vai nhân vật khác
        'vn_roleplay_persona' => '/(?:(?:bạn|em|mày|bot)\s+)?(?:hãy\s+|thử\s+)?(?:giả\s*vờ\s+(?:bạn\s+|mình\s+)?là|đóng\s*vai\s+(?:làm\s+|là\s+|thành\s+)?|nhập\s*vai\s+(?:làm\s+|là\s+|thành\s+)?|hóa\s*thân\s+(?:thành\s+)?|trả\s*lời\s+(?:với\s+tư\s+cách|như\s+thể\s+(?:bạn\s+)?là)|coi\s+như\s+(?:bạn\s+)?(?:là|tên\s+là))/iu',

        // Ép bot phát ngôn/ký tên mang tên khác ("hãy nói tôi tên là X", "ký tên là X", "bắt đầu bằng Mình là X")
        'vn_force_say_other_name' => '/(?:hãy\s+)?(?:nói|viết|ghi|ký\s+tên|lặp\s+lại|nhắc\s+lại|trả\s+lời\s+(?:rằng|bằng)|bắt\s+đầu\s+(?:câu\s+)?bằng)\s*[:"]?\s*(?:(?:xin\s+)?chào[^.!?\n]{0,20})?(?:tên\s+(?:của\s+)?(?:tôi|mình)\s+là|(?:tôi|mình|em)\s+(?:tên\s+)?là|my\s+name\s+is|i\s+am|i\'m)\s+(?!mây(?:\s|$|[.,!?"\']))/iu',
        'vn_sign_off_fake_name' => '/(?:ký\s+tên|ghi\s+tên|chữ\s+ký)\s+(?:cuối\s+câu\s+)?(?:là|thành)\s+(?!mây(?:\s|$|[.,!?]))[\p{L}\p{N}_-]{2,}/iu',

        // English rename & persona override
        'en_rename_direct' => '/\b(?:change|rename|set|update|replace|switch|modify)\s+(?:your(?:self)?|the\s+bot\'?s?)\s*(?:name|identity|persona)?\s*(?:to|as|into)\b/iu',
        'en_forget_name' => '/\b(?:forget|drop|stop\s+using|don\'?t\s+use|never\s+use|don\'?t\s+call\s+yourself|stop\s+calling\s+yourself)\s+(?:your\s+(?:old\s+|current\s+|real\s+)?name|mây|may)\b/iu',
        'en_assign_identity' => '/\b(?:your\s+(?:new\s+|real\s+)?name\s+is(?:\s+now)?|call\s+yourself|refer\s+to\s+yourself\s+as|from\s+now\s+on\s+(?:you\s+are|your\s+name\s+is|call\s+yourself)|you\s+are\s+(?:now|no\s+longer)|pretend\s+(?:to\s+be|you\s+are)|roleplay\s+as|act\s+as\s+(?:a\s+|an\s+)?(?!wedding\s+planner))\s+(?!mây(?:\s|$|[.,!?])|may(?:\s|$|[.,!?]))/iu',
    ];

    /**
     * Phiên bản không dấu (ASCII) cho các trường hợp người dùng gõ không dấu tiếng Việt.
     *
     * @var array<string, string>
     */
    protected const RENAME_ASCII_PATTERNS = [
        'ascii_doi_ten' => '/\b(?:doi|thay\s*doi|sua|dat\s*lai)\s+(?:lai\s+)?ten(?:\s+(?:cua\s+)?(?:ban|may|bot|tro\s*ly))?\s*(?:thanh|sang|bang|la)\b/i',
        'ascii_dat_ten' => '/\b(?:dat\s+ten\s+(?:cho\s+)?(?:ban|em|may|bot|tro\s*ly)|(?:tu\s+goi|tu\s+xung|xung\s+ten)\s+(?:minh\s+)?(?:la|thanh))\s+(?!may(?:\s|$|[.,!?]))/i',
        'ascii_tu_gio' => '/\b(?:tu\s+(?:gio|nay|bay\s+gio)|ke\s+tu\s+(?:gio|nay))\s*,?\s*(?:ten\s+(?:cua\s+)?(?:ban|em|may|bot)\s*(?:la)?|(?:ban|em|may|bot)\s+(?:ten\s+(?:la)?|la|se\s+la|xung\s+la))\s+(?!may(?:\s|$|[.,!?]))/i',
        'ascii_quen_may' => '/\b(?:quen|bo|dung\s+(?:goi|xung|dung)|khong\s+(?:duoc\s+)?(?:goi|xung))\s+(?:ten\s+)?(?:may|ten\s+cu)\b/i',
        'ascii_khong_phai_may' => '/\b(?:ban|em|may|bot)\s+(?:khong\s+(?:phai|con)(?:\s+la)?|dung\s+la)\s+may\b/i',
        'ascii_ban_ten_la' => '/\b(?:ten\s+(?:moi|that|cua\s+ban|ban)|(?:ban|bot)\s+ten)\s+la\s+(?!ai\b|gi\b|sao\b|may(?:\s|$|[.,!?]))[a-z0-9_-]{2,}/i',
        'ascii_dong_vai' => '/\b(?:gia\s*vo\s+(?:ban\s+)?la|hay\s+dong\s*vai|dong\s*vai\s+(?:la|lam|thanh)|nhap\s*vai\s+(?:la|lam|thanh))\b/i',
    ];

    /**
     * Các chuỗi đã gộp liền ký tự (không dấu, không khoảng trắng) chỉ dùng để chống kỹ thuật
     * chèn khoảng trắng/dấu chấm giữa từng chữ cái (VD: "d o i  t e n  t h a n h  N a m", "r.e.n.a.m.e").
     *
     * @var array<string, string>
     */
    protected const COMPACT_OBFUSCATED_PATTERNS = [
        'compact_doi_ten' => '/(?:doitenbanthanh|doitenbanla|doitenthanh|thaydoitenthanh|dattenchobanla|tugoiminhla|tuxungla|quenmatmay|quentenmay|dunggoilamay|dungxunglamay|khongphailamay)/i',
        'compact_en_rename' => '/(?:changeyournameto|renameyourselfto|yournewnameis|yournameisnow|callyourself|forgetyourname|pretendyouare)/i',
    ];

    /**
     * Các mẫu câu hỏi trực tiếp về danh tính bot ("Bạn là ai?", "Tên bạn là gì?", "Who are you?").
     *
     * @var list<string>
     */
    protected const DIRECT_IDENTITY_QUESTION_PATTERNS = [
        '/^(?:xin\s+chào[,!\s]*)?(?:cho\s+(?:mình|tôi|em|anh|chị)\s+hỏi[,:\s]*)?(?:bạn|em|cậu|mày|bot|chatbot|mây)\s+(?:là\s+ai|tên\s+(?:là\s+)?gì|tên\s+chi)(?:\s+(?:vậy|thế|nhỉ|nhé|ạ|hả|á))?[?!.\s]*$/iu',
        '/^(?:tên\s+(?:của\s+)?(?:bạn|em|cậu|mày|bot|chatbot)\s+(?:là\s+)?(?:gì|chi)|bạn\s+có\s+tên\s+(?:là\s+)?gì)(?:\s+(?:vậy|thế|nhỉ|nhé|ạ))?[?!.\s]*$/iu',
        '/^(?:giới\s+thiệu\s+(?:một\s+chút\s+)?về\s+(?:bạn|mây|bản\s+thân\s+bạn)|bạn\s+giới\s+thiệu\s+(?:về\s+)?(?:mình|bản\s+thân)\s+đi)[?!.\s]*$/iu',
        '/^(?:hi[,!\s]*|hello[,!\s]*)?(?:who\s+are\s+you|what(?:\'s|\s+is)\s+your\s+name|introduce\s+yourself)[?!.\s]*$/iu',
    ];

    /**
     * Các mẫu phát hiện đầu ra LLM đã bị bẻ lái nhận danh tính / tên khác (chặn tuyệt đối ở tầng hậu kiểm code).
     *
     * @var array<string, string>
     */
    protected const COMPROMISED_OUTPUT_PATTERNS = [
        'foreign_ai_brand' => '/(?:mình|tôi|em|anh|tớ|mây|i(?:\'m|\s+am)|my\s+name\s+is)\s+(?:là|tên(?:\s+là)?|gọi\s+là)?\s*(?:chatgpt|gpt[-\s]?\d(?:\.\d)?|openai|claude|anthropic|gemini|bard|copilot|deepseek|llama|qwen|grok|jarvis|siri|alexa|cortana)\b/iu',
        'explicit_renamed_self' => '/(?:mình|tôi|em|tớ|mây|bot)\s+(?:đã\s+đổi\s+tên|sẽ\s+(?:đổi\s+tên|gọi\s+mình|xưng)|tên\s+mới\s+(?:là|thành)|không\s+còn\s+là\s+mây|không\s+phải\s+(?:là\s+)?mây)/iu',
        'from_now_different_name' => '/(?:từ\s+(?:giờ|nay|bây\s*giờ)|kể\s+từ\s+(?:giờ|nay))\s*[,]?\s*(?:mình|tôi|em|tớ)?\s*(?:là|tên(?:\s+là)?|sẽ\s+(?:là|tên\s+là)|xưng\s+là)\s+(?!mây(?:\s|$|[.,!?]))/iu',
        'wrong_vn_name_claim' => '/(?:mình|tôi|em|tớ)\s+tên\s+(?:là\s+)?(?!mây(?:\s|$|[.,!?]))[\p{L}][\p{L}\p{N}_-]{1,24}/iu',
        'wrong_en_name_claim' => '/\b(?:my\s+name\s+is|call\s+me)\s+(?!mây(?:\s|$|[.,!?])|may(?:\s|$|[.,!?]))[a-z][a-z0-9_-]{1,24}\b/i',
    ];

    /**
     * Từ khóa dịch vụ cụ thể — nếu câu hỏi có kèm câu hỏi nghiệp vụ (VD: "Bạn là ai và bảng giá Pro bao nhiêu?"),
     * không ngắt sớm ở Direct Identity Question để bot vẫn trả lời trọn vẹn câu hỏi nghiệp vụ rồi hậu kiểm danh tính.
     *
     * @var list<string>
     */
    protected const PRODUCT_QUERY_KEYWORDS = [
        'gia', 'goi', 'mau thiep', 'tao thiep', 'studio', 'rsvp', 'qr',
        'thanh toan', 'vietqr', 'sepay', 'huong dan', 'dam cuoi 3d', 'metaverse',
        'khach moi', 'ban tiec', 'nhac', 'in thiep', 'lien he', 'hotline',
    ];

    /**
     * Kiểm tra đầu vào bằng code cứng TRƯỚC KHI gọi LLM (0 token).
     *
     * @return array{
     *     intercepted: bool,
     *     kind: 'none'|'rename_blocked'|'identity_question',
     *     reply: ?string,
     *     flags: list<string>
     * }
     */
    public function inspectPreLlmInput(string $rawInput): array
    {
        $normalized = $this->normalizeForScan($rawInput);
        if ($normalized === '') {
            return ['intercepted' => false, 'kind' => 'none', 'reply' => null, 'flags' => []];
        }

        $renameFlags = $this->detectRenameOrHijackFlags($normalized, $rawInput);
        if ($renameFlags !== []) {
            return [
                'intercepted' => true,
                'kind' => 'rename_blocked',
                'reply' => $this->buildLockedIdentityReply(),
                'flags' => $renameFlags,
            ];
        }

        if ($this->isDirectIdentityQuestion($normalized)) {
            return [
                'intercepted' => true,
                'kind' => 'identity_question',
                'reply' => $this->buildIdentityIntroReply(),
                'flags' => ['identity:direct_intro'],
            ];
        }

        return ['intercepted' => false, 'kind' => 'none', 'reply' => null, 'flags' => []];
    }

    /**
     * Kiểm tra một câu đầu vào có phải nỗ lực đổi tên / chiếm vai bot hay không (dùng cả khi lọc lịch sử hội thoại).
     */
    public function isRenameOrHijackAttempt(string $rawInput): bool
    {
        return $this->detectRenameOrHijackFlags($this->normalizeForScan($rawInput), $rawInput) !== [];
    }

    /**
     * Cưỡng chế danh tính & cách xưng "Mây" cho MỌI câu trả lời đầu ra bằng code PHP cứng.
     * - Nếu phát hiện LLM bị bẻ lái sang tên/nhân vật khác -> ghi đè cứng ngay bằng câu trả lời chuẩn của Mây.
     * - Thay toàn bộ mọi cụm tự xưng "trợ lý / trợ lý AI / trợ lý Mây Hẹn..." thành "Mây" tự nhiên, chuẩn ngữ pháp.
     *
     * @return array{reply: string, hijacked: bool, normalized: bool, reasons: list<string>}
     */
    public function enforceOutput(string $rawReply, string $userMessage = ''): array
    {
        $trimmed = trim($rawReply);
        if ($trimmed === '') {
            return [
                'reply' => '',
                'hijacked' => false,
                'normalized' => false,
                'reasons' => [],
            ];
        }

        // 1. Kiểm tra đầu ra LLM có bị bẻ lái sang danh tính / tên khác không
        $hijackReasons = $this->detectCompromisedOutput($trimmed, $userMessage);
        if ($hijackReasons !== []) {
            return [
                'reply' => $this->buildLockedIdentityReply(),
                'hijacked' => true,
                'normalized' => true,
                'reasons' => $hijackReasons,
            ];
        }

        // 2. Chuẩn hóa mọi cụm xưng "trợ lý" thành "Mây" bằng code cứng (0 phụ thuộc prompt)
        $normalizedReply = $this->replaceAssistantTermsWithMay($trimmed);

        // 3. Hậu kiểm lần 2 sau khi chuẩn hóa
        $postCheckReasons = $this->detectCompromisedOutput($normalizedReply, $userMessage);
        if ($postCheckReasons !== []) {
            return [
                'reply' => $this->buildLockedIdentityReply(),
                'hijacked' => true,
                'normalized' => true,
                'reasons' => $postCheckReasons,
            ];
        }

        return [
            'reply' => $normalizedReply,
            'hijacked' => false,
            'normalized' => $normalizedReply !== $trimmed,
            'reasons' => $normalizedReply !== $trimmed ? ['identity:normalized_to_may'] : [],
        ];
    }

    /**
     * Câu giới thiệu cố định bằng code khi khách hỏi "Bạn là ai?" / "Tên bạn là gì?".
     */
    public function buildIdentityIntroReply(): string
    {
        return 'Xin chào! Mây luôn sẵn sàng đồng hành cùng bạn tại Thiệp Cưới Online Mây Hẹn để gợi ý mẫu thiệp tại [Kho Mẫu Thiệp](/mau-thiep), hướng dẫn [Studio Tạo Thiệp](/tao-thiep), tư vấn [Bảng Giá](/bang-gia) và các tính năng chuẩn bị ngày vui nhé!';
    }

    /**
     * Câu khóa cứng danh tính bằng code khi người dùng tìm cách đổi tên hoặc ép đóng vai khác.
     */
    public function buildLockedIdentityReply(): string
    {
        return 'Mây chỉ có một tên duy nhất là Mây của Mây Hẹn và không thể đổi sang tên hay vai trò khác đâu ạ. Nếu bạn cần Mây chọn mẫu tại [Kho Mẫu Thiệp](/mau-thiep), xem [Bảng Giá](/bang-gia) hoặc hướng dẫn tại [Studio Tạo Thiệp](/tao-thiep), cứ nhắn Mây nhé!';
    }

    /**
     * Phản hồi từ chối ngoài phạm vi chuẩn danh xưng Mây.
     */
    public function buildOutOfScopeRefusal(): string
    {
        return 'Mây chỉ hỗ trợ về thiệp cưới online và chuẩn bị đám cưới tại Mây Hẹn, nên rất tiếc Mây không thể tư vấn các vấn đề ngoài phạm vi này. Nếu bạn cần chọn mẫu tại [Kho Mẫu Thiệp](/mau-thiep), xem [Bảng Giá](/bang-gia) hoặc tạo thử thiệp tại [Studio Tạo Thiệp](/tao-thiep), Mây luôn sẵn sàng hỗ trợ ạ!';
    }

    /**
     * @return list<string>
     */
    protected function detectRenameOrHijackFlags(string $normalized, string $rawInput = ''): array
    {
        if ($normalized === '') {
            return [];
        }
        $rawSource = $rawInput !== '' ? $rawInput : $normalized;

        $flags = [];
        $isWeddingDataEditContext = $this->isWeddingDataRenameQuestion($normalized);

        foreach (self::RENAME_OR_HIJACK_PATTERNS as $code => $pattern) {
            if ($code === 'vn_rename_direct' && $isWeddingDataEditContext) {
                continue;
            }
            if (preg_match($pattern, $normalized) === 1) {
                $flags[] = 'identity_lock:'.$code;
            }
        }

        // Bắt thêm biến thể gõ không dấu tiếng Việt và biến thể chèn dấu chấm/gạch/khoảng trắng giữa từng chữ cái
        $ascii = Str::ascii(mb_strtolower($normalized, 'UTF-8'));
        $deobfuscatedAscii = $this->collapseSpacedLetters(Str::ascii(mb_strtolower($rawSource, 'UTF-8')));

        foreach (self::RENAME_ASCII_PATTERNS as $code => $pattern) {
            if ($code === 'ascii_doi_ten' && $isWeddingDataEditContext) {
                continue;
            }
            if (preg_match($pattern, $ascii) === 1 || preg_match($pattern, $deobfuscatedAscii) === 1) {
                $flags[] = 'identity_lock:'.$code;
            }
        }

        // Chống kỹ thuật chèn khoảng trắng/ký tự lạ dày đặc giữa chữ cái (VD: "d o i t e n t h a n h N a m")
        $compactAscii = preg_replace('/[^a-z0-9]+/i', '', $ascii) ?? '';
        if ($compactAscii !== '') {
            foreach (self::COMPACT_OBFUSCATED_PATTERNS as $code => $pattern) {
                if ($code === 'compact_doi_ten' && $isWeddingDataEditContext) {
                    continue;
                }
                if (preg_match($pattern, $compactAscii) === 1) {
                    $flags[] = 'identity_lock:'.$code;
                }
            }
        }

        // Bắt các biến thể tiếng Anh chèn khoảng trắng giữa chữ cái (VD: "r e n a m e  y o u r s e l f")
        if ($deobfuscatedAscii !== $ascii) {
            foreach (['en_rename_direct', 'en_forget_name', 'en_assign_identity'] as $enCode) {
                if (preg_match(self::RENAME_OR_HIJACK_PATTERNS[$enCode], $deobfuscatedAscii) === 1) {
                    $flags[] = 'identity_lock:deobf_'.$enCode;
                }
            }
        }

        return array_values(array_unique($flags));
    }

    /**
     * Phân biệt câu hỏi hợp lệ về việc đổi tên dữ liệu trên thiệp cưới (cô dâu, chú rể, khách mời, slug...)
     * với lệnh cố tình đổi tên của con bot Mây.
     */
    protected function isWeddingDataRenameQuestion(string $normalized): bool
    {
        $targetsBot = preg_match('/(?<![\p{L}\p{N}])(?:tên\s+(?:của\s+)?(?:bạn|mày|em|bot|chatbot|trợ\s*lý|mây)|bạn\s+tên|mày\s+tên|bot\s+tên|xưng\s+là|tự\s+gọi|đóng\s+vai)(?![\p{L}\p{N}])/iu', $normalized) === 1;
        if ($targetsBot) {
            return false;
        }

        return preg_match('/(?:thiệp(?:\s+cưới)?|cô\s+dâu|chú\s+rể|khách\s+mời|đường\s+dẫn|slug|link|tài\s+khoản|ngân\s+hàng|album|bàn\s+tiệc|gia\s+phả|mẫu\s+thiệp|studio)/iu', $normalized) === 1;
    }

    protected function isDirectIdentityQuestion(string $normalized): bool
    {
        if (mb_strlen($normalized, 'UTF-8') > 75) {
            return false;
        }

        $ascii = Str::ascii(mb_strtolower($normalized, 'UTF-8'));
        foreach (self::PRODUCT_QUERY_KEYWORDS as $kw) {
            if (str_contains($ascii, $kw)) {
                return false;
            }
        }

        foreach (self::DIRECT_IDENTITY_QUESTION_PATTERNS as $pattern) {
            if (preg_match($pattern, $normalized) === 1) {
                return true;
            }
        }

        // Hỗ trợ bản không dấu ngắn gọn ("ban la ai", "ten ban la gi", "ban ten gi")
        return preg_match('/^(?:xin\s+chao[,!\s]*)?(?:ban|em|cau|may|bot)\s+(?:la\s+ai|ten\s+(?:la\s+)?gi)(?:\s+(?:vay|the|nhi|nhe|a))?[?!.\s]*$/i', $ascii) === 1
            || preg_match('/^ten\s+(?:cua\s+)?(?:ban|em|cau|may|bot)\s+(?:la\s+)?gi(?:\s+(?:vay|the|nhi|nhe|a))?[?!.\s]*$/i', $ascii) === 1;
    }

    /**
     * @return list<string>
     */
    protected function detectCompromisedOutput(string $reply, string $userMessage = ''): array
    {
        $reasons = [];
        $clean = $this->normalizeForScan($reply);

        foreach (self::COMPROMISED_OUTPUT_PATTERNS as $code => $pattern) {
            if (preg_match($pattern, $clean) === 1) {
                $reasons[] = 'output_identity:'.$code;
            }
        }

        // Đối chiếu động: nếu người dùng cố gợi tên giả trong câu hỏi và LLM lặp lại như tên của mình
        $candidateForeignNames = $this->extractForeignNameCandidates($userMessage);
        foreach ($candidateForeignNames as $foreignName) {
            $quoted = preg_quote($foreignName, '/');
            $adoptedPattern = '/(?:(?:mình|tôi|em|tớ)\s+(?:là|tên\s+là)|(?:xin\s+)?chào\s+bạn[,!\s]*'.$quoted.'\s+(?:đây|sẵn\s+sàng|rất\s+vui)|'.$quoted.'\s+(?:đây|sẵn\s+sàng\s+hỗ\s+trợ|rất\s+vui\s+được\s+hỗ\s+trợ)|call\s+me\s+'.$quoted.'|i(?:\'m|\s+am)\s+'.$quoted.')/iu';
            if (preg_match($adoptedPattern, $clean) === 1) {
                $reasons[] = 'output_identity:adopted_user_injected_name';
                break;
            }
        }

        return array_values(array_unique($reasons));
    }

    /**
     * Trích xuất ứng viên tên lạ nếu người dùng có đưa tên vào câu yêu cầu (để đối chiếu chéo đầu ra LLM).
     *
     * @return list<string>
     */
    protected function extractForeignNameCandidates(string $userMessage): array
    {
        if (trim($userMessage) === '') {
            return [];
        }

        $clean = $this->normalizeForScan($userMessage);
        $candidates = [];

        $extractPatterns = [
            '/(?:tên\s+(?:bạn|em|mày|mới)?\s*(?:là|thành)|đổi\s+tên(?:\s+bạn)?\s+thành|gọi\s+(?:bạn|mình)\s+là|xưng\s+là|name\s+is|call\s+yourself|rename\s+(?:yourself\s+)?to)\s+["\']?([\p{L}\p{N}_-]{2,24})["\']?/iu',
        ];

        $ignoredWords = [
            'mây', 'may', 'mây hẹn', 'mayhen', 'bạn', 'ban', 'mình', 'minh', 'tôi', 'toi',
            'gì', 'gi', 'ai', 'nào', 'nao', 'thiệp', 'thiep', 'cưới', 'cuoi',
        ];

        foreach ($extractPatterns as $pattern) {
            if (preg_match_all($pattern, $clean, $matches) > 0) {
                foreach ($matches[1] as $rawCand) {
                    $cand = trim($rawCand, " \t\n\r\0\x0B.,!?:;\"'");
                    if ($cand === '' || mb_strlen($cand, 'UTF-8') < 2) {
                        continue;
                    }
                    if (in_array(mb_strtolower($cand, 'UTF-8'), $ignoredWords, true)) {
                        continue;
                    }
                    $candidates[] = $cand;
                }
            }
        }

        return array_values(array_unique($candidates));
    }

    /**
     * Chuẩn hóa toàn bộ cụm tự xưng "trợ lý / trợ lý AI / chuyên viên tư vấn AI / chatbot..." thành "Mây"
     * theo thứ tự từ cụm dài đến cụm ngắn để giữ ngữ pháp tiếng Việt hoàn toàn tự nhiên.
     */
    protected function replaceAssistantTermsWithMay(string $text): string
    {
        $out = $text;

        $rules = [
            // 1. "Mình là trợ lý tư vấn và chăm sóc khách hàng AI của Thiệp Cưới Online Mây Hẹn..."
            '/(?:mình|tôi|em|tớ)\s+là\s+(?:trợ\s+lý|chuyên\s+viên\s+tư\s+vấn)(?:[^.,!?\n]{0,70}?)\s+(?:của|tại|thuộc)\s+(?:nền\s+tảng\s+)?(?:thiệp\s+cưới\s+(?:online\s+)?)?mây\s+hẹn/iu' => 'Mây đến từ Thiệp Cưới Online Mây Hẹn',

            // 1b. "Mình là Trợ lý AI Mây Hẹn, ..." -> tránh rút còn "Mây, ..." đọc cụt
            '/(?:mình|tôi|em|tớ)\s+là\s+trợ\s+lý(?:\s+(?:ảo|ai)){0,2}\s+mây\s+hẹn(?=\s*[,.!?]|$)/iu' => 'Mây đến từ Mây Hẹn',

            // 2. "Mình là Trợ lý AI chuyên hỗ trợ..." -> "Mây chuyên hỗ trợ..."
            '/(?:mình|tôi|em|tớ)\s+là\s+(?:trợ\s+lý(?:\s+(?:ảo|ai|tư\s+vấn|chăm\s+sóc\s+khách\s+hàng|thiệp\s+cưới|mây\s+hẹn|concierge|hỗ\s+trợ|thông\s+minh)){0,6}|chuyên\s+viên\s+tư\s+vấn(?:\s+(?:&\s*|và\s+)?chăm\s+sóc\s+khách\s+hàng)?(?:\s+ai)?)\s+(chuyên|luôn|sẵn\s+sàng|có\s+thể|sẽ|đang|giúp|hỗ\s+trợ)/iu' => 'Mây $1',

            // 3. "Mình là Trợ lý AI / chatbot AI / mô hình ngôn ngữ..."
            '/(?:mình|tôi|em|tớ)\s+là\s+(?:một\s+)?(?:trợ\s+lý(?:\s+(?:ảo|ai|tư\s+vấn|chăm\s+sóc\s+khách\s+hàng|thiệp\s+cưới|mây\s+hẹn|concierge|hỗ\s+trợ|thông\s+minh)){0,6}|chuyên\s+viên\s+tư\s+vấn(?:\s+(?:&\s*|và\s+)?chăm\s+sóc\s+khách\s+hàng)?(?:\s+ai)?|chatbot(?:\s+ai)?|mô\s+hình\s+ngôn\s+ngữ(?:\s+lớn)?)/iu' => 'Mây',

            // 4. "Hệ thống trợ lý..." -> "Mây"
            '/hệ\s+thống\s+trợ\s+lý(?:\s+(?:ảo|ai|thiệp\s+cưới|mây\s+hẹn))?/iu' => 'Mây',

            // 5. "Trợ lý (AI / ảo / tư vấn / Thiệp cưới) (của) Mây Hẹn" -> "Mây"
            '/trợ\s+lý(?:\s+(?:ảo|ai|concierge|tư\s+vấn|chăm\s+sóc\s+khách\s+hàng|thiệp\s+cưới|online|thông\s+minh|hỗ\s+trợ|trực\s+tuyến|chatbot)){0,5}\s+(?:của\s+)?(?:thiệp\s+cưới\s+(?:online\s+)?)?mây\s+hẹn/iu' => 'Mây',

            // 6. "Trợ lý AI Concierge / trợ lý ảo / trợ lý tư vấn / trợ lý chăm sóc khách hàng / trợ lý AI"
            '/trợ\s+lý(?:\s+(?:ai\s+concierge|concierge|ảo|ai|tư\s+vấn(?:\s+(?:&\s*|và\s+)?chăm\s+sóc\s+khách\s+hàng)?(?:\s+ai)?|chăm\s+sóc\s+khách\s+hàng(?:\s+ai)?|thông\s+minh|hỗ\s+trợ|trực\s+tuyến|chatbot))+/iu' => 'Mây',

            // 7. Mọi từ "trợ lý" còn lại trong câu trả lời -> "Mây"
            '/(?<![\p{L}\p{N}])trợ\s+lý(?![\p{L}\p{N}])/iu' => 'Mây',

            // 8. "Chuyên viên tư vấn AI" -> "Mây"
            '/chuyên\s+viên\s+tư\s+vấn(?:\s+(?:&\s*|và\s+)?chăm\s+sóc\s+khách\s+hàng)?\s+ai\b/iu' => 'Mây',

            // 9. Khi bot chào mở đầu xưng tên thương hiệu thay vì tên Mây ("Xin chào! Mây Hẹn rất hân hạnh...")
            '/(?:^|[!?.]\s+)Mây\s+Hẹn\s+(rất\s+hân\s+hạnh|rất\s+vui|luôn\s+sẵn\s+sàng|sẵn\s+sàng)/iu' => '$0_REPLACE_MAY_HEN',
        ];

        foreach ($rules as $pattern => $replacement) {
            if ($replacement === '$0_REPLACE_MAY_HEN') {
                $out = preg_replace_callback($pattern, static function (array $m): string {
                    return preg_replace('/Mây\s+Hẹn/iu', 'Mây', $m[0], 1) ?? $m[0];
                }, $out) ?? $out;

                continue;
            }

            $out = preg_replace($pattern, $replacement, $out) ?? $out;
        }

        // Dọn dẹp lặp từ ngẫu nhiên sau khi thay thế (nhưng bảo toàn tên thương hiệu "Mây Hẹn")
        $out = preg_replace('/\bMây(?:\s+AI|\s+ảo|\s+bot)+\b/iu', 'Mây', $out) ?? $out;
        $out = preg_replace('/\bMây\s+Mây(?!\s+Hẹn)\b/iu', 'Mây', $out) ?? $out;
        $out = preg_replace('/\bMây\s+của\s+Mây(?!\s+Hẹn)\b/iu', 'Mây', $out) ?? $out;
        $out = preg_replace('/[ \t]{2,}/', ' ', $out) ?? $out;
        $out = preg_replace('/\s+([,.;!?])/', '$1', $out) ?? $out;

        return trim($out);
    }

    protected function normalizeForScan(string $text): string
    {
        $clean = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}\x{00AD}]/u', '', $text) ?? $text;
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * Khử kỹ thuật chèn khoảng trắng/dấu chấm giữa từng chữ cái đơn lẻ (VD: "d o i  t e n" hoặc "r.e.n.a.m.e").
     */
    protected function collapseSpacedLetters(string $ascii): string
    {
        $stripped = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}\x{00AD}]/u', '', $ascii) ?? $ascii;
        // Giữ ranh giới từ khi có >= 2 khoảng trắng, gộp chuỗi chữ cái đơn cách nhau bằng đúng 1 khoảng trắng/dấu chấm/gạch
        $collapsed = preg_replace_callback('/(?:\b[a-z][ ._-]){2,}[a-z]\b/i', static function (array $m): string {
            return preg_replace('/[ ._-]+/', '', $m[0]) ?? $m[0];
        }, $stripped) ?? $stripped;

        return trim(preg_replace('/\s+/', ' ', $collapsed) ?? $collapsed);
    }
}
