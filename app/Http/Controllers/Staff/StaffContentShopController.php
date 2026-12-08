<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\InvitationTemplate;
use App\Models\NewsPost;
use App\Models\ShopCategory;
use App\Models\ShopProduct;
use App\Models\User;
use App\Services\AdminRbacService;
use App\Services\AuditLogger;
use App\Services\Shop\ShopImageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StaffContentShopController extends Controller
{
    public function __construct(
        protected AdminRbacService $rbac
    ) {}

    /**
     * Kho Mẫu Thiệp Cưới (Xem danh sách, xem bản demo; bật/tắt chỉ khi có templates.publish).
     */
    public function templates(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $status = (string) $request->input('status', 'all');
        $q = trim((string) $request->input('q', ''));

        $query = InvitationTemplate::withCount('invitations')->orderByDesc('is_active')->orderBy('name');

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%");
            });
        }

        $templates = $query->paginate(24)->withQueryString();
        $counts = [
            'all' => InvitationTemplate::count(),
            'active' => InvitationTemplate::where('is_active', true)->count(),
            'inactive' => InvitationTemplate::where('is_active', false)->count(),
        ];

        return view('staff.pages.content.templates', [
            'templates' => $templates,
            'counts' => $counts,
            'status' => $status,
            'q' => $q,
            'canPublish' => $this->rbac->hasPermission($user, 'templates.publish'),
        ]);
    }

    /**
     * Bật / Tắt hiển thị mẫu thiệp (chỉ người có quyền templates.publish, KHÔNG xóa mẫu).
     */
    public function toggleTemplate(Request $request, int $id): RedirectResponse
    {
        $template = InvitationTemplate::findOrFail($id);
        $template->is_active = ! (bool) $template->is_active;
        $template->save();

        $label = $template->is_active ? 'đang hiển thị' : 'tạm ẩn';

        AuditLogger::log(
            'staff_template_toggled',
            'InvitationTemplate',
            $template->id,
            "Chuyển trạng thái mẫu thiệp {$template->name} ({$template->slug}) sang {$label}.",
            ['portal' => 'staff', 'is_active' => $template->is_active]
        );

        return back()->with('success', "Đã chuyển mẫu \"{$template->name}\" sang trạng thái {$label}.");
    }

    /**
     * Biên tập Bài viết Blog Cẩm nang cưới (Nháp/Chờ duyệt nếu thiếu content.publish).
     */
    public function blog(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $status = (string) $request->input('status', 'all');
        $q = trim((string) $request->input('q', ''));

        $query = BlogPost::with('category:id,name')->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            });
        }

        $posts = $query->paginate(18)->withQueryString();
        $categories = BlogCategory::orderBy('name')->get(['id', 'name']);
        $counts = [
            'all' => BlogPost::count(),
            'draft' => BlogPost::where('status', 'draft')->count(),
            'published' => BlogPost::where('status', 'published')->count(),
        ];

        return view('staff.pages.content.blog', [
            'posts' => $posts,
            'categories' => $categories,
            'counts' => $counts,
            'status' => $status,
            'q' => $q,
            'canEdit' => $this->rbac->hasPermission($user, 'content.edit'),
            'canPublish' => $this->rbac->hasPermission($user, 'content.publish'),
        ]);
    }

    /**
     * Tạo mới bài viết Blog (ép trạng thái 'draft' nếu không có content.publish).
     */
    public function storeBlog(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $canPublish = $this->rbac->hasPermission($user, 'content.publish');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:220'],
            'category_id' => ['nullable', 'integer', 'exists:blog_categories,id'],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['nullable', 'in:draft,published'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:300'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề bài viết.',
            'content.required' => 'Vui lòng nhập nội dung bài viết.',
        ]);

        $requestedStatus = (string) ($validated['status'] ?? 'draft');
        $finalStatus = ($requestedStatus === 'published' && $canPublish) ? 'published' : 'draft';

        $baseSlug = Str::slug((string) $validated['title']) ?: 'bai-viet';
        $slug = $baseSlug;
        $counter = 2;
        while (BlogPost::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        $post = BlogPost::create([
            'user_id' => $user->id,
            'category_id' => $validated['category_id'] ?? null,
            'title' => trim((string) $validated['title']),
            'slug' => $slug,
            'summary' => isset($validated['summary']) ? trim((string) $validated['summary']) : null,
            'content' => (string) $validated['content'],
            'author_name' => $user->name,
            'status' => $finalStatus,
            'published_at' => $finalStatus === 'published' ? now() : null,
            'reading_time_minutes' => max(1, (int) ceil(str_word_count(strip_tags((string) $validated['content'])) / 200)),
            'meta_title' => isset($validated['meta_title']) ? trim((string) $validated['meta_title']) : null,
            'meta_description' => isset($validated['meta_description']) ? trim((string) $validated['meta_description']) : null,
        ]);

        AuditLogger::log(
            'staff_blog_created',
            'BlogPost',
            $post->id,
            "Tạo bài viết Blog \"{$post->title}\" (trạng thái: {$finalStatus}).",
            ['portal' => 'staff', 'status' => $finalStatus]
        );

        $msg = $finalStatus === 'published'
            ? "Đã đăng bài viết \"{$post->title}\"."
            : "Đã lưu bản nháp \"{$post->title}\" chờ Quản lý duyệt xuất bản.";

        return back()->with('success', $msg);
    }

    /**
     * Cập nhật nhanh tiêu đề / trạng thái bài viết Blog (không xóa cứng).
     */
    public function updateBlog(Request $request, BlogPost $post): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $canPublish = $this->rbac->hasPermission($user, 'content.publish');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:220'],
            'summary' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'in:draft,published'],
        ]);

        $newStatus = $post->status;
        if (isset($validated['status'])) {
            if ($validated['status'] === 'published' && $canPublish) {
                $newStatus = 'published';
            } elseif ($validated['status'] === 'draft') {
                $newStatus = 'draft';
            }
        }

        $post->update([
            'title' => trim((string) $validated['title']),
            'summary' => isset($validated['summary']) ? trim((string) $validated['summary']) : $post->summary,
            'status' => $newStatus,
            'published_at' => $newStatus === 'published' ? ($post->published_at ?? now()) : $post->published_at,
        ]);

        AuditLogger::log(
            'staff_blog_updated',
            'BlogPost',
            $post->id,
            "Cập nhật bài Blog #{$post->id} (trạng thái: {$newStatus}).",
            ['portal' => 'staff', 'status' => $newStatus]
        );

        return back()->with('success', "Đã cập nhật bài viết \"{$post->title}\".");
    }

    /**
     * Biên tập Tin Tức & Thông Báo Hệ Thống (tự lưu nháp nếu chưa có content.publish).
     */
    public function news(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $status = (string) $request->input('status', 'all');

        $query = NewsPost::latest();
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $posts = $query->paginate(18)->withQueryString();
        $counts = [
            'all' => NewsPost::count(),
            'draft' => NewsPost::where('status', 'draft')->count(),
            'published' => NewsPost::where('status', 'published')->count(),
        ];

        return view('staff.pages.content.news', [
            'posts' => $posts,
            'counts' => $counts,
            'status' => $status,
            'categoryLabels' => NewsPost::CATEGORY_LABELS,
            'canEdit' => $this->rbac->hasPermission($user, 'content.edit'),
            'canPublish' => $this->rbac->hasPermission($user, 'content.publish'),
        ]);
    }

    /**
     * Tạo mới Tin tức (ép 'draft' nếu thiếu content.publish).
     */
    public function storeNews(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $canPublish = $this->rbac->hasPermission($user, 'content.publish');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:220'],
            'category_label' => ['nullable', 'string', 'max:80'],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['nullable', 'in:draft,published'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề tin tức.',
            'content.required' => 'Vui lòng nhập nội dung tin tức.',
        ]);

        $requestedStatus = (string) ($validated['status'] ?? 'draft');
        $finalStatus = ($requestedStatus === 'published' && $canPublish) ? 'published' : 'draft';

        $baseSlug = Str::slug((string) $validated['title']) ?: 'tin-tuc';
        $slug = $baseSlug;
        $counter = 2;
        while (NewsPost::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        $news = NewsPost::create([
            'user_id' => $user->id,
            'title' => trim((string) $validated['title']),
            'slug' => $slug,
            'category_label' => ! empty($validated['category_label']) ? trim((string) $validated['category_label']) : 'Cập Nhật Hệ Thống',
            'summary' => isset($validated['summary']) ? trim((string) $validated['summary']) : null,
            'content' => (string) $validated['content'],
            'author_name' => $user->name,
            'status' => $finalStatus,
            'published_at' => $finalStatus === 'published' ? now() : null,
            'reading_time_minutes' => max(1, (int) ceil(str_word_count(strip_tags((string) $validated['content'])) / 200)),
        ]);

        AuditLogger::log(
            'staff_news_created',
            'NewsPost',
            $news->id,
            "Tạo tin tức \"{$news->title}\" (trạng thái: {$finalStatus}).",
            ['portal' => 'staff', 'status' => $finalStatus]
        );

        return back()->with('success', $finalStatus === 'published'
            ? "Đã đăng tin tức \"{$news->title}\"."
            : "Đã lưu nháp tin tức \"{$news->title}\" chờ duyệt xuất bản.");
    }

    /**
     * Quản lý Sản Phẩm Shop Cưới (giá bán, link Affiliate, ảnh cục bộ, KHÔNG xóa vĩnh viễn).
     */
    public function shop(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $status = (string) $request->input('status', 'all');
        $categoryId = $request->input('category_id');
        $q = trim((string) $request->input('q', ''));

        $query = ShopProduct::with('category:id,name')->orderBy('sort_order')->latest('id');

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if (! empty($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('public_code', 'like', "%{$q}%");
            });
        }

        $products = $query->paginate(20)->withQueryString();
        $categories = ShopCategory::orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $counts = [
            'all' => ShopProduct::count(),
            'active' => ShopProduct::where('is_active', true)->count(),
            'inactive' => ShopProduct::where('is_active', false)->count(),
        ];

        return view('staff.pages.content.shop', [
            'products' => $products,
            'categories' => $categories,
            'stages' => ShopProduct::WEDDING_STAGES,
            'counts' => $counts,
            'status' => $status,
            'categoryId' => $categoryId,
            'q' => $q,
            'canEdit' => $this->rbac->hasPermission($user, 'shop.edit'),
            'canPublish' => $this->rbac->hasPermission($user, 'shop.publish'),
        ]);
    }

    /**
     * Thêm sản phẩm Shop Cưới mới (mặc định is_active = false nếu thiếu quyền shop.publish).
     */
    public function storeShopProduct(Request $request, ShopImageService $imageService): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $canPublish = $this->rbac->hasPermission($user, 'shop.publish');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'integer', 'exists:shop_categories,id'],
            'price_vnd' => ['required', 'integer', 'min:1000', 'max:500000000'],
            'original_price_vnd' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'affiliate_url' => ['required', 'url', 'max:1000'],
            'platform_label' => ['nullable', 'string', 'max:60'],
            'wedding_stage_tag' => ['nullable', 'string', 'max:60'],
            'short_summary' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,gif,avif', 'max:12288'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'category_id.required' => 'Vui lòng chọn danh mục sản phẩm.',
            'price_vnd.required' => 'Vui lòng nhập giá bán (VNĐ).',
            'affiliate_url.required' => 'Vui lòng nhập đường dẫn Affiliate hợp lệ.',
        ]);

        $baseSlug = Str::slug((string) $validated['name']) ?: 'san-pham-cuoi';
        $slug = $baseSlug;
        $counter = 2;
        while (ShopProduct::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        $thumbUrl = null;
        $coverUrl = null;
        if ($request->hasFile('image') && $request->file('image')?->isValid()) {
            $stored = $imageService->storeUploadedProductImage($request->file('image'), $slug);
            $coverUrl = $stored['cover'];
            $thumbUrl = $stored['thumb'];
        }

        $isActive = $canPublish && $request->boolean('is_active');

        $product = ShopProduct::create([
            'category_id' => (int) $validated['category_id'],
            'name' => trim((string) $validated['name']),
            'slug' => $slug,
            'price_vnd' => (int) $validated['price_vnd'],
            'original_price_vnd' => ! empty($validated['original_price_vnd']) ? (int) $validated['original_price_vnd'] : null,
            'affiliate_url' => trim((string) $validated['affiliate_url']),
            'platform_label' => ! empty($validated['platform_label']) ? trim((string) $validated['platform_label']) : 'Shopee',
            'wedding_stage_tag' => ! empty($validated['wedding_stage_tag']) ? trim((string) $validated['wedding_stage_tag']) : null,
            'short_summary' => ! empty($validated['short_summary']) ? trim((string) $validated['short_summary']) : null,
            'thumbnail_url' => $thumbUrl,
            'cover_image_url' => $coverUrl,
            'is_active' => $isActive,
            'in_stock' => true,
        ]);

        AuditLogger::log(
            'staff_shop_product_created',
            'ShopProduct',
            $product->id,
            "Thêm sản phẩm Shop \"{$product->name}\" (hiển thị: ".($isActive ? 'Bật' : 'Chờ duyệt').').',
            ['portal' => 'staff', 'is_active' => $isActive]
        );

        return back()->with('success', $isActive
            ? "Đã thêm và mở bán sản phẩm \"{$product->name}\"."
            : "Đã thêm sản phẩm \"{$product->name}\" ở trạng thái Chờ duyệt.");
    }

    /**
     * Cập nhật nhanh giá bán, giá gốc, link Affiliate và trạng thái hiển thị (KHÔNG xóa cứng).
     */
    public function quickUpdateShopProduct(Request $request, int $id): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $canPublish = $this->rbac->hasPermission($user, 'shop.publish');
        $product = ShopProduct::findOrFail($id);

        $validated = $request->validate([
            'price_vnd' => ['required', 'integer', 'min:1000', 'max:500000000'],
            'original_price_vnd' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'affiliate_url' => ['required', 'url', 'max:1000'],
            'in_stock' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $updates = [
            'price_vnd' => (int) $validated['price_vnd'],
            'original_price_vnd' => ! empty($validated['original_price_vnd']) ? (int) $validated['original_price_vnd'] : null,
            'affiliate_url' => trim((string) $validated['affiliate_url']),
            'in_stock' => $request->has('in_stock') ? $request->boolean('in_stock') : $product->in_stock,
        ];

        if ($canPublish && $request->has('is_active')) {
            $updates['is_active'] = $request->boolean('is_active');
        }

        $product->update($updates);

        AuditLogger::log(
            'staff_shop_product_updated',
            'ShopProduct',
            $product->id,
            "Cập nhật nhanh sản phẩm Shop #{$product->id} ({$product->name}).",
            ['portal' => 'staff', 'price_vnd' => $product->price_vnd, 'is_active' => $product->is_active]
        );

        return back()->with('success', "Đã lưu cập nhật cho sản phẩm \"{$product->name}\".");
    }
}
