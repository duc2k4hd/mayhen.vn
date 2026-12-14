<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\EventInvitation;
use App\Models\EventInvitationResponse;
use App\Rules\NoProfanity;
use App\Services\EventCategorySeoProfileService;
use App\Services\EventInvitationService;
use App\Services\PlanAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EventInvitationController extends Controller
{
    public function __construct(
        protected EventInvitationService $eventService,
        protected EventCategorySeoProfileService $categorySeoProfileService,
        protected PlanAccessService $planAccess
    ) {}

    /**
     * Trang Chủ Thiệp Sự Kiện, Lễ Hội & Thiệp Chúc Mừng (/thiep-su-kien) — Chuẩn SEO Google.
     */
    public function index(Request $request): View
    {
        $categories = $this->eventService->getCategories();
        $selectedCategorySlug = $request->query('category');
        $filters = [
            'mode' => $request->query('mode'),
            'envelope_color' => $request->query('envelope_color'),
            'card_border' => $request->query('card_border'),
            'q' => $request->query('q'),
        ];

        $templates = $this->eventService->getTemplatesByCategory(
            is_string($selectedCategorySlug) ? $selectedCategorySlug : null,
            $filters
        );

        $palettes = $this->eventService->getPalettes();
        $envelopeColors = $this->eventService->getEnvelopeColors();
        $envelopeLiners = $this->eventService->getEnvelopeLiners();
        $cardBorders = $this->eventService->getCardBorders();

        $user = $request->user();
        $eventQuota = $this->planAccess->getEventInvitationQuotaSummary($user);
        $hasProPlan = $eventQuota['plan_slug'] === 'pro';
        $currentPlanLabel = $eventQuota['plan_label'];

        return view('client.pages.events.index', compact(
            'categories',
            'templates',
            'palettes',
            'envelopeColors',
            'envelopeLiners',
            'cardBorders',
            'selectedCategorySlug',
            'filters',
            'hasProPlan',
            'currentPlanLabel',
            'eventQuota'
        ));
    }

    /**
     * Trang Danh Mục SEO Chuyên Sâu Theo Dịp (/thiep-su-kien/{categorySlug}).
     */
    public function category(Request $request, string $categorySlug): View
    {
        $category = $this->eventService->getCategory($categorySlug);
        if (! $category) {
            abort(404);
        }

        $categories = $this->eventService->getCategories();
        $filters = [
            'mode' => $request->query('mode'),
            'envelope_color' => $request->query('envelope_color'),
            'card_border' => $request->query('card_border'),
            'q' => $request->query('q'),
        ];
        $templates = $this->eventService->getTemplatesByCategory($categorySlug, $filters);
        $totalCategoryTemplatesCount = count($this->eventService->getTemplatesByCategory($categorySlug));
        $seoProfile = $this->categorySeoProfileService->getProfile($categorySlug);
        $relatedCategories = [];
        foreach (($seoProfile['related_slugs'] ?? []) as $relatedSlug) {
            if (isset($categories[$relatedSlug])) {
                $relatedCategories[] = $categories[$relatedSlug];
            }
        }

        $palettes = $this->eventService->getPalettes();
        $envelopeColors = $this->eventService->getEnvelopeColors();
        $envelopeLiners = $this->eventService->getEnvelopeLiners();
        $cardBorders = $this->eventService->getCardBorders();

        $user = $request->user();
        $eventQuota = $this->planAccess->getEventInvitationQuotaSummary($user);
        $hasProPlan = $eventQuota['plan_slug'] === 'pro';
        $currentPlanLabel = $eventQuota['plan_label'];
        $eventPricingRules = PlanAccessService::EVENT_INVITATION_RULES;
        $isFilteredRequest = ! empty($filters['q']) || ! empty($filters['mode']) || ! empty($filters['envelope_color']) || ! empty($filters['card_border']);

        return view('client.pages.events.category', compact(
            'category',
            'categories',
            'templates',
            'totalCategoryTemplatesCount',
            'seoProfile',
            'relatedCategories',
            'palettes',
            'envelopeColors',
            'envelopeLiners',
            'cardBorders',
            'filters',
            'hasProPlan',
            'currentPlanLabel',
            'eventQuota',
            'eventPricingRules',
            'isFilteredRequest'
        ));
    }

    /**
     * Trang Xem Thử Mẫu Thiệp Sự Kiện & Phong Bì 3D (/thiep-su-kien/xem-thu/{templateSlug}).
     */
    public function preview(Request $request, string $templateSlug): View
    {
        $template = $this->eventService->getTemplate($templateSlug);
        if (! $template) {
            abort(404);
        }

        $category = $this->eventService->getCategory($template['category_slug']);
        $palettes = $this->eventService->getPalettes();
        $envelopeColors = $this->eventService->getEnvelopeColors();
        $envelopeLiners = $this->eventService->getEnvelopeLiners();
        $cardBorders = $this->eventService->getCardBorders();
        $backdrops = $this->eventService->getBackdrops();
        $artworkMotifs = $this->eventService->getArtworkMotifs();

        $requestedPalette = (string) $request->query('palette', $template['default_palette']);
        $activePalette = $palettes[$requestedPalette] ?? $palettes[$template['default_palette']];

        $defaults = $template['defaults'];
        $demoInvitation = new EventInvitation([
            'template_slug' => $template['slug'],
            'category_slug' => $template['category_slug'],
            'slug' => 'demo-'.$template['slug'],
            'title' => $defaults['title'],
            'event_badge' => $defaults['event_badge'],
            'host_name' => $defaults['host_name'],
            'sub_host_name' => $defaults['sub_host_name'],
            'invitation_message' => $defaults['invitation_message'],
            'event_date' => $defaults['event_date'],
            'welcome_time' => $defaults['welcome_time'],
            'party_time' => $defaults['party_time'],
            'lunar_note' => $defaults['lunar_note'],
            'venue_name' => $defaults['venue_name'],
            'venue_address' => $defaults['venue_address'],
            'map_url' => $defaults['map_url'],
            'dresscode_note' => $defaults['dresscode_note'],
            'color_palette' => $activePalette['id'],
            'enable_rsvp' => $defaults['enable_rsvp'],
            'enable_gift_qr' => $defaults['enable_gift_qr'],
            'bank_name' => $defaults['bank_name'],
            'bank_account_number' => $defaults['bank_account_number'],
            'bank_account_holder' => $defaults['bank_account_holder'],
            'gift_note' => $defaults['gift_note'],
            'custom_data' => [
                'schedule_items' => $defaults['schedule_items'],
                'envelope_color' => $defaults['envelope_color'],
                'envelope_liner' => $defaults['envelope_liner'],
                'card_border' => $defaults['card_border'],
                'artwork_motif' => $defaults['artwork_motif'],
                'backdrop' => $defaults['backdrop'],
                'font_style' => $defaults['font_style'],
                'show_datetime_venue' => $defaults['show_datetime_venue'],
                'rsvp_question' => $defaults['rsvp_question'],
                'custom_photo_data' => '',
            ],
            'status' => 'draft',
        ]);

        $isDemoPreview = true;
        $isEmbed = $request->boolean('embed');
        $guestName = trim((string) $request->query('guest', 'Quý khách & Gia đình'));
        $responses = collect();

        return view('client.pages.events.card', compact(
            'template',
            'category',
            'palettes',
            'envelopeColors',
            'envelopeLiners',
            'cardBorders',
            'backdrops',
            'activePalette',
            'demoInvitation',
            'isDemoPreview',
            'isEmbed',
            'guestName',
            'responses'
        ));
    }

    /**
     * Studio Tạo Thử & Chỉnh Sửa Nâng Cao 5 Tab (/thiep-su-kien/tao-thu/{templateSlug}).
     * Mở 100% cho mọi khách truy cập vào test miễn phí; khi bấm Xuất Bản sẽ kiểm tra Gói Pro.
     */
    public function studio(Request $request, string $templateSlug): View
    {
        $template = $this->eventService->getTemplate($templateSlug);
        if (! $template) {
            abort(404);
        }

        $category = $this->eventService->getCategory($template['category_slug']);
        $categories = $this->eventService->getCategories();
        $allTemplates = $this->eventService->getTemplates();
        $palettes = $this->eventService->getPalettes();
        $envelopeColors = $this->eventService->getEnvelopeColors();
        $envelopeLiners = $this->eventService->getEnvelopeLiners();
        $cardBorders = $this->eventService->getCardBorders();
        $backdrops = $this->eventService->getBackdrops();
        $artworkMotifs = $this->eventService->getArtworkMotifs();

        $draft = null;
        $draftId = (int) $request->query('draft', 0);
        $claimToken = trim((string) $request->query('claim', ''));
        $user = $request->user();
        if ($draftId > 0) {
            $candidate = EventInvitation::find($draftId);
            if ($candidate) {
                $isClaimableAnonymous = $user !== null
                    && ! $this->planAccess->isGuestUser($user)
                    && $candidate->user_id === null
                    && $claimToken !== ''
                    && $this->verifyDraftClaimToken($candidate, $claimToken);

                if ($isClaimableAnonymous) {
                    $candidate->forceFill(['user_id' => $user->id])->save();
                    $this->rememberOwnedEventDraft($request, $candidate->id);
                    $draft = $candidate;
                } elseif ($this->canManageDraft($request, $candidate)) {
                    if ($user !== null && ! $this->planAccess->isGuestUser($user) && $candidate->user_id === null) {
                        $candidate->forceFill(['user_id' => $user->id])->save();
                    }
                    $draft = $candidate;
                }
            }
        }

        $defaults = $template['defaults'];
        $draftCustom = is_array($draft?->custom_data) ? $draft->custom_data : [];

        $state = [
            'id' => $draft?->id,
            'slug' => $draft?->slug,
            'status' => $draft?->status ?? 'draft',
            'template_slug' => $template['slug'],
            'category_slug' => $template['category_slug'],
            'title' => $draft?->title ?? $defaults['title'],
            'event_badge' => $draft?->event_badge ?? $defaults['event_badge'],
            'host_name' => $draft?->host_name ?? $defaults['host_name'],
            'sub_host_name' => $draft?->sub_host_name ?? $defaults['sub_host_name'],
            'invitation_message' => $draft?->invitation_message ?? $defaults['invitation_message'],
            'event_date' => $draft?->event_date ? $draft->event_date->format('Y-m-d') : $defaults['event_date'],
            'welcome_time' => $draft?->welcome_time ?? $defaults['welcome_time'],
            'party_time' => $draft?->party_time ?? $defaults['party_time'],
            'lunar_note' => $draft?->lunar_note ?? $defaults['lunar_note'],
            'venue_name' => $draft?->venue_name ?? $defaults['venue_name'],
            'venue_address' => $draft?->venue_address ?? $defaults['venue_address'],
            'map_url' => $draft?->map_url ?? $defaults['map_url'],
            'dresscode_note' => $draft?->dresscode_note ?? $defaults['dresscode_note'],
            'color_palette' => $draft?->color_palette ?? $template['default_palette'],
            'enable_rsvp' => $draft ? (bool) $draft->enable_rsvp : (bool) $defaults['enable_rsvp'],
            'enable_gift_qr' => $draft ? (bool) $draft->enable_gift_qr : (bool) $defaults['enable_gift_qr'],
            'bank_name' => $draft?->bank_name ?? $defaults['bank_name'],
            'bank_account_number' => $draft?->bank_account_number ?? $defaults['bank_account_number'],
            'bank_account_holder' => $draft?->bank_account_holder ?? $defaults['bank_account_holder'],
            'gift_note' => $draft?->gift_note ?? $defaults['gift_note'],
            'schedule_items' => $draftCustom['schedule_items'] ?? $defaults['schedule_items'],
            'envelope_color' => $draftCustom['envelope_color'] ?? $defaults['envelope_color'],
            'envelope_liner' => $draftCustom['envelope_liner'] ?? $defaults['envelope_liner'],
            'card_border' => $draftCustom['card_border'] ?? $defaults['card_border'],
            'artwork_motif' => $draftCustom['artwork_motif'] ?? $defaults['artwork_motif'],
            'backdrop' => $draftCustom['backdrop'] ?? $defaults['backdrop'],
            'font_style' => $draftCustom['font_style'] ?? $defaults['font_style'],
            'show_datetime_venue' => array_key_exists('show_datetime_venue', $draftCustom) ? (bool) $draftCustom['show_datetime_venue'] : (bool) $defaults['show_datetime_venue'],
            'rsvp_question' => $draftCustom['rsvp_question'] ?? $defaults['rsvp_question'],
            'custom_photo_data' => $draftCustom['custom_photo_data'] ?? '',
        ];

        $eventQuota = $this->planAccess->getEventInvitationQuotaSummary($user);
        $hasProPlan = $eventQuota['plan_slug'] === 'pro';
        $currentPlanLabel = $eventQuota['plan_label'];
        $returnedIntent = trim((string) $request->query('intent', ''));

        return view('client.pages.events.studio', compact(
            'template',
            'category',
            'categories',
            'allTemplates',
            'palettes',
            'envelopeColors',
            'envelopeLiners',
            'cardBorders',
            'backdrops',
            'artworkMotifs',
            'state',
            'draft',
            'hasProPlan',
            'currentPlanLabel',
            'eventQuota',
            'returnedIntent'
        ));
    }

    /**
     * Lưu bản nháp Thiệp Sự Kiện.
     * - Nếu chưa đăng nhập: lưu tạm an toàn vào DB + session, trả về login_url chứa redirect quay lại đúng bản nháp (không mất dữ liệu).
     * - Nếu đã đăng nhập: lưu trực tiếp vào tài khoản và trả về hạn mức hiện tại.
     */
    public function saveDraft(Request $request): JsonResponse
    {
        $validated = $this->validateEventPayload($request);

        $existing = null;
        if (! empty($validated['draft_id'])) {
            $candidate = EventInvitation::find((int) $validated['draft_id']);
            if ($candidate && $this->canManageDraft($request, $candidate)) {
                $existing = $candidate;
            }
        }

        $user = $request->user();
        $invitation = $this->eventService->saveDraft($user, $validated, $existing);
        $this->rememberOwnedEventDraft($request, $invitation->id);

        if (! $user) {
            $studioDraftUrl = $this->buildDraftReturnUrl($invitation, 'save');

            return response()->json([
                'success' => true,
                'requires_login' => true,
                'draft_id' => $invitation->id,
                'slug' => $invitation->slug,
                'status' => $invitation->status,
                'draft_url' => $studioDraftUrl,
                'login_url' => route('login', ['redirect' => $studioDraftUrl]),
                'register_url' => route('register', ['redirect' => $studioDraftUrl]),
                'message' => 'Bản thiết kế đã được lưu tạm an toàn! Đăng nhập để gắn thiệp vào tài khoản và tự động quay lại đúng màn hình này với đầy đủ dữ liệu.',
            ]);
        }

        return response()->json([
            'success' => true,
            'requires_login' => false,
            'draft_id' => $invitation->id,
            'slug' => $invitation->slug,
            'status' => $invitation->status,
            'quota' => $this->planAccess->getEventInvitationQuotaSummary($user),
            'message' => 'Đã lưu bản nháp thiệp sự kiện vào tài khoản thành công!',
        ]);
    }

    /**
     * Xuất bản chính thức Thiệp Sự Kiện -> /loi-moi/{slug}.
     * Luật hạn mức chuẩn:
     * - Chưa đăng nhập / Free: chỉ tạo thử, không xuất được link (trả login_url quay lại đúng bản nháp).
     * - Premium: tối đa 1 thiệp sự kiện.
     * - Plus (còn hạn): tối đa 10 thiệp sự kiện.
     * - Pro (còn hạn): không giới hạn tổng, tối đa 5 thiệp/ngày.
     */
    public function publish(Request $request): JsonResponse
    {
        $validated = $this->validateEventPayload($request);

        $existing = null;
        if (! empty($validated['draft_id'])) {
            $candidate = EventInvitation::find((int) $validated['draft_id']);
            if ($candidate && $this->canManageDraft($request, $candidate)) {
                $existing = $candidate;
            }
        }

        $user = $request->user();
        $invitation = $this->eventService->saveDraft($user, $validated, $existing);
        $this->rememberOwnedEventDraft($request, $invitation->id);

        if (! $user) {
            $studioDraftUrl = $this->buildDraftReturnUrl($invitation, 'publish');

            return response()->json([
                'success' => false,
                'code' => 'UNAUTHENTICATED',
                'draft_id' => $invitation->id,
                'draft_url' => $studioDraftUrl,
                'message' => 'Bản thiết kế thiệp của bạn đã được lưu tạm an toàn! Vui lòng đăng nhập để xuất bản lấy đường dẫn gửi khách mời (sau khi đăng nhập hệ thống sẽ tự quay lại đúng thiệp này với đầy đủ dữ liệu).',
                'login_url' => route('login', ['redirect' => $studioDraftUrl]),
                'register_url' => route('register', ['redirect' => $studioDraftUrl]),
            ], 401);
        }

        $result = $this->eventService->publishForUser($user, $invitation, $this->planAccess);

        if (! $result['success']) {
            $upgradePlan = $result['upgrade_plan'];

            return response()->json([
                'success' => false,
                'code' => $result['code'],
                'draft_id' => $invitation->id,
                'current_plan' => $result['quota']['plan_label'] ?? '',
                'quota' => $result['quota'],
                'message' => $result['message'],
                'upgrade_plan' => $upgradePlan,
                'upgrade_url' => $upgradePlan ? route('checkout.show', $upgradePlan) : null,
                'pricing_url' => route('pricing'),
            ], $result['status_code']);
        }

        $published = $result['invitation'];

        return response()->json([
            'success' => true,
            'draft_id' => $published->id,
            'slug' => $published->slug,
            'status' => $published->status,
            'is_update_existing' => $result['is_update_existing'],
            'quota' => $result['quota'],
            'public_url' => route('event_invitations.public_show', $published->slug),
            'message' => $result['message'],
        ]);
    }

    /**
     * Hiển thị Thiệp Sự Kiện Công Khai Dành Cho Khách Mời (/loi-moi/{slug}).
     */
    public function publicShow(Request $request, string $slug): View
    {
        $demoInvitation = EventInvitation::where('slug', $slug)->firstOrFail();

        if (! $demoInvitation->isPublished()) {
            $user = Auth::user();
            $isOwnerOrAdmin = ($user && ($user->isAdmin() || $demoInvitation->user_id === $user->id))
                || $this->canManageDraft($request, $demoInvitation);

            if (! $isOwnerOrAdmin || ! $this->planAccess->canPublishEventInvitation($demoInvitation->user ?? $user)) {
                abort(404);
            }
        }

        $sessionKey = 'viewed_event_inv_'.$demoInvitation->id;
        if (! $request->session()->has($sessionKey)) {
            $demoInvitation->increment('view_count');
            $request->session()->put($sessionKey, true);
        }

        $template = $this->eventService->getTemplate($demoInvitation->template_slug)
            ?? $this->eventService->getTemplate('day-thang-hoang-gia-nhi');
        $category = $this->eventService->getCategory($demoInvitation->category_slug);
        $palettes = $this->eventService->getPalettes();
        $envelopeColors = $this->eventService->getEnvelopeColors();
        $envelopeLiners = $this->eventService->getEnvelopeLiners();
        $cardBorders = $this->eventService->getCardBorders();
        $backdrops = $this->eventService->getBackdrops();
        $artworkMotifs = $this->eventService->getArtworkMotifs();
        $activePalette = $palettes[$demoInvitation->color_palette] ?? $palettes[$template['default_palette']];

        $isDemoPreview = false;
        $isEmbed = $request->boolean('embed');
        $guestName = trim((string) $request->query('guest', 'Quý khách & Gia đình'));
        $responses = $demoInvitation->responses()->latest('id')->take(30)->get();

        return view('client.pages.events.card', compact(
            'template',
            'category',
            'palettes',
            'envelopeColors',
            'envelopeLiners',
            'cardBorders',
            'backdrops',
            'activePalette',
            'demoInvitation',
            'isDemoPreview',
            'isEmbed',
            'guestName',
            'responses'
        ));
    }

    /**
     * Khách mời gửi Xác nhận tham dự (RSVP) & Lời chúc trên trang /loi-moi/{slug}.
     */
    public function submitRsvp(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $invitation = EventInvitation::published()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'guest_name' => ['required', 'string', 'max:120', new NoProfanity],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'attendance_status' => ['required', 'in:attending,declined,maybe'],
            'guests_count' => ['nullable', 'integer', 'min:1', 'max:20'],
            'children_count' => ['nullable', 'integer', 'min:0', 'max:20'],
            'custom_answer' => ['nullable', 'string', 'max:250', new NoProfanity],
            'wish_message' => ['nullable', 'string', 'max:800', new NoProfanity],
        ]);

        $wishText = isset($validated['wish_message']) ? trim((string) $validated['wish_message']) : '';
        $customAnswer = isset($validated['custom_answer']) ? trim((string) $validated['custom_answer']) : '';
        if ($customAnswer !== '') {
            $wishText = $wishText !== '' ? ($wishText.' (Ghi chú: '.$customAnswer.')') : ('Ghi chú: '.$customAnswer);
        }

        $response = EventInvitationResponse::create([
            'event_invitation_id' => $invitation->id,
            'guest_name' => trim($validated['guest_name']),
            'guest_phone' => isset($validated['guest_phone']) ? trim((string) $validated['guest_phone']) : null,
            'attendance_status' => $validated['attendance_status'],
            'guests_count' => $validated['attendance_status'] === 'declined' ? 0 : (int) ($validated['guests_count'] ?? 1),
            'children_count' => $validated['attendance_status'] === 'declined' ? 0 : (int) ($validated['children_count'] ?? 0),
            'wish_message' => $wishText ?: null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Cảm ơn bạn đã gửi xác nhận tham dự và lời chúc tốt đẹp!',
                'response' => [
                    'guest_name' => $response->guest_name,
                    'attendance_status' => $response->attendance_status,
                    'guests_count' => $response->guests_count,
                    'children_count' => $response->children_count,
                    'wish_message' => $response->wish_message,
                ],
            ]);
        }

        return back()->with('success', 'Cảm ơn bạn đã gửi xác nhận tham dự và lời chúc tốt đẹp!');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateEventPayload(Request $request): array
    {
        return $request->validate([
            'draft_id' => ['nullable', 'integer'],
            'template_slug' => ['required', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:255', new NoProfanity],
            'event_badge' => ['nullable', 'string', 'max:120', new NoProfanity],
            'host_name' => ['required', 'string', 'max:150', new NoProfanity],
            'sub_host_name' => ['nullable', 'string', 'max:150', new NoProfanity],
            'invitation_message' => ['nullable', 'string', 'max:1500', new NoProfanity],
            'event_date' => ['nullable', 'date'],
            'welcome_time' => ['nullable', 'string', 'max:20'],
            'party_time' => ['nullable', 'string', 'max:20'],
            'lunar_note' => ['nullable', 'string', 'max:180', new NoProfanity],
            'venue_name' => ['nullable', 'string', 'max:180', new NoProfanity],
            'venue_address' => ['nullable', 'string', 'max:255', new NoProfanity],
            'map_url' => ['nullable', 'url:http,https', 'max:500'],
            'dresscode_note' => ['nullable', 'string', 'max:180', new NoProfanity],
            'color_palette' => ['nullable', 'string', 'max:50'],
            'envelope_color' => ['nullable', 'string', 'max:50'],
            'envelope_liner' => ['nullable', 'string', 'max:50'],
            'card_border' => ['nullable', 'string', 'max:50'],
            'artwork_motif' => ['nullable', 'string', 'max:60'],
            'backdrop' => ['nullable', 'string', 'max:50'],
            'font_style' => ['nullable', 'string', 'max:30'],
            'show_datetime_venue' => ['nullable', 'boolean'],
            'enable_rsvp' => ['nullable', 'boolean'],
            'enable_gift_qr' => ['nullable', 'boolean'],
            'rsvp_question' => ['nullable', 'string', 'max:255', new NoProfanity],
            'custom_photo_data' => ['nullable', 'string', 'max:700000', 'regex:/^data:image\/(jpeg|jpg|png|webp);base64,[A-Za-z0-9+\/=\r\n]+$/'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'bank_account_holder' => ['nullable', 'string', 'max:120'],
            'gift_note' => ['nullable', 'string', 'max:255', new NoProfanity],
            'schedule_items' => ['nullable', 'array', 'max:5'],
            'schedule_items.*.time' => ['nullable', 'string', 'max:30'],
            'schedule_items.*.title' => ['nullable', 'string', 'max:180', new NoProfanity],
        ]);
    }

    protected function rememberOwnedEventDraft(Request $request, int $id): void
    {
        $owned = (array) $request->session()->get('owned_event_invitation_ids', []);
        if (! in_array($id, $owned, true)) {
            $owned[] = $id;
            $request->session()->put('owned_event_invitation_ids', $owned);
        }
    }

    protected function buildDraftReturnUrl(EventInvitation $invitation, string $intent = 'save'): string
    {
        return route('event_invitations.studio', [
            'templateSlug' => $invitation->template_slug,
            'draft' => $invitation->id,
            'claim' => $this->makeDraftClaimToken($invitation),
            'intent' => $intent,
        ]);
    }

    protected function makeDraftClaimToken(EventInvitation $invitation): string
    {
        return hash_hmac(
            'sha256',
            'event-draft-claim:'.$invitation->id.':'.$invitation->slug,
            (string) config('app.key')
        );
    }

    protected function verifyDraftClaimToken(EventInvitation $invitation, string $token): bool
    {
        return hash_equals($this->makeDraftClaimToken($invitation), $token);
    }

    protected function canManageDraft(Request $request, EventInvitation $invitation): bool
    {
        $user = $request->user();
        if ($user && ($user->isAdmin() || ($invitation->user_id !== null && $invitation->user_id === $user->id))) {
            return true;
        }

        $owned = (array) $request->session()->get('owned_event_invitation_ids', []);

        return in_array($invitation->id, $owned, true);
    }
}
