<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Admin\AdminWebmailService;
use Illuminate\Console\Command;

class SyncAdminMailboxesCommand extends Command
{
    protected $signature = 'mayhen:sync-admin-mailboxes {--limit=50 : Số thư mới tối đa kéo mỗi hộp thư (tối đa 50)}';

    protected $description = 'Đồng bộ thư đến IMAP cho 3 hộp thư Admin (giữ tối đa 50 thư mới nhất mỗi hộp thư)';

    public function handle(AdminWebmailService $webmailService): int
    {
        $limit = max(1, min(AdminWebmailService::MAX_MESSAGES_PER_MAILBOX, (int) $this->option('limit')));
        $results = $webmailService->syncAllActiveMailboxes($limit);

        if (empty($results)) {
            $this->info('Chưa có hộp thư nào được cấu hình mật khẩu IMAP.');

            return self::SUCCESS;
        }

        foreach ($results as $email => $res) {
            if ($res['ok']) {
                $this->info("[OK] {$email}: {$res['message']}");
            } else {
                $this->warn("[ERR] {$email}: {$res['message']}");
            }
        }

        return self::SUCCESS;
    }
}
