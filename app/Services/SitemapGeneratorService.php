<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\NewsPost;
use App\Models\PlatformSetting;
use App\Models\ShopCategory;
use App\Models\ShopProduct;
use App\Services\Iching\IchingHexagramEngine;
use App\Services\Marriage\CaoLyRegistry;
use App\Services\Tarot\TarotDeckRegistry;
use Illuminate\Support\Facades\File;

class SitemapGeneratorService
{
    public const SETTING_INCLUDE_PAGES = 'seo_sitemap_include_pages';

    public const SETTING_INCLUDE_BLOG = 'seo_sitemap_include_blog';

    public const SETTING_INCLUDE_NEWS = 'seo_sitemap_include_news';

    public const SETTING_INCLUDE_DOCS = 'seo_sitemap_include_docs';

    public const SETTING_INCLUDE_TAROT = 'seo_sitemap_include_tarot';

    public const SETTING_INCLUDE_CULTURE = 'seo_sitemap_include_culture';

    public const SETTING_INCLUDE_SHOP = 'seo_sitemap_include_shop';

    public function __construct(
        protected DocumentationService $docsService
    ) {}

    /**
     * Đọc cấu hình bật/tắt từng nhóm Sitemap từ Cài đặt Admin (mặc định bật tất cả).
     *
     * @return array{pages: bool, blog: bool, news: bool, docs: bool, tarot: bool, culture: bool, shop: bool}
     */
    public static function getSettings(): array
    {
        return [
            'pages' => self::readBoolSetting(self::SETTING_INCLUDE_PAGES, true),
            'blog' => self::readBoolSetting(self::SETTING_INCLUDE_BLOG, true),
            'news' => self::readBoolSetting(self::SETTING_INCLUDE_NEWS, true),
            'docs' => self::readBoolSetting(self::SETTING_INCLUDE_DOCS, true),
            'tarot' => self::readBoolSetting(self::SETTING_INCLUDE_TAROT, true),
            'culture' => self::readBoolSetting(self::SETTING_INCLUDE_CULTURE, true),
            'shop' => self::readBoolSetting(self::SETTING_INCLUDE_SHOP, true),
        ];
    }

    /**
     * Lưu cấu hình cài đặt Sitemap từ Admin.
     *
     * @param  array{pages: bool, blog: bool, news: bool, docs: bool, tarot: bool, culture?: bool}  $settings
     */
    public static function saveSettings(array $settings): void
    {
        $map = [
            self::SETTING_INCLUDE_PAGES => [
                'value' => $settings['pages'] ? '1' : '0',
                'label' => 'Sitemap Trang Chính & Thiệp Sự Kiện',
            ],
            self::SETTING_INCLUDE_BLOG => [
                'value' => $settings['blog'] ? '1' : '0',
                'label' => 'Sitemap Bài Viết Cẩm Nang (Blog)',
            ],
            self::SETTING_INCLUDE_NEWS => [
                'value' => $settings['news'] ? '1' : '0',
                'label' => 'Sitemap Tin Tức & Ra Mắt Mẫu Thiệp',
            ],
            self::SETTING_INCLUDE_DOCS => [
                'value' => $settings['docs'] ? '1' : '0',
                'label' => 'Sitemap Trung Tâm Hướng Dẫn (Docs)',
            ],
            self::SETTING_INCLUDE_TAROT => [
                'value' => ($settings['tarot'] ?? true) ? '1' : '0',
                'label' => 'Sitemap Tarot & 78 Lá Bài RWS',
            ],
            self::SETTING_INCLUDE_CULTURE => [
                'value' => ($settings['culture'] ?? true) ? '1' : '0',
                'label' => 'Sitemap Thư Viện 64 Quẻ Kinh Dịch & 120 Cao Ly Đầu Hình',
            ],
            self::SETTING_INCLUDE_SHOP => [
                'value' => ($settings['shop'] ?? true) ? '1' : '0',
                'label' => 'Sitemap Shop Phụ Kiện & Sính Lễ Cưới (/shop)',
            ],
        ];

        foreach ($map as $key => $meta) {
            PlatformSetting::updateOrCreate(
                [
                    'group' => PlatformSetting::GROUP_BRAND_SEO,
                    'key' => $key,
                ],
                [
                    'value' => $meta['value'],
                    'label' => $meta['label'],
                    'is_secret' => false,
                    'updated_by' => auth()->id(),
                ]
            );
        }

        PlatformSetting::clearRuntimeCache();
    }

    /**
     * Xuất toàn bộ các tệp XML Sitemap tĩnh trực tiếp vào thư mục /public để web server phục vụ tức thì.
     *
     * @return array{files: array<string, array{filename: string, url: string, count: int, bytes: int}>, total_urls: int}
     */
    public function generateAndWriteAll(): array
    {
        $settings = self::getSettings();
        $files = [];
        $totalUrls = 0;

        $subConfigs = [
            'pages' => ['filename' => 'sitemap-pages.xml', 'builder' => fn (): array => $this->buildPagesXml()],
            'blog' => ['filename' => 'sitemap-blog.xml', 'builder' => fn (): array => $this->buildBlogXml()],
            'news' => ['filename' => 'sitemap-news.xml', 'builder' => fn (): array => $this->buildNewsXml()],
            'docs' => ['filename' => 'sitemap-docs.xml', 'builder' => fn (): array => $this->buildDocsXml()],
            'tarot' => ['filename' => 'sitemap-tarot.xml', 'builder' => fn (): array => $this->buildTarotXml()],
            'culture' => ['filename' => 'sitemap-culture.xml', 'builder' => fn (): array => $this->buildCultureXml()],
            'shop' => ['filename' => 'sitemap-shop.xml', 'builder' => fn (): array => $this->buildShopXml()],
        ];

        foreach ($subConfigs as $key => $cfg) {
            $absPath = public_path($cfg['filename']);
            if (! $settings[$key]) {
                if (File::exists($absPath)) {
                    File::delete($absPath);
                }

                continue;
            }

            $built = ($cfg['builder'])();
            $this->atomicWrite($absPath, $built['xml']);
            $totalUrls += $built['count'];

            $files[$key] = [
                'filename' => $cfg['filename'],
                'url' => url('/'.$cfg['filename']),
                'count' => $built['count'],
                'bytes' => strlen($built['xml']),
            ];
        }

        $indexXml = $this->buildIndexXml($settings);
        $this->atomicWrite(public_path('sitemap.xml'), $indexXml);
        $files['index'] = [
            'filename' => 'sitemap.xml',
            'url' => url('/sitemap.xml'),
            'count' => count($files),
            'bytes' => strlen($indexXml),
        ];

        return [
            'files' => $files,
            'total_urls' => $totalUrls,
        ];
    }

    /**
     * Kiểm tra trạng thái các file .xml vật lý đang có trong /public.
     *
     * @return array<string, array{label: string, filename: string, url: string, exists: bool, size_kb: float, updated_at: ?string}>
     */
    public static function getPublicFilesStatus(): array
    {
        $list = [
            'index' => ['label' => 'Sitemap Index (Tổng hợp)', 'filename' => 'sitemap.xml'],
            'pages' => ['label' => 'Trang chính & 10 Danh mục Thiệp Sự Kiện', 'filename' => 'sitemap-pages.xml'],
            'blog' => ['label' => 'Bài viết Cẩm Nang Cưới (Blog Posts)', 'filename' => 'sitemap-blog.xml'],
            'news' => ['label' => 'Tin Tức & Ra Mắt Mẫu Thiệp (News)', 'filename' => 'sitemap-news.xml'],
            'docs' => ['label' => 'Trung Tâm Hướng Dẫn (Docs)', 'filename' => 'sitemap-docs.xml'],
            'tarot' => ['label' => 'Tarot & 78 Lá Bài Rider–Waite–Smith', 'filename' => 'sitemap-tarot.xml'],
            'culture' => ['label' => '64 Quẻ Kinh Dịch & 120 Tổ Hợp Cao Ly Đầu Hình', 'filename' => 'sitemap-culture.xml'],
            'shop' => ['label' => 'Shop Phụ Kiện, Sính Lễ & Quà Cưới (/shop)', 'filename' => 'sitemap-shop.xml'],
        ];

        $result = [];
        foreach ($list as $key => $info) {
            $path = public_path($info['filename']);
            $exists = File::exists($path);
            $result[$key] = [
                'label' => $info['label'],
                'filename' => $info['filename'],
                'url' => url('/'.$info['filename']),
                'exists' => $exists,
                'size_kb' => $exists ? round(File::size($path) / 1024, 2) : 0.0,
                'updated_at' => $exists ? date('d/m/Y H:i:s', File::lastModified($path)) : null,
            ];
        }

        return $result;
    }

    /**
     * Xây dựng XML Sitemap Index (/sitemap.xml).
     *
     * @param  array{pages: bool, blog: bool, news: bool, docs: bool, tarot: bool}|null  $settings
     */
    public function buildIndexXml(?array $settings = null): string
    {
        $settings ??= self::getSettings();
        $now = now()->toIso8601String();

        $blogLastmod = $now;
        try {
            $latestBlog = BlogPost::published()
                ->select(['updated_at', 'published_at'])
                ->orderByDesc('updated_at')
                ->first();
            if ($latestBlog) {
                $blogLastmod = ($latestBlog->updated_at ?? $latestBlog->published_at ?? now())->toIso8601String();
            }
        } catch (\Throwable $e) {
            // Bỏ qua nếu chưa migrate
        }

        $newsLastmod = $now;
        try {
            $latestNews = NewsPost::published()
                ->select(['updated_at', 'published_at'])
                ->orderByDesc('updated_at')
                ->first();
            if ($latestNews) {
                $newsLastmod = ($latestNews->updated_at ?? $latestNews->published_at ?? now())->toIso8601String();
            }
        } catch (\Throwable $e) {
            // Bỏ qua nếu chưa migrate
        }

        $sitemaps = [];
        if ($settings['pages']) {
            $sitemaps[] = ['loc' => route('sitemap.pages'), 'lastmod' => $now];
        }
        if ($settings['blog']) {
            $sitemaps[] = ['loc' => route('sitemap.blog'), 'lastmod' => $blogLastmod];
        }
        if ($settings['news']) {
            $sitemaps[] = ['loc' => route('sitemap.news'), 'lastmod' => $newsLastmod];
        }
        if ($settings['docs']) {
            $sitemaps[] = ['loc' => route('sitemap.docs'), 'lastmod' => $now];
        }
        if ($settings['tarot'] ?? true) {
            $sitemaps[] = ['loc' => route('sitemap.tarot'), 'lastmod' => $this->resolveTarotLastmodIso($now)];
        }
        if ($settings['culture'] ?? true) {
            $sitemaps[] = ['loc' => route('sitemap.culture'), 'lastmod' => $this->resolveCultureLastmodIso($now)];
        }
        if ($settings['shop'] ?? true) {
            $sitemaps[] = ['loc' => route('sitemap.shop'), 'lastmod' => $this->resolveShopLastmodIso($now)];
        }

        $xmlOutput = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xmlOutput .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($sitemaps as $sitemap) {
            $xmlOutput .= "  <sitemap>\n";
            $xmlOutput .= '    <loc>'.htmlspecialchars($sitemap['loc'], ENT_XML1, 'UTF-8')."</loc>\n";
            $xmlOutput .= "    <lastmod>{$sitemap['lastmod']}</lastmod>\n";
            $xmlOutput .= "  </sitemap>\n";
        }

        $xmlOutput .= '</sitemapindex>';

        return $xmlOutput;
    }

    /**
     * @return array{xml: string, count: int}
     */
    public function buildPagesXml(): array
    {
        $now = now()->toIso8601String();

        $pages = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily', 'lastmod' => $now],
            ['loc' => route('templates.index'), 'priority' => '0.95', 'changefreq' => 'daily', 'lastmod' => $now],
            ['loc' => route('curated.create'), 'priority' => '0.92', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('tools.hub'), 'priority' => '0.94', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('metaverse.landing'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('slideshow.landing'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('rsvp_seating.landing'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('family_tree.index'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('love_counter.index'), 'priority' => '0.92', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('iching.index'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('iching.library'), 'priority' => '0.88', 'changefreq' => 'monthly', 'lastmod' => $this->resolveCultureLastmodIso($now)],
            ['loc' => route('tuvi.index'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('palmistry.index'), 'priority' => '0.92', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('palmistry.topic', ['slug' => 'huong-dan']), 'priority' => '0.82', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('palmistry.topic', ['slug' => 'thu-vien']), 'priority' => '0.84', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('palmistry.topic', ['slug' => 'duong-sinh-dao']), 'priority' => '0.82', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('palmistry.topic', ['slug' => 'duong-tri-dao']), 'priority' => '0.82', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('palmistry.topic', ['slug' => 'duong-tam-dao']), 'priority' => '0.82', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('palmistry.topic', ['slug' => 'duong-van-menh']), 'priority' => '0.82', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('palmistry.topic', ['slug' => 'chi-tay-chu-m']), 'priority' => '0.82', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('palmistry.topic', ['slug' => 'chi-tay-chu-x']), 'priority' => '0.80', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('palmistry.topic', ['slug' => 'chi-tay-hon-nhan']), 'priority' => '0.82', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('personality.index'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('personality.gallery'), 'priority' => '0.85', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('personality.love'), 'priority' => '0.85', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('personality.cognitive_functions'), 'priority' => '0.8', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('personality.ei_guide'), 'priority' => '0.8', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('personality.methodology'), 'priority' => '0.8', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('personality.big_five'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('tuvi.synastry.index'), 'priority' => '0.86', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('tuvi.palaces'), 'priority' => '0.85', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('tuvi.stars'), 'priority' => '0.85', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('numerology.index'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('numerology.love.index'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('numerology.library.life_path'), 'priority' => '0.85', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('numerology.library.indicators'), 'priority' => '0.85', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('numerology.library.birth_chart'), 'priority' => '0.85', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('numerology.library.personal_year'), 'priority' => '0.85', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('numerology.library.index'), 'priority' => '0.85', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('calendar.index'), 'priority' => '0.95', 'changefreq' => 'daily', 'lastmod' => $now],
            ['loc' => route('bazi.index'), 'priority' => '0.92', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('bazi.love'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('bazi.library'), 'priority' => '0.86', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('bazi.reverse'), 'priority' => '0.82', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('bazi.topic', ['topic' => 'dung-than']), 'priority' => '0.86', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('bazi.topic', ['topic' => 'nhat-chu']), 'priority' => '0.85', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('bazi.topic', ['topic' => 'thap-than']), 'priority' => '0.85', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('bazi.topic', ['topic' => 'ngu-hanh']), 'priority' => '0.84', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('bazi.topic', ['topic' => 'dai-van']), 'priority' => '0.84', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('bazi.topic', ['topic' => 'gio-mat-troi']), 'priority' => '0.84', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('marriage.caoly.index'), 'priority' => '0.92', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('marriage.caoly.matrix'), 'priority' => '0.88', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('marriage.caoly.scenes'), 'priority' => '0.86', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('marriage.compatibility.index'), 'priority' => '0.92', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('wedding.dates.index'), 'priority' => '0.95', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('wedding.dates.focus', ['focus' => 'ngay-an-hoi']), 'priority' => '0.88', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('wedding.dates.focus', ['focus' => 'ngay-dam-ngo']), 'priority' => '0.86', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('wedding.dates.focus', ['focus' => 'gio-don-dau']), 'priority' => '0.88', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('wedding.dates.focus', ['focus' => 'thang-dai-loi']), 'priority' => '0.86', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('wedding.dates.focus', ['focus' => 'kim-lau']), 'priority' => '0.86', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('wedding.planner.index'), 'priority' => '0.95', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('wedding.tutorial'), 'priority' => '0.90', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('wedding.ceremonies'), 'priority' => '0.88', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('policy.cookies'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $now],
        ];

        $pages = array_merge($pages, [
            ['loc' => route('tuvi.patterns'), 'priority' => '0.84', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('tuvi.zodiacs'), 'priority' => '0.84', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('tuvi.yearly'), 'priority' => '0.85', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('event_invitations.index'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('event_invitations.category', 'tet-nguyen-dan'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('event_invitations.category', 'tet-trung-thu'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('event_invitations.category', 'giang-sinh-nam-moi'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('event_invitations.category', 'day-thang-thoi-noi'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('event_invitations.category', 'sinh-nhat-tre-em'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('event_invitations.category', 'sinh-nhat-nguoi-lon'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('event_invitations.category', 'tan-gia-nha-moi'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('event_invitations.category', 'tat-nien-khai-truong'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('event_invitations.category', 'tot-nghiep-thanh-tuu'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('event_invitations.category', 'ngay-le-chuc-mung'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('blog.index'), 'priority' => '0.9', 'changefreq' => 'daily', 'lastmod' => $now],
            ['loc' => route('news.index'), 'priority' => '0.9', 'changefreq' => 'daily', 'lastmod' => $now],
            ['loc' => route('pricing'), 'priority' => '0.85', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('services'), 'priority' => '0.85', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('community.index'), 'priority' => '0.92', 'changefreq' => 'daily', 'lastmod' => $now],
            ['loc' => route('reels.index'), 'priority' => '0.9', 'changefreq' => 'daily', 'lastmod' => $now],
            ['loc' => route('docs.index'), 'priority' => '0.85', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('pricing.advisor'), 'priority' => '0.8', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('about'), 'priority' => '0.7', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('contact'), 'priority' => '0.7', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('faq'), 'priority' => '0.7', 'changefreq' => 'weekly', 'lastmod' => $now],
            ['loc' => route('terms'), 'priority' => '0.5', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('privacy'), 'priority' => '0.5', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('policy.complaints'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('policy.pricing'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('policy.payment'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('policy.service_conditions'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('policy.delivery_refund'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $now],
            ['loc' => route('policy.support'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $now],
        ]);

        foreach (['intj', 'intp', 'entj', 'entp', 'infj', 'infp', 'enfj', 'enfp', 'istj', 'isfj', 'estj', 'esfj', 'istp', 'isfp', 'estp', 'esfp'] as $pCode) {
            $pages[] = [
                'loc' => route('personality.type', ['typeCode' => $pCode]),
                'priority' => '0.8',
                'changefreq' => 'monthly',
                'lastmod' => $now,
            ];
        }

        // Bổ sung các trang CMS tùy biến đã xuất bản (/trang/{slug}) nếu có
        try {
            $cmsPages = CmsPage::published()
                ->where('is_system', false)
                ->select(['slug', 'updated_at', 'published_at'])
                ->get();

            foreach ($cmsPages as $cmsPage) {
                if (empty($cmsPage->slug)) {
                    continue;
                }
                $lastmod = ! empty($cmsPage->updated_at)
                    ? $cmsPage->updated_at->toIso8601String()
                    : (! empty($cmsPage->published_at) ? $cmsPage->published_at->toIso8601String() : $now);

                $pages[] = [
                    'loc' => route('page.show', $cmsPage->slug),
                    'priority' => '0.72',
                    'changefreq' => 'monthly',
                    'lastmod' => $lastmod,
                ];
            }
        } catch (\Throwable $e) {
            // Phòng vệ an toàn nếu bảng chưa migrate
        }

        return [
            'xml' => $this->renderUrlset($pages),
            'count' => count($pages),
        ];
    }

    /**
     * @return array{xml: string, count: int}
     */
    public function buildBlogXml(): array
    {
        $now = now()->toIso8601String();
        $pages = [];

        try {
            $posts = BlogPost::published()
                ->select(['id', 'slug', 'updated_at', 'published_at'])
                ->orderByDesc('published_at')
                ->get();

            foreach ($posts as $post) {
                $lastmod = ! empty($post->updated_at)
                    ? $post->updated_at->toIso8601String()
                    : (! empty($post->published_at) ? $post->published_at->toIso8601String() : $now);

                $pages[] = [
                    'loc' => route('blog.show', $post->slug),
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                    'lastmod' => $lastmod,
                ];
            }
        } catch (\Throwable $e) {
            // Phòng vệ an toàn nếu bảng chưa migrate
        }

        return [
            'xml' => $this->renderUrlset($pages),
            'count' => count($pages),
        ];
    }

    /**
     * @return array{xml: string, count: int}
     */
    public function buildNewsXml(): array
    {
        $now = now()->toIso8601String();
        $pages = [
            [
                'loc' => route('news.index'),
                'priority' => '0.9',
                'changefreq' => 'daily',
                'lastmod' => $now,
            ],
        ];

        try {
            $newsPosts = NewsPost::published()
                ->select(['id', 'slug', 'updated_at', 'published_at'])
                ->orderByDesc('published_at')
                ->get();

            foreach ($newsPosts as $newsPost) {
                $lastmod = ! empty($newsPost->updated_at)
                    ? $newsPost->updated_at->toIso8601String()
                    : (! empty($newsPost->published_at) ? $newsPost->published_at->toIso8601String() : $now);

                $pages[] = [
                    'loc' => route('news.show', $newsPost->slug),
                    'priority' => '0.85',
                    'changefreq' => 'weekly',
                    'lastmod' => $lastmod,
                ];
            }
        } catch (\Throwable $e) {
            // Phòng vệ an toàn nếu bảng chưa migrate
        }

        return [
            'xml' => $this->renderUrlset($pages),
            'count' => count($pages),
        ];
    }

    /**
     * @return array{xml: string, count: int}
     */
    public function buildDocsXml(): array
    {
        $now = now()->toIso8601String();
        $categories = $this->docsService->getCategories('client');

        $pages = [
            [
                'loc' => route('docs.index'),
                'priority' => '0.9',
                'changefreq' => 'weekly',
                'lastmod' => $now,
            ],
        ];

        foreach ($categories as $cat) {
            foreach ($cat['articles'] as $art) {
                $lastmod = ! empty($art['updated_at'])
                    ? date('c', strtotime((string) $art['updated_at']))
                    : $now;

                $pages[] = [
                    'loc' => $art['url'],
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                    'lastmod' => $lastmod,
                ];
            }
        }

        return [
            'xml' => $this->renderUrlset($pages),
            'count' => count($pages),
        ];
    }

    /**
     * Xây dựng XML Sitemap chuyên biệt cho Tarot & 78 lá bài Rider–Waite–Smith (/sitemap-tarot.xml).
     *
     * @return array{xml: string, count: int}
     */
    public function buildTarotXml(): array
    {
        $now = now()->toIso8601String();
        $deckLastmod = $this->resolveTarotLastmodIso($now);

        $pages = [
            ['loc' => route('tarot.index'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => $deckLastmod],
            ['loc' => route('tarot.love'), 'priority' => '0.88', 'changefreq' => 'weekly', 'lastmod' => $deckLastmod],
            ['loc' => route('tarot.daily'), 'priority' => '0.86', 'changefreq' => 'daily', 'lastmod' => $now],
            ['loc' => route('tarot.celtic'), 'priority' => '0.85', 'changefreq' => 'weekly', 'lastmod' => $deckLastmod],
            ['loc' => route('tarot.library'), 'priority' => '0.9', 'changefreq' => 'monthly', 'lastmod' => $deckLastmod],
        ];

        foreach (app(TarotDeckRegistry::class)->getAllCards() as $tarotCard) {
            if (empty($tarotCard['slug'])) {
                continue;
            }

            $pages[] = [
                'loc' => route('tarot.card_detail', $tarotCard['slug']),
                'priority' => '0.82',
                'changefreq' => 'monthly',
                'lastmod' => $deckLastmod,
            ];
        }

        return [
            'xml' => $this->renderUrlset($pages),
            'count' => count($pages),
        ];
    }

    protected function resolveTarotLastmodIso(string $fallbackIso): string
    {
        $latestMtime = 0;
        foreach (glob(database_path('data/tarot/*.json')) ?: [] as $file) {
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime > $latestMtime) {
                $latestMtime = $mtime;
            }
        }

        return $latestMtime > 0 ? date('c', $latestMtime) : $fallbackIso;
    }

    /**
     * Xây dựng XML Sitemap chuyên biệt cho Bách Khoa Văn Hóa: 64 Quẻ Kinh Dịch & 120 Tổ Hợp Cao Ly Đầu Hình (/sitemap-culture.xml).
     *
     * @return array{xml: string, count: int}
     */
    public function buildCultureXml(): array
    {
        $now = now()->toIso8601String();
        $cultureLastmod = $this->resolveCultureLastmodIso($now);

        $pages = [
            ['loc' => route('iching.library'), 'priority' => '0.88', 'changefreq' => 'monthly', 'lastmod' => $cultureLastmod],
        ];

        $ichingEngine = app(IchingHexagramEngine::class);
        foreach ($ichingEngine->getAllHexagrams() as $hex) {
            $slug = IchingHexagramEngine::makeHexagramSlug($hex);
            $pages[] = [
                'loc' => route('iching.hexagram_detail', ['slug' => $slug]),
                'priority' => '0.82',
                'changefreq' => 'monthly',
                'lastmod' => $cultureLastmod,
            ];
        }

        foreach (CaoLyRegistry::getAll120() as $record) {
            if (empty($record['slug'])) {
                continue;
            }
            $pages[] = [
                'loc' => route('marriage.caoly.detail', ['slug' => $record['slug']]),
                'priority' => '0.78',
                'changefreq' => 'monthly',
                'lastmod' => $cultureLastmod,
            ];
        }

        return [
            'xml' => $this->renderUrlset($pages),
            'count' => count($pages),
        ];
    }

    protected function resolveCultureLastmodIso(string $fallbackIso): string
    {
        $latestMtime = 0;
        $files = [
            database_path('data/iching-64-hexagrams.json'),
            app_path('Services/Marriage/CaoLyRegistry.php'),
        ];

        foreach ($files as $file) {
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime > $latestMtime) {
                $latestMtime = $mtime;
            }
        }

        return $latestMtime > 0 ? date('c', $latestMtime) : $fallbackIso;
    }

    /**
     * Xây dựng XML Sitemap riêng cho Shop Phụ Kiện & Sính Lễ Cưới (/sitemap-shop.xml).
     *
     * @return array{xml: string, count: int}
     */
    public function buildShopXml(): array
    {
        $now = now()->toIso8601String();
        $shopLastmod = $this->resolveShopLastmodIso($now);

        $pages = [
            [
                'loc' => route('shop.index'),
                'priority' => '0.94',
                'changefreq' => 'daily',
                'lastmod' => $shopLastmod,
            ],
        ];

        try {
            $categories = ShopCategory::query()
                ->active()
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $activeCategoryIds = $categories->pluck('id')->all();

            foreach ($categories as $category) {
                $pages[] = [
                    'loc' => route('shop.category', ['categorySlug' => $category->slug]),
                    'priority' => '0.88',
                    'changefreq' => 'weekly',
                    'lastmod' => ($category->updated_at ?? now())->toIso8601String(),
                ];
            }

            if ($activeCategoryIds !== []) {
                $products = ShopProduct::query()
                    ->active()
                    ->whereIn('category_id', $activeCategoryIds)
                    ->select(['slug', 'is_featured', 'updated_at'])
                    ->orderByDesc('is_featured')
                    ->orderBy('sort_order')
                    ->orderByDesc('id')
                    ->get();

                foreach ($products as $product) {
                    $pages[] = [
                        'loc' => route('shop.show', ['productSlug' => $product->slug]),
                        'priority' => $product->is_featured ? '0.86' : '0.82',
                        'changefreq' => 'weekly',
                        'lastmod' => ($product->updated_at ?? now())->toIso8601String(),
                    ];
                }
            }
        } catch (\Throwable) {
            // Phòng vệ an toàn nếu bảng shop chưa migrate
        }

        return [
            'xml' => $this->renderUrlset($pages),
            'count' => count($pages),
        ];
    }

    protected function resolveShopLastmodIso(string $fallbackIso): string
    {
        try {
            $latestProduct = ShopProduct::query()
                ->active()
                ->select(['updated_at'])
                ->orderByDesc('updated_at')
                ->first();

            $latestCategory = ShopCategory::query()
                ->active()
                ->select(['updated_at'])
                ->orderByDesc('updated_at')
                ->first();

            $candidates = array_filter([
                $latestProduct?->updated_at,
                $latestCategory?->updated_at,
            ]);

            if ($candidates !== []) {
                $maxDate = collect($candidates)->sortDesc()->first();
                if ($maxDate !== null) {
                    return $maxDate->toIso8601String();
                }
            }
        } catch (\Throwable) {
            // Bỏ qua nếu chưa migrate
        }

        return $fallbackIso;
    }

    /**
     * @param  array<int, array{loc: string, lastmod: string, changefreq: string, priority: string}>  $pages
     */
    protected function renderUrlset(array $pages): string
    {
        $xmlOutput = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xmlOutput .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        $seen = [];
        foreach ($pages as $page) {
            $loc = (string) ($page['loc'] ?? '');
            if ($loc === '' || isset($seen[$loc])) {
                continue;
            }
            $seen[$loc] = true;

            $xmlOutput .= "  <url>\n";
            $xmlOutput .= '    <loc>'.htmlspecialchars($loc, ENT_XML1, 'UTF-8')."</loc>\n";
            $xmlOutput .= "    <lastmod>{$page['lastmod']}</lastmod>\n";
            $xmlOutput .= "    <changefreq>{$page['changefreq']}</changefreq>\n";
            $xmlOutput .= "    <priority>{$page['priority']}</priority>\n";
            $xmlOutput .= "  </url>\n";
        }

        $xmlOutput .= '</urlset>';

        return $xmlOutput;
    }

    protected function atomicWrite(string $absPath, string $content): void
    {
        $tmpPath = $absPath.'.tmp.'.uniqid('', true);
        File::put($tmpPath, $content);
        @rename($tmpPath, $absPath);
        if (File::exists($tmpPath)) {
            File::put($absPath, $content);
            @unlink($tmpPath);
        }
    }

    protected static function readBoolSetting(string $key, bool $default): bool
    {
        try {
            $val = PlatformSetting::getValue(PlatformSetting::GROUP_BRAND_SEO, $key);
            if ($val === null || $val === '') {
                return $default;
            }

            return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
