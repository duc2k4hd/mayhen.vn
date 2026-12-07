<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\PlatformSetting;
use App\Services\AuditLogger;
use App\Services\BlogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BlogController extends Controller
{
    /**
     * Đường dẫn lưu phẳng toàn bộ ảnh bài viết Cẩm Nang Cưới (không tạo thư mục con theo từng bài).
     */
    protected const BLOG_IMAGE_PUBLIC_PREFIX = '/assets/client/images/blog';

    /**
     * Giới hạn chiều rộng ảnh tối đa khi nén WebP để đảm bảo tốc độ tải trang & Core Web Vitals.
     */
    protected const MAX_IMAGE_WIDTH = 1600;

    /**
     * Danh sách bài viết & bộ lọc.
     */
    public function index(Request $request): View
    {
        $query = BlogPost::with(['category', 'user'])->latest('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhere('author_name', 'like', "%{$search}%");
            });
        }

        $posts = $query->paginate(15)->withQueryString();
        $categories = BlogCategory::orderBy('sort_order')->get();

        $stats = [
            'total' => BlogPost::count(),
            'published' => BlogPost::where('status', 'published')->count(),
            'draft' => BlogPost::where('status', 'draft')->count(),
            'total_views' => BlogPost::sum('view_count'),
        ];

        return view('admin.pages.blog.index', compact('posts', 'categories', 'stats'));
    }

    /**
     * Giao diện soạn thảo bài viết mới.
     */
    public function create(): View
    {
        $categories = BlogCategory::orderBy('sort_order')->get();
        $recentBlogLinks = $this->getRecentBlogInternalLinks();

        return view('admin.pages.blog.create', compact('categories', 'recentBlogLinks'));
    }

    /**
     * Lưu bài viết mới vào hệ thống.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:191', 'unique:blog_posts,slug'],
            'category_id' => ['nullable', 'exists:blog_categories,id'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string'],
            'author_name' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:draft,published,scheduled,archived'],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:8192'],
            'cover_image_url' => ['nullable', 'string', 'max:500'],
            'remove_cover_image' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:1000'],
            'tags' => ['nullable', 'string', 'max:500'],
            'save_action' => ['nullable', 'in:index,stay'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề bài viết.',
            'title.max' => 'Tiêu đề bài viết không được vượt quá 255 ký tự.',
            'slug.max' => 'Đường dẫn tĩnh (Slug) không được vượt quá 191 ký tự.',
            'content.required' => 'Nội dung bài viết không được để trống.',
            'cover_image.max' => 'Ảnh bìa không được vượt quá 8MB.',
            'meta_title.max' => 'Thẻ tiêu đề SEO không được vượt quá 255 ký tự.',
            'meta_description.max' => 'Mô tả SEO không được vượt quá 500 ký tự.',
            'meta_keywords.max' => 'Từ khóa SEO không được vượt quá 1000 ký tự.',
        ]);

        $slug = $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['title']);

        $coverUrl = null;
        if (! $request->boolean('remove_cover_image')) {
            $coverUrl = $this->sanitizeLocalMediaUrl($validated['cover_image_url'] ?? null);
        }
        if ($request->hasFile('cover_image')) {
            $stored = $this->storeBlogImageFile($request->file('cover_image'), $slug.'-bia');
            $coverUrl = $stored['url'];
        }

        $tagsArray = null;
        if (! empty($validated['tags'])) {
            $tagsArray = array_values(array_filter(array_map('trim', explode(',', $validated['tags']))));
        }

        $normalizedContent = $this->normalizeContentImageUrls($validated['content']);
        $readingTime = BlogService::calculateReadingTime($normalizedContent);

        $post = BlogPost::create([
            'user_id' => Auth::id(),
            'category_id' => $validated['category_id'] ?? null,
            'title' => $validated['title'],
            'slug' => $slug,
            'summary' => $validated['summary'] ?? null,
            'content' => $normalizedContent,
            'cover_image_url' => $coverUrl ?? '/assets/client/images/home/hero-wedding-card.webp',
            'author_name' => ! empty($validated['author_name']) ? $validated['author_name'] : ('Ban Biên Tập '.PlatformSetting::getBrandName()),
            'tags' => $tagsArray,
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published' ? ($validated['published_at'] ?? now()) : ($validated['published_at'] ?? null),
            'reading_time_minutes' => $readingTime,
            'is_featured' => $request->boolean('is_featured'),
            'meta_title' => ! empty($validated['meta_title']) ? $validated['meta_title'] : $validated['title'],
            'meta_description' => ! empty($validated['meta_description'])
                ? $validated['meta_description']
                : (! empty($validated['summary']) ? Str::limit($validated['summary'], 490, '') : null),
            'meta_keywords' => $validated['meta_keywords'] ?? null,
        ]);

        AuditLogger::log(
            'BLOG_POST_CREATED',
            BlogPost::class,
            $post->id,
            "Tạo bài viết Cẩm Nang Cưới [{$post->title}] ({$post->status})",
            ['slug' => $post->slug, 'status' => $post->status, 'cover_image_url' => $post->cover_image_url]
        );

        if ($request->input('save_action') === 'stay') {
            return redirect()->route('admin.blog.edit', $post->id)->with('success', 'Đã tạo bài viết thành công. Bạn có thể tiếp tục chỉnh sửa.');
        }

        return redirect()->route('admin.blog.index')->with('success', 'Đã tạo bài viết cẩm nang thành công.');
    }

    /**
     * Giao diện chỉnh sửa bài viết.
     */
    public function edit(int $id): View
    {
        $post = BlogPost::findOrFail($id);
        $categories = BlogCategory::orderBy('sort_order')->get();
        $recentBlogLinks = $this->getRecentBlogInternalLinks($post->id);

        return view('admin.pages.blog.edit', compact('post', 'categories', 'recentBlogLinks'));
    }

    /**
     * Cập nhật bài viết.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $post = BlogPost::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:191', 'unique:blog_posts,slug,'.$id],
            'category_id' => ['nullable', 'exists:blog_categories,id'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string'],
            'author_name' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:draft,published,scheduled,archived'],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:8192'],
            'cover_image_url' => ['nullable', 'string', 'max:500'],
            'remove_cover_image' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:1000'],
            'tags' => ['nullable', 'string', 'max:500'],
            'save_action' => ['nullable', 'in:index,stay'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề bài viết.',
            'title.max' => 'Tiêu đề bài viết không được vượt quá 255 ký tự.',
            'slug.max' => 'Đường dẫn tĩnh (Slug) không được vượt quá 191 ký tự.',
            'content.required' => 'Nội dung bài viết không được để trống.',
            'cover_image.max' => 'Ảnh bìa không được vượt quá 8MB.',
            'meta_title.max' => 'Thẻ tiêu đề SEO không được vượt quá 255 ký tự.',
            'meta_description.max' => 'Mô tả SEO không được vượt quá 500 ký tự.',
            'meta_keywords.max' => 'Từ khóa SEO không được vượt quá 1000 ký tự.',
        ]);

        $slug = ! empty($validated['slug'])
            ? $this->resolveUniqueSlug($validated['slug'], $validated['title'], $post->id)
            : $post->slug;

        $coverUrl = $post->cover_image_url;
        if ($request->boolean('remove_cover_image')) {
            $coverUrl = null;
        }
        $pickedCoverUrl = $this->sanitizeLocalMediaUrl($validated['cover_image_url'] ?? null);
        if ($pickedCoverUrl !== null && ! $request->boolean('remove_cover_image')) {
            $coverUrl = $pickedCoverUrl;
        }
        if ($request->hasFile('cover_image')) {
            $stored = $this->storeBlogImageFile($request->file('cover_image'), $slug.'-bia');
            $coverUrl = $stored['url'];
        }

        if (array_key_exists('tags', $validated)) {
            $post->tags = ! empty($validated['tags'])
                ? array_values(array_filter(array_map('trim', explode(',', $validated['tags']))))
                : [];
        }

        $normalizedContent = $this->normalizeContentImageUrls($validated['content']);

        $post->title = $validated['title'];
        $post->slug = $slug;
        $post->category_id = $validated['category_id'] ?? null;
        $post->summary = $validated['summary'] ?? null;
        $post->content = $normalizedContent;
        $post->cover_image_url = $coverUrl;
        $post->author_name = ! empty($validated['author_name']) ? $validated['author_name'] : ($post->author_name ?: PlatformSetting::getBrandName());
        $post->status = $validated['status'] ?? $post->status;
        $post->published_at = $validated['status'] === 'published' && empty($validated['published_at']) && empty($post->published_at)
            ? now()
            : ($validated['published_at'] ?? $post->published_at);
        $post->reading_time_minutes = BlogService::calculateReadingTime($normalizedContent);
        $post->is_featured = $request->boolean('is_featured');
        $post->meta_title = ! empty($validated['meta_title']) ? $validated['meta_title'] : $validated['title'];
        $post->meta_description = ! empty($validated['meta_description'])
            ? $validated['meta_description']
            : (! empty($validated['summary']) ? Str::limit($validated['summary'], 490, '') : null);
        $post->meta_keywords = $validated['meta_keywords'] ?? null;

        $post->save();

        AuditLogger::log(
            'BLOG_POST_UPDATED',
            BlogPost::class,
            $post->id,
            "Cập nhật bài viết Cẩm Nang Cưới [{$post->title}] ({$post->status})",
            ['slug' => $post->slug, 'status' => $post->status, 'cover_image_url' => $post->cover_image_url]
        );

        if ($request->input('save_action') === 'stay') {
            return redirect()->route('admin.blog.edit', $post->id)->with('success', 'Đã lưu thay đổi bài viết thành công.');
        }

        return redirect()->route('admin.blog.index')->with('success', 'Đã cập nhật bài viết thành công.');
    }

    /**
     * Tải lên 1 hoặc nhiều ảnh cho bài viết Blog (hỗ trợ cả TinyMCE kéo-thả/dán ảnh & Popup Media Picker).
     * Toàn bộ ảnh được tự động nén WebP và lưu phẳng vào public/assets/client/images/blog/.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        if ($request->hasFile('files')) {
            $request->validate([
                'files' => ['required', 'array', 'min:1', 'max:20'],
                'files.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
                'seo_prefix' => ['nullable', 'string', 'max:120'],
            ], [
                'files.*.image' => 'Chỉ chấp nhận tệp hình ảnh hợp lệ (JPG, PNG, WebP).',
                'files.*.max' => 'Mỗi ảnh không được vượt quá 8MB.',
            ]);

            $prefix = trim((string) $request->input('seo_prefix', ''));
            $uploadedItems = [];
            foreach ($request->file('files', []) as $file) {
                $uploadedItems[] = $this->storeBlogImageFile($file, $prefix);
            }

            return response()->json([
                'success' => true,
                'location' => $uploadedItems[0]['url'] ?? '',
                'items' => $uploadedItems,
                'message' => 'Đã tải lên và tối ưu '.count($uploadedItems).' ảnh WebP vào thư viện Blog.',
            ]);
        }

        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'seo_prefix' => ['nullable', 'string', 'max:120'],
        ], [
            'file.required' => 'Vui lòng chọn tệp ảnh để tải lên.',
            'file.image' => 'Tệp tải lên phải là hình ảnh (JPG, PNG, WebP).',
            'file.max' => 'Ảnh tải lên không được vượt quá 8MB.',
        ]);

        $item = $this->storeBlogImageFile($request->file('file'), trim((string) $request->input('seo_prefix', '')));

        return response()->json([
            'success' => true,
            'location' => $item['url'],
            'item' => $item,
            'items' => [$item],
            'message' => 'Đã tải lên và tối ưu ảnh thành công.',
        ]);
    }

    /**
     * API duyệt thư viện ảnh cho Popup Media Picker (quét phẳng /assets/client/images/blog + vùng phụ trợ).
     */
    public function mediaLibrary(Request $request): JsonResponse
    {
        $folderFilter = trim((string) $request->query('folder', 'blog'));
        $search = mb_strtolower(trim((string) $request->query('search', '')), 'UTF-8');
        $sort = (string) $request->query('sort', 'newest');

        $sources = [
            'blog' => [
                'dir' => public_path('assets/client/images/blog'),
                'prefix' => self::BLOG_IMAGE_PUBLIC_PREFIX,
                'label' => 'Thư viện Blog (/images/blog)',
                'can_manage' => true,
            ],
            'news' => [
                'dir' => public_path('assets/client/images/news'),
                'prefix' => '/assets/client/images/news',
                'label' => 'Thư viện Tin tức (/images/news)',
                'can_manage' => false,
            ],
            'legacy_covers' => [
                'dir' => public_path('storage/blog_covers'),
                'prefix' => '/storage/blog_covers',
                'label' => 'Ảnh bìa cũ (/storage/blog_covers)',
                'can_manage' => true,
            ],
        ];

        $postsSnapshot = BlogPost::select(['id', 'title', 'cover_image_url', 'content'])->get();
        $counts = ['all' => 0, 'blog' => 0, 'news' => 0, 'legacy_covers' => 0];
        $allItems = [];

        foreach ($sources as $folderKey => $cfg) {
            if (! File::isDirectory($cfg['dir'])) {
                continue;
            }

            foreach (File::files($cfg['dir']) as $file) {
                $ext = strtolower($file->getExtension());
                if (! in_array($ext, ['webp', 'jpg', 'jpeg', 'png'], true)) {
                    continue;
                }

                $filename = $file->getFilename();
                $url = $cfg['prefix'].'/'.$filename;
                $counts['all']++;
                $counts[$folderKey]++;

                if ($folderFilter !== 'all' && $folderFilter !== $folderKey) {
                    continue;
                }

                if ($search !== '' && ! str_contains(mb_strtolower($filename, 'UTF-8'), $search)) {
                    continue;
                }

                $dims = @getimagesize($file->getPathname());
                $width = is_array($dims) ? (int) $dims[0] : 0;
                $height = is_array($dims) ? (int) $dims[1] : 0;
                $size = (int) $file->getSize();
                $mtime = (int) $file->getMTime();

                $usedIn = [];
                foreach ($postsSnapshot as $postRow) {
                    $inCover = $postRow->cover_image_url === $url;
                    $inBody = is_string($postRow->content) && str_contains($postRow->content, $url);
                    if ($inCover || $inBody) {
                        $usedIn[] = [
                            'id' => $postRow->id,
                            'title' => $postRow->title,
                        ];
                    }
                }

                $allItems[] = [
                    'name' => $filename,
                    'url' => $url,
                    'folder' => $folderKey,
                    'folder_label' => $cfg['label'],
                    'ext' => strtoupper($ext),
                    'size' => $size,
                    'size_human' => $this->formatFileSize($size),
                    'width' => $width,
                    'height' => $height,
                    'mtime' => $mtime,
                    'mtime_human' => date('d/m/Y H:i', $mtime),
                    'suggested_alt' => $this->buildSuggestedAltFromFilename($filename),
                    'usage_count' => count($usedIn),
                    'used_in' => array_slice($usedIn, 0, 5),
                    'can_manage' => $cfg['can_manage'],
                ];
            }
        }

        usort($allItems, static function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'name' => strnatcasecmp($a['name'], $b['name']),
                'size' => $b['size'] <=> $a['size'],
                default => $b['mtime'] <=> $a['mtime'],
            };
        });

        return response()->json([
            'success' => true,
            'counts' => $counts,
            'items' => array_slice($allItems, 0, 300),
        ]);
    }

    /**
     * Đổi tên tệp ảnh SEO ngay trong thư viện Blog và tự động đồng bộ lại toàn bộ bài viết đang dùng ảnh đó.
     */
    public function renameMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:500'],
            'new_name' => ['required', 'string', 'max:180'],
        ]);

        $oldUrl = $this->sanitizeLocalMediaUrl($validated['url']);
        if ($oldUrl === null || ! str_starts_with($oldUrl, self::BLOG_IMAGE_PUBLIC_PREFIX.'/')) {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ hỗ trợ đổi tên ảnh nằm trong thư viện Blog (/assets/client/images/blog/).',
            ], 422);
        }

        $oldFilename = basename($oldUrl);
        $blogDir = public_path('assets/client/images/blog');
        $oldAbsPath = $blogDir.DIRECTORY_SEPARATOR.$oldFilename;
        if (! is_file($oldAbsPath)) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy tệp ảnh gốc.'], 404);
        }

        $ext = strtolower(pathinfo($oldFilename, PATHINFO_EXTENSION));
        $cleanBase = Str::slug(pathinfo($validated['new_name'], PATHINFO_FILENAME));
        if ($cleanBase === '') {
            return response()->json(['success' => false, 'message' => 'Tên tệp mới không hợp lệ.'], 422);
        }

        $newFilename = $cleanBase.'.'.$ext;
        $newAbsPath = $blogDir.DIRECTORY_SEPARATOR.$newFilename;
        if ($newFilename === $oldFilename) {
            return response()->json([
                'success' => true,
                'old_url' => $oldUrl,
                'new_url' => $oldUrl,
                'new_name' => $newFilename,
                'updated_posts' => 0,
                'message' => 'Tên tệp không thay đổi.',
            ]);
        }

        if (is_file($newAbsPath)) {
            return response()->json(['success' => false, 'message' => "Tệp [{$newFilename}] đã tồn tại trong thư viện."], 409);
        }

        File::move($oldAbsPath, $newAbsPath);
        $newUrl = self::BLOG_IMAGE_PUBLIC_PREFIX.'/'.$newFilename;

        $updatedPosts = 0;
        BlogPost::query()
            ->where('cover_image_url', $oldUrl)
            ->orWhere('content', 'like', '%'.$oldUrl.'%')
            ->chunkById(50, function ($posts) use ($oldUrl, $newUrl, &$updatedPosts): void {
                foreach ($posts as $post) {
                    $dirty = false;
                    if ($post->cover_image_url === $oldUrl) {
                        $post->cover_image_url = $newUrl;
                        $dirty = true;
                    }
                    if (is_string($post->content) && str_contains($post->content, $oldUrl)) {
                        $post->content = str_replace($oldUrl, $newUrl, $post->content);
                        $dirty = true;
                    }
                    if ($dirty) {
                        $post->save();
                        $updatedPosts++;
                    }
                }
            });

        AuditLogger::log(
            'BLOG_MEDIA_RENAMED',
            'BlogMedia',
            0,
            "Đổi tên ảnh Blog [{$oldFilename}] -> [{$newFilename}] (đồng bộ {$updatedPosts} bài viết)",
            ['old_url' => $oldUrl, 'new_url' => $newUrl, 'updated_posts' => $updatedPosts]
        );

        return response()->json([
            'success' => true,
            'old_url' => $oldUrl,
            'new_url' => $newUrl,
            'new_name' => $newFilename,
            'updated_posts' => $updatedPosts,
            'message' => $updatedPosts > 0
                ? "Đã đổi tên thành {$newFilename} và tự động cập nhật {$updatedPosts} bài viết đang dùng ảnh này."
                : "Đã đổi tên tệp thành {$newFilename}.",
        ]);
    }

    /**
     * Xóa tệp ảnh trong thư viện Blog (có kiểm tra chống xóa nhầm ảnh đang được bài viết sử dụng).
     */
    public function deleteMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:500'],
            'force' => ['nullable', 'boolean'],
        ]);

        $url = $this->sanitizeLocalMediaUrl($validated['url']);
        $allowedPrefixes = [
            self::BLOG_IMAGE_PUBLIC_PREFIX.'/' => public_path('assets/client/images/blog'),
            '/storage/blog_covers/' => public_path('storage/blog_covers'),
        ];

        $targetAbsPath = null;
        if ($url !== null) {
            foreach ($allowedPrefixes as $prefix => $dir) {
                if (str_starts_with($url, $prefix)) {
                    $filename = basename($url);
                    if ($prefix.$filename === $url) {
                        $targetAbsPath = $dir.DIRECTORY_SEPARATOR.$filename;
                    }
                    break;
                }
            }
        }

        if ($targetAbsPath === null || ! is_file($targetAbsPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Tệp không tồn tại hoặc không nằm trong thư mục ảnh Blog được phép xóa.',
            ], 404);
        }

        $usedPosts = BlogPost::query()
            ->where('cover_image_url', $url)
            ->orWhere('content', 'like', '%'.$url.'%')
            ->get(['id', 'title']);

        if ($usedPosts->isNotEmpty() && ! $request->boolean('force')) {
            return response()->json([
                'success' => false,
                'in_use' => true,
                'used_in' => $usedPosts->take(5)->values()->all(),
                'message' => 'Ảnh này đang được sử dụng trong '.$usedPosts->count().' bài viết. Nếu vẫn muốn xóa, vui lòng xác nhận xóa cưỡng bức.',
            ], 409);
        }

        $size = (int) filesize($targetAbsPath);
        File::delete($targetAbsPath);

        AuditLogger::log(
            'BLOG_MEDIA_DELETED',
            'BlogMedia',
            0,
            "Xóa ảnh thư viện Blog [{$url}]",
            ['url' => $url, 'size' => $size, 'forced' => $request->boolean('force')]
        );

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa ảnh khỏi thư viện Blog.',
        ]);
    }

    /**
     * Xóa bài viết.
     */
    public function destroy(int $id): RedirectResponse
    {
        $post = BlogPost::findOrFail($id);
        $post->delete();

        return redirect()->route('admin.blog.index')->with('success', 'Đã xóa bài viết thành công.');
    }

    /**
     * Bật/tắt trạng thái xuất bản nhanh.
     */
    public function togglePublish(Request $request, int $id): JsonResponse
    {
        $post = BlogPost::findOrFail($id);
        $post->status = $post->status === 'published' ? 'draft' : 'published';
        if ($post->status === 'published' && empty($post->published_at)) {
            $post->published_at = now();
        }
        $post->save();

        return response()->json([
            'success' => true,
            'status' => $post->status,
            'message' => $post->status === 'published' ? 'Đã xuất bản bài viết lên trang chủ cẩm nang.' : 'Đã chuyển bài viết về bản nháp.',
        ]);
    }

    /**
     * Danh sách chuyên mục blog.
     */
    public function categories(): View
    {
        $categories = BlogCategory::withCount('posts')->orderBy('sort_order')->get();

        return view('admin.pages.blog.categories', compact('categories'));
    }

    /**
     * Thêm chuyên mục blog mới.
     */
    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150', 'unique:blog_categories,slug'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        BlogCategory::create([
            'name' => $validated['name'],
            'slug' => ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'Đã thêm chuyên mục mới thành công.');
    }

    /**
     * Lấy danh sách bài blog đã đăng gần nhất để gợi ý chèn Internal Link nhanh trong trình soạn thảo.
     *
     * @return array<int, array{title: string, url: string}>
     */
    protected function getRecentBlogInternalLinks(?int $excludeId = null): array
    {
        return BlogPost::query()
            ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get(['slug', 'title'])
            ->map(static fn (BlogPost $item): array => [
                'title' => $item->title,
                'url' => '/cam-nang-cuoi/'.$item->slug,
            ])
            ->all();
    }

    /**
     * Sinh đường dẫn slug duy nhất cho bài viết Blog.
     */
    protected function resolveUniqueSlug(?string $rawSlug, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim((string) ($rawSlug ?: $title)));
        if ($base === '') {
            $base = 'bai-viet-'.time();
        }

        $candidate = $base;
        $suffix = 2;
        while (
            BlogPost::query()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Lưu ảnh blog phẳng vào public/assets/client/images/blog/, tự động nén WebP,
     * giữ kênh trong suốt PNG, xoay đúng EXIF JPEG và giới hạn chiều rộng tối đa 1600px.
     *
     * @return array{name: string, url: string, folder: string, folder_label: string, ext: string, size: int, size_human: string, width: int, height: int, mtime: int, mtime_human: string, suggested_alt: string, usage_count: int, used_in: array<int, mixed>, can_manage: bool}
     */
    protected function storeBlogImageFile(UploadedFile $file, string $seoPrefix = ''): array
    {
        $targetDir = public_path('assets/client/images/blog');
        File::ensureDirectoryExists($targetDir);

        $origBase = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $cleanPrefix = Str::slug($seoPrefix);

        if ($origBase !== '' && ! preg_match('/^(img|image|screenshot|z\d+|photo|pasted|blob|capture)/i', $origBase)) {
            $baseName = $origBase;
        } elseif ($cleanPrefix !== '') {
            $baseName = $cleanPrefix.'-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(4));
        } else {
            $baseName = 'blog-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(5));
        }

        $baseName = Str::limit($baseName, 110, '');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'webp');
        $savedFilename = null;

        if (function_exists('imagewebp') && in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            $source = $ext === 'png'
                ? @imagecreatefrompng($file->getRealPath())
                : @imagecreatefromjpeg($file->getRealPath());

            if ($source) {
                if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
                    $exif = @exif_read_data($file->getRealPath());
                    $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
                    if ($orientation === 3) {
                        $source = imagerotate($source, 180, 0) ?: $source;
                    } elseif ($orientation === 6) {
                        $source = imagerotate($source, -90, 0) ?: $source;
                    } elseif ($orientation === 8) {
                        $source = imagerotate($source, 90, 0) ?: $source;
                    }
                }

                $origW = imagesx($source);
                $origH = imagesy($source);
                $canvas = $source;

                if ($origW > self::MAX_IMAGE_WIDTH && $origH > 0) {
                    $newW = self::MAX_IMAGE_WIDTH;
                    $newH = max(1, (int) round($origH * ($newW / $origW)));
                    $resized = imagecreatetruecolor($newW, $newH);
                    if ($resized) {
                        imagealphablending($resized, false);
                        imagesavealpha($resized, true);
                        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
                        imagedestroy($source);
                        $canvas = $resized;
                    }
                } else {
                    imagepalettetotruecolor($canvas);
                    imagealphablending($canvas, true);
                    imagesavealpha($canvas, true);
                }

                $candidateName = $this->makeUniqueFilename($targetDir, $baseName, 'webp');
                if (@imagewebp($canvas, $targetDir.DIRECTORY_SEPARATOR.$candidateName, 84)) {
                    $savedFilename = $candidateName;
                }
                imagedestroy($canvas);
            }
        }

        if ($savedFilename === null) {
            $safeExt = in_array($ext, ['webp', 'jpg', 'jpeg', 'png'], true) ? $ext : 'webp';
            $savedFilename = $this->makeUniqueFilename($targetDir, $baseName, $safeExt);
            $file->move($targetDir, $savedFilename);
        }

        $absPath = $targetDir.DIRECTORY_SEPARATOR.$savedFilename;
        $dims = @getimagesize($absPath);
        $size = is_file($absPath) ? (int) filesize($absPath) : 0;
        $mtime = is_file($absPath) ? (int) filemtime($absPath) : time();
        $savedExt = strtoupper(pathinfo($savedFilename, PATHINFO_EXTENSION));

        return [
            'name' => $savedFilename,
            'url' => self::BLOG_IMAGE_PUBLIC_PREFIX.'/'.$savedFilename,
            'folder' => 'blog',
            'folder_label' => 'Thư viện Blog (/images/blog)',
            'ext' => $savedExt,
            'size' => $size,
            'size_human' => $this->formatFileSize($size),
            'width' => is_array($dims) ? (int) $dims[0] : 0,
            'height' => is_array($dims) ? (int) $dims[1] : 0,
            'mtime' => $mtime,
            'mtime_human' => date('d/m/Y H:i', $mtime),
            'suggested_alt' => $this->buildSuggestedAltFromFilename($savedFilename),
            'usage_count' => 0,
            'used_in' => [],
            'can_manage' => true,
        ];
    }

    protected function makeUniqueFilename(string $dir, string $baseName, string $ext): string
    {
        $candidate = $baseName.'.'.$ext;
        if (! is_file($dir.DIRECTORY_SEPARATOR.$candidate)) {
            return $candidate;
        }

        return $baseName.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4)).'.'.$ext;
    }

    /**
     * Chuẩn hóa toàn bộ đường dẫn ảnh cục bộ bên trong HTML nội dung về đường dẫn gốc /assets/... hoặc /storage/...
     * để ảnh không bao giờ vỡ khi chuyển giữa localhost, staging và production.
     */
    protected function normalizeContentImageUrls(string $html): string
    {
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $hosts = array_values(array_filter(array_unique([
            $appHost,
            'mayhen.vn',
            'www.mayhen.vn',
            'localhost',
            '127.0.0.1',
        ])));

        $hostPattern = implode('|', array_map(static fn (string $h): string => preg_quote($h, '#'), $hosts));

        // 1. Gỡ domain cục bộ / chính chủ trước /assets/ hoặc /storage/
        $normalized = preg_replace(
            '#(["\'])https?://(?:'.$hostPattern.')(?::\d+)?(/(?:assets|storage)/[^"\']+)\1#i',
            '$1$2$1',
            $html
        ) ?? $html;

        // 2. Gỡ các tiền tố đường dẫn tương đối kiểu ../../assets/... thành /assets/...
        $normalized = preg_replace(
            '#(["\'])(?:\.\./)+((?:assets|storage)/[^"\']+)\1#i',
            '$1/$2$1',
            $normalized
        ) ?? $normalized;

        // 3. Dọn sạch các thuộc tính rác do tiện ích trình duyệt (vd: Bitdefender bis_size) hoặc trạng thái tạm của editor chèn vào HTML
        return preg_replace(
            '/\s+(?:bis_size|bis_skin_checked|bis_id|bis_register|data-mh-img-active)=(?:"[^"]*"|\'[^\']*\')/i',
            '',
            $normalized
        ) ?? $normalized;
    }

    protected function sanitizeLocalMediaUrl(?string $url): ?string
    {
        $clean = trim((string) $url);
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, '\\')) {
            return null;
        }

        if (preg_match('#^https?://[^/]+(/(?:assets|storage)/.+)$#i', $clean, $matches)) {
            $clean = $matches[1];
        }

        if (str_starts_with($clean, '/assets/') || str_starts_with($clean, '/storage/')) {
            return $clean;
        }

        return null;
    }

    protected function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    protected function buildSuggestedAltFromFilename(string $filename): string
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $base = preg_replace('/[-_]\d{8,}[-_a-z0-9]*$/i', '', $base) ?: $base;
        $words = trim(preg_replace('/[-_]+/', ' ', $base) ?: '');

        return $words !== '' ? Str::ucfirst($words) : 'Hình ảnh minh họa cẩm nang cưới Mây Hẹn';
    }
}
