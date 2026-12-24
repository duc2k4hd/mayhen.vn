<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class UploadLedger
{
    private const TABLE = 'invitation_uploads';

    /** Thuộc tính request do middleware đặt: thiệp đang được tải tệp lên. */
    public const REQUEST_ATTRIBUTE = 'upload_invitation_id';

    public static function record(int $invitationId, string $path, string $url, int $bytes): void
    {
        DB::table(self::TABLE)->updateOrInsert(
            ['invitation_id' => $invitationId, 'path' => $path],
            ['url' => $url, 'bytes' => $bytes, 'created_at' => now()],
        );
    }

    public static function forget(string $path): void
    {
        DB::table(self::TABLE)->where('path', $path)->delete();
    }

    /**
     * @return Collection<int, object{path: string, url: string, bytes: int, created_at: ?string}>
     */
    public static function forInvitation(int $invitationId): Collection
    {
        return DB::table(self::TABLE)->where('invitation_id', $invitationId)->get();
    }
}
