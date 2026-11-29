@extends('admin.layouts.master')

@section('title', 'Hộp Thư Email & Tác Vụ Vận Hành')
@section('page_title', 'Hộp Thư Email (3 Tài Khoản) & Tác Vụ Vận Hành')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/webmail.css') }}">
@endpush

@section('content')
    @if (session('success'))
        <div class="mayhen_admin_webmail_status_toast is-visible is-ok">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mayhen_admin_webmail_status_toast is-visible is-err">{{ session('error') }}</div>
    @endif
    <div id="webmailStatusToast" class="mayhen_admin_webmail_status_toast" role="status" aria-live="polite"></div>

    {{-- Thanh Tab Chuyển Giữa Webmail & Tác Vụ Vận Hành --}}
    <div class="mayhen_admin_webmail_tabs">
        <div class="mayhen_admin_webmail_tab_group">
            <a href="{{ route('admin.intelligence.inbox', ['tab' => 'mail']) }}"
               class="mayhen_admin_webmail_tab {{ ($activeTab ?? 'mail') === 'mail' ? 'is-active' : '' }}">
                <span>✉ Hộp Thư Email</span>
                @if (($mailCounts['unread_total'] ?? 0) > 0)
                    <span class="mayhen_admin_webmail_tab_pill">{{ number_format($mailCounts['unread_total']) }}</span>
                @elseif (($mailCounts['inbox'] ?? 0) > 0)
                    <span class="mayhen_admin_webmail_tab_pill">{{ number_format($mailCounts['inbox']) }}</span>
                @endif
            </a>
            <a href="{{ route('admin.intelligence.inbox', ['tab' => 'tasks']) }}"
               class="mayhen_admin_webmail_tab {{ ($activeTab ?? 'mail') === 'tasks' ? 'is-active' : '' }}">
                <span>⚡ Tác Vụ Vận Hành</span>
                @if (($kpis['total'] ?? 0) > 0)
                    <span class="mayhen_admin_webmail_tab_pill">{{ number_format($kpis['total']) }}</span>
                @endif
            </a>
        </div>

        @if (($activeTab ?? 'mail') === 'mail')
            <div class="mayhen_admin_webmail_actions_bar">
                <button type="button" id="wmSyncNowBtn" class="mayhen_admin_btn mayhen_admin_btn--secondary">
                    ↻ Kéo Thư Mới (IMAP)
                </button>
                <button type="button" data-open-mailbox-settings class="mayhen_admin_btn mayhen_admin_btn--ghost">
                    ⚙ Cấu Hình 3 Hộp Thư
                </button>
                <button type="button" data-open-compose class="mayhen_admin_btn mayhen_admin_btn--primary">
                    ✎ Soạn Thư Mới
                </button>
            </div>
        @endif
    </div>

    @if (($activeTab ?? 'mail') === 'mail')
        {{-- Giao diện Webmail 3 cột --}}
        <div class="mayhen_admin_webmail_shell">
            {{-- Cột trái: 3 Hộp thư & Thư mục --}}
            <aside class="mayhen_admin_webmail_rail">
                <button type="button" class="mayhen_admin_webmail_compose_btn" data-open-compose>
                    <span>✎ Soạn Thư Mới</span>
                </button>

                <div>
                    <div class="mayhen_admin_webmail_rail_title">3 Hộp Thư @mayhen.vn</div>
                    <div class="mayhen_admin_webmail_rail_list">
                        <a href="{{ route('admin.intelligence.inbox', ['tab' => 'mail', 'mailbox' => 'all', 'folder' => $currentFolder]) }}"
                           class="mayhen_admin_webmail_rail_item {{ $selectedMailboxSlug === 'all' ? 'is-active' : '' }}">
                            <span class="mayhen_admin_webmail_rail_label">Tất cả hộp thư</span>
                            @if (($mailCounts['unread_total'] ?? 0) > 0)
                                <span class="mayhen_admin_webmail_count">{{ number_format($mailCounts['unread_total']) }}</span>
                            @endif
                        </a>

                        @foreach ($mailboxes as $mb)
                            @php
                                $mbUnread = (int) ($mailCounts['by_mailbox'][$mb->id] ?? 0);
                                $dotClass = ! $mb->hasPasswordConfigured()
                                    ? 'mayhen_admin_webmail_dot--warn'
                                    : ($mb->last_sync_status === 'error' ? 'mayhen_admin_webmail_dot--err' : 'mayhen_admin_webmail_dot--ok');
                                $dotTitle = ! $mb->hasPasswordConfigured()
                                    ? 'Chưa nhập mật khẩu IMAP/SMTP'
                                    : ($mb->last_sync_status === 'error' ? ('Lỗi đồng bộ: ' . $mb->last_sync_error) : 'Sẵn sàng đồng bộ IMAP/SMTP');
                            @endphp
                            <a href="{{ route('admin.intelligence.inbox', ['tab' => 'mail', 'mailbox' => $mb->slug, 'folder' => $currentFolder]) }}"
                               class="mayhen_admin_webmail_rail_item {{ $selectedMailboxSlug === $mb->slug ? 'is-active' : '' }}"
                               title="{{ $mb->email }} — {{ $dotTitle }}">
                                <span class="mayhen_admin_webmail_dot {{ $dotClass }}"></span>
                                <span class="mayhen_admin_webmail_rail_label">{{ $mb->email }}</span>
                                @if ($mbUnread > 0)
                                    <span class="mayhen_admin_webmail_count">{{ number_format($mbUnread) }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="mayhen_admin_webmail_rail_title">Thư Mục</div>
                    <div class="mayhen_admin_webmail_rail_list">
                        <a href="{{ route('admin.intelligence.inbox', ['tab' => 'mail', 'mailbox' => $selectedMailboxSlug, 'folder' => 'inbox']) }}"
                           class="mayhen_admin_webmail_rail_item {{ $currentFolder === 'inbox' ? 'is-active' : '' }}">
                            <span class="mayhen_admin_webmail_rail_label">📥 Hộp thư đến</span>
                            @if (($mailCounts['inbox'] ?? 0) > 0)
                                <span class="mayhen_admin_webmail_count">{{ number_format($mailCounts['inbox']) }}</span>
                            @endif
                        </a>
                        <a href="{{ route('admin.intelligence.inbox', ['tab' => 'mail', 'mailbox' => $selectedMailboxSlug, 'folder' => 'unread']) }}"
                           class="mayhen_admin_webmail_rail_item {{ $currentFolder === 'unread' ? 'is-active' : '' }}">
                            <span class="mayhen_admin_webmail_rail_label">● Chưa đọc</span>
                            @if (($mailCounts['unread_total'] ?? 0) > 0)
                                <span class="mayhen_admin_webmail_count">{{ number_format($mailCounts['unread_total']) }}</span>
                            @endif
                        </a>
                        <a href="{{ route('admin.intelligence.inbox', ['tab' => 'mail', 'mailbox' => $selectedMailboxSlug, 'folder' => 'sent']) }}"
                           class="mayhen_admin_webmail_rail_item {{ $currentFolder === 'sent' ? 'is-active' : '' }}">
                            <span class="mayhen_admin_webmail_rail_label">📤 Đã gửi</span>
                            @if (($mailCounts['sent'] ?? 0) > 0)
                                <span class="mayhen_admin_webmail_count">{{ number_format($mailCounts['sent']) }}</span>
                            @endif
                        </a>
                        <a href="{{ route('admin.intelligence.inbox', ['tab' => 'mail', 'mailbox' => $selectedMailboxSlug, 'folder' => 'trash']) }}"
                           class="mayhen_admin_webmail_rail_item {{ $currentFolder === 'trash' ? 'is-active' : '' }}">
                            <span class="mayhen_admin_webmail_rail_label">🗑 Thùng rác</span>
                            @if (($mailCounts['trash'] ?? 0) > 0)
                                <span class="mayhen_admin_webmail_count">{{ number_format($mailCounts['trash']) }}</span>
                            @endif
                        </a>
                    </div>
                </div>
            </aside>

            {{-- Cột giữa: Danh sách email --}}
            <section class="mayhen_admin_webmail_list_col">
                <form method="GET" action="{{ route('admin.intelligence.inbox') }}" class="mayhen_admin_webmail_search_bar">
                    <input type="hidden" name="tab" value="mail">
                    <input type="hidden" name="mailbox" value="{{ $selectedMailboxSlug }}">
                    <input type="hidden" name="folder" value="{{ $currentFolder }}">
                    <input type="search"
                           name="q"
                           value="{{ $mailSearch }}"
                           class="mayhen_admin_webmail_search_input"
                           placeholder="Tìm theo người gửi, tiêu đề, nội dung...">
                </form>

                <div class="mayhen_admin_webmail_list_scroll">
                    @forelse ($mailMessages as $msg)
                        <button type="button"
                                class="mayhen_admin_webmail_row {{ ! $msg->is_read ? 'is-unread' : '' }}"
                                data-message-id="{{ $msg->id }}">
                            <div class="mayhen_admin_webmail_row_top">
                                <span class="mayhen_admin_webmail_sender">
                                    {{ $msg->direction === 'outbound' ? ('Tới: ' . implode(', ', $msg->to_emails ?? [])) : ($msg->from_name ?: $msg->from_email) }}
                                </span>
                                <span class="mayhen_admin_webmail_time">
                                    {{ $msg->received_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m H:i') }}
                                </span>
                            </div>
                            <div class="mayhen_admin_webmail_subject">{{ $msg->subject }}</div>
                            <div class="mayhen_admin_webmail_snippet">{{ $msg->snippet ?: '(Không có trích đoạn)' }}</div>
                            <div class="mayhen_admin_webmail_row_meta">
                                <span class="mayhen_admin_webmail_tag">{{ $msg->mailbox?->email }}</span>
                                @if (! empty($msg->attachments_json))
                                    <span class="mayhen_admin_webmail_tag">📎 {{ count($msg->attachments_json) }}</span>
                                @endif
                            </div>
                        </button>
                    @empty
                        <div class="mayhen_admin_webmail_reader_empty">
                            <div style="font-size: 2rem; margin-bottom: 8px;">📭</div>
                            <div style="font-weight: 600; color: #0F172A; margin-bottom: 4px;">Chưa có thư nào trong mục này</div>
                            <div style="font-size: 0.8rem;">
                                Bấm <strong>"Cấu Hình 3 Hộp Thư"</strong> để nhập mật khẩu cho <code>admin@</code>, <code>support@</code>, <code>no-reply@mayhen.vn</code> rồi bấm <strong>"Kéo Thư Mới (IMAP)"</strong>.
                            </div>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Cột phải: Khung đọc chi tiết & Trả lời nhanh --}}
            <section class="mayhen_admin_webmail_reader">
                <div id="webmailReaderEmpty" class="mayhen_admin_webmail_reader_empty">
                    <div style="font-size: 2.2rem; margin-bottom: 10px;">✉</div>
                    <div style="font-weight: 700; color: #0F172A; margin-bottom: 4px;">Chọn một email để xem nội dung</div>
                    <div style="font-size: 0.82rem;">Hỗ trợ đọc HTML an toàn, tải tệp đính kèm, trả lời nhanh và chuyển tiếp từ cả 3 hộp thư <strong>@mayhen.vn</strong>.</div>
                </div>

                <div id="webmailReaderContent" hidden style="display: flex; flex-direction: column; flex: 1; min-height: 0;">
                    <div class="mayhen_admin_webmail_reader_head">
                        <h2 id="wmSubject" class="mayhen_admin_webmail_reader_subject"></h2>
                        <div class="mayhen_admin_webmail_reader_meta">
                            <div>
                                <div><strong>Từ:</strong> <span id="wmFrom"></span></div>
                                <div><strong>Tới:</strong> <span id="wmTo"></span></div>
                            </div>
                            <div style="text-align: right;">
                                <div id="wmTime"></div>
                                <span id="wmMailboxBadge" class="mayhen_admin_webmail_tag"></span>
                            </div>
                        </div>
                        <div class="mayhen_admin_webmail_reader_toolbar">
                            <button type="button" id="wmReplyBtn" class="mayhen_admin_btn mayhen_admin_btn--primary">↩ Trả lời</button>
                            <button type="button" id="wmForwardBtn" class="mayhen_admin_btn mayhen_admin_btn--secondary">↪ Chuyển tiếp</button>
                            <button type="button" id="wmToggleReadBtn" class="mayhen_admin_btn mayhen_admin_btn--ghost">● Đã đọc / Chưa đọc</button>
                            <button type="button" id="wmDeleteBtn" class="mayhen_admin_btn mayhen_admin_btn--ghost">🗑 Xóa</button>
                        </div>
                    </div>

                    <div id="wmBody" class="mayhen_admin_webmail_reader_body"></div>
                    <div id="wmAttachments" class="mayhen_admin_webmail_attachments" hidden></div>

                    <form id="webmailQuickReplyForm" action="{{ route('admin.intelligence.mail.send') }}" method="POST" class="mayhen_admin_webmail_quick_reply">
                        @csrf
                        <input type="hidden" name="mailbox_id" id="qrMailboxId">
                        <input type="hidden" name="to" id="qrTo">
                        <input type="hidden" name="subject" id="qrSubject">
                        <input type="hidden" name="in_reply_to" id="qrInReplyTo">
                        <textarea name="body" required placeholder="Nhập nội dung trả lời nhanh..."></textarea>
                        <div class="mayhen_admin_webmail_quick_reply_foot">
                            <span id="qrTargetLabel" style="font-size: 0.76rem; color: #64748B;"></span>
                            <button type="submit" class="mayhen_admin_btn mayhen_admin_btn--primary">Gửi Phản Hồi ✈</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        {{-- Modal Soạn Thư Mới / Trả Lời / Chuyển Tiếp --}}
        <div id="webmailComposeModal" class="mayhen_admin_webmail_modal_backdrop">
            <div class="mayhen_admin_webmail_modal" role="dialog" aria-modal="true" aria-labelledby="composeModalTitle">
                <div class="mayhen_admin_webmail_modal_head">
                    <h3 id="composeModalTitle" class="mayhen_admin_webmail_modal_title">Soạn Thư Mới</h3>
                    <button type="button" class="mayhen_admin_webmail_modal_close" data-close-modal aria-label="Đóng">&times;</button>
                </div>
                <form id="webmailComposeForm" method="POST" action="{{ route('admin.intelligence.mail.send') }}" enctype="multipart/form-data" class="mayhen_admin_webmail_modal_body">
                    @csrf
                    <input type="hidden" name="in_reply_to" id="composeInReplyTo">

                    <div class="mayhen_admin_webmail_field">
                        <label for="composeMailboxId">Gửi từ hộp thư</label>
                        <select name="mailbox_id" id="composeMailboxId" required>
                            @foreach ($mailboxes as $mb)
                                <option value="{{ $mb->id }}" {{ $selectedMailbox && $selectedMailbox->id === $mb->id ? 'selected' : '' }}>
                                    {{ $mb->email }} — {{ $mb->label }}{{ $mb->is_no_reply ? ' (No-Reply)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mayhen_admin_webmail_field">
                        <label for="composeTo">Người nhận (To — nhiều email cách nhau bằng dấu phẩy)</label>
                        <input type="text" name="to" id="composeTo" required placeholder="khachhang@gmail.com">
                    </div>

                    <div class="mayhen_admin_webmail_form_grid">
                        <div class="mayhen_admin_webmail_field">
                            <label for="composeCc">CC (tùy chọn)</label>
                            <input type="text" name="cc" id="composeCc" placeholder="cc@domain.com">
                        </div>
                        <div class="mayhen_admin_webmail_field">
                            <label for="composeBcc">BCC (tùy chọn)</label>
                            <input type="text" name="bcc" id="composeBcc" placeholder="bcc@domain.com">
                        </div>
                    </div>

                    <div class="mayhen_admin_webmail_field">
                        <label for="composeSubject">Tiêu đề</label>
                        <input type="text" name="subject" id="composeSubject" required placeholder="Nhập tiêu đề email...">
                    </div>

                    <div class="mayhen_admin_webmail_field">
                        <label for="composeBody">Nội dung thư (tự động gắn chữ ký của hộp thư đã chọn)</label>
                        <textarea name="body" id="composeBody" rows="8" required placeholder="Nhập nội dung thư..."></textarea>
                    </div>

                    <div class="mayhen_admin_webmail_field">
                        <label for="composeAttachments">Tệp đính kèm (tối đa 10MB / tệp)</label>
                        <input type="file" name="attachments[]" id="composeAttachments" multiple>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 10px;">
                        <button type="button" class="mayhen_admin_btn mayhen_admin_btn--ghost" data-close-modal>Hủy</button>
                        <button type="submit" class="mayhen_admin_btn mayhen_admin_btn--primary">Gửi Email ✈</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Cấu Hình IMAP/SMTP 3 Hộp Thư --}}
        <div id="webmailSettingsModal" class="mayhen_admin_webmail_modal_backdrop">
            <div class="mayhen_admin_webmail_modal mayhen_admin_webmail_modal--wide" role="dialog" aria-modal="true" aria-labelledby="settingsModalTitle">
                <div class="mayhen_admin_webmail_modal_head">
                    <h3 id="settingsModalTitle" class="mayhen_admin_webmail_modal_title">Cấu Hình Kết Nối IMAP / SMTP Cho 3 Hộp Thư @mayhen.vn</h3>
                    <button type="button" class="mayhen_admin_webmail_modal_close" data-close-modal aria-label="Đóng">&times;</button>
                </div>
                <div class="mayhen_admin_webmail_modal_body">
                    <p style="font-size: 0.82rem; color: #475569; margin-top: 0;">
                        Hệ thống đã điền sẵn máy chủ từ Safe Config (mặc định <strong>imap.tino.vn:993 SSL</strong> &amp; <strong>smtp.tino.vn:587 TLS</strong>). Nhập mật khẩu từng hộp thư để kéo thư tự động mỗi 5 phút và gửi trực tiếp.
                    </p>

                    @foreach ($mailboxes as $mb)
                        <form method="POST" action="{{ route('admin.intelligence.mail.mailbox.update', $mb->id) }}" class="mayhen_admin_webmail_mailbox_card">
                            @csrf
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; flex-wrap: wrap;">
                                <div>
                                    <strong style="color: #0F172A;">{{ $mb->email }}</strong>
                                    <span class="mayhen_admin_webmail_tag">{{ $mb->label }}</span>
                                    @if ($mb->hasPasswordConfigured())
                                        <span class="mayhen_admin_webmail_tag" style="background: #DCFCE7; color: #166534;">Đã có mật khẩu</span>
                                    @else
                                        <span class="mayhen_admin_webmail_tag" style="background: #FEF3C7; color: #92400E;">Chưa có mật khẩu</span>
                                    @endif
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span data-mailbox-test-result style="font-size: 0.76rem; font-weight: 600;"></span>
                                    <button type="button"
                                            class="mayhen_admin_btn mayhen_admin_btn--ghost"
                                            data-test-mailbox-url="{{ route('admin.intelligence.mail.mailbox.test', $mb->id) }}">
                                        Kiểm tra IMAP
                                    </button>
                                </div>
                            </div>

                            <div class="mayhen_admin_webmail_form_grid">
                                <div class="mayhen_admin_webmail_field">
                                    <label>Tài khoản đăng nhập (Username)</label>
                                    <input type="text" name="username" value="{{ $mb->username ?: $mb->email }}" required>
                                </div>
                                <div class="mayhen_admin_webmail_field">
                                    <label>Mật khẩu hộp thư (để trống để giữ nguyên)</label>
                                    <input type="password" name="password" placeholder="{{ $mb->hasPasswordConfigured() ? '•••••••• (Đang giữ mật khẩu cũ)' : 'Nhập mật khẩu hộp thư...' }}" autocomplete="new-password">
                                </div>
                                <div class="mayhen_admin_webmail_field">
                                    <label>IMAP Host / Port / Mã hóa</label>
                                    <div style="display: grid; grid-template-columns: 1fr 80px 84px; gap: 6px;">
                                        <input type="text" name="imap_host" value="{{ $mb->imap_host }}" required>
                                        <input type="number" name="imap_port" value="{{ $mb->imap_port ?: 993 }}" required>
                                        <select name="imap_encryption">
                                            <option value="ssl" {{ $mb->imap_encryption === 'ssl' ? 'selected' : '' }}>SSL</option>
                                            <option value="tls" {{ $mb->imap_encryption === 'tls' ? 'selected' : '' }}>TLS</option>
                                            <option value="none" {{ $mb->imap_encryption === 'none' ? 'selected' : '' }}>None</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mayhen_admin_webmail_field">
                                    <label>SMTP Host / Port / Mã hóa</label>
                                    <div style="display: grid; grid-template-columns: 1fr 80px 84px; gap: 6px;">
                                        <input type="text" name="smtp_host" value="{{ $mb->smtp_host }}" required>
                                        <input type="number" name="smtp_port" value="{{ $mb->smtp_port ?: 587 }}" required>
                                        <select name="smtp_encryption">
                                            <option value="tls" {{ $mb->smtp_encryption === 'tls' ? 'selected' : '' }}>TLS</option>
                                            <option value="ssl" {{ $mb->smtp_encryption === 'ssl' ? 'selected' : '' }}>SSL</option>
                                            <option value="none" {{ $mb->smtp_encryption === 'none' ? 'selected' : '' }}>None</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="mayhen_admin_webmail_form_grid">
                                <div class="mayhen_admin_webmail_field">
                                    <label>Tên hiển thị người gửi</label>
                                    <input type="text" name="display_name" value="{{ $mb->display_name }}">
                                </div>
                                <div class="mayhen_admin_webmail_field">
                                    <label>Trạng thái đồng bộ tự động</label>
                                    <select name="is_active">
                                        <option value="1" {{ $mb->is_active ? 'selected' : '' }}>Bật tự động kéo thư</option>
                                        <option value="0" {{ ! $mb->is_active ? 'selected' : '' }}>Tạm dừng</option>
                                    </select>
                                </div>
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                                <span style="font-size: 0.74rem; color: #64748B;">
                                    @if ($mb->last_synced_at)
                                        Đồng bộ gần nhất: {{ $mb->last_synced_at->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }} ({{ $mb->last_sync_status }})
                                    @else
                                        Chưa đồng bộ lần nào
                                    @endif
                                </span>
                                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn--primary">Lưu Hộp Thư</button>
                            </div>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>

        <script type="application/json" id="mayhenAdminWebmailConfig">{!! json_encode([
            'syncUrl' => route('admin.intelligence.mail.sync'),
            'messageUrlTemplate' => route('admin.intelligence.mail.message.show', ['id' => '__ID__']),
            'toggleReadUrlTemplate' => route('admin.intelligence.mail.message.toggle_read', ['id' => '__ID__']),
            'deleteUrlTemplate' => route('admin.intelligence.mail.message.destroy', ['id' => '__ID__']),
            'activeMailboxId' => $selectedMailbox?->id,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @else
        {{-- Tab Tác Vụ Vận Hành (P0/P1/P2) --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
            <div class="mayhen_admin_card" style="margin-bottom: 0; padding: 18px 20px;">
                <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-bottom: 6px;">
                    Tổng Việc Cần Giải Quyết
                </div>
                <div style="font-size: 1.6rem; font-weight: 700; color: var(--mh-admin-charcoal);">
                    {{ number_format($kpis['total'], 0, ',', '.') }}
                </div>
                <div style="font-size: 0.75rem; color: #7A756E; margin-top: 4px;">Được tổng hợp từ toàn bộ phân hệ</div>
            </div>

            <div class="mayhen_admin_card" style="margin-bottom: 0; padding: 18px 20px; border-left: 4px solid #C0392B;">
                <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-bottom: 6px;">
                    P0 — Cực Kỳ Khẩn Cấp
                </div>
                <div style="font-size: 1.6rem; font-weight: 700; color: #C0392B;">
                    {{ number_format($kpis['p0'], 0, ',', '.') }}
                </div>
                <div style="font-size: 0.75rem; color: #C0392B; margin-top: 4px; font-weight: 600;">Đơn hàng chờ thanh toán</div>
            </div>

            <div class="mayhen_admin_card" style="margin-bottom: 0; padding: 18px 20px; border-left: 4px solid #E67E22;">
                <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-bottom: 6px;">
                    P1 — Mức Độ Cao
                </div>
                <div style="font-size: 1.6rem; font-weight: 700; color: #E67E22;">
                    {{ number_format($kpis['p1'], 0, ',', '.') }}
                </div>
                <div style="font-size: 0.75rem; color: #E67E22; margin-top: 4px; font-weight: 600;">Ticket khẩn, Radar rủi ro, Lời chúc</div>
            </div>

            <div class="mayhen_admin_card" style="margin-bottom: 0; padding: 18px 20px; border-left: 4px solid #2980B9;">
                <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-bottom: 6px;">
                    P2 — Bình Thường
                </div>
                <div style="font-size: 1.6rem; font-weight: 700; color: #2980B9;">
                    {{ number_format($kpis['p2'], 0, ',', '.') }}
                </div>
                <div style="font-size: 0.75rem; color: #2980B9; margin-top: 4px; font-weight: 600;">Tác vụ nền, kiểm tra định kỳ</div>
            </div>
        </div>

        <div style="display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap;">
            <a href="{{ route('admin.intelligence.inbox', ['tab' => 'tasks']) }}"
               class="mayhen_admin_btn {{ $currentPriority === 'all' ? 'mayhen_admin_btn--primary' : 'mayhen_admin_btn--ghost' }}"
               style="padding: 8px 16px; font-size: 0.85rem;">
                Tất cả ({{ $kpis['total'] }})
            </a>
            <a href="{{ route('admin.intelligence.inbox', ['tab' => 'tasks', 'priority' => 'p0']) }}"
               class="mayhen_admin_btn {{ $currentPriority === 'p0' ? 'mayhen_admin_btn--primary' : 'mayhen_admin_btn--ghost' }}"
               style="padding: 8px 16px; font-size: 0.85rem; color: {{ $currentPriority === 'p0' ? '#fff' : '#C0392B' }};">
                🔴 P0 — Khẩn ({{ $kpis['p0'] }})
            </a>
            <a href="{{ route('admin.intelligence.inbox', ['tab' => 'tasks', 'priority' => 'p1']) }}"
               class="mayhen_admin_btn {{ $currentPriority === 'p1' ? 'mayhen_admin_btn--primary' : 'mayhen_admin_btn--ghost' }}"
               style="padding: 8px 16px; font-size: 0.85rem; color: {{ $currentPriority === 'p1' ? '#fff' : '#E67E22' }};">
                🟠 P1 — Cao ({{ $kpis['p1'] }})
            </a>
            <a href="{{ route('admin.intelligence.inbox', ['tab' => 'tasks', 'priority' => 'p2']) }}"
               class="mayhen_admin_btn {{ $currentPriority === 'p2' ? 'mayhen_admin_btn--primary' : 'mayhen_admin_btn--ghost' }}"
               style="padding: 8px 16px; font-size: 0.85rem; color: {{ $currentPriority === 'p2' ? '#fff' : '#2980B9' }};">
                🔵 P2 — Thường ({{ $kpis['p2'] }})
            </a>
        </div>

        @if($actions->isEmpty())
            <div class="mayhen_admin_card" style="padding: 56px 20px; text-align: center; color: var(--mh-admin-muted);">
                <div style="font-size: 2.5rem; margin-bottom: 12px;">☕</div>
                <div style="font-weight: 700; font-size: 1.1rem; color: var(--mh-admin-charcoal);">Hộp thư tác vụ trống! Mọi việc đã hoàn tất</div>
                <div style="font-size: 0.875rem; margin-top: 6px;">Không có vấn đề P0, P1 hay P2 nào tồn đọng trong hệ thống lúc này.</div>
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: 12px;">
                @foreach($actions as $action)
                    @php
                        $borderLeftColor = match($action['priority']) {
                            'p0' => '#C0392B',
                            'p1' => '#E67E22',
                            'p2' => '#2980B9',
                            default => '#7A756E',
                        };
                        $badgeClass = match($action['priority']) {
                            'p0' => 'mayhen_admin_badge--danger',
                            'p1' => 'mayhen_admin_badge--warning',
                            'p2' => 'mayhen_admin_badge--info',
                            default => 'mayhen_admin_badge--neutral',
                        };
                    @endphp
                    <div class="mayhen_admin_card" style="margin-bottom: 0; padding: 16px 20px; border-left: 4px solid {{ $borderLeftColor }}; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
                        <div style="flex: 1; min-width: 280px;">
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                <span class="mayhen_admin_badge {{ $badgeClass }}">{{ $action['priority_label'] }}</span>
                                <span style="font-size: 0.75rem; color: var(--mh-admin-muted); font-weight: 600; text-transform: uppercase;">{{ $action['category'] }}</span>
                                <span style="font-size: 0.75rem; color: #999;">&bull; {{ $action['created_at']->diffForHumans() }}</span>
                            </div>
                            <div style="font-weight: 700; font-size: 0.95rem; color: var(--mh-admin-charcoal); margin-bottom: 4px;">
                                {{ $action['title'] }}
                            </div>
                            <div style="font-size: 0.85rem; color: #666; line-height: 1.5;">
                                {{ $action['description'] }}
                            </div>
                        </div>

                        <div>
                            <a href="{{ $action['action_url'] }}"
                               class="mayhen_admin_btn {{ $action['priority'] === 'p0' ? 'mayhen_admin_btn--primary' : 'mayhen_admin_btn--secondary' }}"
                               style="padding: 8px 18px; font-size: 0.85rem; white-space: nowrap;">
                                {{ $action['action_label'] }} &rarr;
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/admin/js/pages/webmail.js') }}"></script>
@endpush
