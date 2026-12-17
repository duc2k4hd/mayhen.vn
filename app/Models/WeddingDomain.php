<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeddingDomain extends Model
{
    use HasFactory;

    public const SUBDOMAIN_MIN_LENGTH = 8;

    public const SUBDOMAIN_MAX_LENGTH = 63;

    /**
     * Danh sách các subdomain bảo lưu của hệ thống & thương hiệu không được phép đăng ký.
     */
    public const BLACKLISTED_SUBDOMAINS = [
        // Hạ tầng, DNS, Email, Hosting & Mạng
        'www',
        'web',
        'webmail',
        'mail',
        'email',
        'smtp',
        'imap',
        'pop',
        'pop3',
        'ftp',
        'sftp',
        'ssh',
        'dns',
        'ns',
        'ns1',
        'ns2',
        'ns3',
        'ns4',
        'mx',
        'cname',
        'autoconfig',
        'autodiscover',
        'cpanel',
        'whm',
        'plesk',
        'server',
        'host',
        'hosting',
        'proxy',
        'vpn',
        'ssl',
        'tls',
        'cert',
        'status',
        'health',
        'monitor',
        'metrics',
        'logs',
        'backup',
        'backups',
        'database',
        'redis',
        'queue',
        'worker',
        'cron',
        'webhook',
        'webhooks',
        'callback',
        'edge',
        'origin',
        'cloudflare',
        'noreply',
        'no-reply',
        'postmaster',
        'hostmaster',
        'abuse',

        // Media, CDN & Lưu trữ
        'cdn',
        'media',
        'assets',
        'static',
        'files',
        'file',
        'upload',
        'uploads',
        'storage',
        'images',
        'img',
        'video',
        'videos',
        'audio',
        'music',
        'fonts',
        'download',
        'downloads',

        // Quản trị, Tài khoản, Bảo mật & Môi trường Dev
        'admin',
        'administrator',
        'root',
        'superadmin',
        'system',
        'sysadmin',
        'staff',
        'manager',
        'moderator',
        'panel',
        'control',
        'console',
        'portal',
        'dashboard',
        'cms',
        'crm',
        'erp',
        'internal',
        'intranet',
        'private',
        'secure',
        'security',
        'auth',
        'oauth',
        'sso',
        'login',
        'logout',
        'register',
        'signup',
        'signin',
        'account',
        'accounts',
        'profile',
        'user',
        'users',
        'member',
        'members',
        'dev',
        'develop',
        'developer',
        'developers',
        'docs',
        'documentation',
        'api',
        'api-v1',
        'api-v2',
        'graphql',
        'socket',
        'realtime',
        'staging',
        'stage',
        'test',
        'testing',
        'sandbox',
        'beta',
        'alpha',
        'preview',
        'demo',
        'local',
        'localhost',

        // Thương hiệu Mây Hẹn, Sản phẩm & Dịch vụ cốt lõi
        'mayhen',
        'mayhenvn',
        'mayhen-vn',
        'thiepcuoi',
        'thiep-cuoi',
        'thiepcuoionline',
        'thiepsukien',
        'thiep-su-kien',
        'thiepmoi',
        'thiep-moi',
        'wedding',
        'weddings',
        'invitation',
        'invitations',
        'template',
        'templates',
        'mauthiep',
        'mau-thiep',
        'studio',
        'editor',
        'builder',
        'creator',
        'atelier',
        'official',
        'brand',
        'home',
        'main',
        'index',
        'app',
        'mobile',
        'android',
        'ios',
        'pwa',

        // Thanh toán, Kinh doanh, Đối tác & CSKH
        'pay',
        'payment',
        'payments',
        'billing',
        'checkout',
        'invoice',
        'invoices',
        'order',
        'orders',
        'pricing',
        'banggia',
        'bang-gia',
        'premium',
        'enterprise',
        'partner',
        'partners',
        'doitac',
        'doi-tac',
        'agency',
        'affiliate',
        'reseller',
        'support',
        'help',
        'helpdesk',
        'hotro',
        'ho-tro',
        'cskh',
        'contact',
        'lienhe',
        'lien-he',
        'service',
        'services',
        'sales',
        'info',
        'hello',
        'office',
        'team',
        'founder',
        'careers',
        'jobs',
        'press',
        'marketing',
        'promo',
        'vietqr',
        'sepay',
        'tinopay',

        // Nội dung, Cộng đồng & Hệ sinh thái Công cụ Mây Hẹn
        'blog',
        'news',
        'tintuc',
        'tin-tuc',
        'camnang',
        'cam-nang',
        'guide',
        'guides',
        'about',
        'privacy',
        'terms',
        'legal',
        'policy',
        'shop',
        'store',
        'market',
        'community',
        'congdong',
        'cong-dong',
        'reels',
        'forum',
        'chat',
        'chatbot',
        'tuvi',
        'tu-vi',
        'tarot',
        'thansohoc',
        'than-so-hoc',
        'gieoque',
        'gieo-que',
        'battu',
        'bat-tu',
        'licham',
        'lich-am',
        'giapha',
        'gia-pha',
        'chitay',
        'chi-tay',
        'demngayyeu',
        'dem-ngay-yeu',
        'metaverse',
        'live',
        'rsvp',
        'checkin',
        'check-in',
        'photodrop',
        'photo-drop',
        'kyniem',
        'ky-niem',
        'gift',
        'gifts',
    ];

    protected $fillable = [
        'wedding_id',
        'invitation_id',
        'subdomain',
        'custom_domain',
        'cname_target',
        'status',
        'ssl_status',
        'dns_verified_at',
        'dns_records',
    ];

    protected function casts(): array
    {
        return [
            'dns_verified_at' => 'datetime',
            'dns_records' => 'array',
        ];
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Đường dẫn đầy đủ của Vanity Subdomain (ví dụ: https://tuanlan.mayhen.vn).
     */
    public function subdomainUrl(): ?string
    {
        if (! $this->subdomain) {
            return null;
        }

        $baseDomain = parse_url(config('app.url'), PHP_URL_HOST) ?: 'mayhen.vn';
        $scheme = parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return "{$scheme}://{$this->subdomain}.{$baseDomain}";
    }

    /**
     * Đường dẫn đầy đủ của Custom Domain riêng (ví dụ: https://tuanlan.wedding).
     */
    public function customDomainUrl(): ?string
    {
        if (! $this->custom_domain) {
            return null;
        }

        $scheme = parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return "{$scheme}://{$this->custom_domain}";
    }

    /**
     * Lấy URL ưu tiên cao nhất đang hoạt động.
     */
    public function activeUrl(): ?string
    {
        if ($this->isActive() && $this->custom_domain) {
            return $this->customDomainUrl();
        }

        if ($this->subdomain) {
            return $this->subdomainUrl();
        }

        return null;
    }
}
