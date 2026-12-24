<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Chatbot\KnowledgeExcelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiKnowledgeExcelController extends Controller
{
    public function __construct(private readonly KnowledgeExcelService $excel) {}

    public function rows(Request $request): JsonResponse
    {
        $after = max(0, (int) $request->query('after', 0));
        if ($after === 0) {
            AuditLogger::log('AI_KNOWLEDGE_EXPORTED', 'AiKnowledgeEntry', 'excel', 'Admin xuất Excel kho kiến thức');
        }

        return response()->json($this->excel->page($after));
    }

    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:2000'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        return response()->json(['rows' => $this->excel->lookup($data['ids'])]);
    }

    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'rows' => ['required', 'array', 'max:500'],
            'rows.*' => ['array'],
            'rows.*.*' => ['nullable', 'string', 'max:32767'],
        ]);

        $result = $this->excel->import(array_values($request->input('rows')), Auth::id());

        AuditLogger::log('AI_KNOWLEDGE_IMPORTED', 'AiKnowledgeEntry', 'excel', "Nhập Excel: thêm {$result['created']}, cập nhật {$result['updated']}, lỗi ".count($result['errors']));

        return response()->json($result);
    }
}
