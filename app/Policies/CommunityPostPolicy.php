<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CommunityPost;
use App\Models\User;

class CommunityPostPolicy
{
    /**
     * Mọi tài khoản đã đăng nhập (không bị khóa) đều có thể khởi tạo bài đăng:
     * - Đối tác gói 299k/tháng: đăng không giới hạn + 1 link, xuất bản ngay.
     * - Pro (20 bài/tháng) & Plus (5 bài/tháng): kèm 1 link, xuất bản ngay khi còn lượt.
     * - Miễn phí / hết lượt: trả lẻ 10k (không link) hoặc 20k (1 link) qua SePay VietQR.
     */
    public function create(User $user): bool
    {
        return ! $user->isLocked();
    }

    /**
     * Chỉ chủ bài đăng hoặc Admin được chỉnh sửa.
     */
    public function update(User $user, CommunityPost $post): bool
    {
        if ($user->isLocked()) {
            return false;
        }

        return $user->id === $post->user_id || $user->isAdmin();
    }

    /**
     * Chỉ chủ bài đăng hoặc Admin được xóa.
     */
    public function delete(User $user, CommunityPost $post): bool
    {
        if ($user->isLocked()) {
            return false;
        }

        return $user->id === $post->user_id || $user->isAdmin();
    }

    /**
     * Mọi tài khoản hợp lệ (không bị khóa) đều có thể tương tác (thích, bình luận, lưu, báo cáo) trên bài đã xuất bản.
     */
    public function interact(User $user, CommunityPost $post): bool
    {
        if ($user->isLocked()) {
            return false;
        }

        return $post->isPublished();
    }

    /**
     * Chỉ chủ tin hoặc Admin được xem trang thanh toán 299k.
     */
    public function viewCheckout(User $user, CommunityPost $post): bool
    {
        return $user->id === $post->user_id || $user->isAdmin();
    }
}
