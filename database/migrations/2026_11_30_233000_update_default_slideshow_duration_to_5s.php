<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wedding_slideshows')) {
            return;
        }

        $rows = DB::table('wedding_slideshows')->get(['id', 'slide_duration_ms', 'slides_json']);

        foreach ($rows as $row) {
            $updates = [];

            if ((int) $row->slide_duration_ms === 3000) {
                $updates['slide_duration_ms'] = 5000;
            }

            $slides = json_decode((string) $row->slides_json, true);
            if (is_array($slides)) {
                $changed = false;
                foreach ($slides as &$slide) {
                    if (is_array($slide) && (int) ($slide['duration_ms'] ?? 0) === 3000) {
                        $slide['duration_ms'] = 5000;
                        $changed = true;
                    }
                }
                unset($slide);

                if ($changed) {
                    $updates['slides_json'] = json_encode($slides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            }

            if (! empty($updates)) {
                $updates['updated_at'] = now();
                DB::table('wedding_slideshows')->where('id', $row->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Không hạ ngược dữ liệu người dùng về 3s.
    }
};
