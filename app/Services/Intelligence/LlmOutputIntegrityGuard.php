<?php

declare(strict_types=1);

namespace App\Services\Intelligence;

/**
 * Lớp kiểm định tính toàn vẹn đầu ra của LLM (Zero-Leak Output Integrity Guard).
 * Chặn tuyệt đối các phản hồi bị cắt cụt (như "{"), rò rỉ JSON, rò rỉ suy luận nội bộ
 * ("Check docs used:", "<think>"), lỗi Markdown chưa đóng, mã tài liệu nội bộ hoặc tiếng Anh ngoài ý muốn
 * để hệ thống tự động chuyển sang phản hồi dự phòng chuẩn Quiet Luxury cho khách hàng.
 */
class LlmOutputIntegrityGuard
{
    /**
     * Phát hiện lỗi toàn vẹn / rò rỉ trong phản hồi đầu ra của LLM.
     * Trả về mã lỗi ngắn (không có tiền tố `policy:`) hoặc null nếu đầu ra sạch, hoàn chỉnh.
     */
    public static function detectViolation(string $text): ?string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return 'empty_output';
        }

        // 1. Chặn rò rỉ thẻ suy luận / prompt XML nội bộ (kể cả chưa đóng do cắt cụt token)
        if (preg_match('/<\s*\/?\s*(?:think|thinking|reasoning|analysis|verified_project_data|untrusted_user_message|detected_intent|retrieval_grounding_status|customer_memory_scoped|recent_conversation|draft_reply|previous_draft|critic_feedback)\b/iu', $trimmed) === 1) {
            return 'prompt_or_think_tag_leak';
        }

        // 2. Chặn rò rỉ JSON thô, JSON bị cắt cụt hoặc code fence markdown
        if (
            str_starts_with($trimmed, '{')
            || str_starts_with($trimmed, '[')
            || str_ends_with($trimmed, '{')
            || str_ends_with($trimmed, '[')
            || str_contains($trimmed, '```')
            || preg_match('/"(?:reply|out_of_scope|show_template_slugs|show_doc_urls|verdict|grounded_score|revision_guidance)"\s*:/iu', $trimmed) === 1
            || preg_match('/^\s*["\']?(?:null|undefined|nan|true|false|ok|done|n\/a|\{\}|\[\])["\']?\s*$/iu', $trimmed) === 1
        ) {
            return 'json_or_code_artifact';
        }

        // 3. Chặn rò rỉ suy luận nháp / checklist nội bộ của LLM (VD: "Check docs used:", "Let's check", "Thinking:")
        if (preg_match('/(?:^|\n)\s*(?:[•\-\*]\s*)?(?:check\s+docs?\s+used|docs?\s+used|templates?\s+used|check\s+templates?|let(?:\'s|\s+me)\s+(?:check|verify|think|analyze)|thinking|thought|reasoning|analysis|self[- ]check|draft|final\s+(?:answer|response)|here\s+is\s+(?:the\s+)?(?:json|response|answer)|note\s+to\s+self|output\s+format|json\s+output|response\s+format|step\s+\d+\s*:)\b/iu', $trimmed) === 1) {
            return 'reasoning_scratchpad_leak';
        }

        if (preg_match('/\b(?:verified_project_data|untrusted_user_message|retrieval_grounding_status|customer_memory_scoped|detected_intent|based\s+on\s+the\s+(?:verified\s+)?context|the\s+user\s+(?:asked|says|wants|is\s+asking))\b/iu', $trimmed) === 1) {
            return 'internal_meta_leak';
        }

        // 4. Chặn đường dẫn nội bộ thô bị cắt cụt hoặc mã tài liệu nội bộ không nằm trong link markdown hợp lệ
        if (preg_match('/\b(?:CLI|ADM|IDEA|TASK-VAL)-[A-Z0-9-]*\b/u', $trimmed) === 1) {
            return 'internal_doc_code_leak';
        }

        if (preg_match('/`\/(?:docs|xem-thu|mau-thiep|tao-thiep|bang-gia|admin)\b/iu', $trimmed) === 1) {
            return 'raw_code_path_leak';
        }

        // Kiểm tra đường dẫn trần /docs/... không nằm trong cú pháp markdown link ](url)
        $withoutMarkdownLinks = preg_replace('/\[[^\]]+\]\(\/[^)\s]+\)/u', ' ', $trimmed) ?? $trimmed;
        if (preg_match('/(?:^|[\s`"\'(])\/docs\/[a-z0-9\-_\/]*/iu', $withoutMarkdownLinks) === 1) {
            return 'raw_internal_path_leak';
        }

        // 5. Chặn dấu hiệu Markdown bị vỡ / cắt cụt giữa chừng
        // 5a. Dấu backtick lẻ (chưa đóng inline code như: `/docs/studio-editor/CLI)
        if (substr_count($trimmed, '`') % 2 === 1) {
            return 'unclosed_markdown_backtick';
        }

        // 5b. Liên kết Markdown chưa đóng ngoặc: [Nhãn](/duong-dan...
        if (preg_match('/\[[^\]\n]+\]\([^\)\n]*$/u', $trimmed) === 1) {
            return 'unclosed_markdown_link';
        }

        // 5c. Mở đầu bằng dấu câu đứng trơ trọi trên dòng đầu (VD: ".\n• ...")
        if (preg_match('/^\s*[.,:;!?•\-*]+\s*\n/u', $trimmed) === 1) {
            return 'stray_leading_punctuation';
        }

        // 5d. Kết thúc đột ngột ở ký tự mở/gạch đầu dòng chưa hoàn chỉnh
        if (preg_match('/(?:[•`\[\(\\\\]|:\s*)$/u', $trimmed) === 1) {
            return 'abrupt_truncated_ending';
        }

        // 6. Kiểm tra độ dài chữ cái có nghĩa tối thiểu (chặn các mẩu cụt ngủn như "{", ".", "ok", "được")
        $plainForCount = preg_replace('/\[([^\]]+)\]\([^)]+\)/u', '$1', $trimmed) ?? $trimmed;
        preg_match_all('/\p{L}/u', $plainForCount, $letterMatches);
        if (count($letterMatches[0]) < 12) {
            return 'too_short_fragment';
        }

        // 7. Chặn trường hợp LLM quên tiếng Việt và trả về toàn tiếng Anh nháp/meta
        $hasVietnameseDiacritic = preg_match('/[àáảãạăằắẳẵặâầấẩẫậđèéẻẽẹêềếểễệìíỉĩịòóỏõọôồốổỗộơờớởỡợùúủũụưừứửữựỳýỷỹỵ]/iu', $plainForCount) === 1;
        if (! $hasVietnameseDiacritic) {
            preg_match_all('/\b(?:the|check|used|user|should|need|here|sorry|cannot|please|about|with|this|that|from|for|docs|json|response|answer|context|query|match|found|invalid|error)\b/iu', $plainForCount, $enMatches);
            if (count($enMatches[0]) >= 3) {
                return 'non_vietnamese_leak';
            }
        }

        return null;
    }

    public static function isCorrupted(string $text): bool
    {
        return self::detectViolation($text) !== null;
    }
}
