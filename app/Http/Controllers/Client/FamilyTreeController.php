<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\FamilyTree;
use App\Models\FamilyTreeCollaborator;
use App\Models\User;
use App\Rules\NoProfanity;
use App\Services\FamilyTreeService;
use App\Services\PlanAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class FamilyTreeController extends Controller
{
    public function __construct(
        protected FamilyTreeService $familyTreeService,
        protected PlanAccessService $planAccess
    ) {}

    /**
     * Trang Landing SEO Gia Phả Online (/gia-pha) — Từ khóa: gia phả online, tạo gia phả, mẫu gia phả.
     */
    public function index(Request $request): View
    {
        $templates = $this->familyTreeService->getTemplates();
        $user = $request->user();
        $canCreateRealLink = $this->familyTreeService->canCreateRealLink($user);
        $currentPlanLabel = $this->planAccess->getTierLabel($this->planAccess->getEffectivePlanSlug($user));

        return view('client.pages.family-tree.index', compact(
            'templates',
            'canCreateRealLink',
            'currentPlanLabel'
        ));
    }

    /**
     * Xem thử mẫu phả đồ tương tác (/gia-pha/mau/{slug}).
     */
    public function templatePreview(string $slug): View
    {
        $template = $this->familyTreeService->getTemplate($slug);
        if (! $template) {
            abort(404);
        }

        $treeData = [
            'id' => null,
            'slug' => $template['slug'],
            'title' => $template['sample_title'],
            'family_surname' => $template['sample_surname'],
            'ancestral_hall' => $template['sample_hall'],
            'template_style' => $template['slug'],
            'layout_mode' => 'vertical',
            'intro_chronicle' => $template['sample_chronicle'],
            'clan_rules' => $template['sample_rules'],
            'settings' => $this->familyTreeService->sanitizeSettings($template['sample_settings'] ?? null, $template['slug']),
            'members' => $template['sample_members'],
        ];

        $stats = $this->familyTreeService->computeStats($treeData['members']);

        return view('client.pages.family-tree.show', [
            'treeData' => $treeData,
            'template' => $template,
            'stats' => $stats,
            'isTemplatePreview' => true,
            'familyTreeModel' => null,
            'isLocked' => false,
            'isPrivateDenied' => false,
            'accessRole' => FamilyTree::ACCESS_NONE,
            'canEdit' => false,
            'canManageCollaborators' => false,
        ]);
    }

    /**
     * Studio Tạo & Vẽ Cây Gia Phả Trực Quan Miễn Phí (/gia-pha/tao-thu).
     */
    public function studio(Request $request): View
    {
        $templates = $this->familyTreeService->getTemplates();
        $requestedTemplate = (string) $request->query('mau', 'hoang-kim-tu-duong');
        $selectedTemplate = $templates[$requestedTemplate] ?? $templates['hoang-kim-tu-duong'];

        $user = $request->user();
        $canCreateRealLink = $this->familyTreeService->canCreateRealLink($user);
        $currentPlanSlug = $this->planAccess->getEffectivePlanSlug($user);
        $currentPlanLabel = $this->planAccess->getTierLabel($currentPlanSlug);

        $editingTree = null;
        $accessRole = 'new';
        $treeSlug = trim((string) $request->query('tree', ''));
        if ($treeSlug !== '' && $user && ! $this->planAccess->isGuestUser($user)) {
            $found = FamilyTree::where('slug', $treeSlug)->first();
            if ($found && $found->canUserEdit($user)) {
                $editingTree = $found;
                $accessRole = $found->resolveUserAccessRole($user);
                $canCreateRealLink = true;
            }
        }

        $canManageCollaborators = $editingTree !== null && $accessRole === FamilyTree::ACCESS_OWNER;
        $initialCollaborators = $canManageCollaborators
            ? $editingTree->collaborators()->with('user:id,name,email,phone,avatar')->get()->map(fn (FamilyTreeCollaborator $c): array => $c->toApiPayload())->values()->all()
            : [];

        $initialTreeData = $editingTree ? [
            'id' => $editingTree->id,
            'slug' => $editingTree->slug,
            'title' => $editingTree->title,
            'family_surname' => $editingTree->family_surname ?? '',
            'ancestral_hall' => $editingTree->ancestral_hall ?? '',
            'template_style' => $editingTree->template_style,
            'layout_mode' => $editingTree->layout_mode,
            'intro_chronicle' => $editingTree->intro_chronicle ?? '',
            'clan_rules' => $editingTree->clan_rules ?? '',
            'visibility' => $editingTree->visibility,
            'can_create_real_link' => $canCreateRealLink,
            'access_role' => $accessRole,
            'can_manage_collaborators' => $canManageCollaborators,
            'collaborators_url' => $canManageCollaborators ? route('family_tree.collaborators.index', $editingTree->slug) : '',
            'collaborators' => $initialCollaborators,
            'settings' => $this->familyTreeService->sanitizeSettings($editingTree->settings_json, $editingTree->template_style),
            'members' => is_array($editingTree->members_json) ? $editingTree->members_json : [],
        ] : [
            'id' => null,
            'slug' => '',
            'title' => $selectedTemplate['sample_title'],
            'family_surname' => $selectedTemplate['sample_surname'],
            'ancestral_hall' => $selectedTemplate['sample_hall'],
            'template_style' => $selectedTemplate['slug'],
            'layout_mode' => 'vertical',
            'intro_chronicle' => $selectedTemplate['sample_chronicle'],
            'clan_rules' => $selectedTemplate['sample_rules'],
            'visibility' => 'public',
            'can_create_real_link' => $canCreateRealLink,
            'access_role' => 'new',
            'can_manage_collaborators' => false,
            'collaborators_url' => '',
            'collaborators' => [],
            'settings' => $this->familyTreeService->sanitizeSettings($selectedTemplate['sample_settings'] ?? null, $selectedTemplate['slug']),
            'members' => $selectedTemplate['sample_members'],
        ];

        return view('client.pages.family-tree.studio', compact(
            'templates',
            'selectedTemplate',
            'initialTreeData',
            'editingTree',
            'accessRole',
            'canManageCollaborators',
            'canCreateRealLink',
            'currentPlanSlug',
            'currentPlanLabel'
        ));
    }

    /**
     * Tạo Link Thật / Lưu Gia Phả Online lên hệ thống (Yêu cầu đăng nhập gói Thành Viên Premium trở lên).
     */
    public function publish(Request $request): JsonResponse
    {
        // Chặn sớm Payload Bomb trước khi parse/validate JSON lớn
        $contentLength = (int) $request->header('Content-Length', 0);
        $rawBodySize = strlen((string) $request->getContent());
        if ($contentLength > FamilyTreeService::MAX_REQUEST_BYTES || $rawBodySize > FamilyTreeService::MAX_REQUEST_BYTES) {
            return response()->json([
                'success' => false,
                'message' => 'Dung lượng dữ liệu gia phả vượt quá giới hạn cho phép (tối đa 2.5MB). Vui lòng giảm bớt ảnh chân dung hoặc kích thước dữ liệu.',
            ], 413);
        }

        $user = $request->user();
        $incomingTreeId = $request->input('tree_id') ? (int) $request->input('tree_id') : null;
        $isCollaboratorEditingExisting = false;
        if ($incomingTreeId && $user && ! $this->planAccess->isGuestUser($user)) {
            $existingCheck = FamilyTree::find($incomingTreeId);
            if ($existingCheck && $existingCheck->canUserEdit($user)) {
                $isCollaboratorEditingExisting = true;
            }
        }

        if (! $isCollaboratorEditingExisting && ! $this->familyTreeService->canCreateRealLink($user)) {
            $studioRedirect = route('family_tree.studio', [], false);

            return response()->json([
                'success' => false,
                'code' => 'PREMIUM_PLAN_REQUIRED',
                'message' => 'Bạn có thể tạo & xuất ảnh gia phả hoàn toàn miễn phí ngay tại đây. Để tạo link chia sẻ thật và lưu trữ đám mây, vui lòng đăng nhập tài khoản Mây Hẹn (tự động nhận miễn phí gói Thành Viên Premium).',
                'login_url' => route('login', ['redirect' => $studioRedirect]),
                'register_url' => route('register', ['redirect' => $studioRedirect]),
            ], 403);
        }

        $validated = $request->validate([
            'tree_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'min:3', 'max:180', new NoProfanity],
            'family_surname' => ['nullable', 'string', 'max:80', new NoProfanity],
            'ancestral_hall' => ['nullable', 'string', 'max:180', new NoProfanity],
            'template_style' => ['required', 'string', 'in:'.implode(',', FamilyTreeService::ALLOWED_TEMPLATES)],
            'layout_mode' => ['nullable', 'string', 'in:'.implode(',', FamilyTreeService::ALLOWED_LAYOUTS)],
            'intro_chronicle' => ['nullable', 'string', 'max:12000', new NoProfanity],
            'clan_rules' => ['nullable', 'string', 'max:12000', new NoProfanity],
            'visibility' => ['nullable', 'string', 'in:public,password,private'],
            'access_password' => ['nullable', 'string', 'min:4', 'max:40'],
            'settings' => ['nullable', 'array'],
            'members' => ['required', 'array', 'min:1', 'max:'.FamilyTreeService::MAX_MEMBERS],
        ]);

        $members = $this->familyTreeService->sanitizeMembers($validated['members']);
        $settings = $this->familyTreeService->sanitizeSettings($validated['settings'] ?? null, $validated['template_style']);
        if ($members === []) {
            return response()->json([
                'success' => false,
                'message' => 'Cây gia phả cần có ít nhất 1 thành viên hợp lệ.',
            ], 422);
        }

        $encodedMembers = json_encode($members, JSON_UNESCAPED_UNICODE);
        if ($encodedMembers === false || strlen($encodedMembers) > FamilyTreeService::MAX_MEMBERS_JSON_BYTES) {
            return response()->json([
                'success' => false,
                'message' => 'Tổng dung lượng danh sách thành viên vượt giới hạn 2MB. Vui lòng giảm số lượng ảnh chân dung để cây tải nhanh hơn.',
            ], 422);
        }

        $effectivePlan = $this->planAccess->getEffectivePlanSlug($user);
        $treeId = isset($validated['tree_id']) ? (int) $validated['tree_id'] : null;

        // Khóa tuần tự theo user_id + DB::transaction để chống Race Condition tạo vượt hạn mức gói
        $lock = Cache::lock('family_tree_publish_user_'.$user->id, 10);

        $outcome = $lock->block(5, function () use ($user, $validated, $members, $settings, $effectivePlan, $treeId): array {
            return DB::transaction(function () use ($user, $validated, $members, $settings, $effectivePlan, $treeId): array {
                $isOwnerAction = true;
                if ($treeId) {
                    $tree = FamilyTree::whereKey($treeId)->lockForUpdate()->first();
                    $roleOnTree = $tree ? $tree->resolveUserAccessRole($user) : FamilyTree::ACCESS_NONE;
                    if (! $tree || ! in_array($roleOnTree, [FamilyTree::ACCESS_OWNER, FamilyTree::ACCESS_EDIT], true)) {
                        return [
                            'status' => 403,
                            'body' => [
                                'success' => false,
                                'message' => 'Bạn không có quyền chỉnh sửa gia phả này.',
                            ],
                        ];
                    }
                    $isOwnerAction = $roleOnTree === FamilyTree::ACCESS_OWNER;
                } else {
                    $maxTrees = $this->familyTreeService->getMaxTreesForUser($user);
                    $currentCount = FamilyTree::where('user_id', $user->id)->lockForUpdate()->count();
                    if (! $user->isAdmin() && $currentCount >= $maxTrees) {
                        return [
                            'status' => 403,
                            'body' => [
                                'success' => false,
                                'code' => 'PLAN_QUOTA_EXCEEDED',
                                'message' => "Gói {$this->planAccess->getTierLabel($effectivePlan)} hiện tại cho phép lưu tối đa {$maxTrees} gia phả link thật. Vui lòng xóa bớt bản cũ hoặc nâng cấp gói Plus/Pro để mở rộng.",
                                'pricing_url' => route('pricing'),
                            ],
                        ];
                    }

                    $tree = new FamilyTree;
                    $tree->user_id = $user->id;
                    $tree->slug = $this->familyTreeService->generateUniqueSlug($validated['title']);
                    $tree->plan_slug = $effectivePlan;
                    $tree->expires_at = $this->planAccess->calculateInvitationExpiresAt($effectivePlan);
                }

                $tree->title = $validated['title'];
                $tree->family_surname = $validated['family_surname'] ?? '';
                $tree->ancestral_hall = $validated['ancestral_hall'] ?? '';
                $tree->template_style = $validated['template_style'];
                $tree->layout_mode = $validated['layout_mode'] ?? 'vertical';
                $tree->intro_chronicle = $validated['intro_chronicle'] ?? '';
                $tree->clan_rules = $validated['clan_rules'] ?? '';
                $tree->members_json = $members;
                $tree->settings_json = $settings;
                $tree->is_published = true;

                // Chỉ Chủ gia phả mới được thay đổi chế độ bảo mật / mật khẩu dòng họ
                if ($isOwnerAction) {
                    $visibility = $validated['visibility'] ?? 'public';
                    $tree->visibility = $visibility;

                    if ($visibility === 'password' && ! empty($validated['access_password'])) {
                        $tree->access_password = Hash::make($validated['access_password']);
                    } elseif ($visibility !== 'password') {
                        $tree->access_password = null;
                    }
                }

                $tree->save();

                return [
                    'status' => 200,
                    'body' => [
                        'success' => true,
                        'message' => $isOwnerAction ? 'Đã xuất bản link Gia Phả Online thành công!' : 'Đã lưu cập nhật gia phả dòng họ thành công!',
                        'tree_id' => $tree->id,
                        'slug' => $tree->slug,
                        'public_url' => route('family_tree.show', $tree->slug),
                        'studio_url' => route('family_tree.studio', ['tree' => $tree->slug]),
                        'collaborators_url' => $isOwnerAction ? route('family_tree.collaborators.index', $tree->slug) : '',
                        'can_manage_collaborators' => $isOwnerAction,
                        'expires_at_label' => $tree->expires_at ? $tree->expires_at->format('d/m/Y') : 'Vĩnh viễn',
                    ],
                ];
            });
        });

        return response()->json($outcome['body'], $outcome['status']);
    }

    /**
     * Danh sách Gia Phả đã tạo link thật và Gia Phả được dòng họ chia sẻ (/gia-pha/cua-toi).
     */
    public function myTrees(Request $request): View
    {
        $user = $request->user();
        $trees = FamilyTree::where('user_id', $user->id)
            ->withCount('collaborators')
            ->latest('updated_at')
            ->get();

        $email = mb_strtolower(trim((string) $user->email));
        $sharedEntries = FamilyTreeCollaborator::query()
            ->with(['familyTree' => fn ($q) => $q->with('user:id,name,email')])
            ->where(function ($q) use ($user, $email): void {
                $q->where('user_id', $user->id);
                if ($email !== '') {
                    $q->orWhere('invited_email', $email);
                }
            })
            ->whereHas('familyTree', fn ($q) => $q->where('user_id', '!=', $user->id))
            ->latest('updated_at')
            ->get()
            ->unique('family_tree_id')
            ->values();

        // Tự động gắn user_id cho những lời mời gửi theo email trước khi con cháu đăng ký tài khoản
        foreach ($sharedEntries as $entry) {
            if ($entry->user_id === null) {
                $entry->forceFill(['user_id' => $user->id])->saveQuietly();
            }
        }

        $currentPlanSlug = $this->planAccess->getEffectivePlanSlug($user);
        $currentPlanLabel = $this->planAccess->getTierLabel($currentPlanSlug);
        $maxTrees = $this->familyTreeService->getMaxTreesForUser($user);

        return view('client.pages.family-tree.my-trees', compact(
            'trees',
            'sharedEntries',
            'currentPlanSlug',
            'currentPlanLabel',
            'maxTrees'
        ));
    }

    /**
     * Lấy danh sách tài khoản con cháu được phân quyền Xem / Sửa (chỉ Chủ gia phả / Admin).
     */
    public function collaborators(Request $request, string $slug): JsonResponse
    {
        $tree = FamilyTree::where('slug', $slug)->firstOrFail();
        if (! $tree->canUserManageCollaborators($request->user())) {
            return response()->json(['success' => false, 'message' => 'Chỉ chủ gia phả mới có quyền quản lý phân quyền.'], 403);
        }

        $list = $tree->collaborators()
            ->with('user:id,name,email,phone,avatar')
            ->get()
            ->map(fn (FamilyTreeCollaborator $c): array => $c->toApiPayload())
            ->values();

        $tree->loadMissing('user:id,email');

        return response()->json([
            'success' => true,
            'tree_slug' => $tree->slug,
            'tree_title' => $tree->title,
            'visibility' => $tree->visibility,
            'owner_email' => mb_strtolower(trim((string) ($tree->user?->email ?? ''))),
            'collaborators' => $list,
        ]);
    }

    /**
     * Kiểm tra Email tài khoản con cháu đã tồn tại trên hệ thống Mây Hẹn hay chưa (trước khi thêm phân quyền).
     */
    public function checkCollaboratorEmail(Request $request, string $slug): JsonResponse
    {
        $tree = FamilyTree::where('slug', $slug)->firstOrFail();
        if (! $tree->canUserManageCollaborators($request->user())) {
            return response()->json(['success' => false, 'message' => 'Chỉ chủ gia phả mới có quyền kiểm tra phân quyền.'], 403);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
        ]);

        $email = mb_strtolower(trim((string) $validated['email']));
        $matchedUser = User::whereRaw('LOWER(email) = ?', [$email])
            ->where('email', '!=', 'guest@mayhen.vn')
            ->first(['id', 'name', 'email', 'role']);

        // Kiểm tra email Chủ gia phả TRƯỚC (kể cả khi chủ gia phả là Admin/Staff) để bỏ qua nhẹ nhàng, tránh báo lỗi sai
        if ($matchedUser && (int) $matchedUser->id === (int) $tree->user_id) {
            return response()->json([
                'success' => true,
                'exists' => true,
                'is_owner' => true,
                'can_add' => false,
                'message' => 'Email này đã là Chủ gia phả (có sẵn toàn quyền Xem & Sửa), không cần thêm vào danh sách con cháu.',
            ]);
        }

        if (! $matchedUser || $matchedUser->canAccessAdminPanel() || $matchedUser->canAccessStaffPortal()) {
            return response()->json([
                'success' => true,
                'exists' => false,
                'can_add' => false,
                'message' => 'Email này chưa tồn tại trên hệ thống Mây Hẹn. Con cháu cần đăng ký tài khoản bằng email này trước mới thêm được.',
            ]);
        }

        $owner = $request->user();
        $dailyCheckKey = sprintf('mayhen_ft_email_check_%d_%s', $owner->id, now()->format('Ymd'));
        $checkedToday = (int) Cache::get($dailyCheckKey, 0);
        if (! $owner->canAccessStaffPortal() && $checkedToday >= 50) {
            return response()->json([
                'success' => false,
                'exists' => false,
                'can_add' => false,
                'message' => 'Bạn đã đạt giới hạn 50 lần kiểm tra email trong hôm nay. Vui lòng thử lại vào ngày mai.',
            ], 429);
        }
        Cache::put($dailyCheckKey, $checkedToday + 1, now()->endOfDay());

        $existing = $tree->collaborators()
            ->where(function ($q) use ($matchedUser, $email): void {
                $q->where('user_id', $matchedUser->id)->orWhere('invited_email', $email);
            })
            ->first(['id', 'permission']);

        return response()->json([
            'success' => true,
            'exists' => true,
            'is_owner' => false,
            'can_add' => true,
            'already_added' => $existing !== null,
            'existing_permission' => $existing?->permission,
            'user' => [
                'name' => $matchedUser->name,
                'email' => $matchedUser->email,
            ],
            'message' => $existing
                ? "✓ Tìm thấy tài khoản {$matchedUser->name} (đang có quyền ".($existing->permission === 'edit' ? 'Xem & Sửa' : 'Chỉ Xem').' — bấm Thêm để cập nhật).'
                : "✓ Xác nhận tài khoản hợp lệ: {$matchedUser->name}",
        ]);
    }

    /**
     * Thêm tài khoản con cháu (bắt buộc Email đã tồn tại trong hệ thống, SĐT là thông tin phụ không bắt buộc) để Xem hoặc Sửa gia phả.
     */
    public function storeCollaborator(Request $request, string $slug): JsonResponse
    {
        $tree = FamilyTree::where('slug', $slug)->firstOrFail();
        $owner = $request->user();
        if (! $tree->canUserManageCollaborators($owner)) {
            return response()->json(['success' => false, 'message' => 'Chỉ chủ gia phả mới có quyền thêm tài khoản con cháu.'], 403);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'permission' => ['required', 'string', 'in:view,edit'],
            'relation_note' => ['nullable', 'string', 'max:100', new NoProfanity],
        ]);

        $invitedEmail = mb_strtolower(trim((string) $validated['email']));
        $matchedUser = User::whereRaw('LOWER(email) = ?', [$invitedEmail])
            ->where('email', '!=', 'guest@mayhen.vn')
            ->first();

        // Nếu nhập chính email Chủ gia phả -> bỏ qua an toàn, không ghi trùng vào bảng collaborators
        if ($matchedUser && (int) $matchedUser->id === (int) $tree->user_id) {
            return response()->json([
                'success' => true,
                'skipped_owner' => true,
                'is_owner' => true,
                'message' => 'Email này đã là Chủ gia phả (có sẵn toàn quyền Xem & Sửa), không cần thêm lại.',
            ]);
        }

        if (! $matchedUser || $matchedUser->canAccessAdminPanel() || $matchedUser->canAccessStaffPortal()) {
            return response()->json([
                'success' => false,
                'code' => 'EMAIL_NOT_FOUND',
                'message' => 'Email này chưa tồn tại trên hệ thống Mây Hẹn. Không thể thêm — vui lòng nhắc con cháu đăng ký tài khoản bằng email này trước.',
            ], 422);
        }

        $alreadyExists = $tree->collaborators()
            ->where(function ($q) use ($matchedUser, $invitedEmail): void {
                $q->where('user_id', $matchedUser->id)->orWhere('invited_email', $invitedEmail);
            })
            ->exists();
        if (! $alreadyExists && $tree->collaborators()->count() >= 100) {
            return response()->json([
                'success' => false,
                'message' => 'Mỗi gia phả hỗ trợ tối đa 100 tài khoản con cháu được phân quyền riêng.',
            ], 422);
        }

        $cleanPhone = preg_replace('/[^0-9+\s.-]/', '', trim((string) ($validated['phone'] ?? ''))) ?? '';
        $cleanPhone = mb_substr(trim($cleanPhone), 0, 30);
        $invitedPhone = $cleanPhone !== '' ? $cleanPhone : null;
        $relationNote = trim(strip_tags((string) ($validated['relation_note'] ?? '')));
        $permission = $validated['permission'] === FamilyTreeCollaborator::PERMISSION_EDIT
            ? FamilyTreeCollaborator::PERMISSION_EDIT
            : FamilyTreeCollaborator::PERMISSION_VIEW;

        $collab = FamilyTreeCollaborator::updateOrCreate(
            [
                'family_tree_id' => $tree->id,
                'invited_email' => $invitedEmail,
            ],
            [
                'user_id' => $matchedUser->id,
                'invited_phone' => $invitedPhone,
                'relation_note' => $relationNote !== '' ? $relationNote : null,
                'permission' => $permission,
                'invited_by' => $owner?->id,
            ]
        );
        $collab->load('user:id,name,email,phone,avatar');

        $permLabel = $permission === FamilyTreeCollaborator::PERMISSION_EDIT ? 'Xem & Sửa' : 'Chỉ Xem';

        return response()->json([
            'success' => true,
            'message' => "Đã cấp quyền {$permLabel} cho tài khoản {$matchedUser->name} ({$invitedEmail}).",
            'collaborator' => $collab->toApiPayload(),
        ]);
    }

    /**
     * Đổi quyền Xem <-> Sửa hoặc cập nhật ghi chú vai vế cho tài khoản con cháu.
     */
    public function updateCollaborator(Request $request, string $slug, int $collaboratorId): JsonResponse
    {
        $tree = FamilyTree::where('slug', $slug)->firstOrFail();
        if (! $tree->canUserManageCollaborators($request->user())) {
            return response()->json(['success' => false, 'message' => 'Chỉ chủ gia phả mới có quyền thay đổi phân quyền.'], 403);
        }

        $collab = $tree->collaborators()->whereKey($collaboratorId)->firstOrFail();
        $validated = $request->validate([
            'permission' => ['required', 'string', 'in:view,edit'],
            'relation_note' => ['nullable', 'string', 'max:100', new NoProfanity],
        ]);

        $collab->permission = $validated['permission'] === FamilyTreeCollaborator::PERMISSION_EDIT
            ? FamilyTreeCollaborator::PERMISSION_EDIT
            : FamilyTreeCollaborator::PERMISSION_VIEW;
        if (array_key_exists('relation_note', $validated)) {
            $note = trim(strip_tags((string) ($validated['relation_note'] ?? '')));
            $collab->relation_note = $note !== '' ? $note : null;
        }
        $collab->save();
        $collab->load('user:id,name,email,phone,avatar');

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật quyền thành viên dòng họ.',
            'collaborator' => $collab->toApiPayload(),
        ]);
    }

    /**
     * Thu hồi quyền truy cập của tài khoản con cháu.
     */
    public function destroyCollaborator(Request $request, string $slug, int $collaboratorId): JsonResponse
    {
        $tree = FamilyTree::where('slug', $slug)->firstOrFail();
        if (! $tree->canUserManageCollaborators($request->user())) {
            return response()->json(['success' => false, 'message' => 'Chỉ chủ gia phả mới có quyền thu hồi phân quyền.'], 403);
        }

        $collab = $tree->collaborators()->whereKey($collaboratorId)->firstOrFail();
        $collab->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã thu hồi quyền truy cập của tài khoản khỏi gia phả.',
        ]);
    }

    /**
     * Xóa gia phả của chính chủ.
     */
    public function destroy(Request $request, string $slug): RedirectResponse
    {
        $user = $request->user();
        $tree = FamilyTree::where('slug', $slug)->firstOrFail();

        if ($tree->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        $tree->delete();

        return redirect()->route('family_tree.my_trees')
            ->with('success', 'Đã xóa cây gia phả khỏi danh sách lưu trữ.');
    }

    /**
     * Trang xem Link Thật Gia Phả Online (/gia-pha/{slug}) — Luôn gắn noindex bảo vệ dữ liệu dòng họ.
     */
    public function show(Request $request, string $slug): View
    {
        $tree = FamilyTree::where('slug', $slug)->where('is_published', true)->first();
        if (! $tree) {
            abort(404);
        }

        if ($tree->isExpired()) {
            return view('client.pages.family-tree.expired', ['tree' => $tree]);
        }

        $user = $request->user();
        $accessRole = $tree->resolveUserAccessRole($user);
        $isPrivilegedViewer = in_array($accessRole, [
            FamilyTree::ACCESS_OWNER,
            FamilyTree::ACCESS_EDIT,
            FamilyTree::ACCESS_VIEW,
        ], true);

        $isPrivateDenied = $tree->visibility === 'private' && ! $isPrivilegedViewer;
        $sessionKey = 'family_tree_unlocked_'.$tree->id;
        $isLocked = ! $isPrivateDenied
            && $tree->visibility === 'password'
            && ! $isPrivilegedViewer
            && (empty($tree->access_password) || ! $request->session()->get($sessionKey, false));

        $isBlocked = $isPrivateDenied || $isLocked;

        if (! $isBlocked) {
            // Khử trùng lượt xem theo IP trong 10 phút để chống spam F5 ghi DB liên tục
            $viewDedupKey = 'ft_view:'.$tree->id.':'.sha1((string) $request->ip());
            if (Cache::add($viewDedupKey, 1, now()->addMinutes(10))) {
                $tree->increment('view_count');
            }
        }

        $templates = $this->familyTreeService->getTemplates();
        $template = $templates[$tree->template_style] ?? $templates['hoang-kim-tu-duong'];
        $members = (! $isBlocked && is_array($tree->members_json)) ? $tree->members_json : [];
        $canEdit = in_array($accessRole, [FamilyTree::ACCESS_OWNER, FamilyTree::ACCESS_EDIT], true);
        $canManageCollaborators = $accessRole === FamilyTree::ACCESS_OWNER;

        $treeData = [
            'id' => $tree->id,
            'slug' => $tree->slug,
            'title' => $tree->title,
            'family_surname' => $tree->family_surname ?? '',
            'ancestral_hall' => $tree->ancestral_hall ?? '',
            'template_style' => $tree->template_style,
            'layout_mode' => $tree->layout_mode,
            'visibility' => $tree->visibility,
            'access_role' => $accessRole,
            'can_edit' => $canEdit,
            'can_manage_collaborators' => $canManageCollaborators,
            'collaborators_url' => $canManageCollaborators ? route('family_tree.collaborators.index', $tree->slug) : '',
            'intro_chronicle' => $isBlocked ? '' : ($tree->intro_chronicle ?? ''),
            'clan_rules' => $isBlocked ? '' : ($tree->clan_rules ?? ''),
            'settings' => $isBlocked ? $this->familyTreeService->getDefaultSettings($tree->template_style) : $this->familyTreeService->sanitizeSettings($tree->settings_json, $tree->template_style),
            'members' => $members,
        ];

        $stats = $this->familyTreeService->computeStats($members);

        return view('client.pages.family-tree.show', [
            'treeData' => $treeData,
            'template' => $template,
            'stats' => $stats,
            'isTemplatePreview' => false,
            'familyTreeModel' => $tree,
            'isLocked' => $isLocked,
            'isPrivateDenied' => $isPrivateDenied,
            'accessRole' => $accessRole,
            'canEdit' => $canEdit,
            'canManageCollaborators' => $canManageCollaborators,
        ]);
    }

    /**
     * Mở khóa gia phả đặt mật khẩu (có chống brute-force theo slug + IP).
     */
    public function unlock(Request $request, string $slug): RedirectResponse
    {
        $tree = FamilyTree::where('slug', $slug)->where('is_published', true)->firstOrFail();

        $rateKey = 'ft_unlock:'.$tree->id.':'.sha1((string) $request->ip());
        if (RateLimiter::tooManyAttempts($rateKey, 8)) {
            $seconds = RateLimiter::availableIn($rateKey);

            return back()->withErrors([
                'password' => "Bạn đã thử sai quá nhiều lần. Vui lòng chờ {$seconds} giây rồi thử lại.",
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'max:40'],
        ]);

        if (! empty($tree->access_password) && Hash::check($validated['password'], $tree->access_password)) {
            RateLimiter::clear($rateKey);
            $request->session()->put('family_tree_unlocked_'.$tree->id, true);

            return redirect()->route('family_tree.show', $slug);
        }

        RateLimiter::hit($rateKey, 300);

        return back()->withErrors(['password' => 'Mật khẩu gia phả chưa chính xác. Vui lòng thử lại.']);
    }
}
