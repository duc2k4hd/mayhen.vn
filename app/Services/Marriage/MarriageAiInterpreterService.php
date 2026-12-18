<?php

declare(strict_types=1);

namespace App\Services\Marriage;

use App\Services\Bazi\BaziSafetyGuardService;
use App\Services\Intelligence\AiGovernanceService;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use App\Services\Intelligence\ScopedToolAiGuardService;
use Throwable;

/**
 * AI Luận Giải 10 Tầng Nhân Duyên, Hỏi Đáp Cặp Đôi & Trợ Lý Trao Đổi Với Gia Đình (Mây Hẹn – Duyên Hợp).
 *
 * - AI tuyệt đối KHÔNG tính lại Can Chi, Nạp Âm, Cao Ly hay Cung Phi.
 * - Mọi đầu vào & đầu ra đều kiểm định qua ScopedToolAiGuardService & BaziSafetyGuardService.
 */
class MarriageAiInterpreterService
{
    protected ScopedToolAiGuardService $scopedGuard;

    public function __construct(
        protected LlmProviderInterface $provider,
        protected AiGovernanceService $governance,
        protected BaziSafetyGuardService $safety,
        ?ScopedToolAiGuardService $scopedGuard = null
    ) {
        $this->scopedGuard = $scopedGuard ?? app(ScopedToolAiGuardService::class);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function interpret(array $data, bool $allowAi = false): array
    {
        $fallback = $this->buildGroundedTenLayers($data);
        if (! $allowAi) {
            return $fallback;
        }

        try {
            $policy = $this->governance->getPolicy();
            if (empty($policy['kill_switch']) && $this->provider->isAvailable()) {
                $model = ($policy['draft_model'] ?? '') !== '' ? (string) $policy['draft_model'] : null;
                $sys = implode("\n", [
                    'Bạn là Chuyên gia Văn Hóa Hôn Nhân & Hợp Hôn Cổ Truyền Việt Nam của Mây Hẹn – Duyên Hợp.',
                    'QUY TẮC CỐT LÕI: Bạn CHỈ diễn giải sâu sắc, mạch lạc và chi tiết hơn TỪ CHÍNH <verified_marriage_data> và <classical_folk_foundation> đã tính sẵn.',
                    'TUYỆT ĐỐI KHÔNG tự tính lại hay thay đổi bất kỳ dữ kiện nào: Can Chi, Nạp Âm, Cao Ly Đầu Hình, Thiên Can, Địa Chi, Cung Phi Bát Trạch, Du Niên, Kim Lâu.',
                    'Văn phong sạch sẽ, tôn trọng trí tuệ dân gian thời xưa của các cụ nhưng diễn đạt rõ ràng, hiện đại, nhân văn.',
                    'CẤM tạo % hợp nhau, CẤM khẳng định ly hôn/tử vong/ngoại tình/hủy cưới/cúng giải hạn.',
                    'Viết cô đọng, sắc nét, mỗi mục 3–5 câu giàu giá trị thực tiễn, không dài dòng lặp ý.',
                    'Trả về DUY NHẤT JSON: {"summary":"...","caoly_layer":"...","canchi_layer":"...","napam_and_kua":"...","conflict_synthesis":"...","family_dialogue_guide":"...","practical_actions":["...","...","...","...","..."]}',
                ]);

                $payload = [
                    'husband' => [
                        'lunar_year' => $data['husband']['lunar_year'],
                        'can_chi' => $data['husband']['can_chi'],
                        'zodiac' => $data['husband']['zodiac'],
                        'nap_am' => $data['husband']['nap_am']['name'].' ('.$data['husband']['nap_am']['element'].')',
                        'kua' => $data['husband']['kua']['name'].' ('.$data['husband']['kua']['group'].')',
                    ],
                    'wife' => [
                        'lunar_year' => $data['wife']['lunar_year'],
                        'can_chi' => $data['wife']['can_chi'],
                        'zodiac' => $data['wife']['zodiac'],
                        'nap_am' => $data['wife']['nap_am']['name'].' ('.$data['wife']['nap_am']['element'].')',
                        'kua' => $data['wife']['kua']['name'].' ('.$data['wife']['kua']['group'].')',
                    ],
                    'cao_ly' => [
                        'id' => $data['cao_ly']['id'],
                        'combination' => $data['cao_ly']['combination_name'],
                        'hanzi' => $data['cao_ly']['hanzi'],
                        'scene' => $data['cao_ly']['scene']['name'].' ('.$data['cao_ly']['scene']['keyword'].')',
                        'element_relation' => $data['cao_ly']['element_relation'],
                    ],
                    'stem_relation' => $data['stem_relation'],
                    'branch_relation' => $data['branch_relation'],
                    'nap_am_relation' => $data['nap_am_relation'],
                    'du_nien' => [
                        'name' => $data['du_nien']['name'],
                        'group' => $data['du_nien']['group'],
                        'tradition_note' => $data['du_nien']['tradition_note'] ?? '',
                    ],
                    'wedding_year' => $data['wedding_year'],
                ];

                $folkAnchors = [
                    'cao_ly_tradition' => $data['cao_ly']['tradition_summary'] ?? '',
                    'cao_ly_modern' => $data['cao_ly']['modern_guidance'] ?? '',
                    'cao_ly_tip' => $data['cao_ly']['scene']['couple_tip'] ?? '',
                    'du_nien_note' => $data['du_nien']['tradition_note'] ?? '',
                    'wedding_year_note' => $data['wedding_year']['note'] ?? '',
                ];

                $res = $this->provider->completeJson(
                    systemPrompt: $sys,
                    userPrompt: '<verified_marriage_data>'.json_encode($payload, JSON_UNESCAPED_UNICODE)."</verified_marriage_data>\n<classical_folk_foundation>".json_encode($folkAnchors, JSON_UNESCAPED_UNICODE).'</classical_folk_foundation>',
                    model: $model,
                    temperature: 0.25,
                    maxTokens: 1400,
                    timeoutSeconds: null
                );

                if (! empty($res['ok']) && is_array($res['data']) && ! empty($res['data']['summary'])) {
                    $rawText = json_encode($res['data'], JSON_UNESCAPED_UNICODE) ?: '';
                    if ($this->safety->isOutputSafe($rawText)) {
                        return array_merge($fallback, [
                            'summary' => trim(strip_tags((string) $res['data']['summary'])),
                            'caoly_layer' => trim(strip_tags((string) ($res['data']['caoly_layer'] ?? $fallback['caoly_layer']))),
                            'canchi_layer' => trim(strip_tags((string) ($res['data']['canchi_layer'] ?? $fallback['canchi_layer']))),
                            'napam_and_kua' => trim(strip_tags((string) ($res['data']['napam_and_kua'] ?? $fallback['napam_and_kua']))),
                            'conflict_synthesis' => trim(strip_tags((string) ($res['data']['conflict_synthesis'] ?? $fallback['conflict_synthesis']))),
                            'family_dialogue_guide' => trim(strip_tags((string) ($res['data']['family_dialogue_guide'] ?? $fallback['family_dialogue_guide']))),
                            'practical_actions' => is_array($res['data']['practical_actions'] ?? null)
                                ? array_values(array_filter(array_map(fn ($s) => trim(strip_tags((string) $s)), $res['data']['practical_actions'])))
                                : $fallback['practical_actions'],
                            'ai_powered' => true,
                            'ai_model' => (string) ($res['model'] ?? $model ?? 'configured-ai'),
                            'analysis_mode' => 'ai_grounded',
                            'mode_label' => 'Luận Giải AI Chuyên Sâu (Diễn Giải Từ Nền Cổ Học)',
                        ]);
                    }
                }
            }
        } catch (Throwable) {
            // Tự động dùng bản Phân Tích Dân Gian chuẩn cổ truyền khi AI lỗi hoặc chưa sẵn sàng
        }

        return $fallback;
    }

    /**
     * Hỏi đáp cặp đôi & Trợ lý soạn lời trao đổi tôn trọng với gia đình (Zero-Trust Gate).
     *
     * @param  array<string, mixed>  $data
     * @return array{answer: string, ai_powered: bool, ai_model: ?string, blocked?: bool, code?: ?string}
     */
    public function answerQuestion(string $question, array $data): array
    {
        $groundedTerms = $this->scopedGuard->extractGroundedTerms([
            $data['husband']['can_chi'] ?? '',
            $data['wife']['can_chi'] ?? '',
            $data['husband']['nap_am']['name'] ?? '',
            $data['wife']['nap_am']['name'] ?? '',
            $data['cao_ly']['combination_name'] ?? '',
            $data['du_nien']['name'] ?? '',
            $data['branch_relation']['primary_label'] ?? '',
        ]);
        $inputGuard = $this->scopedGuard->inspectScopedQuestion($question, 'marriage', $groundedTerms, 400);
        if (! $inputGuard['allowed']) {
            return [
                'answer' => (string) ($inputGuard['message'] ?? 'Câu hỏi nằm ngoài phạm vi đối chiếu cặp đôi hiện tại.'),
                'ai_powered' => false,
                'ai_model' => null,
                'blocked' => true,
                'code' => $inputGuard['code'],
            ];
        }

        $fallback = sprintf(
            'Với cặp tuổi Chồng %s (%s · Cung %s) và Vợ %s (%s · Cung %s): Cao Ly Đầu Hình tra Can %s – Chi %s cho nhóm %s; Bát Trạch cho Du Niên %s; Địa Chi ở trạng thái %s. Khi trao đổi với bố mẹ, hai bạn có thể trình bày tôn trọng rằng mỗi phương pháp cổ chỉ xét một lát cắt riêng (nên kết quả có thể khác nhau), đồng thời chia sẻ kế hoạch công việc, tài chính và sự chuẩn bị chu đáo cho hôn nhân để gia đình hoàn toàn yên tâm.',
            $data['husband']['can_chi'],
            $data['husband']['nap_am']['name'],
            $data['husband']['kua']['name'],
            $data['wife']['can_chi'],
            $data['wife']['nap_am']['name'],
            $data['wife']['kua']['name'],
            $data['husband']['stem']['name'],
            $data['wife']['branch']['name'],
            $data['cao_ly']['scene']['name'],
            $data['du_nien']['name'],
            $data['branch_relation']['primary_label']
        );

        try {
            $policy = $this->governance->getPolicy();
            if (empty($policy['kill_switch']) && $this->provider->isAvailable()) {
                $model = ($policy['draft_model'] ?? '') !== '' ? (string) $policy['draft_model'] : null;
                $sys = implode("\n", [
                    'Bạn là Trợ Lý Duyên Hợp điềm đạm, tôn trọng gia đình của Mây Hẹn.',
                    $this->scopedGuard->buildZeroTrustSystemPreamble('verified_marriage_data'),
                    'Chỉ trả lời dựa trên <verified_marriage_data>. Không chấm % hợp nhau, không phán ly hôn/tử vong, không xúc phạm niềm tin gia đình.',
                    'Trả lời 4–6 câu ấm áp, thực tế. Trả về DUY NHẤT JSON: {"answer":"..."}',
                ]);
                $verifiedContext = '<verified_marriage_data>'.json_encode([
                    'husband' => $data['husband']['can_chi'].' / '.$data['husband']['nap_am']['name'].' / Cung '.$data['husband']['kua']['name'],
                    'wife' => $data['wife']['can_chi'].' / '.$data['wife']['nap_am']['name'].' / Cung '.$data['wife']['kua']['name'],
                    'cao_ly' => $data['cao_ly']['combination_name'].' -> '.$data['cao_ly']['scene']['name'],
                    'branch' => $data['branch_relation']['primary_label'],
                    'du_nien' => $data['du_nien']['name'],
                ], JSON_UNESCAPED_UNICODE).'</verified_marriage_data>';

                $res = $this->provider->completeJson(
                    systemPrompt: $sys,
                    userPrompt: $verifiedContext."\n".$inputGuard['wrapped_question'],
                    model: $model,
                    temperature: 0.25,
                    maxTokens: 650,
                    timeoutSeconds: null
                );
                if (! empty($res['ok']) && is_array($res['data']) && ! empty($res['data']['answer'])) {
                    $verify = $this->scopedGuard->verifyScopedOutput(
                        (string) $res['data']['answer'],
                        $verifiedContext,
                        'marriage',
                        $groundedTerms
                    );
                    if ($verify['safe'] && $this->safety->isOutputSafe($verify['clean_answer'])) {
                        return [
                            'answer' => $verify['clean_answer'],
                            'ai_powered' => true,
                            'ai_model' => (string) ($res['model'] ?? $model ?? 'configured-ai'),
                            'blocked' => false,
                        ];
                    }
                }
            }
        } catch (Throwable) {
            // Fallback
        }

        return ['answer' => $fallback, 'ai_powered' => false, 'ai_model' => null, 'blocked' => false];
    }

    /**
     * Xây dựng bài Phân Tích Dân Gian Chuẩn Cổ Truyền (tất định 100% từ phép tính của các cụ xưa).
     * Dùng trực tiếp khi khách chưa bật AI, khi AI lỗi/quá tải, và làm nền chuẩn để AI diễn giải sâu hơn.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function buildGroundedTenLayers(array $data): array
    {
        $h = $data['husband'];
        $w = $data['wife'];
        $cl = $data['cao_ly'];
        $dn = $data['du_nien'];
        $stemRel = $data['stem_relation'];
        $branchRel = $data['branch_relation'];
        $napAmRel = $data['nap_am_relation'];
        $wy = $data['wedding_year'];

        // Thống kê minh bạch 5 lớp đối chiếu cốt lõi theo phép xem tuổi xưa (KHÔNG chấm % giả)
        $favorableLayers = [];
        $neutralLayers = [];
        $cautionLayers = [];

        $clSceneKey = (string) ($cl['scene']['key'] ?? '');
        if (in_array($clSceneKey, ['nhat_phu_quy', 'tam_vinh_hien', 'tu_dat_dao'], true)) {
            $favorableLayers[] = "Cao Ly Đầu Hình ({$cl['combination_name']} — {$cl['scene']['name']})";
        } else {
            $cautionLayers[] = "Cao Ly Đầu Hình ({$cl['combination_name']} — {$cl['scene']['name']})";
        }

        $stemTone = (string) ($stemRel['tone'] ?? 'neutral');
        if ($stemTone === 'favorable' || $stemTone === 'positive') {
            $favorableLayers[] = "Thiên Can ({$stemRel['label']})";
        } elseif ($stemTone === 'caution' || $stemTone === 'warning') {
            $cautionLayers[] = "Thiên Can ({$stemRel['label']})";
        } else {
            $neutralLayers[] = "Thiên Can ({$stemRel['label']})";
        }

        $branchTone = (string) ($branchRel['tone'] ?? 'neutral');
        if ($branchTone === 'favorable' || $branchTone === 'positive') {
            $favorableLayers[] = "Địa Chi ({$branchRel['primary_label']})";
        } elseif ($branchTone === 'caution' || $branchTone === 'warning') {
            $cautionLayers[] = "Địa Chi ({$branchRel['primary_label']})";
        } else {
            $neutralLayers[] = "Địa Chi ({$branchRel['primary_label']})";
        }

        $napAmTone = (string) ($napAmRel['tone'] ?? 'neutral');
        if ($napAmTone === 'favorable' || $napAmTone === 'positive') {
            $favorableLayers[] = "Ngũ Hành Nạp Âm ({$napAmRel['label']})";
        } elseif ($napAmTone === 'caution' || $napAmTone === 'warning') {
            $cautionLayers[] = "Ngũ Hành Nạp Âm ({$napAmRel['label']})";
        } else {
            $neutralLayers[] = "Ngũ Hành Nạp Âm ({$napAmRel['label']})";
        }

        $duNienGroup = (string) ($dn['group'] ?? '');
        if (str_contains(mb_strtolower($duNienGroup), 'cát') || str_contains(mb_strtolower($duNienGroup), 'tốt')) {
            $favorableLayers[] = "Cung Phi Bát Trạch ({$dn['name']})";
        } else {
            $cautionLayers[] = "Cung Phi Bát Trạch ({$dn['name']})";
        }

        $summaryParts = [
            "Xét theo phép hợp hôn cổ truyền Việt Nam cho cặp đôi **Chồng {$h['can_chi']} ({$h['lunar_year']} · mệnh {$h['nap_am']['name']} · Cung {$h['kua']['name']})** và **Vợ {$w['can_chi']} ({$w['lunar_year']} · mệnh {$w['nap_am']['name']} · Cung {$w['kua']['name']})**, hệ thống đối chiếu độc lập 5 lớp cổ học gồm Cao Ly Đầu Hình, Thiên Can, Địa Chi, Ngũ Hành Nạp Âm và Cung Phi Bát Trạch Du Niên.",
        ];
        if ($favorableLayers !== []) {
            $summaryParts[] = '**Điểm thuận hòa (Cát):** '.implode('; ', $favorableLayers).'.';
        }
        if ($neutralLayers !== []) {
            $summaryParts[] = '**Điểm bình hòa:** '.implode('; ', $neutralLayers).'.';
        }
        if ($cautionLayers !== []) {
            $summaryParts[] = '**Điểm các cụ dặn lưu tâm:** '.implode('; ', $cautionLayers).'.';
        }

        $caolyLayer = implode("\n\n", [
            "**Quy tắc cổ truyền (Nam dụng Thiên Can – Nữ dụng Địa Chi):** Chồng năm {$h['can_chi']} lấy Thiên Can **{$h['stem']['name']}** ghép với Địa Chi **{$w['branch']['name']}** của Vợ năm {$w['can_chi']}, tra đúng tổ hợp **{$cl['combination_name']} ({$cl['hanzi']} · mã {$cl['id']})**, thuộc cảnh **{$cl['scene']['name']}** ({$cl['element_relation']}).",
            "**Ý nghĩa dân gian xưa:** {$cl['tradition_summary']}",
            "**Diễn giải hiện đại Mây Hẹn:** {$cl['modern_guidance']}",
        ]);

        $branchDetailsText = implode(' ', array_filter($branchRel['details'] ?? []));
        $canchiLayer = implode("\n\n", [
            "**1. Xét Thiên Can ({$h['stem']['name']} – {$w['stem']['name']}):** Trạng thái **{$stemRel['label']}**. Trong phép xem tuổi của các cụ, Thiên Can chủ về nếp nghĩ, chí hướng và cách vợ chồng bàn bạc chuyện đại sự. ".($stemRel['detail'] ?? 'Hai Can này giúp hai người nhận diện sớm cách phối hợp quan điểm trong gia đình.'),
            "**2. Xét Địa Chi 12 Con Giáp ({$h['branch']['name']} · {$h['zodiac']} – {$w['branch']['name']} · {$w['zodiac']}):** Trạng thái **{$branchRel['primary_label']}**. {$branchDetailsText} Địa Chi chủ về tính khí và nhịp sinh hoạt hằng ngày — hiểu rõ để biết khi nào cần nhường nhịn, khi nào cùng đẩy tiến độ.",
        ]);

        $kuaTradition = ! empty($dn['tradition_note']) ? $dn['tradition_note'].' ' : '';
        $napamAndKua = implode("\n\n", [
            "**1. Ngũ Hành Nạp Âm (Bản Mệnh 60 Hoa Giáp):** Chồng mệnh **{$h['nap_am']['name']}** ({$h['nap_am']['element']}), Vợ mệnh **{$w['nap_am']['name']}** ({$w['nap_am']['element']}) &rarr; **{$napAmRel['label']}**. {$napAmRel['detail']}",
            "**2. Cung Phi Bát Trạch (Du Niên 8×8):** Chồng cung **{$h['kua']['name']}** ({$h['kua']['group']}), Vợ cung **{$w['kua']['name']}** ({$w['kua']['group']}) phối thành **{$dn['name']}** ({$dn['group']}). {$kuaTradition}{$dn['modern_note']}",
        ]);

        $kimLauText = sprintf(
            'Với năm cưới dự kiến **%d** (tuổi mụ cô dâu %d tuổi): kết quả theo phép tính cổ truyền là **%s**. %s',
            (int) ($wy['year'] ?? now('Asia/Ho_Chi_Minh')->year + 1),
            (int) ($wy['wife_lunar_age'] ?? 0),
            (string) ($wy['kim_lau_label'] ?? 'Đang đối chiếu'),
            (string) ($wy['note'] ?? '')
        );

        $balanceNote = count($favorableLayers) >= count($cautionLayers)
            ? 'Tổng thể các lớp thuận và bình hòa đang nâng đỡ tốt cho nhau; các điểm lưu tâm chỉ mang tính nhắc nhở sớm để hai bạn chủ động giữ hòa khí.'
            : 'Một vài lớp cổ học ghi nhận sự khác biệt về nhịp sống hoặc cá tính — theo tinh thần của các cụ ngày xưa, “đức năng thắng số” và biết trước chỗ khác nhau chính là chìa khóa để nhường nhịn và dung hòa bền lâu.';

        $conflictSynthesis = implode("\n\n", [
            "**Tổng hợp đa phương pháp theo phép xưa:** Người xưa khi xem tuổi cưới hỏi luôn đối chiếu trọn bộ Can – Chi – Mệnh Nạp Âm – Cung Phi – Cao Ly để thấy bức tranh toàn diện chứ không kết luận vội qua một yếu tố đơn lẻ. {$balanceNote}",
            "**Xét năm cưới & Kim Lâu theo tục Việt:** {$kimLauText}",
        ]);

        $familyDialogue = sprintf(
            'Khi thưa chuyện với bố mẹ hai bên về cặp tuổi **%s – %s** (và năm cưới dự kiến %d: %s), hai bạn nên giữ thái độ lễ phép, lắng nghe trọn vẹn nỗi lo của người lớn. Có thể chia sẻ rõ rằng các phép xưa đều là lời nhắc để vợ chồng biết thương và nhường nhau hơn, đồng thời trình bày kế hoạch công việc, tài chính và thời gian tổ chức cưới chu đáo để hai gia đình hoàn toàn an lòng.',
            $h['can_chi'],
            $w['can_chi'],
            (int) ($wy['year'] ?? now('Asia/Ho_Chi_Minh')->year + 1),
            (string) ($wy['kim_lau_label'] ?? '')
        );

        $practicalActions = [
            $cl['couple_tip'],
            "Thống nhất rõ nguyên tắc giao tiếp khi có bất đồng — đặc biệt lưu ý lớp Địa Chi ({$branchRel['primary_label']}) để tránh giữ im lặng kéo dài.",
            "Chủ động bố trí không gian sống và hướng sinh hoạt hài hòa theo cung phối Bát Trạch ({$dn['name']}) để tăng cảm giác ấm cúng trong tổ ấm.",
            'Cùng trao đổi 6 chủ đề trước hôn nhân: tài chính chung/riêng, nơi ở, thời gian thăm hỏi hai bên nội ngoại và kế hoạch sinh con.',
            "Khi đã chốt năm cưới ({$wy['year']}), đối chiếu ngày lành tháng tốt trên Lịch Vạn Niên Mây Hẹn rơi vào cuối tuần thuận tiện cho cả hai họ.",
        ];

        return [
            'summary' => implode("\n\n", $summaryParts),
            'caoly_layer' => $caolyLayer,
            'canchi_layer' => $canchiLayer,
            'napam_and_kua' => $napamAndKua,
            'conflict_synthesis' => $conflictSynthesis,
            'family_dialogue_guide' => $familyDialogue,
            'practical_actions' => $practicalActions,
            'ai_powered' => false,
            'ai_model' => null,
            'analysis_mode' => 'folk_classical',
            'mode_label' => 'Phân Tích Dân Gian Chuẩn Cổ Truyền (6 Lớp)',
        ];
    }
}
