<?php

use App\Support\VietnameseLunarLabel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sửa ngày âm mẫu (demo) lệch với ngày cưới dương của chính mẫu đó.
 * Chỉ chạm vào invitation_templates.default_config, không đụng tới thiệp của khách.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('invitation_templates')->select('id', 'default_config')->get() as $template) {
            $config = json_decode((string) $template->default_config, true);
            if (! is_array($config)) {
                continue;
            }

            $stored = trim((string) ($config['wedding_lunar_date'] ?? ''));

            // Chỉ xử lý chuỗi ngày âm theo khuôn chuẩn; lời ghi tự do được giữ nguyên.
            if (! preg_match('/^(\()?(Nhằm |Tức )?[Nn]gày \d{1,2} tháng \d{1,2}( nhuận)? năm \p{Lu}\p{Ll}+ \p{Lu}\p{Ll}+\)?$/u', $stored, $matches)) {
                continue;
            }

            $correct = VietnameseLunarLabel::fromSolarDate($config['wedding_date'] ?? null, $matches[2] ?? '');
            if ($correct === '') {
                continue;
            }

            $correct = ($matches[1] ?? '') === '(' ? "({$correct})" : $correct;

            if ($this->numbersAndYear($correct) === $this->numbersAndYear($stored)) {
                continue;
            }

            $config['wedding_lunar_date'] = $correct;

            DB::table('invitation_templates')
                ->where('id', $template->id)
                ->update(['default_config' => json_encode($config, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        // Không khôi phục dữ liệu sai.
    }

    /**
     * Rút gọn về "ngày/tháng/nhuận/can chi" để không coi khác biệt số 0 đứng đầu là sai.
     */
    private function numbersAndYear(string $label): string
    {
        preg_match('/(\d{1,2}) tháng (\d{1,2})( nhuận)? năm (\p{L}+ \p{L}+)/u', $label, $parts);

        return $parts === [] ? $label : (int) $parts[1].'/'.(int) $parts[2].'/'.trim($parts[3]).'/'.$parts[4];
    }
};
