<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CommunityPost;
use App\Models\User;

class CommunityPostPolicy
{
    /**
     * Chỉ Đối tác đã được kích hoạt (Partner active) hoặc Quản trị viên mới được tạo bài đăng trả phí 299k.
     */
    public function create(User $user): bool
    {
        if ($user->isLocked()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $partner = $user->partner;

        return $partner !== null && $partner->isActive();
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
