<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\SlideshowVideoExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Xuất Slide Trình Chiếu 16:9 thành MP4 ngay trên trình duyệt khách. Controller chỉ xác thực quyền sở hữu thiệp
 * và quyền theo gói; không nhận, không lưu và không xử lý video (hosting chỉ phục vụ cấu hình).
 */
class SlideshowVideoController extends Controller
{
    public function __construct(protected SlideshowVideoExportService $exports) {}

    public function options(Request $request, int $invitationId): JsonResponse
    {
        $invitation = Invitation::with(['wedding', 'slideshow'])->findOrFail($invitationId);
        $user = $request->user();
        abort_unless($user, 403);

        $isOwner = $user->isAdmin()
            || (int) $invitation->owner_user_id === (int) $user->id
            || ($invitation->wedding && (int) $invitation->wedding->user_id === (int) $user->id);
        abort_unless($isOwner, 403, 'Bạn không có quyền xuất video của thiệp cưới này.');

        return response()->json($this->exports->buildOptions($user, $invitation, $invitation->slideshow))
            ->header('Cache-Control', 'private, no-store');
    }
}
