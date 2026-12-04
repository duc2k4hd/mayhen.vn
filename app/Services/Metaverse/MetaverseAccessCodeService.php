<?php

namespace App\Services\Metaverse;

use App\Models\Guest;
use App\Models\MetaverseAccessCode;
use App\Models\MetaverseEvent;
use Illuminate\Support\Str;

class MetaverseAccessCodeService
{
    public function hashCode(string $plainCode): string
    {
        $normalized = strtoupper(trim($plainCode));
        $pepper = hash('sha256', 'mayhen-metaverse-code-pepper|'.(string) config('app.key'));

        return hash_hmac('sha256', $normalized, $pepper);
    }

    /**
     * Tạo mới một mã tham gia trong 9 loại hỗ trợ. Trả về mã gốc 1 lần duy nhất.
     *
     * @return array{code: MetaverseAccessCode, plain_code: string}
     */
    public function createCode(
        MetaverseEvent $event,
        string $codeType,
        ?string $label = null,
        ?int $maxUses = null,
        ?Guest $guest = null,
        ?int $createdBy = null,
        ?string $customPlainCode = null
    ): array {
        if (! in_array($codeType, MetaverseAccessCode::TYPES, true)) {
            $codeType = MetaverseAccessCode::TYPE_STANDARD;
        }

        $prefix = match ($codeType) {
            MetaverseAccessCode::TYPE_VIP => 'VIP',
            MetaverseAccessCode::TYPE_BRIDE_FAMILY => 'GAI',
            MetaverseAccessCode::TYPE_GROOM_FAMILY => 'TRAI',
            MetaverseAccessCode::TYPE_STAFF => 'STF',
            MetaverseAccessCode::TYPE_MC => 'MC',
            MetaverseAccessCode::TYPE_ADMIN => 'ADM',
            MetaverseAccessCode::TYPE_PUBLIC => 'PUB',
            MetaverseAccessCode::TYPE_PERSONAL_GUEST => 'KH',
            default => 'STD',
        };

        $plainCode = $customPlainCode !== null && trim($customPlainCode) !== ''
            ? strtoupper(trim($customPlainCode))
            : $prefix.'-'.strtoupper(Str::random(6));

        $roleGranted = MetaverseAccessCode::defaultRoleForType($codeType);
        $grantsVip = in_array($codeType, [
            MetaverseAccessCode::TYPE_VIP,
            MetaverseAccessCode::TYPE_ADMIN,
        ], true);

        if ($guest && $this->isGuestMarkedVip($guest)) {
            $grantsVip = true;
            if ($roleGranted === 'guest') {
                $roleGranted = 'vip';
            }
        }

        $preview = strlen($plainCode) > 4
            ? substr($plainCode, 0, min(6, strlen($plainCode) - 2)).str_repeat('*', max(2, strlen($plainCode) - 6))
            : str_repeat('*', strlen($plainCode));

        $record = MetaverseAccessCode::create([
            'metaverse_event_id' => $event->id,
            'code_type' => $codeType,
            'code_hash' => $this->hashCode($plainCode),
            'code_preview' => $preview,
            'guest_id' => $guest?->id,
            'label' => $label ?? MetaverseAccessCode::typeLabel($codeType),
            'role_granted' => $roleGranted,
            'grants_vip' => $grantsVip,
            'max_uses' => $maxUses,
            'used_count' => 0,
            'expires_at' => $event->closes_at,
            'created_by' => $createdBy,
        ]);

        return [
            'code' => $record,
            'plain_code' => $plainCode,
        ];
    }

    /**
     * Khởi tạo bộ mã mời mặc định an toàn ngay khi tạo đám cưới online.
     *
     * @return array<int, array{type: string, label: string, plain_code: string}>
     */
    public function seedDefaultCodes(MetaverseEvent $event, ?int $createdBy = null): array
    {
        $defaults = [
            [MetaverseAccessCode::TYPE_VIP, 'Mã Khách VIP & Đối Tác Quan Trọng', 50],
            [MetaverseAccessCode::TYPE_STANDARD, 'Mã Khách Mời Chung', 500],
            [MetaverseAccessCode::TYPE_GROOM_FAMILY, 'Mã Gia Đình Nhà Trai', 150],
            [MetaverseAccessCode::TYPE_BRIDE_FAMILY, 'Mã Gia Đình Nhà Gái', 150],
            [MetaverseAccessCode::TYPE_MC, 'Mã MC Điều Phối Sân Khấu', 5],
            [MetaverseAccessCode::TYPE_STAFF, 'Mã Nhân Viên / Lễ Tân', 20],
            [MetaverseAccessCode::TYPE_PUBLIC, 'Mã Khách Công Khai (Khi chủ thiệp bật)', null],
        ];

        $issued = [];
        foreach ($defaults as [$type, $label, $maxUses]) {
            $res = $this->createCode($event, $type, $label, $maxUses, null, $createdBy);
            $issued[] = [
                'type' => $type,
                'label' => $label,
                'plain_code' => $res['plain_code'],
                'code_id' => $res['code']->id,
            ];
        }

        return $issued;
    }

    /**
     * Xác thực đầu vào của khách mời tại backend (mã mời hoặc guest_token cá nhân từ thiệp).
     * Tuyệt đối không tin quyền VIP/role gửi từ frontend.
     *
     * @return array{ok: bool, error?: string, role?: string, is_vip?: bool, guest?: ?Guest, access_code?: ?MetaverseAccessCode}
     */
    public function verifyEntryCredential(
        MetaverseEvent $event,
        ?string $plainCode = null,
        ?string $guestToken = null
    ): array {
        // 1. Ưu tiên link cá nhân hóa từ thiệp cưới (?token={guest_token})
        $cleanGuestToken = trim((string) ($guestToken ?? ''));
        if ($cleanGuestToken !== '') {
            $guest = Guest::where('wedding_id', $event->wedding_id)
                ->where('guest_token', $cleanGuestToken)
                ->first();

            if (! $guest) {
                return ['ok' => false, 'error' => 'Liên kết cá nhân không hợp lệ hoặc đã bị thu hồi.'];
            }

            $isVip = $this->isGuestMarkedVip($guest);
            $role = $this->inferGuestRole($guest, $isVip);

            return [
                'ok' => true,
                'role' => $role,
                'is_vip' => $isVip,
                'guest' => $guest,
                'access_code' => null,
            ];
        }

        // 2. Xác thực mã tham gia
        $cleanCode = trim((string) ($plainCode ?? ''));
        if ($cleanCode !== '') {
            $hash = $this->hashCode($cleanCode);
            $code = MetaverseAccessCode::where('metaverse_event_id', $event->id)
                ->where('code_hash', $hash)
                ->first();

            if (! $code) {
                return ['ok' => false, 'error' => 'Mã tham gia không chính xác. Vui lòng kiểm tra lại với chủ thiệp.'];
            }

            if ($code->code_type === MetaverseAccessCode::TYPE_PUBLIC && empty($event->settings_json['allow_public_access'])) {
                return ['ok' => false, 'error' => 'Chủ thiệp hiện chưa mở chế độ khách công khai.'];
            }

            if (! $code->isUsable()) {
                return ['ok' => false, 'error' => 'Mã tham gia đã hết lượt sử dụng, hết hạn hoặc bị thu hồi.'];
            }

            $guest = $code->guest_id ? Guest::find($code->guest_id) : null;
            $isVip = (bool) $code->grants_vip || ($guest !== null && $this->isGuestMarkedVip($guest));

            return [
                'ok' => true,
                'role' => $code->role_granted,
                'is_vip' => $isVip,
                'guest' => $guest,
                'access_code' => $code,
            ];
        }

        // 3. Nếu chủ thiệp bật chế độ khách công khai không cần nhập mã
        if (! empty($event->settings_json['allow_public_access'])) {
            return [
                'ok' => true,
                'role' => 'guest',
                'is_vip' => false,
                'guest' => null,
                'access_code' => null,
            ];
        }

        return ['ok' => false, 'error' => 'Vui lòng nhập mã tham gia hoặc mở từ đường dẫn cá nhân trên thiệp cưới.'];
    }

    public function isGuestMarkedVip(Guest $guest): bool
    {
        $haystack = mb_strtolower(trim((string) ($guest->group_name ?? '').' '.(string) ($guest->table_name ?? '')), 'UTF-8');

        return str_contains($haystack, 'vip');
    }

    protected function inferGuestRole(Guest $guest, bool $isVip): string
    {
        if ($isVip) {
            return 'vip';
        }

        $group = mb_strtolower((string) ($guest->group_name ?? ''), 'UTF-8');
        if (str_contains($group, 'nhà trai') || str_contains($group, 'nha trai')) {
            return 'family_groom';
        }
        if (str_contains($group, 'nhà gái') || str_contains($group, 'nha gai')) {
            return 'family_bride';
        }

        return 'guest';
    }
}
