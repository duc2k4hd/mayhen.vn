<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\User;
use App\Models\WeddingGift;
use App\Models\WeddingProject;
use App\Models\WeddingScript;
use App\Models\WeddingTask;
use App\Services\PlanAccessService;
use App\Services\Wedding\WeddingAiConciergeService;
use App\Services\Wedding\WeddingBudgetEngine;
use App\Services\Wedding\WeddingChecklistService;
use App\Services\Wedding\WeddingDateEngine;
use App\Services\Wedding\WeddingSeatingAndTimelineEngine;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Controller cho hệ sinh thái Mây Hẹn – The Wedding Journey & 3D Co-Planning Studio:
 * - A. Public Wedding Date Tools (`/xem-ngay-cuoi`)
 * - B. Public Wedding Planner Hub, Interactive Tutorial & Ceremony Library (`/to-chuc-dam-cuoi`, `/huong-dan`, `/nghi-le`)
 * - C. Couple Co-Planning Pairing & Public Day-of Run-Sheet 3D (`/ket-noi/{token}`, `/chia-se/{token}`)
 * - D. Private Couple Wedding Workspace (`/to-chuc-dam-cuoi/ho-so`, `/to-chuc-dam-cuoi/du-an/{slug}`)
 */
class WeddingJourneyController extends Controller
{
    /** @var array<string, array{max_projects: int, daily_ai: int, cooldown_sec: int}> */
    public const PLAN_QUOTAS = [
        'free' => ['max_projects' => 1, 'daily_ai' => 2, 'cooldown_sec' => 30],
        'premium' => ['max_projects' => 2, 'daily_ai' => 5, 'cooldown_sec' => 15],
        'plus' => ['max_projects' => 5, 'daily_ai' => 15, 'cooldown_sec' => 8],
        'pro' => ['max_projects' => 20, 'daily_ai' => 50, 'cooldown_sec' => 3],
    ];

    public function __construct(
        protected WeddingDateEngine $dateEngine,
        protected WeddingChecklistService $checklistService,
        protected WeddingBudgetEngine $budgetEngine,
        protected WeddingSeatingAndTimelineEngine $seatingTimelineEngine,
        protected WeddingAiConciergeService $aiConcierge,
        protected PlanAccessService $planAccess
    ) {}

    /* =========================================================================
     * A. PUBLIC WEDDING DATE TOOLS (/xem-ngay-cuoi)
     * ========================================================================= */

    public function dateFinder(Request $request, ?string $focus = null): View
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $year = max(2024, min(2035, (int) $request->query('year', $now->year)));
        $month = max(1, min(12, (int) $request->query('month', $now->month)));
        $activity = match ($focus) {
            'ngay-an-hoi' => 'an_hoi',
            'ngay-dam-ngo' => 'dam_ngo',
            'gio-don-dau' => 'don_dau',
            default => (string) $request->query('activity', 'le_thanh_hon'),
        };

        $initialResult = $this->dateEngine->findCandidateDates([
            'year' => $year,
            'month' => $month,
            'activity' => $activity,
            'weekends_only' => $request->boolean('weekends_only', false),
            'groom_year' => $request->query('groom_year') ? (int) $request->query('groom_year') : null,
            'bride_year' => $request->query('bride_year') ? (int) $request->query('bride_year') : null,
            'check_kim_lau' => true,
            'check_dai_loi' => $focus === 'thang-dai-loi',
        ]);

        return view('client.pages.wedding.date-finder', [
            'focus' => $focus,
            'initialResult' => $initialResult,
            'activityProfiles' => WeddingDateEngine::ACTIVITY_PROFILES,
            'planSummary' => $this->getUserQuotaSummary($request->user()),
        ]);
    }

    public function apiFindDates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2024', 'max:2035'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'activity' => ['nullable', 'string', 'max:40'],
            'weekends_only' => ['nullable', 'boolean'],
            'weekdays_only' => ['nullable', 'boolean'],
            'min_prep_days' => ['nullable', 'integer', 'min:0', 'max:730'],
            'excluded_dates' => ['nullable', 'array', 'max:60'],
            'excluded_dates.*' => ['string', 'regex:/^\d{4}-\d{2}-\d{2}$/'],
            'groom_year' => ['nullable', 'integer', 'min:1950', 'max:2015'],
            'bride_year' => ['nullable', 'integer', 'min:1950', 'max:2015'],
            'check_kim_lau' => ['nullable', 'boolean'],
            'check_dai_loi' => ['nullable', 'boolean'],
            'avoid_clash_couple' => ['nullable', 'boolean'],
            'prefer_daylight_hours' => ['nullable', 'boolean'],
        ]);

        $result = $this->dateEngine->findCandidateDates($validated);

        return response()->json(['ok' => true, 'data' => $result]);
    }

    public function apiCompareDates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dates' => ['required', 'array', 'min:1', 'max:5'],
            'dates.*' => ['required', 'string', 'regex:/^\d{4}-\d{2}-\d{2}$/'],
            'activity' => ['nullable', 'string', 'max:40'],
            'groom_year' => ['nullable', 'integer', 'min:1950', 'max:2015'],
            'bride_year' => ['nullable', 'integer', 'min:1950', 'max:2015'],
            'check_dai_loi' => ['nullable', 'boolean'],
        ]);

        $result = $this->dateEngine->compareCandidateDates($validated['dates'], $validated);

        return response()->json(['ok' => true, 'data' => $result]);
    }

    /* =========================================================================
     * B. PUBLIC PLANNER HUB, TUTORIAL & CEREMONY LIBRARY (/to-chuc-dam-cuoi)
     * ========================================================================= */

    public function plannerLanding(Request $request): View
    {
        $sampleBudget = $this->budgetEngine->suggestAllocation(150_000_000);
        $sampleChecklist = $this->checklistService->generateStarterTasks(
            Carbon::now('Asia/Ho_Chi_Minh')->addMonths(6)->toDateString(),
            'bac',
            'nha_hang'
        );

        $userProjects = $request->user()
            ? WeddingProject::query()
                ->accessibleBy($request->user())
                ->with(['user:id,name', 'coPlanner:id,name'])
                ->latest()
                ->limit(6)
                ->get()
            : collect();

        return view('client.pages.wedding.planner-landing', [
            'sampleBudget' => $sampleBudget,
            'sampleChecklist' => $sampleChecklist,
            'scriptTypes' => WeddingAiConciergeService::SCRIPT_TYPES,
            'hallThemes' => WeddingSeatingAndTimelineEngine::HALL_THEMES,
            'tableGroups' => WeddingSeatingAndTimelineEngine::TABLE_GROUPS,
            'demoFloorplan' => $this->buildLandingDemoFloorplan(),
            'userProjects' => $userProjects,
            'planSummary' => $this->getUserQuotaSummary($request->user()),
        ]);
    }

    public function tutorial(Request $request): View
    {
        $userProjects = $request->user()
            ? WeddingProject::query()->accessibleBy($request->user())->latest()->limit(3)->get()
            : collect();

        return view('client.pages.wedding.tutorial', [
            'phases' => WeddingChecklistService::PHASES,
            'categories' => WeddingBudgetEngine::DEFAULT_CATEGORIES,
            'hallThemes' => WeddingSeatingAndTimelineEngine::HALL_THEMES,
            'tableGroups' => WeddingSeatingAndTimelineEngine::TABLE_GROUPS,
            'defaultCrew' => $this->seatingTimelineEngine->getDefaultCrewRoles(),
            'threeSessions' => $this->seatingTimelineEngine->getDefaultThreeSessionTimeline(),
            'demoFloorplan' => $this->buildLandingDemoFloorplan(),
            'userProjects' => $userProjects,
        ]);
    }

    public function ceremonies(): View
    {
        return view('client.pages.wedding.ceremonies');
    }

    public function apiQuickBudget(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'total_budget_vnd' => ['required', 'integer', 'min:10000000', 'max:50000000000'],
            'guest_count' => ['nullable', 'integer', 'min:10', 'max:5000'],
            'seats_per_table' => ['nullable', 'integer', 'min:4', 'max:12'],
        ]);

        $budget = (int) $validated['total_budget_vnd'];
        $guests = (int) ($validated['guest_count'] ?? 150);
        $seatsPerTable = (int) ($validated['seats_per_table'] ?? 10);
        $tables = (int) ceil($guests / $seatsPerTable);
        $reserveTables = max(1, (int) ceil($tables * 0.1));

        return response()->json([
            'ok' => true,
            'data' => [
                'total_budget_vnd' => $budget,
                'guest_count' => $guests,
                'seats_per_table' => $seatsPerTable,
                'estimated_tables' => $tables,
                'reserve_tables' => $reserveTables,
                'cost_per_guest_vnd' => $guests > 0 ? intdiv($budget, $guests) : 0,
                'allocations' => $this->budgetEngine->suggestAllocation($budget),
            ],
        ]);
    }

    public function apiGenerateScript(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'script_type' => ['required', 'string', 'in:mc_ceremony,speech_groom,speech_bride,vows,thank_you,workspace_advice'],
            'groom_name' => ['nullable', 'string', 'max:120'],
            'bride_name' => ['nullable', 'string', 'max:120'],
            'wedding_date' => ['nullable', 'string', 'max:40'],
            'region' => ['nullable', 'string', 'in:bac,trung,nam'],
            'tone' => ['nullable', 'string', 'max:80'],
            'custom_notes' => ['nullable', 'string', 'max:600'],
            'use_ai' => ['nullable', 'boolean'],
            'project_slug' => ['nullable', 'string', 'max:120'],
        ]);

        $useAi = (bool) ($validated['use_ai'] ?? false);
        $user = $request->user();

        if ($useAi) {
            if (! $user) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Vui lòng đăng nhập để sử dụng AI Wedding Concierge biên soạn cá nhân hóa (bạn vẫn có thể dùng Mẫu Biên Tập Chuẩn miễn phí ngay lập tức).',
                    'login_url' => route('login', ['redirect' => route('wedding.planner.index')]),
                ], 401);
            }

            $quotaError = $this->checkAndConsumeAiQuota($user);
            if ($quotaError !== null) {
                return response()->json(['ok' => false, 'message' => $quotaError], 429);
            }
        }

        $context = $validated;
        $project = null;
        if ($user && ! empty($validated['project_slug'])) {
            $candidate = WeddingProject::query()->where('slug', $validated['project_slug'])->first();
            if ($candidate && ($candidate->canBeAccessedBy($user) || $user->isAdmin())) {
                $project = $candidate;
                $budgetSummary = $this->budgetEngine->summarize(
                    (int) $project->budget_total_vnd,
                    $project->expenses()->get()->toArray()
                );
                $context['groom_name'] = $context['groom_name'] ?: $project->groom_name;
                $context['bride_name'] = $context['bride_name'] ?: $project->bride_name;
                $context['wedding_date'] = $context['wedding_date'] ?: ($project->wedding_date?->format('d/m/Y') ?? '');
                $context['region'] = $context['region'] ?: $project->region_style;
                $context['workspace_summary'] = [
                    'days_until_wedding' => $project->wedding_date ? now('Asia/Ho_Chi_Minh')->startOfDay()->diffInDays($project->wedding_date, false) : null,
                    'tasks_total' => $project->tasks()->count(),
                    'tasks_done' => $project->tasks()->where('status', 'done')->count(),
                    'budget_target_vnd' => $budgetSummary['project_budget_vnd'],
                    'committed_vnd' => $budgetSummary['total_committed_vnd'],
                    'paid_vnd' => $budgetSummary['total_paid_vnd'],
                    'outstanding_vnd' => $budgetSummary['total_outstanding_vnd'],
                    'is_over_budget' => $budgetSummary['is_over_budget'],
                ];
            }
        }

        $generated = $this->aiConcierge->generate($validated['script_type'], $context, $useAi);

        if ($user && $project !== null) {
            WeddingScript::create([
                'wedding_project_id' => $project->id,
                'user_id' => $user->id,
                'script_type' => $generated['type'],
                'title' => $generated['title'],
                'content' => $generated['content'],
                'source' => $generated['source'],
            ]);
        }

        return response()->json(['ok' => true, 'data' => $generated]);
    }

    /* =========================================================================
     * C. COUPLE CO-PLANNING PAIRING & PUBLIC DAY-OF RUN-SHEET 3D
     * ========================================================================= */

    public function showJoinInvite(Request $request, string $token): View|RedirectResponse
    {
        $project = WeddingProject::query()
            ->with(['user:id,name', 'coPlanner:id,name'])
            ->where('invite_token', $token)
            ->firstOrFail();

        $user = $request->user();
        if ($user && $project->canBeAccessedBy($user)) {
            return redirect()->route('wedding.workspace.show', ['slug' => $project->slug])
                ->with('success', 'Bạn đã kết nối trong hồ sơ kế hoạch cưới này.');
        }

        return view('client.pages.wedding.join-invite', [
            'project' => $project,
            'token' => $token,
            'alreadyPairedWithOther' => $project->co_planner_user_id !== null && (! $user || (int) $project->co_planner_user_id !== (int) $user->id),
        ]);
    }

    public function acceptJoinInvite(Request $request, string $token): RedirectResponse|JsonResponse
    {
        $project = WeddingProject::query()->where('invite_token', $token)->firstOrFail();
        $user = $request->user();

        if ($project->isOwner($user)) {
            $url = route('wedding.workspace.show', ['slug' => $project->slug]);

            return $request->expectsJson()
                ? response()->json(['ok' => true, 'redirect_url' => $url])
                : redirect($url);
        }

        if ($project->co_planner_user_id !== null && (int) $project->co_planner_user_id !== (int) $user->id) {
            $msg = 'Hồ sơ đám cưới này hiện đã ghép đôi đủ Cô dâu & Chú rể. Nếu cần đổi tài khoản, chủ hồ sơ có thể ngắt kết nối cũ trong mục Chia sẻ.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 409)
                : back()->with('error', $msg);
        }

        $validated = $request->validate([
            'co_planner_role' => ['nullable', 'string', 'in:bride,groom,partner,family'],
        ]);

        $project->update([
            'co_planner_user_id' => $user->id,
            'co_planner_role' => $validated['co_planner_role'] ?? 'partner',
            'co_planner_joined_at' => now(),
            'last_updated_by_name' => $user->name,
        ]);

        $url = route('wedding.workspace.show', ['slug' => $project->slug]);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'redirect_url' => $url]);
        }

        return redirect($url)->with('success', 'Đã ghép đôi thành công! Hai bạn hiện có thể cùng lập kế hoạch cưới trực tuyến.');
    }

    public function showPublicShare(string $token): View
    {
        $project = WeddingProject::query()
            ->where('public_share_token', $token)
            ->where('public_share_enabled', true)
            ->with(['timelineItems'])
            ->firstOrFail();

        $floorplan = (array) ($project->floorplan_json ?: $this->seatingTimelineEngine->createDefaultFloorPlan((int) $project->guest_target));
        if (empty($floorplan['theme'])) {
            $floorplan['theme'] = $project->hall_theme ?: 'royal_champagne';
        }

        $timelineAnalysis = $this->seatingTimelineEngine->detectTimelineConflicts($project->timelineItems->toArray());
        $daysLeft = $project->wedding_date
            ? (int) Carbon::now('Asia/Ho_Chi_Minh')->startOfDay()->diffInDays($project->wedding_date->startOfDay(), false)
            : null;

        return view('client.pages.wedding.share-runsheet', [
            'project' => $project,
            'floorplan' => $floorplan,
            'timelineItems' => $timelineAnalysis['sorted_items'],
            'crewRoles' => array_values((array) ($project->crew_roles_json ?: $this->seatingTimelineEngine->getDefaultCrewRoles())),
            'lunarMeta' => $this->resolveWeddingDateLunarMeta($project),
            'daysLeft' => $daysLeft,
            'tableGroups' => WeddingSeatingAndTimelineEngine::TABLE_GROUPS,
            'hallThemes' => WeddingSeatingAndTimelineEngine::HALL_THEMES,
        ]);
    }

    /* =========================================================================
     * D. PRIVATE COUPLE WEDDING WORKSPACE (/ho-so & /du-an/{slug})
     * ========================================================================= */

    public function myProjects(Request $request): View
    {
        $user = $request->user();
        $projects = WeddingProject::query()
            ->accessibleBy($user)
            ->with(['user:id,name', 'coPlanner:id,name'])
            ->withCount(['tasks', 'expenses', 'vendors', 'gifts'])
            ->latest('updated_at')
            ->get();

        return view('client.pages.wedding.projects', [
            'projects' => $projects,
            'planSummary' => $this->getUserQuotaSummary($user),
        ]);
    }

    public function createProject(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $quota = $this->getUserQuotaSummary($user);

        $currentOwnedCount = WeddingProject::query()->where('user_id', $user->id)->count();
        if ($currentOwnedCount >= $quota['max_projects']) {
            $msg = "Gói {$quota['tier_label']} cho phép sở hữu tối đa {$quota['max_projects']} hồ sơ tổ chức đám cưới. Hãy nâng cấp gói hoặc xóa bớt hồ sơ cũ.";
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 403);
            }

            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'groom_name' => ['required', 'string', 'max:120'],
            'bride_name' => ['required', 'string', 'max:120'],
            'groom_birth_year' => ['nullable', 'integer', 'min:1950', 'max:2015'],
            'bride_birth_year' => ['nullable', 'integer', 'min:1950', 'max:2015'],
            'wedding_date' => ['nullable', 'date'],
            'region_style' => ['nullable', 'string', 'in:bac,trung,nam'],
            'wedding_style' => ['nullable', 'string', 'in:nha_hang,ngoai_troi,toi_gian'],
            'hall_theme' => ['nullable', 'string', 'in:royal_champagne,crimson_tradition,garden_sage,minimal_pearl'],
            'venue_name' => ['nullable', 'string', 'max:180'],
            'budget_total_vnd' => ['nullable', 'integer', 'min:10000000', 'max:50000000000'],
            'guest_target' => ['nullable', 'integer', 'min:10', 'max:5000'],
            'candidates_json' => ['nullable', 'array', 'max:5'],
        ]);

        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            $title = "Đám cưới {$validated['groom_name']} & {$validated['bride_name']}";
        }

        $region = (string) ($validated['region_style'] ?? 'bac');
        $style = (string) ($validated['wedding_style'] ?? 'nha_hang');
        $hallTheme = (string) ($validated['hall_theme'] ?? ($region === 'bac' ? 'crimson_tradition' : 'royal_champagne'));
        $budgetTotal = (int) ($validated['budget_total_vnd'] ?? 150_000_000);
        $guestTarget = (int) ($validated['guest_target'] ?? 150);
        $slug = Str::slug($title).'-'.Str::lower(Str::random(6));

        $defaultFloorplan = $this->seatingTimelineEngine->createDefaultFloorPlan($guestTarget);
        $defaultFloorplan['theme'] = $hallTheme;

        $project = WeddingProject::create([
            'user_id' => $user->id,
            'slug' => $slug,
            'invite_token' => Str::random(36),
            'public_share_token' => Str::random(36),
            'public_share_enabled' => true,
            'title' => $title,
            'groom_name' => $validated['groom_name'],
            'bride_name' => $validated['bride_name'],
            'groom_birth_year' => $validated['groom_birth_year'] ?? null,
            'bride_birth_year' => $validated['bride_birth_year'] ?? null,
            'wedding_date' => $validated['wedding_date'] ?? null,
            'status' => ! empty($validated['wedding_date']) ? 'tentative' : 'draft',
            'region_style' => $region,
            'wedding_style' => $style,
            'hall_theme' => $hallTheme,
            'venue_name' => $validated['venue_name'] ?? null,
            'budget_total_vnd' => $budgetTotal,
            'guest_target' => $guestTarget,
            'candidates_json' => $validated['candidates_json'] ?? [],
            'floorplan_json' => $defaultFloorplan,
            'guests_pool_json' => [],
            'crew_roles_json' => $this->seatingTimelineEngine->getDefaultCrewRoles(),
            'last_updated_by_name' => $user->name,
        ]);

        // 1. Khởi tạo bộ Checklist 35+ đầu việc thực chiến 6 giai đoạn
        $starterTasks = $this->checklistService->generateStarterTasks($project->wedding_date?->toDateString(), $region, $style);
        $codeToId = [];
        foreach ($starterTasks as $t) {
            $created = $project->tasks()->create([
                'code' => $t['code'],
                'phase' => $t['phase'],
                'title' => $t['title'],
                'due_date' => $t['due_date'],
                'priority' => $t['priority'],
                'status' => 'todo',
                'assignee' => $t['assignee'],
                'notes' => $t['notes'] ?? null,
                'depends_on_task_id' => $t['depends_on_code'] && isset($codeToId[$t['depends_on_code']])
                    ? $codeToId[$t['depends_on_code']]
                    : null,
                'sort_order' => $t['sort_order'],
            ]);
            $codeToId[$t['code']] = $created->id;
        }

        // 2. Phân bổ ngân sách mặc định (số nguyên VND chính xác 100%)
        foreach ($this->budgetEngine->suggestAllocation($budgetTotal) as $alloc) {
            $payerSide = match ($alloc['category']) {
                'ceremony_trays', 'rings_jewelry' => 'groom_family',
                default => 'couple',
            };
            $project->expenses()->create([
                'category' => $alloc['category'],
                'title' => $alloc['label'],
                'payer_side' => $payerSide,
                'status' => 'planned',
                'budgeted_vnd' => $alloc['budgeted_vnd'],
                'estimated_vnd' => $alloc['budgeted_vnd'],
                'committed_vnd' => 0,
                'deposit_vnd' => 0,
                'paid_vnd' => 0,
                'refunded_vnd' => 0,
            ]);
        }

        // 3. Kịch bản 3 buổi Ngày Cưới chuẩn Việt Nam (0 xung đột di chuyển)
        foreach ($this->seatingTimelineEngine->getDefaultThreeSessionTimeline() as $i => $slot) {
            $project->timelineItems()->create(array_merge($slot, ['sort_order' => ($i + 1) * 10]));
        }

        $redirectUrl = route('wedding.workspace.show', ['slug' => $project->slug]);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'redirect_url' => $redirectUrl, 'project' => $project]);
        }

        return redirect($redirectUrl);
    }

    public function showWorkspace(Request $request, string $slug): View
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());

        // Tự động bổ sung token chia sẻ / crew mặc định cho hồ sơ cũ tạo trước bản nâng cấp
        $patchLegacy = [];
        if (empty($project->invite_token)) {
            $patchLegacy['invite_token'] = Str::random(36);
        }
        if (empty($project->public_share_token)) {
            $patchLegacy['public_share_token'] = Str::random(36);
        }
        if (empty($project->crew_roles_json)) {
            $patchLegacy['crew_roles_json'] = $this->seatingTimelineEngine->getDefaultCrewRoles();
        }
        if ($patchLegacy !== []) {
            $project->update($patchLegacy);
            $project->refresh();
        }

        $project->load(['user:id,name,email', 'coPlanner:id,name,email', 'tasks', 'expenses', 'timelineItems', 'vendors', 'gifts', 'scripts']);

        $budgetSummary = $this->budgetEngine->summarize(
            (int) $project->budget_total_vnd,
            $project->expenses->toArray()
        );

        $floorplan = (array) ($project->floorplan_json ?: $this->seatingTimelineEngine->createDefaultFloorPlan((int) $project->guest_target));
        if (empty($floorplan['theme'])) {
            $floorplan['theme'] = $project->hall_theme ?: 'royal_champagne';
        }
        $floorplanValidation = $this->seatingTimelineEngine->validateFloorPlan($floorplan);

        $timelineAnalysis = $this->seatingTimelineEngine->detectTimelineConflicts(
            $project->timelineItems->toArray()
        );

        $coupleUserIds = array_values(array_filter([
            (int) $project->user_id,
            $project->co_planner_user_id ? (int) $project->co_planner_user_id : null,
        ]));

        $userInvitations = Invitation::query()
            ->whereIn('owner_user_id', $coupleUserIds)
            ->select(['id', 'wedding_id', 'slug', 'title', 'is_published'])
            ->latest()
            ->limit(15)
            ->get();

        $daysLeft = $project->wedding_date
            ? (int) Carbon::now('Asia/Ho_Chi_Minh')->startOfDay()->diffInDays($project->wedding_date->startOfDay(), false)
            : null;

        $giftSummary = $this->summarizeGifts($project, $budgetSummary);

        return view('client.pages.wedding.workspace', [
            'project' => $project,
            'isOwner' => $project->isOwner($request->user()) || $request->user()->isAdmin(),
            'floorplan' => $floorplan,
            'budgetSummary' => $budgetSummary,
            'giftSummary' => $giftSummary,
            'floorplanValidation' => $floorplanValidation,
            'timelineAnalysis' => $timelineAnalysis,
            'categories' => WeddingBudgetEngine::DEFAULT_CATEGORIES,
            'phases' => WeddingChecklistService::PHASES,
            'hallThemes' => WeddingSeatingAndTimelineEngine::HALL_THEMES,
            'tableGroups' => WeddingSeatingAndTimelineEngine::TABLE_GROUPS,
            'scriptTypes' => WeddingAiConciergeService::SCRIPT_TYPES,
            'crewRoles' => array_values((array) ($project->crew_roles_json ?: $this->seatingTimelineEngine->getDefaultCrewRoles())),
            'guestsPool' => array_values((array) ($project->guests_pool_json ?: [])),
            'userInvitations' => $userInvitations,
            'lunarMeta' => $this->resolveWeddingDateLunarMeta($project),
            'daysLeft' => $daysLeft,
            'planSummary' => $this->getUserQuotaSummary($request->user()),
            'inviteUrl' => route('wedding.invite.show', ['token' => $project->invite_token]),
            'publicShareUrl' => route('wedding.public_share.show', ['token' => $project->public_share_token]),
        ]);
    }

    public function pollWorkspaceState(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $project->loadMissing(['coPlanner:id,name']);

        return response()->json([
            'ok' => true,
            'revision' => $project->updated_at?->timestamp ?? 0,
            'updated_at_human' => $project->updated_at?->diffForHumans(),
            'last_updated_by_name' => $project->last_updated_by_name,
            'co_planner_name' => $project->coPlanner?->name,
        ]);
    }

    public function updateProject(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:180'],
            'groom_name' => ['sometimes', 'string', 'max:120'],
            'bride_name' => ['sometimes', 'string', 'max:120'],
            'groom_birth_year' => ['nullable', 'integer', 'min:1950', 'max:2015'],
            'bride_birth_year' => ['nullable', 'integer', 'min:1950', 'max:2015'],
            'wedding_date' => ['nullable', 'date'],
            'region_style' => ['sometimes', 'string', 'in:bac,trung,nam'],
            'wedding_style' => ['sometimes', 'string', 'in:nha_hang,ngoai_troi,toi_gian'],
            'hall_theme' => ['sometimes', 'string', 'in:royal_champagne,crimson_tradition,garden_sage,minimal_pearl'],
            'venue_name' => ['nullable', 'string', 'max:180'],
            'venue_address' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:draft,candidate,tentative,confirmed,completed'],
            'budget_total_vnd' => ['sometimes', 'integer', 'min:0', 'max:50000000000'],
            'guest_target' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'invitation_id' => ['nullable', 'integer'],
            'candidates_json' => ['nullable', 'array', 'max:5'],
            'ceremony_dates_json' => ['nullable', 'array'],
        ]);

        $validated['last_updated_by_name'] = $request->user()->name;
        $project->update($validated);

        return response()->json(['ok' => true, 'project' => $project->fresh()]);
    }

    public function updateSharingSettings(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $user = $request->user();

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:regenerate_invite,disconnect_partner,toggle_public_share,regenerate_public_share'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        $action = $validated['action'];

        if (in_array($action, ['regenerate_invite', 'regenerate_public_share'], true) && ! $project->isOwner($user) && ! $user->isAdmin()) {
            abort(403, 'Chỉ chủ sở hữu chính của hồ sơ mới có thể đổi mã liên kết.');
        }

        if ($action === 'regenerate_invite') {
            $project->update([
                'invite_token' => Str::random(36),
                'last_updated_by_name' => $user->name,
            ]);
        } elseif ($action === 'disconnect_partner') {
            $project->update([
                'co_planner_user_id' => null,
                'co_planner_joined_at' => null,
                'invite_token' => Str::random(36),
                'last_updated_by_name' => $user->name,
            ]);
        } elseif ($action === 'toggle_public_share') {
            $enabled = array_key_exists('enabled', $validated)
                ? (bool) $validated['enabled']
                : ! $project->public_share_enabled;

            $project->update([
                'public_share_enabled' => $enabled,
                'public_share_token' => $project->public_share_token ?: Str::random(36),
                'last_updated_by_name' => $user->name,
            ]);
        } elseif ($action === 'regenerate_public_share') {
            $project->update([
                'public_share_token' => Str::random(36),
                'public_share_enabled' => true,
                'last_updated_by_name' => $user->name,
            ]);
        }

        $project->refresh();

        return response()->json([
            'ok' => true,
            'public_share_enabled' => (bool) $project->public_share_enabled,
            'invite_url' => route('wedding.invite.show', ['token' => $project->invite_token]),
            'public_share_url' => route('wedding.public_share.show', ['token' => $project->public_share_token]),
            'has_co_planner' => $project->co_planner_user_id !== null,
        ]);
    }

    public function syncFromInvitation(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());

        $validated = $request->validate([
            'invitation_id' => ['required', 'integer'],
            'auto_seat' => ['nullable', 'boolean'],
        ]);

        $allowedOwners = array_values(array_filter([
            (int) $project->user_id,
            $project->co_planner_user_id ? (int) $project->co_planner_user_id : null,
        ]));

        $invitation = Invitation::query()
            ->with('wedding')
            ->where('id', (int) $validated['invitation_id'])
            ->whereIn('owner_user_id', $allowedOwners)
            ->firstOrFail();

        $wedding = $invitation->wedding;
        $importedGuests = 0;
        $importedGifts = 0;

        $existingPool = array_values((array) ($project->guests_pool_json ?: []));
        $poolIndex = [];
        foreach ($existingPool as $idx => $g) {
            $k = mb_strtolower(trim((string) ($g['name'] ?? '')), 'UTF-8');
            if ($k !== '') {
                $poolIndex[$k] = $idx;
            }
        }

        if ($wedding) {
            $guests = Guest::query()
                ->with('responses')
                ->where('wedding_id', $wedding->id)
                ->orderBy('id')
                ->get();

            foreach ($guests as $guest) {
                $attendees = $guest->actualAttendeesCount();
                if ($attendees <= 0) {
                    continue;
                }

                $name = trim((string) $guest->name);
                if ($name === '') {
                    continue;
                }

                $groupRaw = trim((string) ($guest->group_name ?: 'Khách mời'));
                $lowerGroup = mb_strtolower($groupRaw, 'UTF-8');
                $side = str_contains($lowerGroup, 'gái') ? 'bride' : (str_contains($lowerGroup, 'trai') ? 'groom' : 'joint');
                $mappedGroup = str_contains($lowerGroup, 'vip') || str_contains($lowerGroup, 'gia đình')
                    ? 'vip'
                    : (str_contains($lowerGroup, 'đồng nghiệp') ? 'colleagues' : (str_contains($lowerGroup, 'bạn') ? 'friends' : ($side === 'bride' ? 'bride_family' : ($side === 'groom' ? 'groom_family' : 'friends'))));

                $entry = [
                    'id' => 'inv_g_'.$guest->id,
                    'name' => $name,
                    'side' => $side,
                    'group' => $mappedGroup,
                    'attendees' => $attendees,
                    'phone' => (string) ($guest->phone ?? ''),
                    'table_hint' => (string) ($guest->table_name ?? ''),
                ];

                $normKey = mb_strtolower($name, 'UTF-8');
                if (isset($poolIndex[$normKey])) {
                    $existingPool[$poolIndex[$normKey]] = array_merge($existingPool[$poolIndex[$normKey]], $entry);
                } else {
                    $poolIndex[$normKey] = count($existingPool);
                    $existingPool[] = $entry;
                    $importedGuests++;
                }
            }

            // Đồng bộ Sổ mừng cưới từ Thiệp (idempotent theo source_ref)
            $weddingGifts = WeddingGift::query()->where('wedding_id', $wedding->id)->get();
            foreach ($weddingGifts as $wg) {
                $ref = 'wedding_gift:'.$wg->id;
                if ($project->gifts()->where('source_ref', $ref)->exists()) {
                    continue;
                }
                $grp = mb_strtolower(trim((string) ($wg->sender_group ?? '')), 'UTF-8');
                $side = str_contains($grp, 'gái') ? 'bride' : (str_contains($grp, 'trai') ? 'groom' : 'joint');

                $project->gifts()->create([
                    'guest_name' => trim((string) ($wg->sender_name ?: 'Khách mừng cưới')),
                    'side' => $side,
                    'group_name' => $wg->sender_group ?: 'Khách thiệp online',
                    'gift_type' => $wg->payment_method === 'bank_transfer' ? 'transfer' : 'cash',
                    'amount_vnd' => max(0, (int) $wg->amount),
                    'gold_chi' => 0,
                    'reciprocation_note' => $wg->notes,
                    'thanked' => (bool) $wg->is_acknowledged,
                    'source_ref' => $ref,
                ]);
                $importedGifts++;
            }
        }

        $floorplan = (array) ($project->floorplan_json ?: $this->seatingTimelineEngine->createDefaultFloorPlan((int) $project->guest_target));
        $seatedCount = 0;
        if ($request->boolean('auto_seat', true) && $existingPool !== []) {
            $autoResult = $this->seatingTimelineEngine->autoSeatGuests($floorplan, $existingPool, 10, false);
            $floorplan = $autoResult['floorplan'];
            $seatedCount = $autoResult['seated_guests'];
        }

        $project->update([
            'invitation_id' => $invitation->id,
            'guests_pool_json' => $existingPool,
            'floorplan_json' => $floorplan,
            'wedding_date' => $project->wedding_date ?: $wedding?->wedding_date,
            'last_updated_by_name' => $request->user()->name,
        ]);

        return response()->json([
            'ok' => true,
            'imported_guests' => $importedGuests,
            'total_pool_guests' => count($existingPool),
            'auto_seated_guests' => $seatedCount,
            'imported_gifts' => $importedGifts,
            'floorplan' => $floorplan,
            'guests_pool' => $existingPool,
            'message' => "Đã đồng bộ thành công với thiệp \"{$invitation->title}\": +{$importedGuests} khách mời RSVP, xếp chỗ {$seatedCount} nhóm khách lên Sảnh 3D và +{$importedGifts} khoản tiền mừng.",
        ]);
    }

    public function exportCalendarIcs(Request $request, string $slug): Response
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $project->load('tasks');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//May Hen Wedding Planner 3D//mayhen.vn//VI',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escapeIcsText($project->title.' - Kế hoạch cưới Mây Hẹn'),
            'X-WR-TIMEZONE:Asia/Ho_Chi_Minh',
        ];

        $dtStamp = gmdate('Ymd\THis\Z');

        if ($project->wedding_date) {
            $dStart = $project->wedding_date->format('Ymd');
            $dEnd = $project->wedding_date->copy()->addDay()->format('Ymd');
            $lines = array_merge($lines, [
                'BEGIN:VEVENT',
                'UID:mayhen-wedding-main-'.$project->id.'@mayhen.vn',
                'DTSTAMP:'.$dtStamp,
                'DTSTART;VALUE=DATE:'.$dStart,
                'DTEND;VALUE=DATE:'.$dEnd,
                'SUMMARY:'.$this->escapeIcsText('💍 NGÀY CƯỚI TRỌNG ĐẠI: '.$project->title),
                'DESCRIPTION:'.$this->escapeIcsText('Hồ sơ kế hoạch cưới trực tuyến trên Mây Hẹn: '.route('wedding.workspace.show', ['slug' => $project->slug])),
                'BEGIN:VALARM',
                'TRIGGER:-P1D',
                'ACTION:DISPLAY',
                'DESCRIPTION:'.$this->escapeIcsText('Ngày mai là Ngày Cưới Trọng Đại!'),
                'END:VALARM',
                'END:VEVENT',
            ]);
        }

        foreach ($project->tasks as $task) {
            if (! $task->due_date || $task->status === 'done') {
                continue;
            }
            $dStart = $task->due_date->format('Ymd');
            $dEnd = $task->due_date->copy()->addDay()->format('Ymd');
            $lines = array_merge($lines, [
                'BEGIN:VEVENT',
                'UID:mayhen-wedding-task-'.$project->id.'-'.$task->id.'@mayhen.vn',
                'DTSTAMP:'.$dtStamp,
                'DTSTART;VALUE=DATE:'.$dStart,
                'DTEND;VALUE=DATE:'.$dEnd,
                'SUMMARY:'.$this->escapeIcsText('[Plan Cưới Mây Hẹn] '.$task->title),
                'DESCRIPTION:'.$this->escapeIcsText('Giai đoạn: '.$task->phase.' | Phụ trách: '.($task->assignee ?: 'Cặp đôi').($task->notes ? ' | Lưu ý: '.$task->notes : '')),
                'BEGIN:VALARM',
                'TRIGGER:-PT15H',
                'ACTION:DISPLAY',
                'DESCRIPTION:'.$this->escapeIcsText('Nhắc lịch chuẩn bị cưới: '.$task->title),
                'END:VALARM',
                'END:VEVENT',
            ]);
        }

        $lines[] = 'END:VCALENDAR';
        $icsContent = implode("\r\n", $lines)."\r\n";

        return response($icsContent, 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="lich-cuoi-'.$project->slug.'.ics"',
        ]);
    }

    public function destroyProject(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        if (! $project->isOwner($request->user()) && ! $request->user()->isAdmin()) {
            abort(403, 'Chỉ chủ sở hữu chính mới có quyền xóa vĩnh viễn hồ sơ kế hoạch cưới.');
        }

        $project->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('wedding.workspace.index')->with('success', 'Đã xóa hồ sơ tổ chức đám cưới.');
    }

    /* --- Tasks CRUD + Standard Enrichment + Dependency Cycle Check --- */

    public function storeTask(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $validated = $request->validate([
            'phase' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:220'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['nullable', 'string', 'in:low,medium,high'],
            'status' => ['nullable', 'string', 'in:todo,in_progress,done'],
            'assignee' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'depends_on_task_id' => ['nullable', 'integer'],
        ]);

        $task = $project->tasks()->create([
            'phase' => $validated['phase'] ?? array_key_first(WeddingChecklistService::PHASES),
            'title' => $validated['title'],
            'due_date' => $validated['due_date'] ?? null,
            'priority' => $validated['priority'] ?? 'medium',
            'status' => $validated['status'] ?? 'todo',
            'assignee' => $validated['assignee'] ?? 'Cô dâu & Chú rể',
            'notes' => $validated['notes'] ?? null,
            'depends_on_task_id' => $validated['depends_on_task_id'] ?? null,
            'sort_order' => ((int) $project->tasks()->max('sort_order')) + 10,
        ]);

        $this->touchProjectActor($project, $request->user());

        return response()->json([
            'ok' => true,
            'task' => $this->serializeTask($task),
            'stats' => $this->computeTaskStats($project),
        ]);
    }

    public function enrichStandardTasks(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $existingTitles = $project->tasks()
            ->pluck('title')
            ->map(static fn ($t) => mb_strtolower(trim((string) $t), 'UTF-8'))
            ->flip()
            ->all();

        $starters = $this->checklistService->generateStarterTasks(
            $project->wedding_date?->toDateString(),
            (string) ($project->region_style ?: 'bac'),
            (string) ($project->wedding_style ?: 'nha_hang')
        );

        $added = 0;
        $maxOrder = (int) $project->tasks()->max('sort_order');
        foreach ($starters as $st) {
            $norm = mb_strtolower(trim((string) $st['title']), 'UTF-8');
            if (isset($existingTitles[$norm])) {
                continue;
            }
            $maxOrder += 10;
            $project->tasks()->create([
                'code' => $st['code'],
                'phase' => $st['phase'],
                'title' => $st['title'],
                'due_date' => $st['due_date'],
                'priority' => $st['priority'],
                'status' => 'todo',
                'assignee' => $st['assignee'],
                'notes' => $st['notes'] ?? null,
                'sort_order' => $maxOrder,
            ]);
            $existingTitles[$norm] = true;
            $added++;
        }

        $this->touchProjectActor($project, $request->user());

        return response()->json([
            'ok' => true,
            'added' => $added,
            'message' => $added > 0
                ? "Đã bổ sung thêm {$added} đầu việc thực chiến chuẩn văn hóa Việt Nam vào kế hoạch!"
                : 'Hồ sơ của bạn đã có đầy đủ toàn bộ đầu việc chuẩn Việt Nam.',
        ]);
    }

    public function updateTask(Request $request, string $slug, int $taskId): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $task = $project->tasks()->where('id', $taskId)->firstOrFail();

        $validated = $request->validate([
            'phase' => ['sometimes', 'string', 'max:100'],
            'title' => ['sometimes', 'string', 'max:220'],
            'status' => ['sometimes', 'string', 'in:todo,in_progress,done'],
            'priority' => ['sometimes', 'string', 'in:low,medium,high'],
            'due_date' => ['nullable', 'date'],
            'assignee' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'depends_on_task_id' => ['nullable', 'integer'],
        ]);

        if (array_key_exists('depends_on_task_id', $validated)) {
            $depMap = $project->tasks()->pluck('depends_on_task_id', 'id')->toArray();
            try {
                $this->checklistService->assertValidDependency($task->id, $validated['depends_on_task_id'], $depMap);
            } catch (InvalidArgumentException $e) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
        }

        $task->update($validated);
        $this->touchProjectActor($project, $request->user());

        return response()->json([
            'ok' => true,
            'task' => $this->serializeTask($task->fresh()),
            'stats' => $this->computeTaskStats($project),
        ]);
    }

    public function destroyTask(Request $request, string $slug, int $taskId): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $task = $project->tasks()->where('id', $taskId)->firstOrFail();
        $project->tasks()->where('depends_on_task_id', $task->id)->update(['depends_on_task_id' => null]);
        $task->delete();
        $this->touchProjectActor($project, $request->user());

        return response()->json([
            'ok' => true,
            'stats' => $this->computeTaskStats($project),
        ]);
    }

    /* --- Budget CRUD + Export CSV --- */

    public function storeExpense(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:180'],
            'payer_side' => ['nullable', 'string', 'in:couple,groom_family,bride_family,other'],
            'status' => ['nullable', 'string', 'in:planned,quoted,committed,partially_paid,paid,cancelled'],
            'budgeted_vnd' => ['nullable', 'integer', 'min:0'],
            'estimated_vnd' => ['nullable', 'integer', 'min:0'],
            'committed_vnd' => ['nullable', 'integer', 'min:0'],
            'deposit_vnd' => ['nullable', 'integer', 'min:0'],
            'paid_vnd' => ['nullable', 'integer', 'min:0'],
            'refunded_vnd' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $deposit = (int) ($validated['deposit_vnd'] ?? 0);
        $paid = max($deposit, (int) ($validated['paid_vnd'] ?? 0));

        $expense = $project->expenses()->create([
            'category' => $validated['category'],
            'title' => $validated['title'],
            'payer_side' => $validated['payer_side'] ?? 'couple',
            'status' => $validated['status'] ?? 'planned',
            'budgeted_vnd' => (int) ($validated['budgeted_vnd'] ?? 0),
            'estimated_vnd' => (int) ($validated['estimated_vnd'] ?? 0),
            'committed_vnd' => (int) ($validated['committed_vnd'] ?? 0),
            'deposit_vnd' => $deposit,
            'paid_vnd' => $paid,
            'refunded_vnd' => (int) ($validated['refunded_vnd'] ?? 0),
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->touchProjectActor($project, $request->user());
        $summary = $this->budgetEngine->summarize((int) $project->budget_total_vnd, $project->expenses()->get()->toArray());

        return response()->json([
            'ok' => true,
            'expense' => $expense,
            'summary' => $summary,
            'gift_summary' => $this->summarizeGifts($project, $summary),
        ]);
    }

    public function updateExpense(Request $request, string $slug, int $expenseId): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $expense = $project->expenses()->where('id', $expenseId)->firstOrFail();

        $validated = $request->validate([
            'category' => ['sometimes', 'string', 'max:50'],
            'title' => ['sometimes', 'string', 'max:180'],
            'payer_side' => ['sometimes', 'string', 'in:couple,groom_family,bride_family,other'],
            'status' => ['sometimes', 'string', 'in:planned,quoted,committed,partially_paid,paid,cancelled'],
            'budgeted_vnd' => ['sometimes', 'integer', 'min:0'],
            'estimated_vnd' => ['sometimes', 'integer', 'min:0'],
            'committed_vnd' => ['sometimes', 'integer', 'min:0'],
            'deposit_vnd' => ['sometimes', 'integer', 'min:0'],
            'paid_vnd' => ['sometimes', 'integer', 'min:0'],
            'refunded_vnd' => ['sometimes', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (isset($validated['deposit_vnd']) || isset($validated['paid_vnd'])) {
            $dep = (int) ($validated['deposit_vnd'] ?? $expense->deposit_vnd);
            $paid = (int) ($validated['paid_vnd'] ?? $expense->paid_vnd);
            $validated['paid_vnd'] = max($dep, $paid);
        }

        $expense->update($validated);
        $this->touchProjectActor($project, $request->user());
        $summary = $this->budgetEngine->summarize((int) $project->budget_total_vnd, $project->expenses()->get()->toArray());

        return response()->json([
            'ok' => true,
            'expense' => $expense->fresh(),
            'summary' => $summary,
            'gift_summary' => $this->summarizeGifts($project, $summary),
        ]);
    }

    public function destroyExpense(Request $request, string $slug, int $expenseId): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $project->expenses()->where('id', $expenseId)->firstOrFail()->delete();
        $this->touchProjectActor($project, $request->user());
        $summary = $this->budgetEngine->summarize((int) $project->budget_total_vnd, $project->expenses()->get()->toArray());

        return response()->json([
            'ok' => true,
            'summary' => $summary,
            'gift_summary' => $this->summarizeGifts($project, $summary),
        ]);
    }

    public function exportBudgetCsv(Request $request, string $slug): Response
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $csv = $this->budgetEngine->exportCsv($project->title, $project->expenses()->get()->toArray());
        $filename = 'ngan-sach-cuoi-'.$project->slug.'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /* --- Private Gift Money Ledger & Net Reconciliation CRUD --- */

    public function storeGift(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $validated = $request->validate([
            'guest_name' => ['required', 'string', 'max:140'],
            'side' => ['nullable', 'string', 'in:groom,bride,joint'],
            'group_name' => ['nullable', 'string', 'max:60'],
            'gift_type' => ['nullable', 'string', 'in:cash,transfer,gold'],
            'amount_vnd' => ['nullable', 'integer', 'min:0', 'max:10000000000'],
            'gold_chi' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'reciprocation_note' => ['nullable', 'string', 'max:255'],
            'thanked' => ['nullable', 'boolean'],
        ]);

        $gift = $project->gifts()->create([
            'guest_name' => $validated['guest_name'],
            'side' => $validated['side'] ?? 'joint',
            'group_name' => $validated['group_name'] ?? 'Bạn bè',
            'gift_type' => $validated['gift_type'] ?? 'cash',
            'amount_vnd' => (int) ($validated['amount_vnd'] ?? 0),
            'gold_chi' => round((float) ($validated['gold_chi'] ?? 0), 2),
            'reciprocation_note' => $validated['reciprocation_note'] ?? null,
            'thanked' => (bool) ($validated['thanked'] ?? false),
        ]);

        $this->touchProjectActor($project, $request->user());
        $budgetSummary = $this->budgetEngine->summarize((int) $project->budget_total_vnd, $project->expenses()->get()->toArray());

        return response()->json([
            'ok' => true,
            'gift' => $gift,
            'gift_summary' => $this->summarizeGifts($project, $budgetSummary),
        ]);
    }

    public function updateGift(Request $request, string $slug, int $giftId): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $gift = $project->gifts()->where('id', $giftId)->firstOrFail();

        $validated = $request->validate([
            'guest_name' => ['sometimes', 'string', 'max:140'],
            'side' => ['sometimes', 'string', 'in:groom,bride,joint'],
            'group_name' => ['sometimes', 'string', 'max:60'],
            'gift_type' => ['sometimes', 'string', 'in:cash,transfer,gold'],
            'amount_vnd' => ['sometimes', 'integer', 'min:0', 'max:10000000000'],
            'gold_chi' => ['sometimes', 'numeric', 'min:0', 'max:999'],
            'reciprocation_note' => ['nullable', 'string', 'max:255'],
            'thanked' => ['sometimes', 'boolean'],
        ]);

        $gift->update($validated);
        $this->touchProjectActor($project, $request->user());
        $budgetSummary = $this->budgetEngine->summarize((int) $project->budget_total_vnd, $project->expenses()->get()->toArray());

        return response()->json([
            'ok' => true,
            'gift' => $gift->fresh(),
            'gift_summary' => $this->summarizeGifts($project, $budgetSummary),
        ]);
    }

    public function destroyGift(Request $request, string $slug, int $giftId): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $project->gifts()->where('id', $giftId)->firstOrFail()->delete();
        $this->touchProjectActor($project, $request->user());
        $budgetSummary = $this->budgetEngine->summarize((int) $project->budget_total_vnd, $project->expenses()->get()->toArray());

        return response()->json([
            'ok' => true,
            'gift_summary' => $this->summarizeGifts($project, $budgetSummary),
        ]);
    }

    public function exportGiftsCsv(Request $request, string $slug): Response
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $gifts = $project->gifts()->orderBy('side')->orderBy('guest_name')->get();

        $sanitize = static function (?string $v): string {
            $s = trim((string) $v);
            if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $s = "'".$s;
            }

            return '"'.str_replace('"', '""', $s).'"';
        };

        $rows = [
            "\xEF\xBB\xBFKhách mừng,Phía gia đình,Nhóm quan hệ,Hình thức,Số tiền (VND),Vàng cưới (chỉ),Đã cảm ơn,Ghi chú đáp lễ sau này",
        ];

        foreach ($gifts as $g) {
            $sideLabel = match ($g->side) {
                'groom' => 'Nhà trai',
                'bride' => 'Nhà gái',
                default => 'Khách chung',
            };
            $typeLabel = match ($g->gift_type) {
                'transfer' => 'Chuyển khoản QR',
                'gold' => 'Vàng cưới',
                default => 'Phong bì tiền mặt',
            };
            $rows[] = implode(',', [
                $sanitize($g->guest_name),
                $sanitize($sideLabel),
                $sanitize($g->group_name),
                $sanitize($typeLabel),
                (int) $g->amount_vnd,
                number_format((float) $g->gold_chi, 2, '.', ''),
                $g->thanked ? '"Đã cảm ơn"' : '"Chưa"',
                $sanitize($g->reciprocation_note),
            ]);
        }

        return response(implode("\r\n", $rows)."\r\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="so-tien-mung-'.$project->slug.'.csv"',
        ]);
    }

    /* --- 3D Banquet Hall, 2D Floor Plan & Smart Auto-Seat --- */

    public function saveFloorPlan(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $validated = $request->validate([
            'floorplan' => ['required', 'array'],
            'floorplan.room_width' => ['required', 'integer', 'min:300', 'max:2400'],
            'floorplan.room_height' => ['required', 'integer', 'min:240', 'max:2000'],
            'floorplan.tables' => ['required', 'array', 'max:150'],
            'floorplan.theme' => ['nullable', 'string', 'in:royal_champagne,crimson_tradition,garden_sage,minimal_pearl'],
        ]);

        $plan = $validated['floorplan'];
        $theme = (string) ($plan['theme'] ?? $project->hall_theme ?? 'royal_champagne');
        $plan['theme'] = $theme;

        $validation = $this->seatingTimelineEngine->validateFloorPlan($plan);
        $project->update([
            'floorplan_json' => $plan,
            'hall_theme' => $theme,
            'last_updated_by_name' => $request->user()->name,
        ]);

        return response()->json(['ok' => true, 'validation' => $validation, 'floorplan' => $plan]);
    }

    public function saveGuestsPool(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $validated = $request->validate([
            'guests_pool' => ['required', 'array', 'max:1500'],
            'guests_pool.*.name' => ['required', 'string', 'max:140'],
            'guests_pool.*.side' => ['nullable', 'string', 'in:groom,bride,joint'],
            'guests_pool.*.group' => ['nullable', 'string', 'max:40'],
            'guests_pool.*.attendees' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $pool = array_values(array_map(static function (array $g, int $idx): array {
            return [
                'id' => (string) ($g['id'] ?? ('g_'.($idx + 1))),
                'name' => trim((string) $g['name']),
                'side' => (string) ($g['side'] ?? 'joint'),
                'group' => (string) ($g['group'] ?? 'friends'),
                'attendees' => max(1, (int) ($g['attendees'] ?? 1)),
            ];
        }, $validated['guests_pool'], array_keys($validated['guests_pool'])));

        $project->update([
            'guests_pool_json' => $pool,
            'last_updated_by_name' => $request->user()->name,
        ]);

        return response()->json(['ok' => true, 'guests_pool' => $pool]);
    }

    public function autoSeatFloorPlan(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $validated = $request->validate([
            'seats_per_table' => ['nullable', 'integer', 'min:6', 'max:16'],
            'reset_existing' => ['nullable', 'boolean'],
            'guests_pool' => ['nullable', 'array', 'max:1500'],
        ]);

        $pool = isset($validated['guests_pool']) && is_array($validated['guests_pool'])
            ? $validated['guests_pool']
            : (array) ($project->guests_pool_json ?: []);

        $floorplan = (array) ($project->floorplan_json ?: $this->seatingTimelineEngine->createDefaultFloorPlan((int) $project->guest_target));
        $result = $this->seatingTimelineEngine->autoSeatGuests(
            $floorplan,
            $pool,
            (int) ($validated['seats_per_table'] ?? 10),
            (bool) ($validated['reset_existing'] ?? true)
        );

        $validation = $this->seatingTimelineEngine->validateFloorPlan($result['floorplan']);
        $project->update([
            'guests_pool_json' => $pool,
            'floorplan_json' => $result['floorplan'],
            'last_updated_by_name' => $request->user()->name,
        ]);

        return response()->json([
            'ok' => true,
            'floorplan' => $result['floorplan'],
            'seated_guests' => $result['seated_guests'],
            'seated_seats' => $result['seated_seats'],
            'added_tables' => $result['added_tables'],
            'validation' => $validation,
        ]);
    }

    /* --- 3-Session Timeline CRUD + Crew Roles --- */

    public function storeTimelineItem(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $validated = $request->validate([
            'event_group' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:180'],
            'start_time' => ['required', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'end_time' => ['required', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'location' => ['nullable', 'string', 'max:180'],
            'assignee' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:400'],
        ]);

        $validated['event_group'] = $validated['event_group'] ?: '3. Tiệc Cưới Nhà Hàng — Đón Khách & Khai Tiệc';
        $item = $project->timelineItems()->create($validated);
        $this->touchProjectActor($project, $request->user());
        $analysis = $this->seatingTimelineEngine->detectTimelineConflicts($project->timelineItems()->get()->toArray());

        return response()->json(['ok' => true, 'item' => $item, 'analysis' => $analysis]);
    }

    public function updateTimelineItem(Request $request, string $slug, int $itemId): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $item = $project->timelineItems()->where('id', $itemId)->firstOrFail();

        $validated = $request->validate([
            'event_group' => ['sometimes', 'string', 'max:80'],
            'title' => ['sometimes', 'string', 'max:180'],
            'start_time' => ['sometimes', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'end_time' => ['sometimes', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'location' => ['nullable', 'string', 'max:180'],
            'assignee' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:400'],
        ]);

        $item->update($validated);
        $this->touchProjectActor($project, $request->user());
        $analysis = $this->seatingTimelineEngine->detectTimelineConflicts($project->timelineItems()->get()->toArray());

        return response()->json(['ok' => true, 'item' => $item->fresh(), 'analysis' => $analysis]);
    }

    public function seedThreeSessionTimeline(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $existingTitles = $project->timelineItems()
            ->pluck('title')
            ->map(static fn ($t) => mb_strtolower(trim((string) $t), 'UTF-8'))
            ->flip()
            ->all();

        $added = 0;
        $order = (int) $project->timelineItems()->max('sort_order');
        foreach ($this->seatingTimelineEngine->getDefaultThreeSessionTimeline() as $slot) {
            $norm = mb_strtolower(trim((string) $slot['title']), 'UTF-8');
            if (isset($existingTitles[$norm])) {
                continue;
            }
            $order += 10;
            $project->timelineItems()->create(array_merge($slot, ['sort_order' => $order]));
            $added++;
        }

        $this->touchProjectActor($project, $request->user());
        $analysis = $this->seatingTimelineEngine->detectTimelineConflicts($project->timelineItems()->get()->toArray());

        return response()->json([
            'ok' => true,
            'added' => $added,
            'analysis' => $analysis,
        ]);
    }

    public function destroyTimelineItem(Request $request, string $slug, int $itemId): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $project->timelineItems()->where('id', $itemId)->firstOrFail()->delete();
        $this->touchProjectActor($project, $request->user());
        $analysis = $this->seatingTimelineEngine->detectTimelineConflicts($project->timelineItems()->get()->toArray());

        return response()->json(['ok' => true, 'analysis' => $analysis]);
    }

    public function saveCrewRoles(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $validated = $request->validate([
            'crew_roles' => ['required', 'array', 'max:30'],
            'crew_roles.*.role_label' => ['required', 'string', 'max:140'],
            'crew_roles.*.assignee_name' => ['nullable', 'string', 'max:120'],
            'crew_roles.*.phone' => ['nullable', 'string', 'max:40'],
            'crew_roles.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $roles = array_values(array_map(static function (array $r, int $idx): array {
            return [
                'role_key' => (string) ($r['role_key'] ?? ('role_'.($idx + 1))),
                'role_label' => trim((string) $r['role_label']),
                'assignee_name' => trim((string) ($r['assignee_name'] ?? '')),
                'phone' => trim((string) ($r['phone'] ?? '')),
                'note' => trim((string) ($r['note'] ?? '')),
            ];
        }, $validated['crew_roles'], array_keys($validated['crew_roles'])));

        $project->update([
            'crew_roles_json' => $roles,
            'last_updated_by_name' => $request->user()->name,
        ]);

        return response()->json(['ok' => true, 'crew_roles' => $roles]);
    }

    /* --- Vendor Quote Comparison CRUD --- */

    public function storeVendor(Request $request, string $slug): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'quote_vnd' => ['nullable', 'integer', 'min:0'],
            'deposit_vnd' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'in:shortlisted,contacted,quoted,booked,rejected'],
            'pros' => ['nullable', 'string', 'max:400'],
            'cons' => ['nullable', 'string', 'max:400'],
            'notes' => ['nullable', 'string', 'max:400'],
        ]);

        $vendor = $project->vendors()->create([
            'category' => $validated['category'],
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'quote_vnd' => (int) ($validated['quote_vnd'] ?? 0),
            'deposit_vnd' => (int) ($validated['deposit_vnd'] ?? 0),
            'status' => $validated['status'] ?? 'shortlisted',
            'pros' => $validated['pros'] ?? null,
            'cons' => $validated['cons'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->touchProjectActor($project, $request->user());

        return response()->json(['ok' => true, 'vendor' => $vendor]);
    }

    public function updateVendor(Request $request, string $slug, int $vendorId): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $vendor = $project->vendors()->where('id', $vendorId)->firstOrFail();

        $validated = $request->validate([
            'category' => ['sometimes', 'string', 'max:60'],
            'name' => ['sometimes', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'quote_vnd' => ['sometimes', 'integer', 'min:0'],
            'deposit_vnd' => ['sometimes', 'integer', 'min:0'],
            'status' => ['sometimes', 'string', 'in:shortlisted,contacted,quoted,booked,rejected'],
            'pros' => ['nullable', 'string', 'max:400'],
            'cons' => ['nullable', 'string', 'max:400'],
            'notes' => ['nullable', 'string', 'max:400'],
        ]);

        $vendor->update($validated);
        $this->touchProjectActor($project, $request->user());

        return response()->json(['ok' => true, 'vendor' => $vendor->fresh()]);
    }

    public function destroyVendor(Request $request, string $slug, int $vendorId): JsonResponse
    {
        $project = $this->findAccessibleProjectOrAbort($slug, $request->user());
        $project->vendors()->where('id', $vendorId)->firstOrFail()->delete();
        $this->touchProjectActor($project, $request->user());

        return response()->json(['ok' => true]);
    }

    /* =========================================================================
     * HELPERS (Co-Planner Access Isolation + Lunar Badge + Gift Reconciliation)
     * ========================================================================= */

    protected function findAccessibleProjectOrAbort(string $slug, ?User $user): WeddingProject
    {
        $project = WeddingProject::query()->where('slug', $slug)->firstOrFail();
        if (! $user || (! $project->canBeAccessedBy($user) && ! $user->isAdmin())) {
            abort(403, 'Bạn không có quyền truy cập hồ sơ tổ chức đám cưới này.');
        }

        return $project;
    }

    protected function touchProjectActor(WeddingProject $project, ?User $user): void
    {
        if (! $user) {
            return;
        }
        $project->update(['last_updated_by_name' => $user->name]);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function resolveWeddingDateLunarMeta(WeddingProject $project): ?array
    {
        if (! $project->wedding_date) {
            return null;
        }

        try {
            $res = $this->dateEngine->compareCandidateDates(
                [$project->wedding_date->toDateString()],
                [
                    'activity' => 'le_thanh_hon',
                    'groom_year' => $project->groom_birth_year,
                    'bride_year' => $project->bride_birth_year,
                ]
            );

            return $res['candidates'][0] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $budgetSummary
     * @return array<string, mixed>
     */
    protected function summarizeGifts(WeddingProject $project, array $budgetSummary): array
    {
        $gifts = $project->gifts()->get();
        $totalVnd = (int) $gifts->sum('amount_vnd');
        $totalGoldChi = round((float) $gifts->sum('gold_chi'), 2);
        $groomVnd = (int) $gifts->where('side', 'groom')->sum('amount_vnd');
        $brideVnd = (int) $gifts->where('side', 'bride')->sum('amount_vnd');
        $jointVnd = (int) $gifts->where('side', 'joint')->sum('amount_vnd');
        $thankedCount = $gifts->where('thanked', true)->count();

        $effectiveCost = (int) (($budgetSummary['total_committed_vnd'] ?? 0) > 0
            ? $budgetSummary['total_committed_vnd']
            : ($budgetSummary['project_budget_vnd'] ?? $project->budget_total_vnd));

        return [
            'count' => $gifts->count(),
            'total_vnd' => $totalVnd,
            'total_gold_chi' => $totalGoldChi,
            'groom_vnd' => $groomVnd,
            'bride_vnd' => $brideVnd,
            'joint_vnd' => $jointVnd,
            'thanked_count' => $thankedCount,
            'unthanked_count' => max(0, $gifts->count() - $thankedCount),
            'effective_cost_vnd' => $effectiveCost,
            'net_balance_vnd' => $totalVnd - $effectiveCost,
            'coverage_percent' => $effectiveCost > 0 ? min(999, (int) round(($totalVnd / $effectiveCost) * 100)) : 0,
        ];
    }

    /**
     * @return array<string, int>
     */
    protected function computeTaskStats(WeddingProject $project): array
    {
        $today = Carbon::now('Asia/Ho_Chi_Minh')->startOfDay();
        $tasks = $project->tasks()->get();
        $total = $tasks->count();
        $done = $tasks->where('status', 'done')->count();
        $inProgress = $tasks->where('status', 'in_progress')->count();
        $overdue = $tasks->filter(static fn ($t) => $t->status !== 'done' && $t->due_date && $t->due_date->lt($today))->count();

        return [
            'total' => $total,
            'done' => $done,
            'in_progress' => $inProgress,
            'todo' => max(0, $total - $done - $inProgress),
            'overdue' => $overdue,
            'percent' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
        ];
    }

    /**
     * @param  WeddingTask  $task
     * @return array<string, mixed>
     */
    protected function serializeTask($task): array
    {
        $today = Carbon::now('Asia/Ho_Chi_Minh')->startOfDay();
        $isOverdue = $task->status !== 'done' && $task->due_date !== null && $task->due_date->lt($today);

        return [
            'id' => $task->id,
            'code' => $task->code,
            'phase' => $task->phase,
            'title' => $task->title,
            'due_date' => $task->due_date?->toDateString(),
            'due_label' => $task->due_date?->format('d/m/Y') ?? 'Chưa đặt hạn',
            'priority' => $task->priority,
            'status' => $task->status,
            'assignee' => $task->assignee,
            'notes' => $task->notes,
            'is_overdue' => $isOverdue,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildLandingDemoFloorplan(): array
    {
        $plan = $this->seatingTimelineEngine->createDefaultFloorPlan(120);
        $sampleGuests = [
            ['Bố mẹ Chú rể', 'Bác Cả Minh (2 khách)', 'Chú Tuấn & Thím Lan (2 khách)', 'Cô Hương (2 khách)', 'Ông bà Nội (2 khách)'],
            ['Bố mẹ Cô dâu', 'Ông bà Ngoại (2 khách)', 'Bác Hai Hùng (2 khách)', 'Dì Mai & Dượng Nam (2 khách)', 'Cậu Hoàng'],
            ['Gia đình anh Quang (3 khách)', 'Gia đình chị Thảo (3 khách)', 'Chú Bảy Thành (2 khách)', 'Anh Khôi & chị Vy (2 khách)'],
            ['Gia đình chị Ngọc (3 khách)', 'Dì Út Liên (2 khách)', 'Anh Phúc & chị Hân (2 khách)', 'Cô giáo Thanh (2 khách)'],
            ['Nhóm Đại học Bách Khoa (6 khách)', 'Minh Đức & bạn gái (2 khách)', 'Quốc Bảo', 'Thành Đạt'],
            ['Nhóm Đại học Ngoại Thương (6 khách)', 'Thu Hà & chồng (2 khách)', 'Ngọc Ánh', 'Khánh Linh'],
        ];

        foreach ($plan['tables'] as $idx => &$table) {
            $table['guests'] = $sampleGuests[$idx] ?? ['Khách mời danh dự (8 khách)'];
        }
        unset($table);

        return $plan;
    }

    protected function escapeIcsText(string $text): string
    {
        $clean = str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', ''], $text);

        return trim($clean);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getUserQuotaSummary(?User $user): array
    {
        $tier = 'free';
        if ($user) {
            if ($user->isAdmin()) {
                $tier = 'pro';
            } else {
                $this->planAccess->syncExpiredUserPlanIfNeeded($user);
                $tier = $this->planAccess->normalizeTier($user->current_plan_slug ?? 'premium');
            }
        }
        $cfg = self::PLAN_QUOTAS[$tier] ?? self::PLAN_QUOTAS['free'];
        $todayKey = $user ? "wedding_ai_daily:{$user->id}:".now('Asia/Ho_Chi_Minh')->toDateString() : '';
        $usedAi = $user ? (int) Cache::get($todayKey, 0) : 0;

        return [
            'tier' => $tier,
            'tier_label' => $this->planAccess->getTierLabel($tier),
            'max_projects' => $cfg['max_projects'],
            'daily_ai' => $cfg['daily_ai'],
            'used_ai_today' => $usedAi,
            'remaining_ai_today' => max(0, $cfg['daily_ai'] - $usedAi),
        ];
    }

    protected function checkAndConsumeAiQuota(User $user): ?string
    {
        $summary = $this->getUserQuotaSummary($user);
        $cfg = self::PLAN_QUOTAS[$summary['tier']] ?? self::PLAN_QUOTAS['free'];

        $cooldownKey = "wedding_ai_cooldown:{$user->id}";
        if (Cache::has($cooldownKey)) {
            return "Vui lòng đợi {$cfg['cooldown_sec']} giây giữa các lượt gọi AI Wedding Concierge.";
        }

        $todayKey = "wedding_ai_daily:{$user->id}:".now('Asia/Ho_Chi_Minh')->toDateString();
        $dbCount = WeddingScript::query()
            ->where('user_id', $user->id)
            ->where('source', 'ai')
            ->whereDate('created_at', now('Asia/Ho_Chi_Minh')->toDateString())
            ->count();
        $cacheCount = (int) Cache::get($todayKey, 0);
        $used = max($dbCount, $cacheCount);

        if ($used >= $cfg['daily_ai']) {
            return "Bạn đã dùng hết {$cfg['daily_ai']} lượt AI Wedding Concierge hôm nay của {$summary['tier_label']}. Bạn vẫn có thể sử dụng Mẫu Biên Tập Chuẩn miễn phí không giới hạn.";
        }

        Cache::put($todayKey, $used + 1, now('Asia/Ho_Chi_Minh')->endOfDay());
        Cache::put($cooldownKey, 1, now()->addSeconds($cfg['cooldown_sec']));

        return null;
    }
}
