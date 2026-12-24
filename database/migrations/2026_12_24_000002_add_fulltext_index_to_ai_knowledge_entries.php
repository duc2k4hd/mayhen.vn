<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chỉ mục FULLTEXT để chatbot tìm kiến thức trong database khi kho lớn hơn giới hạn giữ trong bộ nhớ.
 * Chỉ thêm chỉ mục, không đụng dữ liệu; thiếu chỉ mục thì chatbot vẫn chạy (tìm chậm hơn).
 */
return new class extends Migration
{
    private const INDEX = 'ai_knowledge_entries_search_fulltext';

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) || ! Schema::hasTable('ai_knowledge_entries')) {
            return;
        }

        if (Schema::hasIndex('ai_knowledge_entries', self::INDEX)) {
            return;
        }

        try {
            Schema::table('ai_knowledge_entries', function (Blueprint $table): void {
                $table->fullText(['title', 'keywords'], self::INDEX);
            });
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ai_knowledge_entries') && Schema::hasIndex('ai_knowledge_entries', self::INDEX)) {
            Schema::table('ai_knowledge_entries', function (Blueprint $table): void {
                $table->dropFullText(self::INDEX);
            });
        }
    }
};
