<?php

namespace App\Http\Middleware;

use App\Models\Invitation;
use App\Services\UploadLedger;
use App\Services\WeddingStorageService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn tải tệp vượt dung lượng gói ở mọi cửa upload của thiệp, và đánh dấu thiệp để ghi sổ dung lượng.
 */
class EnforceStorageQuota
{
    /** Controller (bỏ đuôi "Controller") => các action nhận tệp cho một thiệp. */
    public const ACTIONS = [
        'WeddingGallery' => ['uploadPhoto'],
        'WeddingMusic' => ['upload'],
        'WeddingDresscode' => ['uploadMoodboard'],
        'WeddingGiftRegistry' => ['uploadCustomQr'],
        'LoveStory' => ['uploadPhoto'],
        'PhotoDrop' => ['upload'],
        'PaperInvitationScan' => ['store'],
        'InvitationEditor' => ['uploadAsset'],
    ];

    public function __construct(private readonly WeddingStorageService $storage) {}

    public function handle(Request $request, Closure $next): Response
    {
        $invitation = $this->uploadTarget($request);
        if ($invitation === null || $invitation->wedding === null) {
            return $next($request);
        }

        $bytes = collect(Arr::flatten($request->allFiles()))->sum(fn ($file) => (int) $file->getSize());

        if ($bytes > 0 && ! $this->storage->canUpload($invitation->wedding, $invitation, $bytes)) {
            $limit = $this->storage->getStorageUsage($invitation->wedding, $invitation)['limit_mb'];
            $message = "Thiệp đã hết dung lượng lưu trữ ({$limit} MB). Hãy xóa bớt tệp trong Kho Tệp hoặc nâng cấp gói.";

            return $request->expectsJson() || $request->is('api/*')
                ? response()->json(['success' => false, 'message' => $message, 'quota_exceeded' => true], 422)
                : back()->with('error', $message);
        }

        $request->attributes->set(UploadLedger::REQUEST_ATTRIBUTE, $invitation->id);

        return $next($request);
    }

    private function uploadTarget(Request $request): ?Invitation
    {
        $action = (string) $request->route()?->getActionName();
        if (! preg_match('/^App\\\\Http\\\\Controllers\\\\Client\\\\(\w+)Controller@(\w+)$/', $action, $match)
            || ! in_array($match[2], self::ACTIONS[$match[1]] ?? [], true)) {
            return null;
        }

        $id = $request->route('invitationId') ?? $request->route('id') ?? $request->input('invitation_id');
        $slug = $request->route('slug');
        $query = Invitation::query()->with(['wedding.user', 'template']);

        if (is_scalar($id) && ctype_digit((string) $id)) {
            return $query->find((int) $id);
        }

        return is_string($slug) && $slug !== '' ? $query->where('slug', $slug)->first() : null;
    }
}
