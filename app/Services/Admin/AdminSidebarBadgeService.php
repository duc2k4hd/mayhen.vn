<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Services\AuditLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tính toán và bộ nhớ đệm (cache) số lượng dữ liệu hiển thị trên từng mục Menu Sidebar Admin.
 */
class AdminSidebarBadgeService
{
    public const CACHE_KEY = 'mayhen_admin_sidebar_badges_v2';

    public const CACHE_TTL_SECONDS = 15;

    /**
     * @var array<string, bool>
     */
    protected array $tableExistsMemo = [];

    /**
     * Trả về mảng đầy đủ số lượng dữ liệu cho toàn bộ menu Admin.
     *
     * @return array<string, int>
     */
    public function getCounts(): array
    {
        if (app()->runningUnitTests()) {
            return $this->computeCounts();
        }

        return Cache::remember(
            self::CACHE_KEY,
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->computeCounts()
        );
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, int>
     */
    protected function computeCounts(): array
    {
        $adminDocsCount = $this->countMarkdownFiles(resource_path('docs/admin'));
        $clientDocsCount = $this->countMarkdownFiles(resource_path('docs/client'));

        // Hệ sinh thái 9/10 công cụ
        $toolFamilyTree = $this->countTable('family_trees');
        $toolIching = $this->countTable('iching_readings');
        $toolTuvi = $this->countTable('tuvi_charts');
        $toolNumerology = $this->countTable('numerology_readings');
        $toolTarot = $this->countTable('tarot_readings');
        $toolCalendar = $this->countTable('calendar_family_events');
        $toolBazi = $this->countTable('bazi_charts');
        $toolMarriage = $this->countTable('couple_compatibility_reports');
        $toolWeddingJourney = $this->countTable('wedding_projects');
        $toolPersonality = $this->countTable('personality_sessions');
        $toolPalmistry = $this->countTable('palmistry_requests');

        $toolsHubTotal = $toolFamilyTree
            + $toolIching
            + $toolTuvi
            + $toolNumerology
            + $toolTarot
            + $toolCalendar
            + $toolBazi
            + $toolMarriage
            + $toolWeddingJourney
            + $toolPersonality
            + $toolPalmistry;

        // Các hàng đợi cần xử lý ưu tiên
        $pendingOrders = $this->countTable('orders', static fn ($q) => $q->where('status', 'pending'));
        $totalOrders = $this->countTable('orders');

        $pendingWishes = $this->countTable('wedding_wishes', static fn ($q) => $q->where('is_approved', false));
        $totalWishes = $this->countTable('wedding_wishes');

        $openTickets = $this->countTable('support_tickets', static fn ($q) => $q->whereIn('status', ['open', 'in_progress']));
        $totalTickets = $this->countTable('support_tickets');

        $failedJobs = $this->countTable('failed_jobs');
        $queuedJobs = $this->countTable('jobs');

        $pendingAiTraining = $this->countTable('ai_knowledge_entries', static fn ($q) => $q->where('status', 'pending'));
        $totalAiKnowledge = $this->countTable('ai_knowledge_entries');

        $pendingModeration = $this->countTable('content_reports', static fn ($q) => $q->whereIn('status', ['pending', 'open']));
        $totalModeration = $this->countTable('content_reports');

        $unreadAdminEmails = $this->countTable('admin_mail_messages', static fn ($q) => $q->where('folder', 'inbox')->where('is_read', false));

        $inboxTotal = $pendingOrders + $openTickets + $pendingWishes + $pendingModeration + $unreadAdminEmails;

        return [
            // Tổng quan & Docs & Trí tuệ
            'docs_admin' => $adminDocsCount,
            'docs_all' => $adminDocsCount + $clientDocsCount,
            'tools_hub' => $toolsHubTotal,

            // Từng phân hệ công cụ (key theo slug menu)
            'tool_family-tree' => $toolFamilyTree,
            'tool_iching' => $toolIching,
            'tool_tuvi' => $toolTuvi,
            'tool_numerology' => $toolNumerology,
            'tool_tarot' => $toolTarot,
            'tool_calendar' => $toolCalendar,
            'tool_bazi' => $toolBazi,
            'tool_marriage-compatibility' => $toolMarriage,
            'tool_wedding-journey' => $toolWeddingJourney,
            'tool_palmistry' => $toolPalmistry,

            // Trí tuệ & AI
            'inbox' => $inboxTotal,
            'radar' => $this->countTable('weddings'),
            'funnel' => $this->countTable('invitation_views'),
            'ai_observatory' => $this->countTable('ai_usage_logs'),
            'pending_ai_training' => $pendingAiTraining,
            'ai_knowledge_total' => $totalAiKnowledge,
            'feedback_loop' => $this->countTable('customer_feedbacks'),
            'replay' => $this->countTable('invitation_revisions'),
            'analytics' => $this->countTable('invitation_views'),

            // Vận hành Thiệp cưới
            'invitations' => $this->countTable('invitations'),
            'templates' => $this->countTable('invitation_templates'),
            'paper_scans' => $this->countTable('paper_invitation_scans'),
            'pending_wishes' => $pendingWishes,
            'wishes_total' => $totalWishes,
            'guest_photos' => $this->countTable('guest_photos'),
            'gifts' => $this->countTable('wedding_gifts'),
            'guests' => $this->countTable('guests'),
            'guests_checkin' => $this->countTable('guests', static fn ($q) => $q->whereNotNull('checked_in_at')),
            'seating' => $this->countTable('wedding_tables'),
            'keepsakes' => $this->countTable('wedding_keepsakes'),
            'reschedule' => $this->countTable('wedding_reschedule_logs'),
            'rescue' => $this->countTable('guest_deliveries'),
            'messaging' => $this->countTable('messaging_dispatches'),

            // Kinh doanh & Doanh thu
            'pending_orders' => $pendingOrders,
            'orders_total' => $totalOrders,
            'reconciliations' => $this->countTable('payment_webhook_logs'),
            'reconciliation_detective' => $this->countTable('order_reconciliations'),
            'renewals' => $this->countTable('invitations', static fn ($q) => $q->whereNotNull('expires_at')),
            'invoices' => $this->countTable('invoices'),
            'refunds' => $this->countTable('orders', static fn ($q) => $q->where('status', 'refunded')),
            'plans' => $this->countTable('plans'),
            'coupons' => $this->countTable('coupons'),
            'shop_products' => $this->countTable('shop_products'),
            'shop_categories' => $this->countTable('shop_categories'),

            // Đối tác & Studio B2B
            'partners' => $this->countTable('partners'),
            'studio_partners_pending' => $this->countTable('partners', static fn ($q) => $q->where('status', 'pending')
                ->orWhere(static fn ($w) => $w->where('status', 'active')->where('custom_config->studio_access', false))),
            'partner_commissions' => $this->countTable('partner_commissions', static fn ($q) => $q->where('status', 'pending')),
            'community_posts' => $this->countTable('community_posts'),
            'community_reports_pending' => $this->countTable('community_post_reports', static fn ($q) => $q->where('status', 'pending')),

            // Người dùng & Hỗ trợ
            'users' => $this->countTable('users'),
            'rbac_staff' => $this->countTable('users', static fn ($q) => $q->whereIn('role', ['admin', 'manager', 'staff', 'designer', 'finance', 'support'])),
            'open_tickets' => $openTickets,
            'tickets_total' => $totalTickets,
            'canned_responses' => $this->countTable('canned_responses'),
            'moderation_pending' => $pendingModeration,
            'moderation_total' => $totalModeration,
            'contacts' => $this->countTable('contacts'),
            'reviews' => $this->countTable('reviews'),
            'blog' => $this->countTable('blog_posts'),
            'news' => $this->countTable('news_posts'),
            'pages' => $this->countTable('cms_pages'),
            'announcements' => $this->countTable('site_announcements'),
            'email_templates' => $this->countTable('email_templates'),
            'automation_rules' => $this->countTable('lifecycle_automation_rules'),
            'privacy' => $this->countTable('privacy_erasure_requests'),

            // Hệ thống & Cài đặt
            'platform_settings' => $this->countTable('platform_settings'),
            'backups' => $this->countTable('system_backups'),
            'developer_keys' => $this->countTable('developer_api_keys') + $this->countTable('outbound_webhooks'),
            'security_rules' => $this->countTable('security_ip_rules') + $this->countTable('security_threat_logs'),
            'feature_flags' => $this->countTable('system_feature_flags'),
            'notification_logs' => $this->countTable('notification_gateway_test_logs'),
            'domains' => $this->countTable('wedding_domains'),
            'seo_redirects' => $this->countTable('seo_redirects'),
            'audit_logs' => AuditLogger::countEntries(),
            'failed_jobs' => $failedJobs,
            'queued_jobs' => $queuedJobs,
            'acceptance_runs' => $this->countTable('ai_benchmark_runs'),
            'releases' => $this->countTable('invitation_template_releases'),
        ];
    }

    /**
     * Đếm an toàn một bảng trong CSDL (bỏ qua nếu bảng chưa tồn tại).
     */
    protected function countTable(string $table, ?callable $filter = null): int
    {
        try {
            if (! $this->hasTable($table)) {
                return 0;
            }

            $query = DB::table($table);
            if ($filter !== null) {
                $filter($query);
            }

            return (int) $query->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function hasTable(string $table): bool
    {
        if (array_key_exists($table, $this->tableExistsMemo)) {
            return $this->tableExistsMemo[$table];
        }

        return $this->tableExistsMemo[$table] = Schema::hasTable($table);
    }

    protected function countMarkdownFiles(string $directory): int
    {
        if (! is_dir($directory)) {
            return 0;
        }

        $matches = glob($directory.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'*.md');

        return is_array($matches) ? count($matches) : 0;
    }
}
