<?php

declare(strict_types=1);

namespace App\Services\Intelligence;

/**
 * Bộ phát hiện lỗi ẩn từ nhà cung cấp / proxy AI trả về dưới dạng HTTP 200 OK
 * (ví dụ: thông báo ngừng hỗ trợ model "Claude Sonnet 4.6 is no longer available. Please switch to...",
 * lỗi quota/rate-limit, lỗi khóa API, trang lỗi HTML, lỗi proxy 9Router/OpenRouter...).
 *
 * Dùng chung cho toàn bộ các Gateway AI và Output Policy Gate để TUYỆT ĐỐI không bao giờ
 * để lọt thông báo lỗi kỹ thuật của nhà cung cấp ra màn hình khách hàng.
 */
class UpstreamAiErrorDetector
{
    /**
     * Các mẫu lỗi ngụy trang trong nội dung văn bản trả về từ LLM / proxy.
     *
     * @var array<string, string>
     */
    protected const TEXT_ERROR_PATTERNS = [
        // 1. Model ngừng hỗ trợ / deprecated / yêu cầu chuyển sang model khác (Claude, GPT, Gemini, DeepSeek, Llama...)
        'model_deprecated_or_unavailable' => '/\b(?:claude(?:\s+(?:sonnet|opus|haiku))?|sonnet|opus|haiku|gpt-?\d[\w.\-]*|chatgpt|gemini(?:\s+[\w.\-]+)?|deepseek[\w.\-]*|llama[\w.\-]*|mistral[\w.\-]*|qwen[\w.\-]*|grok[\w.\-]*|o[134](?:-mini|-preview)?|model|endpoint|deployment)\b.{0,90}\b(?:is\s+no\s+longer\s+available|no\s+longer\s+(?:available|supported|active)|has\s+been\s+(?:deprecated|retired|removed|discontinued|sunset|shut\s*down)|is\s+(?:deprecated|unavailable|retired|discontinued|disabled|offline|overloaded|not\s+found|not\s+available)|does\s+not\s+exist|is\s+not\s+supported)\b/iu',

        // 2. Chỉ thị kỹ thuật yêu cầu chuyển/nâng cấp model ("Please switch to Claude Sonnet 5.5", "Please migrate to...")
        'model_switch_instruction' => '/\b(?:please\s+)?(?:switch|upgrade|migrate|change)\s+(?:your\s+model\s+)?to\s+(?:claude|sonnet|opus|haiku|gpt-?\d|gemini|deepseek|llama|qwen|grok|o[134]|a\s+(?:newer|different)\s+model|another\s+model)\b/iu',

        // 3. Lỗi không tìm thấy model / hết kênh / lỗi định tuyến proxy / không có quyền truy cập model (9Router, OpenRouter, LiteLLM, OneAPI...)
        'routing_or_model_missing' => '/\b(?:model\s+(?:not\s+found|is\s+required|not\s+supported|unavailable|capacity\s+exceeded|decommissioned)|no\s+available\s+(?:models?|providers?|accounts?|channels?|nodes?|deployments?|credentials?)|all\s+(?:providers?|accounts?|keys?|models?|channels?)\s+(?:failed|exhausted|unavailable|rate[\s-]?limited)|failed\s+to\s+(?:connect|fetch|route|call|reach)\s+(?:upstream|provider|model|api|backend)|invalid\s+model\s+(?:id|name)|(?:do|does)\s+not\s+have\s+access\s+to\s+(?:this\s+|the\s+)?(?:model|endpoint|api)|decommissioned|unsupported\s+(?:model|parameter|provider))\b/iu',

        // 4. Lỗi giới hạn tần suất, hết hạn mức, hết tín dụng, lỗi tài khoản / khóa API
        'quota_auth_or_rate_limit' => '/\b(?:rate\s*limit(?:ed|\s+exceeded|\s+reached)?|too\s+many\s+requests|quota\s+(?:exceeded|exhausted|reached)|insufficient[_\s]+(?:quota|credits?|balance|funds?)|credit\s+balance\s+is\s+too\s+low|billing\s+(?:hard\s+)?limit|out\s+of\s+credits|payment\s+required|account\s+(?:is\s+)?(?:suspended|disabled|deactivated|banned|locked)|invalid\s+(?:api[\s_-]?key|token|credentials?|subscription)|incorrect\s+api[\s_-]?key|api[\s_-]?key\s+(?:is\s+)?(?:invalid|expired|missing|revoked)|authentication\s+(?:failed|error)|unauthorized\s+(?:access|request)|permission[_\s]+denied|access\s+denied\s+by\s+(?:provider|upstream|api))\b/iu',

        // 5. Lỗi hạ tầng / cổng kết nối / mạng / quá tải máy chủ / tràn ngữ cảnh
        'upstream_infra_or_context' => '/\b(?:service\s+(?:is\s+)?(?:currently\s+|temporarily\s+)?unavailable|bad\s+gateway|gateway\s+timeout|upstream\s+(?:error|timeout|connect\s+error|failure|request\s+timeout)|overloaded[_\s]?error|server\s+(?:is\s+)?(?:currently\s+)?overloaded|internal\s+server\s+error|maximum\s+context\s+length|context\s+length\s+exceeded|prompt\s+is\s+too\s+long|token\s+limit\s+exceeded|temporarily\s+unavailable|currently\s+experiencing\s+high\s+demand|maintenance\s+mode|request\s+failed\s+with\s+status|an\s+error\s+occurred\s+while\s+processing|econnrefused|etimedout|socket\s+hang\s+up)\b/iu',

        // 6. Thông báo lỗi có tiền tố kỹ thuật ở đầu chuỗi ("[Error]: ...", "API Error: ...", "Provider error: ...")
        'prefixed_provider_error' => '/^\s*(?:\[\s*(?:error|api\s*error|provider\s*error|upstream\s*error|warning)\s*\]|(?:api|provider|proxy|upstream|ninerouter|9router|openrouter|anthropic|openai|gemini|claude)\s+error)\s*[:\-]/iu',

        // 7. Lỗi kèm mã HTTP chuẩn (HTTP 429 / 500 / 502 / 503 / 504 / 401 / 403 / 404)
        'http_status_error_text' => '/\b(?:http|status)\s*(?:code\s*)?(?:400|401|402|403|404|408|429|500|502|503|504)\b.{0,80}\b(?:error|failed|unavailable|forbidden|unauthorized|timeout|limit|gateway|denied|not\s+found)\b/iu',

        // 8. Nhắc trực tiếp tên hãng/proxy AI đi kèm trạng thái lỗi kỹ thuật
        'named_provider_incident' => '/\b(?:anthropic|openai|openrouter|ninerouter|9router|cloudflare|vertex\s*ai|aws\s*bedrock)\b.{0,80}\b(?:error|unavailable|deprecated|limit|failed|quota|invalid|key|switch|blocked|overload|timeout)\b/iu',

        // 9. Trang lỗi HTML trả về nhầm từ proxy/Cloudflare/Nginx
        'html_error_document' => '/^\s*(?:<!doctype\s+html|<html\b).{0,500}(?:bad\s+gateway|service\s+unavailable|cloudflare|nginx|access\s+denied|error\s+\d{3})/isu',
    ];

    /**
     * Kiểm tra payload JSON (hoặc raw body) trả về ở HTTP 200 nhưng thực chất chứa lỗi từ upstream/proxy.
     *
     * @param  array<string, mixed>  $json
     */
    public static function detectInPayload(array $json, string $rawBody = ''): ?string
    {
        if (isset($json['error']) && ! empty($json['error'])) {
            $detail = is_array($json['error'])
                ? (string) ($json['error']['code'] ?? $json['error']['type'] ?? $json['error']['message'] ?? 'payload_error')
                : (string) $json['error'];

            return 'payload_error:'.self::compactReason($detail);
        }

        if (isset($json['status']) && is_string($json['status'])) {
            $statusLower = strtolower(trim($json['status']));
            if (in_array($statusLower, ['error', 'failed', 'unavailable', 'rate_limited', 'deprecated'], true)) {
                return 'payload_status:'.$statusLower;
            }
        }

        if (array_key_exists('success', $json) && $json['success'] === false) {
            return 'payload_success_false';
        }

        $trimmedBody = trim($rawBody);
        if ($trimmedBody !== '' && preg_match(self::TEXT_ERROR_PATTERNS['html_error_document'], $trimmedBody) === 1) {
            return 'html_error_document';
        }

        return null;
    }

    /**
     * Kiểm tra chuỗi văn bản trích xuất từ LLM xem có phải thông báo lỗi/ngừng hỗ trợ model từ nhà cung cấp không.
     * Trả về mã lý do nếu phát hiện lỗi, hoặc null nếu văn bản hợp lệ.
     */
    public static function detectInText(string $text): ?string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return null;
        }

        // Loại bỏ ký tự vô hình để tránh lách mẫu nhận diện
        $normalized = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}]/u', '', $trimmed) ?? $trimmed;

        foreach (self::TEXT_ERROR_PATTERNS as $code => $pattern) {
            if (preg_match($pattern, $normalized) === 1) {
                return $code;
            }
        }

        return null;
    }

    public static function isUpstreamErrorText(string $text): bool
    {
        return self::detectInText($text) !== null;
    }

    protected static function compactReason(string $raw): string
    {
        $clean = preg_replace('/\s+/u', ' ', trim($raw)) ?? trim($raw);
        $clean = preg_replace('/[^a-zA-Z0-9_\-:. ]/u', '', $clean) ?? '';

        return mb_substr($clean !== '' ? $clean : 'unknown', 0, 80, 'UTF-8');
    }
}
