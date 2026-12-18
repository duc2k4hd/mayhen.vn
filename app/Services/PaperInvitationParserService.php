<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\PaperInvitationScan;
use App\Models\User;
use App\Models\Wedding;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

class PaperInvitationParserService
{
    /**
     * Phân tích và trích xuất dữ liệu THẬT từ ảnh chụp thiệp giấy qua Vision AI.
     * Tuyệt đối KHÔNG trả dữ liệu mẫu giả khi ảnh không phải thiệp cưới hoặc khi AI lỗi.
     *
     * @throws RuntimeException
     */
    public static function parseImage(
        UploadedFile $file,
        User $user,
        ?Wedding $wedding = null,
        ?Invitation $invitation = null
    ): PaperInvitationScan {
        if (function_exists('set_time_limit')) {
            @set_time_limit(330);
        }

        $startTime = microtime(true);

        // 1. Gọi Vision AI thật để kiểm định ảnh có phải thiệp cưới giấy không & bóc tách đúng nội dung
        $visionResult = self::extractFieldsWithVisionAi($file);
        $latencyMs = (int) round((microtime(true) - $startTime) * 1000);

        if (! $visionResult['ok']) {
            AiQualityAndCostObservatoryService::recordUsage([
                'user_id' => $user->id,
                'wedding_id' => $wedding?->id,
                'feature_name' => 'paper_invitation_ocr',
                'provider' => $visionResult['model'] ?: 'vision_ai',
                'prompt_tokens' => $visionResult['prompt_tokens'],
                'completion_tokens' => $visionResult['completion_tokens'],
                'latency_ms' => $latencyMs,
                'status' => 'failed',
                'safety_rating' => $visionResult['rejected_non_invitation'] ? 'rejected_invalid_image' : 'error',
                'user_action' => 'rejected',
                'prompt_preview' => "Quét ảnh thiệp giấy: {$file->getClientOriginalName()}",
                'output_preview' => mb_substr($visionResult['error_message'], 0, 500, 'UTF-8'),
            ]);

            throw new RuntimeException($visionResult['error_message']);
        }

        // 2. Chỉ lưu tệp ảnh lên Cloudflare R2 / Storage sau khi xác nhận đúng là thiệp cưới hợp lệ
        $guessedExt = strtolower((string) $file->guessExtension());
        $safeExt = in_array($guessedExt, ['jpg', 'jpeg', 'png', 'webp'], true) ? $guessedExt : 'jpg';
        $filename = 'paper_scan_'.date('Ymd_His').'_'.Str::random(10).'.'.$safeExt;
        $r2 = app(CloudflareR2StorageService::class);
        $uploadRes = $r2->upload($file, 'paper_scans', $filename);
        $storedPath = $uploadRes['url'];

        $parsedData = $visionResult['parsed_data'];
        $confidenceScore = self::calculateConfidenceScore($parsedData);

        // 3. Tạo bản ghi PaperInvitationScan với dữ liệu thật
        $scan = PaperInvitationScan::create([
            'user_id' => $user->id,
            'invitation_id' => $invitation?->id,
            'wedding_id' => $wedding?->id,
            'image_path' => $storedPath,
            'raw_extracted_text' => $visionResult['raw_text'],
            'parsed_data' => $parsedData,
            'verified_data' => null,
            'confidence_score' => $confidenceScore,
            'status' => 'parsed',
            'ai_model' => $visionResult['model'] ?: 'vision_ai',
        ]);

        // 4. Ghi nhận vào Đài Quan Sát AI
        AiQualityAndCostObservatoryService::recordUsage([
            'user_id' => $user->id,
            'wedding_id' => $wedding?->id,
            'feature_name' => 'paper_invitation_ocr',
            'provider' => $visionResult['model'] ?: 'vision_ai',
            'prompt_tokens' => $visionResult['prompt_tokens'],
            'completion_tokens' => $visionResult['completion_tokens'],
            'latency_ms' => $latencyMs,
            'status' => 'success',
            'safety_rating' => 'passed',
            'user_action' => 'pending',
            'prompt_preview' => "Phân tích trích xuất dữ liệu ảnh thiệp cưới: {$file->getClientOriginalName()}",
            'output_preview' => json_encode($parsedData, JSON_UNESCAPED_UNICODE),
        ]);

        // 5. Ghi nhật ký kiểm toán bất biến
        AuditLogger::log(
            action: 'PAPER_INVITATION_SCANNED',
            targetType: 'PaperInvitationScan',
            targetId: $scan->id,
            description: "Người dùng #{$user->id} tải ảnh thiệp giấy bóc tách thông tin cưới (Độ tin cậy: {$confidenceScore}%)",
            details: [
                'scan_id' => $scan->id,
                'user_id' => $user->id,
                'confidence_score' => $confidenceScore,
                'ai_model' => $scan->ai_model,
                'image_path' => $storedPath,
            ]
        );

        return $scan;
    }

    /**
     * Gọi Vision AI thật (qua LlmProviderInterface đã cấu hình trong Admin) để:
     * 1) Kiểm tra ảnh có thực sự là thiệp cưới giấy hay không (từ chối ảnh bàn tay, selfie, phong cảnh...).
     * 2) Trích xuất đúng các thông tin có thật trên thiệp, để rỗng nếu không thấy (tuyệt đối không bịa).
     *
     * @return array{
     *     ok: bool,
     *     rejected_non_invitation: bool,
     *     error_message: string,
     *     raw_text: string,
     *     parsed_data: array<string, string>,
     *     model: string,
     *     prompt_tokens: int,
     *     completion_tokens: int
     * }
     */
    protected static function extractFieldsWithVisionAi(UploadedFile $file): array
    {
        $emptyResult = [
            'ok' => false,
            'rejected_non_invitation' => false,
            'error_message' => '',
            'raw_text' => '',
            'parsed_data' => [],
            'model' => '',
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
        ];

        $provider = app(LlmProviderInterface::class);
        if (! $provider->isAvailable()) {
            $emptyResult['error_message'] = 'Hệ thống AI đọc ảnh hiện chưa được bật hoặc chưa sẵn sàng. Vui lòng kiểm tra cấu hình AI trong Quản trị hoặc nhập thông tin trực tiếp trong Studio Tạo Thiệp.';

            return $emptyResult;
        }

        $dataUri = self::encodeImageToDataUri($file);
        if ($dataUri === null) {
            $emptyResult['error_message'] = 'Không thể đọc tệp ảnh tải lên. Vui lòng chọn lại ảnh JPG, PNG hoặc WebP rõ nét.';

            return $emptyResult;
        }

        $systemPrompt = implode("\n", [
            'Bạn là hệ thống OCR & trích xuất thông tin thiệp cưới giấy Việt Nam chính xác tuyệt đối.',
            'QUY TẮC BẮT BUỘC:',
            '1. Trước tiên, quan sát thật kỹ hình ảnh xem có phải là ảnh chụp/bản thiết kế THIỆP CƯỚI / THIỆP MỜI CƯỚI / THIỆP BÁO HỶ (có chữ thông tin đám cưới) hay không.',
            '2. Nếu ảnh KHÔNG phải thiệp cưới (ví dụ: ảnh bàn tay, khuôn mặt, người, đồ vật, phong cảnh, tài liệu khác, ảnh mờ không có chữ thiệp cưới): BẮT BUỘC đặt "is_wedding_invitation": false, ghi ngắn gọn ảnh thật là gì vào "rejection_reason" bằng tiếng Việt lịch sự, và để rỗng toàn bộ các trường còn lại.',
            '3. Nếu ảnh ĐÚNG là thiệp cưới: CHỈ trích xuất thông tin thực sự đọc thấy trên ảnh. TUYỆT ĐỐI KHÔNG tự bịa tên cô dâu, chú rể, cha mẹ, ngày cưới hay địa chỉ. Trường nào không có hoặc mờ không đọc được thì để chuỗi rỗng "".',
            '4. Định dạng chuẩn: "wedding_date" theo YYYY-MM-DD (nếu thiếu năm/tháng/ngày thì để ""), "party_time" theo HH:MM (ví dụ "11:30").',
            '5. CHỈ trả về duy nhất 1 đối tượng JSON hợp lệ (không giải thích thêm ngoài JSON) đúng cấu trúc:',
            '{"is_wedding_invitation":true,"rejection_reason":"","raw_text":"","groom_name":"","bride_name":"","groom_father":"","groom_mother":"","bride_father":"","bride_mother":"","wedding_date":"","party_time":"","lunar_date":"","venue_name":"","venue_address":"","quote":""}',
        ]);

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            [
                'role' => 'user',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Hãy kiểm tra ảnh này có phải thiệp cưới giấy không. Nếu đúng, hãy đọc chính xác chữ trên thiệp và trả về JSON. Nếu không phải thiệp cưới, đặt is_wedding_invitation = false và nêu rõ ảnh chụp gì.',
                    ],
                    [
                        'type' => 'image_url',
                        'image_url' => ['url' => $dataUri],
                    ],
                ],
            ],
        ];

        $response = $provider->completeChat(
            messages: $messages,
            model: null,
            temperature: 0.1,
            maxTokens: 1200,
            timeoutSeconds: null
        );

        $emptyResult['model'] = (string) ($response['model'] ?? '');
        $emptyResult['prompt_tokens'] = (int) ($response['prompt_tokens'] ?? 0);
        $emptyResult['completion_tokens'] = (int) ($response['completion_tokens'] ?? 0);

        if (! ($response['ok'] ?? false) || trim((string) ($response['text'] ?? '')) === '') {
            $status = (string) ($response['status'] ?? 'unknown_error');
            $emptyResult['error_message'] = "Không thể kết nối AI đọc ảnh lúc này (mã: {$status}). Vui lòng kiểm tra mô hình AI hỗ trợ đọc ảnh (Vision) hoặc thử lại sau.";

            return $emptyResult;
        }

        $decoded = self::decodeJsonPayload((string) $response['text']);
        if (! is_array($decoded) || ! array_key_exists('is_wedding_invitation', $decoded)) {
            $emptyResult['error_message'] = 'AI trả về định dạng chưa hợp lệ khi đọc ảnh (có thể mô hình AI đang cấu hình chưa hỗ trợ Vision đọc ảnh). Vui lòng thử lại hoặc đổi sang mô hình hỗ trợ Vision.';

            return $emptyResult;
        }

        if (! (bool) $decoded['is_wedding_invitation']) {
            $reason = trim((string) ($decoded['rejection_reason'] ?? ''));
            $emptyResult['rejected_non_invitation'] = true;
            $emptyResult['error_message'] = $reason !== ''
                ? "Ảnh tải lên không phải là thiệp cưới giấy ({$reason}). Vui lòng chụp rõ nét mặt chữ của thiệp cưới để hệ thống bóc tách chính xác."
                : 'Ảnh tải lên không phải là thiệp cưới giấy hoặc không đọc thấy nội dung thiệp mời. Vui lòng chụp rõ nét mặt chữ của thiệp cưới và thử lại.';

            return $emptyResult;
        }

        $weddingDate = trim((string) ($decoded['wedding_date'] ?? ''));
        if ($weddingDate !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $weddingDate)) {
            $weddingDate = '';
        }

        $parsed = [
            'groom_name' => trim((string) ($decoded['groom_name'] ?? '')),
            'bride_name' => trim((string) ($decoded['bride_name'] ?? '')),
            'groom_father' => trim((string) ($decoded['groom_father'] ?? '')),
            'groom_mother' => trim((string) ($decoded['groom_mother'] ?? '')),
            'bride_father' => trim((string) ($decoded['bride_father'] ?? '')),
            'bride_mother' => trim((string) ($decoded['bride_mother'] ?? '')),
            'wedding_date' => $weddingDate,
            'party_time' => trim((string) ($decoded['party_time'] ?? '')),
            'lunar_date' => trim((string) ($decoded['lunar_date'] ?? '')),
            'venue_name' => trim((string) ($decoded['venue_name'] ?? '')),
            'venue_address' => trim((string) ($decoded['venue_address'] ?? '')),
            'quote' => trim((string) ($decoded['quote'] ?? '')),
        ];

        $rawText = trim((string) ($decoded['raw_text'] ?? ''));
        $hasAnyField = collect($parsed)->contains(fn (string $v): bool => $v !== '');
        if (! $hasAnyField && $rawText === '') {
            $emptyResult['rejected_non_invitation'] = true;
            $emptyResult['error_message'] = 'Không đọc thấy thông tin chữ rõ ràng trên ảnh. Vui lòng chụp thẳng góc, đủ sáng và rõ nét phần chữ của thiệp cưới.';

            return $emptyResult;
        }

        return [
            'ok' => true,
            'rejected_non_invitation' => false,
            'error_message' => '',
            'raw_text' => $rawText,
            'parsed_data' => $parsed,
            'model' => $emptyResult['model'],
            'prompt_tokens' => $emptyResult['prompt_tokens'],
            'completion_tokens' => $emptyResult['completion_tokens'],
        ];
    }

    /**
     * Nén nhẹ ảnh (tối đa 1400px) và mã hóa base64 data URI gửi sang Vision AI.
     */
    protected static function encodeImageToDataUri(UploadedFile $file): ?string
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            return null;
        }

        $rawBytes = @file_get_contents($realPath);
        if ($rawBytes === false || $rawBytes === '') {
            return null;
        }

        $mime = (string) ($file->getMimeType() ?: 'image/jpeg');

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $img = @imagecreatefromstring($rawBytes);
            if ($img !== false) {
                $width = imagesx($img);
                $height = imagesy($img);
                $maxSide = 1400;

                if ($width > $maxSide || $height > $maxSide) {
                    $scale = min($maxSide / max(1, $width), $maxSide / max(1, $height));
                    $newW = max(1, (int) round($width * $scale));
                    $newH = max(1, (int) round($height * $scale));
                    $resized = imagecreatetruecolor($newW, $newH);
                    if ($resized !== false) {
                        imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $width, $height);
                        imagedestroy($img);
                        $img = $resized;
                    }
                }

                ob_start();
                imagejpeg($img, null, 85);
                $jpegBytes = ob_get_clean();
                imagedestroy($img);

                if (is_string($jpegBytes) && $jpegBytes !== '') {
                    return 'data:image/jpeg;base64,'.base64_encode($jpegBytes);
                }
            }
        }

        return 'data:'.$mime.';base64,'.base64_encode($rawBytes);
    }

    /**
     * Giải mã JSON an toàn kể cả khi LLM bọc trong markdown ```json ... ```.
     *
     * @return array<string, mixed>|null
     */
    protected static function decodeJsonPayload(string $text): ?array
    {
        $clean = trim($text);
        if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/s', $clean, $m)) {
            $clean = $m[1];
        } elseif (preg_match('/(\{.*\})/s', $clean, $m)) {
            $clean = $m[1];
        }

        $decoded = json_decode($clean, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Tính toán điểm tin cậy tổng hợp dựa trên tính toàn vẹn của dữ liệu bóc tách được (0 - 100%).
     */
    public static function calculateConfidenceScore(array $data): float
    {
        $score = 0.0;

        // Tên cô dâu & chú rể là quan trọng nhất (+40 điểm)
        if (! empty($data['groom_name']) && ! empty($data['bride_name'])) {
            $score += 40.0;
        } elseif (! empty($data['groom_name']) || ! empty($data['bride_name'])) {
            $score += 20.0;
        }

        // Ngày giờ tổ chức tiệc (+25 điểm)
        if (! empty($data['wedding_date'])) {
            $score += 15.0;
        }
        if (! empty($data['party_time'])) {
            $score += 10.0;
        }

        // Tên sảnh tiệc và địa chỉ (+20 điểm)
        if (! empty($data['venue_name'])) {
            $score += 10.0;
        }
        if (! empty($data['venue_address'])) {
            $score += 10.0;
        }

        // Tên cha mẹ hai bên (+15 điểm)
        if (! empty($data['groom_father']) || ! empty($data['groom_mother'])) {
            $score += 7.5;
        }
        if (! empty($data['bride_father']) || ! empty($data['bride_mother'])) {
            $score += 7.5;
        }

        return min(100.0, round($score, 2));
    }

    /**
     * Áp dụng dữ liệu thiệp giấy sau khi đã được con người rà soát (Human-in-the-Loop) vào thiệp cưới.
     */
    public static function applyToWedding(PaperInvitationScan $scan, array $verifiedData, User $user): Wedding
    {
        $wedding = $scan->wedding;

        // Nếu scan chưa liên kết với wedding, lấy từ invitation hoặc tìm kiếm
        if (! $wedding && $scan->invitation) {
            $wedding = $scan->invitation->wedding;
        }

        if (! $wedding) {
            $wedding = Wedding::create([
                'user_id' => $user->id,
                'groom_name' => $verifiedData['groom_name'] ?? 'Chú Rể',
                'bride_name' => $verifiedData['bride_name'] ?? 'Cô Dâu',
                'wedding_date' => $verifiedData['wedding_date'] ?? now()->addMonth(),
                'venue_name' => $verifiedData['venue_name'] ?? null,
                'venue_address' => $verifiedData['venue_address'] ?? null,
            ]);
            $scan->wedding_id = $wedding->id;
        } else {
            // Cập nhật thông tin chính của Wedding
            $wedding->update([
                'groom_name' => $verifiedData['groom_name'] ?? $wedding->groom_name,
                'bride_name' => $verifiedData['bride_name'] ?? $wedding->bride_name,
                'wedding_date' => $verifiedData['wedding_date'] ?? $wedding->wedding_date,
                'venue_name' => $verifiedData['venue_name'] ?? $wedding->venue_name,
                'venue_address' => $verifiedData['venue_address'] ?? $wedding->venue_address,
            ]);
        }

        // Cập nhật thông tin chi tiết vào extra_data theo đúng chuẩn schema Mây Hẹn
        $currentExtra = is_array($wedding->extra_data)
            ? $wedding->extra_data
            : (json_decode((string) $wedding->extra_data, true) ?? []);

        $updatedExtra = array_merge($currentExtra, [
            'groom_father' => $verifiedData['groom_father'] ?? ($currentExtra['groom_father'] ?? null),
            'groom_mother' => $verifiedData['groom_mother'] ?? ($currentExtra['groom_mother'] ?? null),
            'bride_father' => $verifiedData['bride_father'] ?? ($currentExtra['bride_father'] ?? null),
            'bride_mother' => $verifiedData['bride_mother'] ?? ($currentExtra['bride_mother'] ?? null),
            'event_party_time' => $verifiedData['party_time'] ?? ($currentExtra['event_party_time'] ?? null),
            'event_party_lunar' => $verifiedData['lunar_date'] ?? ($currentExtra['event_party_lunar'] ?? null),
            'event_party_address' => $verifiedData['venue_address'] ?? ($currentExtra['event_party_address'] ?? null),
            'party_venue' => $verifiedData['venue_name'] ?? ($currentExtra['party_venue'] ?? null),
            'story' => $verifiedData['quote'] ?? ($currentExtra['story'] ?? null),
        ]);

        $wedding->extra_data = $updatedExtra;
        $wedding->save();

        // Đánh dấu bản scan đã được xác nhận và áp dụng
        $scan->update([
            'verified_data' => $verifiedData,
            'status' => 'applied',
            'applied_at' => now(),
        ]);

        AuditLogger::log(
            action: 'PAPER_INVITATION_APPLIED',
            targetType: 'PaperInvitationScan',
            targetId: $scan->id,
            description: "Áp dụng dữ liệu thiệp giấy đã xác thực vào đám cưới #{$wedding->id} ({$wedding->groom_name} & {$wedding->bride_name})",
            details: [
                'scan_id' => $scan->id,
                'wedding_id' => $wedding->id,
                'user_id' => $user->id,
            ]
        );

        return $wedding;
    }
}
