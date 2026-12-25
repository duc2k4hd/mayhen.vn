<?php

use App\Http\Controllers\Admin\SupportImpersonationController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Api\V1\DeveloperApiController;
use App\Http\Controllers\Client\AccountController;
use App\Http\Controllers\Client\AiChatbotController;
use App\Http\Controllers\Client\AiCopywriterController;
use App\Http\Controllers\Client\AnnouncementInteractionController;
use App\Http\Controllers\Client\AuthController;
use App\Http\Controllers\Client\BaziController;
use App\Http\Controllers\Client\BlogController as ClientBlogController;
use App\Http\Controllers\Client\CalendarController;
use App\Http\Controllers\Client\CeremonyForkController;
use App\Http\Controllers\Client\CheckInController;
use App\Http\Controllers\Client\CheckoutController;
use App\Http\Controllers\Client\ClientDocsController;
use App\Http\Controllers\Client\ClientSupportController;
use App\Http\Controllers\Client\CommunityController;
use App\Http\Controllers\Client\CommunityStoryController;
use App\Http\Controllers\Client\CompanionCardController;
use App\Http\Controllers\Client\ContentReportController;
use App\Http\Controllers\Client\CookieConsentController;
use App\Http\Controllers\Client\CuratedInvitationController;
use App\Http\Controllers\Client\CustomDomainController;
use App\Http\Controllers\Client\CustomerReviewController;
use App\Http\Controllers\Client\DuplicateGuestController;
use App\Http\Controllers\Client\EmergencyOfflinePackController;
use App\Http\Controllers\Client\EventInvitationController;
use App\Http\Controllers\Client\FamilyApprovalController;
use App\Http\Controllers\Client\FamilyPortalController;
use App\Http\Controllers\Client\FamilyTreeController;
use App\Http\Controllers\Client\ForgotPasswordController;
use App\Http\Controllers\Client\GentleReminderController;
use App\Http\Controllers\Client\GiftManagementController;
use App\Http\Controllers\Client\GoogleAuthController;
use App\Http\Controllers\Client\GuestController;
use App\Http\Controllers\Client\GuestTableFinderController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\HouseholdRsvpController;
use App\Http\Controllers\Client\IchingController;
use App\Http\Controllers\Client\InvitationAnalyticsController;
use App\Http\Controllers\Client\InvitationDeliveryController;
use App\Http\Controllers\Client\InvitationEditorController;
use App\Http\Controllers\Client\InvitationPersonaStudioController;
use App\Http\Controllers\Client\InvitationRenewalController;
use App\Http\Controllers\Client\LastMinuteLogController;
use App\Http\Controllers\Client\LiveCoordinationController;
use App\Http\Controllers\Client\LiveWallController;
use App\Http\Controllers\Client\LoveCounterController;
use App\Http\Controllers\Client\LoveStoryController;
use App\Http\Controllers\Client\MarriageCompatibilityController;
use App\Http\Controllers\Client\MemoryVaultController;
use App\Http\Controllers\Client\MetaverseCommerceController;
use App\Http\Controllers\Client\MetaversePublicController;
use App\Http\Controllers\Client\MetaverseRealtimeController;
use App\Http\Controllers\Client\MetaverseStudioController;
use App\Http\Controllers\Client\MultiDeviceSimulatorController;
use App\Http\Controllers\Client\MultilingualInvitationController;
use App\Http\Controllers\Client\MultilingualStudioController;
use App\Http\Controllers\Client\NewsController as ClientNewsController;
use App\Http\Controllers\Client\NumerologyController;
use App\Http\Controllers\Client\OnboardingController;
use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Client\PalmistryController;
use App\Http\Controllers\Client\PaperInvitationScanController;
use App\Http\Controllers\Client\PartnerShopCartController;
use App\Http\Controllers\Client\PartnerShopPublicController;
use App\Http\Controllers\Client\PersonalityController;
use App\Http\Controllers\Client\PhotoDropController;
use App\Http\Controllers\Client\PlanAdvisorController;
use App\Http\Controllers\Client\PremiumPreviewController;
use App\Http\Controllers\Client\PrivacyConsentController;
use App\Http\Controllers\Client\PublishDiffController;
use App\Http\Controllers\Client\QualityDoctorController;
use App\Http\Controllers\Client\ReelController;
use App\Http\Controllers\Client\ResetPasswordController;
use App\Http\Controllers\Client\RsvpChangeHistoryController;
use App\Http\Controllers\Client\RsvpEnforcementController;
use App\Http\Controllers\Client\SeatingPlannerController;
use App\Http\Controllers\Client\SeoLandingController;
use App\Http\Controllers\Client\ShopController;
use App\Http\Controllers\Client\SignatureArchiveController;
use App\Http\Controllers\Client\SitemapController;
use App\Http\Controllers\Client\SlideshowVideoController;
use App\Http\Controllers\Client\SmartFocalPointController;
use App\Http\Controllers\Client\SmartGroupInvitationController;
use App\Http\Controllers\Client\StationeryKitController;
use App\Http\Controllers\Client\StudioShowcaseController;
use App\Http\Controllers\Client\TableCapacityWaveController;
use App\Http\Controllers\Client\TarotController;
use App\Http\Controllers\Client\TemplateController;
use App\Http\Controllers\Client\TimeCapsuleController;
use App\Http\Controllers\Client\TuViController;
use App\Http\Controllers\Client\VenueWelcomeKioskController;
use App\Http\Controllers\Client\VietQrController;
use App\Http\Controllers\Client\WebhookController;
use App\Http\Controllers\Client\WeddingAnniversaryController;
use App\Http\Controllers\Client\WeddingArchiveExportController;
use App\Http\Controllers\Client\WeddingBroadcastController;
use App\Http\Controllers\Client\WeddingDresscodeController;
use App\Http\Controllers\Client\WeddingEventController;
use App\Http\Controllers\Client\WeddingGalleryController;
use App\Http\Controllers\Client\WeddingGiftRegistryController;
use App\Http\Controllers\Client\WeddingInteractiveEndingController;
use App\Http\Controllers\Client\WeddingJourneyController;
use App\Http\Controllers\Client\WeddingKeepsakeController;
use App\Http\Controllers\Client\WeddingLocationAdvisoryController;
use App\Http\Controllers\Client\WeddingMediaController;
use App\Http\Controllers\Client\WeddingMusicController;
use App\Http\Controllers\Client\WeddingPlannerController;
use App\Http\Controllers\Client\WeddingRescheduleController;
use App\Http\Controllers\Client\WeddingSlideshowController;
use App\Http\Controllers\Client\WeddingTimelineController;
use App\Http\Controllers\Client\WeddingWaxSealController;
use App\Http\Controllers\Client\WishManagementController;
use App\Http\Controllers\Client\ZaloShareController;
use App\Http\Controllers\Partner\PartnerCommissionController;
use App\Http\Controllers\Partner\PartnerDashboardController;
use App\Http\Controllers\Partner\PartnerProfileController;
use App\Http\Controllers\Partner\PartnerRegistrationController;
use App\Http\Controllers\Partner\PartnerWeddingController;
use App\Http\Controllers\PartnerCenter\PartnerCatalogController;
use App\Http\Controllers\PartnerCenter\PartnerCenterController;
use App\Http\Controllers\PartnerCenter\PartnerOperationsController;
use App\Http\Controllers\Seller\SellerShopController;
use App\Http\Middleware\DetectCustomDomain;
use App\Http\Middleware\SupportImpersonationMiddleware;
use App\Http\Middleware\TranslateInvitation;
use App\Models\PlatformSetting;
use App\Models\Wedding;
use App\Services\CustomerDelightService;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Web Routes — Mây Hẹn (mayhen.vn)
|--------------------------------------------------------------------------
*/

// SEO Sitemap Index & Sub-Sitemaps
Route::middleware('throttle:public_browse')->group(function () {
    Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
    Route::get('/sitemap-pages.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
    Route::get('/sitemap-blog.xml', [SitemapController::class, 'blog'])->name('sitemap.blog');
    Route::get('/sitemap-news.xml', [SitemapController::class, 'news'])->name('sitemap.news');
    Route::get('/sitemap-docs.xml', [SitemapController::class, 'docs'])->name('sitemap.docs');
    Route::get('/sitemap-tarot.xml', [SitemapController::class, 'tarot'])->name('sitemap.tarot');
    Route::get('/sitemap-culture.xml', [SitemapController::class, 'culture'])->name('sitemap.culture');
    Route::get('/sitemap-shop.xml', [SitemapController::class, 'shop'])->name('sitemap.shop');
});

// Client Marketing Website
Route::get('/', [HomeController::class, 'index'])->middleware('throttle:public_browse')->name('home');

// Cẩm Nang Cưới & Chuyên Đề Tạp Chí (Editorial Blog & SEO Content)
Route::prefix('cam-nang-cuoi')->middleware('throttle:public_browse')->name('blog.')->group(function () {
    Route::get('/', [ClientBlogController::class, 'index'])->name('index');
    Route::get('/{slug}', [ClientBlogController::class, 'show'])->name('show');
});

// Tin Tức & Cập Nhật Dự Án (/tin-tuc & /tin-tuc/{slug})
Route::prefix('tin-tuc')->middleware('throttle:public_browse')->name('news.')->group(function () {
    Route::get('/', [ClientNewsController::class, 'index'])->name('index');
    Route::get('/{slug}', [ClientNewsController::class, 'show'])->name('show');
});

// Shop Phụ Kiện & Sính Lễ Cưới Affiliate (/shop, /shop/goc-phoi-cuoi, /shop/danh-muc/{categorySlug}, /shop/{productSlug}, POST /shop/di/{publicCode})
Route::prefix('shop')->name('shop.')->group(function () {
    Route::get('/', [ShopController::class, 'index'])->middleware('throttle:public_browse')->name('index');
    Route::get('/goc-phoi-cuoi', [ShopController::class, 'board'])
        ->middleware('throttle:public_browse')
        ->name('board');
    Route::post('/api/goc-phoi', [ShopController::class, 'hydrateBoard'])
        ->middleware('throttle:60,1')
        ->name('board.hydrate');
    Route::get('/danh-muc/{categorySlug}', [ShopController::class, 'category'])
        ->where('categorySlug', '[a-z0-9-]+')
        ->middleware('throttle:public_browse')
        ->name('category');
    Route::post('/di/{publicCode}', [ShopController::class, 'redirectOutbound'])
        ->where('publicCode', '[a-zA-Z0-9_-]+')
        ->withoutMiddleware([ValidateCsrfToken::class, PreventRequestForgery::class])
        ->middleware('throttle:60,1')
        ->name('go');
    Route::get('/di/{publicCode}', [ShopController::class, 'redirectOutboundGetFallback'])
        ->where('publicCode', '[a-zA-Z0-9_-]+')
        ->middleware('throttle:public_browse')
        ->name('go.fallback');
    Route::get('/{productSlug}', [ShopController::class, 'show'])
        ->where('productSlug', '[a-z0-9-]+')
        ->middleware('throttle:public_browse')
        ->name('show');
});

// Hệ Sinh Thái Thiệp Sự Kiện Gia Đình & Mùa Lễ Hội — Mở 100% SEO & Dùng Thử, Xuất Bản Đặc Quyền Gói Pro (/thiep-su-kien & /loi-moi/{slug})
Route::prefix('thiep-su-kien')->name('event_invitations.')->group(function () {
    Route::get('/', [EventInvitationController::class, 'index'])->name('index');
    Route::get('/xem-thu/{templateSlug}', [EventInvitationController::class, 'preview'])->name('preview');
    Route::get('/tao-thu/{templateSlug}', [EventInvitationController::class, 'studio'])->name('studio');
    Route::post('/luu-nhap', [EventInvitationController::class, 'saveDraft'])->middleware('throttle:editor_actions')->name('save_draft');
    Route::post('/xuat-ban', [EventInvitationController::class, 'publish'])->middleware('throttle:editor_actions')->name('publish');
    Route::get('/{categorySlug}', [EventInvitationController::class, 'category'])->name('category');
});
Route::get('/loi-moi/{slug}', [EventInvitationController::class, 'publicShow'])->name('event_invitations.public_show');
Route::post('/loi-moi/{slug}/rsvp', [EventInvitationController::class, 'submitRsvp'])->middleware('throttle:guest_interactions')->name('event_invitations.rsvp');

// Gia Phả Online Mây Hẹn — SEO Landing, Tạo Miễn Phí, Xuất Bản Link Thật Gói Premium (/gia-pha)
Route::prefix('gia-pha')->name('family_tree.')->group(function () {
    Route::get('/', [FamilyTreeController::class, 'index'])->name('index');
    Route::get('/mau/{slug}', [FamilyTreeController::class, 'templatePreview'])->name('template_preview');
    Route::get('/tao-thu', [FamilyTreeController::class, 'studio'])->name('studio');
    Route::post('/xuat-ban', [FamilyTreeController::class, 'publish'])->middleware('throttle:editor_actions')->name('publish');
    Route::get('/cua-toi', [FamilyTreeController::class, 'myTrees'])->middleware('auth')->name('my_trees');
    Route::get('/{slug}/phan-quyen', [FamilyTreeController::class, 'collaborators'])->middleware('auth')->name('collaborators.index');
    Route::post('/{slug}/phan-quyen/kiem-tra-email', [FamilyTreeController::class, 'checkCollaboratorEmail'])->middleware(['auth', 'throttle:10,1'])->name('collaborators.check_email');
    Route::post('/{slug}/phan-quyen', [FamilyTreeController::class, 'storeCollaborator'])->middleware(['auth', 'throttle:10,1'])->name('collaborators.store');
    Route::patch('/{slug}/phan-quyen/{collaboratorId}', [FamilyTreeController::class, 'updateCollaborator'])->middleware(['auth', 'throttle:editor_actions'])->name('collaborators.update');
    Route::delete('/{slug}/phan-quyen/{collaboratorId}', [FamilyTreeController::class, 'destroyCollaborator'])->middleware(['auth', 'throttle:editor_actions'])->name('collaborators.destroy');
    Route::delete('/{slug}', [FamilyTreeController::class, 'destroy'])->middleware('auth')->name('destroy');
    Route::post('/{slug}/mo-khoa', [FamilyTreeController::class, 'unlock'])->middleware('throttle:guest_interactions')->name('unlock');
    Route::get('/{slug}', [FamilyTreeController::class, 'show'])->name('show');
});

// Gieo Quẻ Kinh Dịch & Gieo Quẻ Đầu Năm Miễn Phí — Mây Hẹn Dịch Tâm V2 (/gieo-que)
Route::prefix('gieo-que')->name('iching.')->group(function () {
    Route::get('/', [IchingController::class, 'index'])->name('index');
    Route::get('/64-que', [IchingController::class, 'library'])->middleware('throttle:public_browse')->name('library');
    Route::get('/que/{slug}', [IchingController::class, 'hexagramDetail'])
        ->where('slug', '[0-9]{2}-[a-z0-9-]+')
        ->middleware('throttle:public_browse')
        ->name('hexagram_detail');
    Route::post('/goi-y-cau-hoi', [IchingController::class, 'refineQuestion'])->middleware('throttle:editor_actions')->name('refine_question');
    Route::post('/luan-giai', [IchingController::class, 'cast'])->middleware('throttle:editor_actions')->name('cast');
    Route::get('/so-que', [IchingController::class, 'history'])->middleware('auth')->name('history');
    Route::get('/chia-se/{shareToken}', [IchingController::class, 'sharedCard'])->name('shared_card');
    Route::get('/ket-qua/{slug}', [IchingController::class, 'show'])->name('show');
    Route::post('/ket-qua/{slug}/luan-giai-lai', [IchingController::class, 'reinterpret'])->middleware(['auth', 'throttle:editor_actions'])->name('reinterpret');
    Route::post('/ket-qua/{slug}/hoi-sau', [IchingController::class, 'followup'])->middleware(['auth', 'throttle:editor_actions'])->name('followup');
    Route::post('/ket-qua/{slug}/nhat-ky', [IchingController::class, 'saveJournal'])->middleware('auth')->name('journal');
    Route::post('/ket-qua/{slug}/chia-se', [IchingController::class, 'toggleShare'])->middleware('auth')->name('toggle_share');
    Route::post('/ket-qua/{slug}/phan-hoi', [IchingController::class, 'saveFeedback'])->middleware('auth')->name('feedback');
    Route::delete('/ket-qua/{slug}', [IchingController::class, 'destroy'])->middleware('auth')->name('destroy');
});

// Mây Hẹn – Thiên Mệnh: Tử Vi Đẩu Số, 12 Thiên Mệnh Bài 3D, Nhân Duyên Song Mệnh & Bách Khoa (/tu-vi)
Route::prefix('tu-vi')->name('tuvi.')->group(function () {
    Route::get('/', [TuViController::class, 'index'])->name('index');
    Route::post('/xem-truoc-lich', [TuViController::class, 'previewCalendar'])->middleware('throttle:editor_actions')->name('preview_calendar');
    Route::post('/lap-la-so', [TuViController::class, 'generate'])->middleware('throttle:editor_actions')->name('generate');
    Route::get('/ho-so', [TuViController::class, 'profiles'])->middleware('auth')->name('profiles');
    Route::get('/nhan-duyen', [TuViController::class, 'synastryIndex'])->name('synastry.index');
    Route::post('/nhan-duyen', [TuViController::class, 'synastryCreate'])->middleware('throttle:editor_actions')->name('synastry.create');
    Route::get('/nhan-duyen/{slug}', [TuViController::class, 'synastryShow'])->name('synastry.show');
    Route::get('/chia-se/{shareToken}', [TuViController::class, 'sharedCard'])->name('shared_card');
    Route::get('/la-so/{slug}', [TuViController::class, 'show'])->name('show');
    Route::post('/la-so/{slug}/hoi-sau', [TuViController::class, 'followup'])->middleware(['auth', 'throttle:editor_actions'])->name('followup');
    Route::post('/la-so/{slug}/nhat-ky', [TuViController::class, 'saveJournal'])->middleware('auth')->name('journal');
    Route::post('/la-so/{slug}/chia-se', [TuViController::class, 'toggleShare'])->middleware('auth')->name('toggle_share');
    Route::post('/la-so/{slug}/phan-hoi', [TuViController::class, 'saveFeedback'])->middleware('auth')->name('feedback');
    Route::delete('/la-so/{slug}', [TuViController::class, 'destroy'])->middleware('auth')->name('destroy');
    Route::get('/12-cung', fn () => app(TuViController::class)->encyclopedia('12-cung'))->name('palaces');
    Route::get('/tinh-dieu', fn () => app(TuViController::class)->encyclopedia('tinh-dieu'))->name('stars');
    Route::get('/cach-cuc', fn () => app(TuViController::class)->encyclopedia('cach-cuc'))->name('patterns');
    Route::get('/12-con-giap', fn () => app(TuViController::class)->encyclopedia('12-con-giap'))->name('zodiacs');
    Route::get('/nam', fn () => app(TuViController::class)->encyclopedia('nam'))->name('yearly');
});

// Tra Cứu Thần Số Học Online & Thần Số Học Tình Duyên Miễn Phí — Mây Hẹn Dấu Ấn Con Số (/than-so-hoc)
Route::prefix('than-so-hoc')->name('numerology.')->group(function () {
    Route::get('/', [NumerologyController::class, 'index'])->name('index');
    Route::post('/tra-cuu-nhanh', [NumerologyController::class, 'calculatePreview'])->middleware('throttle:editor_actions')->name('calculate_preview');
    Route::post('/lap-ho-so', [NumerologyController::class, 'store'])->middleware('throttle:editor_actions')->name('store');
    Route::get('/ho-so', [NumerologyController::class, 'profiles'])->middleware('auth')->name('profiles');
    Route::get('/tinh-duyen', [NumerologyController::class, 'loveIndex'])->name('love.index');
    Route::post('/tinh-duyen/phan-tich', [NumerologyController::class, 'loveStore'])->middleware('throttle:editor_actions')->name('love.store');
    Route::get('/tinh-duyen/{slug}', [NumerologyController::class, 'loveShow'])->name('love.show');
    Route::post('/tinh-duyen/{slug}/cau-chuyen', [NumerologyController::class, 'saveCoupleStory'])->middleware('auth')->name('love.story');
    Route::get('/chia-se/{shareToken}', [NumerologyController::class, 'sharedCard'])->name('shared_card');
    Route::get('/ket-qua/{slug}', [NumerologyController::class, 'show'])->name('show');
    Route::post('/ket-qua/{slug}/hoi-sau', [NumerologyController::class, 'followup'])->middleware(['auth', 'throttle:editor_actions'])->name('followup');
    Route::post('/ket-qua/{slug}/nhat-ky', [NumerologyController::class, 'saveJournal'])->middleware('auth')->name('journal');
    Route::post('/ket-qua/{slug}/chia-se', [NumerologyController::class, 'toggleShare'])->middleware('auth')->name('toggle_share');
    Route::post('/ket-qua/{slug}/phan-hoi', [NumerologyController::class, 'saveFeedback'])->middleware('auth')->name('feedback');
    Route::delete('/ket-qua/{slug}', [NumerologyController::class, 'destroy'])->middleware('auth')->name('destroy');
    Route::get('/so-chu-dao', fn () => app(NumerologyController::class)->library('so-chu-dao'))->name('library.life_path');
    Route::get('/chi-so', fn () => app(NumerologyController::class)->library('chi-so'))->name('library.indicators');
    Route::get('/bieu-do-ngay-sinh', fn () => app(NumerologyController::class)->library('bieu-do-ngay-sinh'))->name('library.birth_chart');
    Route::get('/nam-ca-nhan', fn () => app(NumerologyController::class)->library('nam-ca-nhan'))->name('library.personal_year');
    Route::get('/thu-vien', fn () => app(NumerologyController::class)->library('thu-vien'))->name('library.index');
});

// Xem Tarot Online & Bói Bài Tarot Online Miễn Phí — Mây Hẹn – The Art of Tarot (/tarot)
Route::prefix('tarot')->name('tarot.')->group(function () {
    Route::get('/', [TarotController::class, 'index'])->name('index');
    Route::get('/tinh-yeu', fn (Request $request) => app(TarotController::class)->index($request, 'five_love', 'love'))->name('love');
    Route::get('/hom-nay', fn (Request $request) => app(TarotController::class)->index($request, 'daily_one', 'general'))->name('daily');
    Route::get('/celtic-cross', fn (Request $request) => app(TarotController::class)->index($request, 'celtic_cross_10', 'general'))->name('celtic');
    Route::get('/78-la-bai', [TarotController::class, 'library'])->name('library');
    Route::get('/la-bai/{slug}', [TarotController::class, 'cardDetail'])->name('card_detail');
    Route::post('/phien/tao', [TarotController::class, 'createSession'])->middleware('throttle:editor_actions')->name('session.create');
    Route::post('/phien/{sessionToken}/chon', [TarotController::class, 'selectSlot'])->middleware('throttle:editor_actions')->name('session.select');
    Route::post('/phien/{sessionToken}/hoan-tat', [TarotController::class, 'completeSession'])->middleware('throttle:editor_actions')->name('session.complete');
    Route::post('/nhap-bai-vat-ly', [TarotController::class, 'manualPhysicalReading'])->middleware('throttle:editor_actions')->name('manual');
    Route::post('/goi-y-cau-hoi', [TarotController::class, 'suggestQuestion'])->middleware('throttle:editor_actions')->name('suggest_question');
    Route::get('/nhat-ky', [TarotController::class, 'journalIndex'])->middleware('auth')->name('journal.index');
    Route::get('/chia-se/{shareToken}', [TarotController::class, 'sharedCard'])->name('shared_card');
    Route::get('/ket-qua/{slug}', [TarotController::class, 'show'])->name('show');
    Route::post('/ket-qua/{slug}/hoi-sau', [TarotController::class, 'followup'])->middleware('throttle:editor_actions')->name('followup');
    Route::post('/ket-qua/{slug}/nhat-ky', [TarotController::class, 'saveJournal'])->middleware('auth')->name('journal.store');
    Route::post('/ket-qua/{slug}/chia-se', [TarotController::class, 'toggleShare'])->middleware('auth')->name('toggle_share');
    Route::post('/ket-qua/{slug}/luan-giai-lai', [TarotController::class, 'reinterpret'])->middleware(['auth', 'throttle:editor_actions'])->name('reinterpret');
    Route::post('/ket-qua/{slug}/phan-hoi', [TarotController::class, 'saveFeedback'])->middleware('throttle:editor_actions')->name('feedback');
    Route::delete('/ket-qua/{slug}', [TarotController::class, 'destroy'])->middleware('auth')->name('destroy');
});

// Xem Lịch Âm & Lịch Vạn Niên Online Miễn Phí Hôm Nay — Mây Hẹn – Vạn Niên Lịch (/lich-am)
Route::prefix('lich-am')->name('calendar.')->group(function () {
    Route::get('/', [CalendarController::class, 'index'])->name('index');
    Route::get('/doi-ngay', fn (Request $request) => app(CalendarController::class)->index($request, 'converter'))->name('converter');
    Route::get('/tiet-khi', fn (Request $request) => app(CalendarController::class)->index($request, 'solar_terms'))->name('solar_terms');
    Route::get('/tinh-ngay-gio', fn (Request $request) => app(CalendarController::class)->index($request, 'anniversary'))->name('anniversary');
    Route::get('/ngay/{date}', [CalendarController::class, 'showDay'])->where('date', '\d{4}-\d{2}-\d{2}')->name('day');
    Route::get('/nam/{year}', [CalendarController::class, 'showYear'])->where('year', '\d{4}')->name('year');
    Route::get('/lich-cua-toi', [CalendarController::class, 'myEvents'])->middleware('auth')->name('my_events');
    Route::post('/lich-cua-toi', [CalendarController::class, 'storeEvent'])->middleware(['auth', 'throttle:editor_actions'])->name('events.store');
    Route::delete('/lich-cua-toi/{id}', [CalendarController::class, 'destroyEvent'])->middleware('auth')->name('events.destroy');
    Route::get('/lich-cua-toi/xuat-ics', [CalendarController::class, 'exportIcs'])->middleware('auth')->name('events.export_ics');

    Route::get('/api/ngay', [CalendarController::class, 'apiDay'])->middleware('throttle:public_browse')->name('api.day');
    Route::get('/api/thang', [CalendarController::class, 'apiMonth'])->middleware('throttle:public_browse')->name('api.month');
    Route::post('/api/doi-ngay', [CalendarController::class, 'apiConvert'])->middleware('throttle:60,1')->name('api.convert');
    Route::post('/api/tim-ngay-tot', [CalendarController::class, 'apiFindDates'])->middleware('throttle:30,1')->name('api.find_dates');
    Route::post('/api/tinh-ngay-gio', [CalendarController::class, 'apiAnniversary'])->middleware('throttle:60,1')->name('api.anniversary');
    Route::post('/api/hoi-ai', [CalendarController::class, 'apiAskAi'])->middleware(['auth', 'throttle:20,1'])->name('api.ask_ai');
});

// Tra Cứu Bát Tự & Lập Lá Số Tứ Trụ Online Miễn Phí — Mây Hẹn – Tứ Trụ Nhân Sinh (/bat-tu)
Route::prefix('bat-tu')->name('bazi.')->group(function () {
    Route::get('/', [BaziController::class, 'index'])->name('index');
    Route::get('/tinh-duyen', [BaziController::class, 'love'])->name('love');
    Route::get('/tra-cuu-nguoc', [BaziController::class, 'reverseLookup'])->name('reverse');
    Route::get('/thu-vien', [BaziController::class, 'library'])->name('library');
    Route::get('/ho-so', [BaziController::class, 'profiles'])->middleware('auth')->name('profiles');
    Route::get('/ket-qua/{slug}', [BaziController::class, 'show'])->middleware('auth')->name('show');
    Route::delete('/ket-qua/{slug}', [BaziController::class, 'destroy'])->middleware('auth')->name('destroy');
    Route::post('/ket-qua/{slug}/hoi-ai', [BaziController::class, 'followup'])->middleware(['auth', 'throttle:20,1'])->name('followup');
    Route::post('/ket-qua/{slug}/chia-se', [BaziController::class, 'toggleShare'])->middleware('auth')->name('toggle_share');
    Route::get('/chia-se/{shareToken}', [BaziController::class, 'sharedCard'])->name('shared');

    Route::post('/lap-la-so', [BaziController::class, 'calculate'])->middleware('throttle:60,1')->name('calculate');
    Route::post('/so-sanh-truong-phai', [BaziController::class, 'compareMethods'])->middleware('throttle:30,1')->name('compare');
    Route::post('/luu-nien', [BaziController::class, 'annualFlow'])->middleware('throttle:60,1')->name('annual_flow');
    Route::post('/tinh-duyen/phan-tich', [BaziController::class, 'analyzeLove'])->middleware('throttle:30,1')->name('love.analyze');
    Route::post('/tra-cuu-nguoc/tim', [BaziController::class, 'searchReverse'])->middleware('throttle:20,1')->name('reverse.search');

    Route::get('/{topic}', [BaziController::class, 'index'])
        ->where('topic', 'dung-than|nhat-chu|thap-than|ngu-hanh|dai-van|gio-mat-troi')
        ->name('topic');
});

// Xem Chỉ Tay Online & Bói Chỉ Tay Qua Ảnh Bằng AI Miễn Phí — Mây Hẹn – The Art of Palmistry (/xem-chi-tay)
Route::prefix('xem-chi-tay')->name('palmistry.')->group(function () {
    Route::get('/', [PalmistryController::class, 'index'])->name('index');
    Route::get('/ket-qua/{uuid}', [PalmistryController::class, 'showResult'])
        ->middleware('auth')
        ->name('result');
    Route::get('/{slug}', [PalmistryController::class, 'topic'])
        ->where('slug', 'huong-dan|thu-vien|duong-sinh-dao|duong-tri-dao|duong-tam-dao|duong-van-menh|chi-tay-chu-m|chi-tay-chu-x|chi-tay-hon-nhan')
        ->name('topic');
});

// Private Palmistry API Endpoints (session-authenticated, owner-authorized, never indexed)
Route::prefix('api/palmistry')->name('api.palmistry.')->group(function () {
    Route::get('/entitlement', [PalmistryController::class, 'entitlement'])->name('entitlement');
    Route::middleware('auth')->group(function () {
        Route::post('/analyses', [PalmistryController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::get('/analyses/{uuid}/status', [PalmistryController::class, 'status'])->whereUuid('uuid')->name('status');
        Route::get('/analyses/{uuid}/report', [PalmistryController::class, 'report'])->whereUuid('uuid')->name('report');
        Route::post('/analyses/{uuid}/retry', [PalmistryController::class, 'retry'])->whereUuid('uuid')->middleware('throttle:10,1')->name('retry');
        Route::get('/history', [PalmistryController::class, 'history'])->name('history');
        Route::delete('/analyses/{uuid}', [PalmistryController::class, 'destroy'])->whereUuid('uuid')->name('destroy');
        Route::get('/analyses/{uuid}/image/{variant}', [PalmistryController::class, 'privateImage'])
            ->whereUuid('uuid')
            ->where('variant', 'main|thumb')
            ->name('image');
    });
});

// Xem Cao Ly Đầu Hình & Xem Tuổi Vợ Chồng Online Miễn Phí — Mây Hẹn – Duyên Hợp
Route::prefix('cao-ly-dau-hinh')->name('marriage.caoly.')->group(function () {
    Route::get('/', [MarriageCompatibilityController::class, 'caoLyIndex'])->name('index');
    Route::get('/bang-tra', fn (Request $request) => app(MarriageCompatibilityController::class)->caoLyIndex($request, 'bang-tra'))->name('matrix');
    Route::get('/luc-canh', fn (Request $request) => app(MarriageCompatibilityController::class)->caoLyIndex($request, 'luc-canh'))->name('scenes');
    Route::get('/{slug}', [MarriageCompatibilityController::class, 'caoLyDetail'])
        ->where('slug', '[a-z]+-[a-z]+')
        ->name('detail');
});

Route::prefix('xem-tuoi-vo-chong')->name('marriage.')->group(function () {
    Route::get('/', [MarriageCompatibilityController::class, 'compatibilityIndex'])->name('compatibility.index');
    Route::post('/phan-tich', [MarriageCompatibilityController::class, 'analyze'])->middleware('throttle:60,1')->name('analyze');
    Route::get('/so-nhan-duyen', [MarriageCompatibilityController::class, 'myBook'])->middleware('auth')->name('book.index');
    Route::get('/so-nhan-duyen/{slug}', [MarriageCompatibilityController::class, 'showReport'])->middleware('auth')->name('book.show');
    Route::delete('/so-nhan-duyen/{slug}', [MarriageCompatibilityController::class, 'destroy'])->middleware('auth')->name('book.destroy');
    Route::post('/so-nhan-duyen/{slug}/hoi-ai', [MarriageCompatibilityController::class, 'followup'])->middleware(['auth', 'throttle:20,1'])->name('book.followup');
    Route::post('/so-nhan-duyen/{slug}/chia-se', [MarriageCompatibilityController::class, 'toggleShare'])->middleware('auth')->name('book.toggle_share');
    Route::get('/chia-se/{shareToken}', [MarriageCompatibilityController::class, 'sharedCard'])->name('shared');
});

// Mây Hẹn – The Art of Personality (Bản Sắc Tâm Hồn): Trắc Nghiệm 16 Nhóm Tính Cách & Big Five OCEAN
Route::get('/big-five', [PersonalityController::class, 'bigFive'])->name('personality.big_five');

Route::prefix('mbti')->name('personality.')->group(function () {
    Route::get('/', [PersonalityController::class, 'index'])->name('index');
    Route::get('/bat-dau', [PersonalityController::class, 'start'])->name('start');
    Route::post('/phien', [PersonalityController::class, 'createSession'])->middleware('throttle:60,1,personality_create')->name('session.create');
    Route::get('/lam-bai/{sessionToken}', [PersonalityController::class, 'take'])->name('take');
    Route::post('/phien/{sessionToken}/luu', [PersonalityController::class, 'saveProgress'])->middleware('throttle:240,1,personality_save')->name('session.save');
    Route::post('/phien/{sessionToken}/nop-bai', [PersonalityController::class, 'submit'])->middleware('throttle:60,1,personality_submit')->name('session.submit');

    Route::get('/ket-qua/{slug}', [PersonalityController::class, 'result'])->name('result');
    Route::post('/ket-qua/{slug}/ai-phan-tich', [PersonalityController::class, 'analyzeWithAi'])->middleware('throttle:15,1,personality_ai')->name('result.ai_analyze');
    Route::post('/ket-qua/{slug}/best-fit', [PersonalityController::class, 'saveBestFit'])->middleware('throttle:30,1')->name('result.best_fit');
    Route::post('/ket-qua/{slug}/coach', [PersonalityController::class, 'askCoach'])->middleware('throttle:20,1')->name('result.coach');
    Route::post('/ket-qua/{slug}/ke-hoach', [PersonalityController::class, 'generateGrowthPlan'])->middleware('throttle:20,1')->name('result.growth_plan');
    Route::post('/ket-qua/{slug}/chia-se', [PersonalityController::class, 'toggleShare'])->middleware('throttle:20,1')->name('result.share');
    Route::delete('/ket-qua/{slug}', [PersonalityController::class, 'destroy'])->name('result.destroy');
    Route::get('/chia-se/{shareToken}', [PersonalityController::class, 'sharedCard'])->name('shared_card');

    Route::get('/16-nhom', [PersonalityController::class, 'gallery'])->name('gallery');
    Route::get('/tinh-duyen', [PersonalityController::class, 'coupleIndex'])->name('love');
    Route::get('/cap-doi', [PersonalityController::class, 'coupleIndex'])->name('couple.index');
    Route::post('/cap-doi/moi', [PersonalityController::class, 'createCoupleInvite'])->middleware('throttle:30,1')->name('couple.create');
    Route::post('/cap-doi/ket-noi', [PersonalityController::class, 'joinCouple'])->middleware('throttle:30,1')->name('couple.join');
    Route::get('/cap-doi/{slug}', [PersonalityController::class, 'showCouple'])->name('couple.show');

    Route::get('/chuc-nang-nhan-thuc', [PersonalityController::class, 'cognitiveFunctions'])->name('cognitive_functions');
    Route::get('/huong-noi-huong-ngoai', [PersonalityController::class, 'introversionExtraversion'])->name('ei_guide');
    Route::get('/phuong-phap', [PersonalityController::class, 'methodology'])->name('methodology');
    Route::get('/lich-su', [PersonalityController::class, 'history'])->middleware('auth')->name('history');

    Route::get('/{typeCode}', [PersonalityController::class, 'typeDetail'])
        ->where('typeCode', '(?i)intj|intp|entj|entp|infj|infp|enfj|enfp|istj|isfj|estj|esfj|istp|isfp|estp|esfp')
        ->name('type');
});

// Chuyển hướng 301 từ đường dẫn cũ /trac-nghiem-tinh-cach sang /mbti để bảo toàn SEO
Route::redirect('/trac-nghiem-tinh-cach', '/mbti', 301);
Route::get('/trac-nghiem-tinh-cach/{any}', static fn (string $any) => redirect('/mbti/'.$any, 301))
    ->where('any', '.*');

// Xem Ngày Cưới Hỏi & Tổ Chức Hôn Lễ Online Miễn Phí — Mây Hẹn – The Wedding Journey
Route::prefix('xem-ngay-cuoi')->name('wedding.dates.')->group(function () {
    Route::get('/', [WeddingJourneyController::class, 'dateFinder'])->name('index');
    Route::post('/tim-ngay', [WeddingJourneyController::class, 'apiFindDates'])->middleware('throttle:60,1')->name('find');
    Route::post('/so-sanh', [WeddingJourneyController::class, 'apiCompareDates'])->middleware('throttle:60,1')->name('compare');
    Route::get('/{focus}', [WeddingJourneyController::class, 'dateFinder'])
        ->where('focus', 'ngay-an-hoi|ngay-dam-ngo|gio-don-dau|thang-dai-loi|kim-lau')
        ->name('focus');
});

Route::prefix('to-chuc-dam-cuoi')->name('wedding.')->group(function () {
    Route::get('/', [WeddingJourneyController::class, 'plannerLanding'])->name('planner.index');
    Route::get('/huong-dan', [WeddingJourneyController::class, 'tutorial'])->name('tutorial');
    Route::get('/nghi-le', [WeddingJourneyController::class, 'ceremonies'])->name('ceremonies');
    Route::get('/chia-se/{token}', [WeddingJourneyController::class, 'showPublicShare'])->middleware('throttle:60,1')->name('public_share.show');
    Route::get('/ket-noi/{token}', [WeddingJourneyController::class, 'showJoinInvite'])->middleware('throttle:30,1')->name('invite.show');
    Route::post('/tinh-ngan-sach', [WeddingJourneyController::class, 'apiQuickBudget'])->middleware('throttle:60,1')->name('api.quick_budget');
    Route::post('/tao-noi-dung', [WeddingJourneyController::class, 'apiGenerateScript'])->middleware('throttle:30,1')->name('api.generate_script');

    Route::middleware('auth')->group(function () {
        Route::post('/ket-noi/{token}/chap-nhan', [WeddingJourneyController::class, 'acceptJoinInvite'])->middleware('throttle:15,1')->name('invite.accept');

        Route::get('/ho-so', [WeddingJourneyController::class, 'myProjects'])->name('workspace.index');
        Route::post('/ho-so', [WeddingJourneyController::class, 'createProject'])->middleware('throttle:20,1')->name('workspace.store');
        Route::get('/du-an/{slug}', [WeddingJourneyController::class, 'showWorkspace'])->name('workspace.show');
        Route::patch('/du-an/{slug}', [WeddingJourneyController::class, 'updateProject'])->name('workspace.update');
        Route::delete('/du-an/{slug}', [WeddingJourneyController::class, 'destroyProject'])->name('workspace.destroy');
        Route::get('/du-an/{slug}/trang-thai', [WeddingJourneyController::class, 'pollWorkspaceState'])->middleware('throttle:120,1')->name('workspace.poll');
        Route::get('/du-an/{slug}/xuat-lich.ics', [WeddingJourneyController::class, 'exportCalendarIcs'])->name('workspace.export_ics');

        Route::post('/du-an/{slug}/chia-se', [WeddingJourneyController::class, 'updateSharingSettings'])->middleware('throttle:20,1')->name('workspace.sharing.update');
        Route::post('/du-an/{slug}/dong-bo-thiep', [WeddingJourneyController::class, 'syncFromInvitation'])->middleware('throttle:20,1')->name('workspace.sync_invitation');

        Route::post('/du-an/{slug}/cong-viec', [WeddingJourneyController::class, 'storeTask'])->name('workspace.tasks.store');
        Route::post('/du-an/{slug}/cong-viec/nap-bo-chuan', [WeddingJourneyController::class, 'enrichStandardTasks'])->name('workspace.tasks.enrich');
        Route::patch('/du-an/{slug}/cong-viec/{taskId}', [WeddingJourneyController::class, 'updateTask'])->name('workspace.tasks.update');
        Route::delete('/du-an/{slug}/cong-viec/{taskId}', [WeddingJourneyController::class, 'destroyTask'])->name('workspace.tasks.destroy');

        Route::post('/du-an/{slug}/ngan-sach', [WeddingJourneyController::class, 'storeExpense'])->name('workspace.expenses.store');
        Route::patch('/du-an/{slug}/ngan-sach/{expenseId}', [WeddingJourneyController::class, 'updateExpense'])->name('workspace.expenses.update');
        Route::delete('/du-an/{slug}/ngan-sach/{expenseId}', [WeddingJourneyController::class, 'destroyExpense'])->name('workspace.expenses.destroy');
        Route::get('/du-an/{slug}/ngan-sach/xuat-csv', [WeddingJourneyController::class, 'exportBudgetCsv'])->name('workspace.expenses.export_csv');

        Route::post('/du-an/{slug}/tien-mung', [WeddingJourneyController::class, 'storeGift'])->name('workspace.gifts.store');
        Route::patch('/du-an/{slug}/tien-mung/{giftId}', [WeddingJourneyController::class, 'updateGift'])->name('workspace.gifts.update');
        Route::delete('/du-an/{slug}/tien-mung/{giftId}', [WeddingJourneyController::class, 'destroyGift'])->name('workspace.gifts.destroy');
        Route::get('/du-an/{slug}/tien-mung/xuat-csv', [WeddingJourneyController::class, 'exportGiftsCsv'])->name('workspace.gifts.export_csv');

        Route::post('/du-an/{slug}/so-do-ban', [WeddingJourneyController::class, 'saveFloorPlan'])->name('workspace.floorplan.save');
        Route::post('/du-an/{slug}/tu-xep-ban', [WeddingJourneyController::class, 'autoSeatFloorPlan'])->name('workspace.floorplan.auto_seat');
        Route::post('/du-an/{slug}/khach-moi', [WeddingJourneyController::class, 'saveGuestsPool'])->name('workspace.guests.save');

        Route::post('/du-an/{slug}/lich-trinh', [WeddingJourneyController::class, 'storeTimelineItem'])->name('workspace.timeline.store');
        Route::post('/du-an/{slug}/lich-trinh/nap-mau-3-buoi', [WeddingJourneyController::class, 'seedThreeSessionTimeline'])->name('workspace.timeline.seed_3_sessions');
        Route::patch('/du-an/{slug}/lich-trinh/{itemId}', [WeddingJourneyController::class, 'updateTimelineItem'])->name('workspace.timeline.update');
        Route::delete('/du-an/{slug}/lich-trinh/{itemId}', [WeddingJourneyController::class, 'destroyTimelineItem'])->name('workspace.timeline.destroy');
        Route::post('/du-an/{slug}/phan-cong', [WeddingJourneyController::class, 'saveCrewRoles'])->name('workspace.crew.save');

        Route::post('/du-an/{slug}/nha-cung-cap', [WeddingJourneyController::class, 'storeVendor'])->name('workspace.vendors.store');
        Route::patch('/du-an/{slug}/nha-cung-cap/{vendorId}', [WeddingJourneyController::class, 'updateVendor'])->name('workspace.vendors.update');
        Route::delete('/du-an/{slug}/nha-cung-cap/{vendorId}', [WeddingJourneyController::class, 'destroyVendor'])->name('workspace.vendors.destroy');
    });
});

Route::prefix('mau-thiep')->middleware('throttle:public_search')->name('templates.')->group(function () {
    Route::get('/', [TemplateController::class, 'index'])->name('index');
    Route::get('/{slug}', [TemplateController::class, 'show'])->name('show');
});

Route::get('/xem-thu/{slug}', [TemplateController::class, 'preview'])->middleware(['throttle:public_browse', TranslateInvitation::class])->name('templates.preview');
Route::get('/xem-thu-tinh-nang/{feature}', [PremiumPreviewController::class, 'preview'])->name('premium.preview');
$statelessAssetExcludedMiddleware = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    ValidateCsrfToken::class,
    PreventRequestForgery::class,
    DetectCustomDomain::class,
    SupportImpersonationMiddleware::class,
];
Route::get('/mau-thiep/{slug}/assets/{path}', [TemplateController::class, 'asset'])
    ->where('path', '.*')
    ->withoutMiddleware($statelessAssetExcludedMiddleware)
    ->name('templates.asset');
Route::get('/mau-thiep/{slug}/{path}', [TemplateController::class, 'asset'])
    ->where('path', '^(?!assets/).+')
    ->withoutMiddleware($statelessAssetExcludedMiddleware)
    ->name('templates.asset.direct');
Route::post('/xem-thu/{slug}/wishes', [GuestController::class, 'submitDemoWish'])->middleware('throttle:guest_interactions')->name('templates.preview.wish');
Route::post('/xem-thu/{slug}/rsvp', [GuestController::class, 'submitDemoRsvp'])->middleware('throttle:guest_interactions')->name('templates.preview.rsvp');

// AI Curated Invitation System — Trang landing /tao-thiep-tu-dong công khai chuẩn SEO; mọi hành động khởi tạo & API vẫn bắt buộc đăng nhập & gói Plus/Pro
Route::get('/tao-thiep-tu-dong', [CuratedInvitationController::class, 'create'])->name('curated.create');
Route::middleware('auth')->group(function () {
    Route::get('/tao-thiep-tu-dong/khoi-tao', [CuratedInvitationController::class, 'create'])->name('curated.create.alias');
    Route::post('/tao-thiep-tu-dong/khoi-tao', [CuratedInvitationController::class, 'generate'])->middleware('throttle:editor_actions')->name('curated.generate');
    Route::get('/tao-thiep-tu-dong/xem-thu/{slug}', [CuratedInvitationController::class, 'preview'])->name('curated.preview');
    Route::post('/api/curated/complete-crafting/{id}', [CuratedInvitationController::class, 'completeCrafting'])->middleware('throttle:60,1')->name('curated.complete_crafting');
    Route::post('/api/curated/remix/{id}', [CuratedInvitationController::class, 'remix'])->middleware('throttle:30,1')->name('curated.remix');
    Route::post('/api/curated/switch-variant', [CuratedInvitationController::class, 'switchVariant'])->middleware('throttle:30,1')->name('curated.switch_variant');
    Route::post('/api/curated/customize/{id}', [CuratedInvitationController::class, 'customize'])->middleware('throttle:30,1')->name('curated.customize');
    Route::post('/api/curated/regenerate-copy/{id}', [CuratedInvitationController::class, 'regenerateCopy'])->middleware('throttle:20,1')->name('curated.regenerate_copy');
});

// Quick Creation & Live Editor
Route::get('/tao-thiep', [InvitationEditorController::class, 'create'])->name('invitation.create');
Route::post('/tao-thiep', [InvitationEditorController::class, 'store'])->middleware('throttle:editor_actions')->name('invitation.store');
Route::post('/tao-thiep/upload-asset', [InvitationEditorController::class, 'uploadAsset'])->middleware('throttle:upload_actions')->name('invitation.uploadAsset');
Route::post('/api/editor/autosave', [InvitationEditorController::class, 'autosave'])->middleware('throttle:editor_actions')->name('invitation.autosave');
Route::get('/api/wedding-musics', [InvitationEditorController::class, 'musics'])->name('invitation.musics');
Route::post('/api/editor/ai-story', [InvitationEditorController::class, 'generateAiStory'])->middleware(['auth', 'throttle:editor_actions'])->name('invitation.aiStory');

// AI Wedding Copywriting Suite (Đề Án 84 — Bắt buộc đăng nhập chống đốt quota AI ẩn danh)
Route::prefix('/api/editor/ai')->middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::post('/invitations', [AiCopywriterController::class, 'invitations'])->name('api.ai.invitations');
    Route::post('/thank-you', [AiCopywriterController::class, 'thankYou'])->name('api.ai.thank_you');
    Route::post('/intro', [AiCopywriterController::class, 'introduction'])->name('api.ai.introduction');
    Route::post('/polish', [AiCopywriterController::class, 'polish'])->name('api.ai.polish');
    Route::post('/translate', [AiCopywriterController::class, 'translate'])->name('api.ai.translate');
});
Route::get('/api/editor/consistency-check/{id}', [InvitationEditorController::class, 'consistencyCheck'])->middleware(['auth', 'throttle:30,1'])->name('invitation.consistency_check');
Route::get('/api/editor/collision-check/{id}', [InvitationEditorController::class, 'collisionCheck'])->middleware(['auth', 'throttle:30,1'])->name('invitation.collision_check');
Route::get('/api/editor/readiness/{id}', [InvitationEditorController::class, 'readinessCheck'])->middleware(['auth', 'throttle:30,1'])->name('invitation.readiness_check');
Route::post('/api/editor/publish-impact/{id}', [InvitationEditorController::class, 'publishImpact'])->middleware(['auth', 'throttle:30,1'])->name('invitation.publish_impact');
Route::get('/api/editor/family-approval/{id}', [FamilyApprovalController::class, 'status'])->middleware(['auth', 'throttle:30,1'])->name('family_approval.status');
Route::get('/api/thiep/{id}/events', [WeddingEventController::class, 'apiEvents'])->name('invitation.events.api');
Route::get('/api/vietqr/banks', [VietQrController::class, 'banks'])->middleware('throttle:public_browse')->name('api.vietqr.banks');
Route::get('/api/vietqr/{bank}/{account}', [VietQrController::class, 'generate'])
    ->where(['bank' => '[A-Za-z0-9_-]{2,20}', 'account' => '[A-Za-z0-9]{4,30}'])
    ->middleware('throttle:60,1')
    ->name('api.vietqr.generate');
Route::get('/thiep/{slug}/share-card.svg', [ZaloShareController::class, 'shareCardSvg'])->name('invitation.share_card');
Route::get('/thiep/{slug}/slide-trinh-chieu', [WeddingSlideshowController::class, 'play'])->name('invitation.slideshow.play');
Route::get('/thiep/{slug}', [InvitationEditorController::class, 'show'])->middleware(TranslateInvitation::class)->name('invitation.show');
Route::post('/thiep/{slug}/dich-tieng-anh', [MultilingualInvitationController::class, 'autoTranslate'])->middleware('throttle:10,1')->name('invitation.translate');
Route::post('/thiep/{slug}/mo-khoa', [InvitationEditorController::class, 'unlockPassword'])->middleware('throttle:20,1')->name('invitation.unlock');
Route::post('/thiep/{slug}/rsvp', [GuestController::class, 'submitRsvp'])->middleware('throttle:guest_interactions')->name('rsvp.submit');
Route::get('/thiep/{slug}/rsvp/responses', [GuestController::class, 'getRsvpResponses'])->name('invitation.rsvp.responses');
Route::get('/thiep/{slug}/wishes', [GuestController::class, 'getWishes'])->name('invitation.wish.index');
Route::post('/thiep/{slug}/wishes', [GuestController::class, 'submitWish'])->middleware('throttle:guest_interactions')->name('invitation.wish.store');
Route::post('/thiep/{slug}/wishes/{wishId}/reply', [GuestController::class, 'replyWish'])->middleware('throttle:guest_interactions')->name('invitation.wish.reply');
Route::post('/api/thiep/wishes/{wishId}/report', [ContentReportController::class, 'reportWish'])->middleware('throttle:30,1')->name('invitation.wish.report');
Route::post('/api/thiep/photos/{photoId}/report', [ContentReportController::class, 'reportPhoto'])->middleware('throttle:30,1')->name('invitation.photo.report');
Route::get('/thiep/{invitation:slug}/tai-du-lieu', [WeddingArchiveExportController::class, 'download'])->middleware('throttle:10,1')->name('invitation.download_archive');
Route::get('/thiep/{slug}/lich-ngay-cuoi.ics', [WeddingTimelineController::class, 'downloadIcs'])->name('invitation.timeline.download_ics');

// Tương tác Thông Báo Công Khai & Banner (Mục 147 PRD V3)
Route::get('/thong-bao/{id}/click', [AnnouncementInteractionController::class, 'trackClick'])->middleware('throttle:60,1')->name('announcement.click');
Route::post('/api/thong-bao/{id}/impression', [AnnouncementInteractionController::class, 'trackImpression'])->middleware('throttle:60,1')->name('announcement.impression');

// Authentication (Email Verification Token 1-lần 24h + Google OAuth 2.0 PKCE + Cloudflare Turnstile)
Route::get('/dang-nhap', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/dang-nhap', [AuthController::class, 'login'])->middleware(['throttle:auth_attempts', 'turnstile'])->name('login.submit');
Route::get('/dang-ky', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/dang-ky', [AuthController::class, 'register'])->middleware(['throttle:6,1', 'turnstile'])->name('register.submit');
Route::get('/dang-ky/xac-thuc/{token}', [AuthController::class, 'showCompleteEmailRegistration'])->where('token', '[a-f0-9]{64}')->middleware('throttle:20,1')->name('register.verify');
Route::post('/dang-ky/xac-thuc/{token}', [AuthController::class, 'completeEmailRegistration'])->where('token', '[a-f0-9]{64}')->middleware('throttle:10,1')->name('register.verify.submit');

// Đăng nhập & Hoàn tất tài khoản bằng Google OAuth 2.0 + PKCE S256
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware(['throttle:20,1', 'turnstile'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');
Route::get('/dang-ky/hoan-tat-google', [GoogleAuthController::class, 'showCompleteForm'])->middleware('throttle:20,1')->name('auth.google.complete');
Route::post('/dang-ky/hoan-tat-google', [GoogleAuthController::class, 'completeRegistration'])->middleware('throttle:10,1')->name('auth.google.complete.submit');

Route::post('/dang-xuat', [AuthController::class, 'logout'])->middleware('throttle:30,1')->name('logout');
Route::post('/ho-tro/thoat-phien', [SupportImpersonationController::class, 'leave'])->name('client.impersonation.leave');

// Quên & Đặt lại mật khẩu khách hàng (An toàn, link hạn 48h, gửi từ no-reply@mayhen.vn)
Route::get('/quen-mat-khau', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/quen-mat-khau', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:6,1')->name('password.email');
Route::get('/dat-lai-mat-khau/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/dat-lai-mat-khau', [ResetPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');

// Checkout & VietQR / SePay Payment
// - Khởi tạo đơn hàng & áp mã ưu đãi: Bắt buộc đăng nhập chính chủ
// - Link phiên thanh toán (/thanh-toan/phien/{orderCode}/{token}) & API status/verify: Bảo vệ bằng checkout_token 256-bit riêng (hỗ trợ F5 giữ nguyên phiên & gửi người khác thanh toán hộ)
Route::get('/thanh-toan/qr-tinopay', [CheckoutController::class, 'tinopayQrImage'])->middleware('throttle:60,1')->name('checkout.tinopay_qr');
Route::get('/thanh-toan/phien/{orderCode}/{token}', [CheckoutController::class, 'showSession'])->name('checkout.session');
Route::get('/thanh-toan/{planSlug}', [CheckoutController::class, 'show'])->name('checkout.show');
Route::middleware('auth')->group(function () {
    Route::get('/tai-khoan/thiep-cuoi/{invitationId}/slide-trinh-chieu', [WeddingSlideshowController::class, 'studio'])
        ->whereNumber('invitationId')
        ->name('account.slideshow.studio');
    Route::post('/tai-khoan/thiep-cuoi/{invitationId}/slide-trinh-chieu/luu', [WeddingSlideshowController::class, 'save'])
        ->whereNumber('invitationId')
        ->middleware('throttle:editor_actions')
        ->name('account.slideshow.save');
    Route::post('/tai-khoan/thiep-cuoi/{invitationId}/slide-trinh-chieu/khoi-phuc', [WeddingSlideshowController::class, 'resetFromInvitation'])
        ->whereNumber('invitationId')
        ->middleware('throttle:editor_actions')
        ->name('account.slideshow.reset');

    // Xuất Slide Trình Chiếu thành MP4 ngay trên trình duyệt (PixiJS + WebCodecs + Mediabunny): Laravel chỉ cấp quyền theo gói
    Route::get('/tai-khoan/thiep-cuoi/{invitationId}/slide-trinh-chieu/xuat-video', [SlideshowVideoController::class, 'options'])
        ->whereNumber('invitationId')
        ->middleware('throttle:30,1')
        ->name('account.slideshow.video.options');

    // Mayhen Wedding Metaverse — Wedding Control Center (chỉ dành cho tài khoản gói PRO)
    Route::get('/tai-khoan/thiep-cuoi/{invitationId}/dam-cuoi-online', [MetaverseStudioController::class, 'studio'])
        ->whereNumber('invitationId')
        ->name('account.metaverse.studio');
    Route::post('/tai-khoan/thiep-cuoi/{invitationId}/dam-cuoi-online/tao', [MetaverseStudioController::class, 'create'])
        ->whereNumber('invitationId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.create');
    Route::patch('/tai-khoan/api/metaverse/{eventId}/settings', [MetaverseStudioController::class, 'updateSettings'])
        ->whereNumber('eventId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.settings');
    Route::post('/tai-khoan/api/metaverse/{eventId}/sync', [MetaverseStudioController::class, 'syncFromInvitation'])
        ->whereNumber('eventId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.sync');
    Route::post('/tai-khoan/api/metaverse/{eventId}/access-codes', [MetaverseStudioController::class, 'storeAccessCode'])
        ->whereNumber('eventId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.codes.store');
    Route::delete('/tai-khoan/api/metaverse/{eventId}/access-codes/{codeId}', [MetaverseStudioController::class, 'revokeAccessCode'])
        ->whereNumber('eventId')
        ->whereNumber('codeId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.codes.revoke');
    Route::post('/tai-khoan/api/metaverse/{eventId}/timeline', [MetaverseStudioController::class, 'storeTimelineItem'])
        ->whereNumber('eventId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.timeline.store');
    Route::put('/tai-khoan/api/metaverse/{eventId}/timeline/{itemId}', [MetaverseStudioController::class, 'updateTimelineItem'])
        ->whereNumber('eventId')
        ->whereNumber('itemId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.timeline.update');
    Route::delete('/tai-khoan/api/metaverse/{eventId}/timeline/{itemId}', [MetaverseStudioController::class, 'deleteTimelineItem'])
        ->whereNumber('eventId')
        ->whereNumber('itemId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.timeline.delete');
    Route::post('/tai-khoan/api/metaverse/{eventId}/tables/mapping', [MetaverseStudioController::class, 'updateTableMapping'])
        ->whereNumber('eventId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.tables.mapping');
    Route::post('/tai-khoan/api/metaverse/{eventId}/moderation', [MetaverseStudioController::class, 'moderateParticipant'])
        ->whereNumber('eventId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.moderation');
    Route::post('/tai-khoan/api/metaverse/{eventId}/announcement', [MetaverseStudioController::class, 'broadcastAnnouncement'])
        ->whereNumber('eventId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.announcement');

    // Phase 6: Mobile Camera Livestream & Emergency Paid MC Moderation
    Route::post('/tai-khoan/api/metaverse/{eventId}/livestream/start', [MetaverseCommerceController::class, 'startLivestream'])
        ->whereNumber('eventId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.livestream.start');
    Route::post('/tai-khoan/api/metaverse/{eventId}/livestream/frame', [MetaverseCommerceController::class, 'pushLivestreamFrame'])
        ->whereNumber('eventId')
        ->middleware('throttle:240,1')
        ->name('account.metaverse.livestream.frame');
    Route::post('/tai-khoan/api/metaverse/{eventId}/livestream/audio', [MetaverseCommerceController::class, 'pushLivestreamAudio'])
        ->whereNumber('eventId')
        ->middleware('throttle:180,1')
        ->name('account.metaverse.livestream.audio');
    Route::post('/tai-khoan/api/metaverse/{eventId}/livestream/stop', [MetaverseCommerceController::class, 'stopLivestream'])
        ->whereNumber('eventId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.livestream.stop');
    Route::post('/tai-khoan/api/metaverse/{eventId}/mc/{bookingId}/terminate', [MetaverseCommerceController::class, 'terminateMc'])
        ->whereNumber('eventId')
        ->whereNumber('bookingId')
        ->middleware('throttle:editor_actions')
        ->name('account.metaverse.mc.terminate');

    Route::get('/thanh-toan/thanh-cong/{orderCode}', [CheckoutController::class, 'firstSuccess'])->name('checkout.first_success');
    Route::post('/api/checkout/apply-coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:30,1')->name('checkout.apply_coupon');
    Route::post('/api/checkout/process', [CheckoutController::class, 'process'])->middleware('throttle:20,1')->name('checkout.process');
    Route::post('/api/checkout/cancel/{orderCode}', [CheckoutController::class, 'cancelPendingOrder'])->middleware('throttle:20,1')->name('checkout.cancel');
});
Route::get('/api/checkout/status/{orderCode}', [CheckoutController::class, 'checkStatus'])->middleware('throttle:60,1')->name('checkout.status');
Route::post('/api/checkout/verify/{orderCode}', [CheckoutController::class, 'verifyWithTinoPay'])->middleware('throttle:6,1')->name('checkout.verify');
// Webhook Receivers độc lập cho TinoPay và SePay (giữ nguyên đầy đủ cả 2 luồng)
Route::post('/api/payments/tinopay/webhook', [CheckoutController::class, 'handleTinoPayWebhook'])->middleware('throttle:60,1')->name('webhook.tinopay');
Route::post('/api/payments/sepay/webhook', [CheckoutController::class, 'handleSepayWebhook'])->middleware('throttle:60,1')->name('webhook.payment');
Route::post('/api/webhook/payment', [CheckoutController::class, 'handleWebhook'])->middleware('throttle:60,1')->name('webhook.payment.legacy');

// Mayhen Wedding Metaverse — Trang SEO Giới Thiệu (/dam-cuoi-online) & Sảnh Riêng Tư (/dam-cuoi-online/{slug})
Route::get('/dam-cuoi-online', [SeoLandingController::class, 'metaverseLanding'])
    ->middleware('throttle:public_browse')
    ->name('metaverse.landing');
Route::get('/dam-cuoi-online/{slug}', [MetaversePublicController::class, 'show'])
    ->name('metaverse.world.show');
Route::get('/dam-cuoi-online/{slug}/ky-niem', [MetaverseCommerceController::class, 'memoryArchive'])
    ->name('metaverse.memory.show');
Route::prefix('api/metaverse/{slug}')->name('metaverse.api.')->group(function () use ($statelessAssetExcludedMiddleware) {
    Route::get('/lobby', [MetaversePublicController::class, 'lobby'])
        ->middleware('throttle:public_browse')
        ->name('lobby');
    Route::post('/join', [MetaversePublicController::class, 'join'])
        ->middleware('throttle:guest_interactions')
        ->name('join');
    Route::post('/session/refresh', [MetaversePublicController::class, 'refreshSession'])
        ->middleware('throttle:guest_interactions')
        ->name('refresh');
    Route::patch('/me/avatar', [MetaversePublicController::class, 'updateAvatar'])
        ->middleware('throttle:guest_interactions')
        ->name('avatar');
    Route::get('/my-seat', [MetaversePublicController::class, 'mySeat'])
        ->middleware('throttle:guest_interactions')
        ->name('my_seat');
    Route::post('/seats/{seatId}/occupy', [MetaversePublicController::class, 'occupySeat'])
        ->whereNumber('seatId')
        ->middleware('throttle:guest_interactions')
        ->name('seats.occupy');
    Route::post('/seats/release', [MetaversePublicController::class, 'releaseSeat'])
        ->middleware('throttle:guest_interactions')
        ->name('seats.release');
    Route::get('/state', [MetaversePublicController::class, 'liveState'])
        ->middleware('throttle:120,1')
        ->name('state');
    Route::post('/presence', [MetaversePublicController::class, 'heartbeatPresence'])
        ->middleware('throttle:120,1')
        ->name('presence');

    // Phase 4 & 5: Stateless Bearer-JWT Hot-Path Endpoints (0 Session Lock + Per-Participant Rate Limit cho 1.000-5.000+ khách cùng lúc!)
    Route::post('/sync', [MetaverseRealtimeController::class, 'syncTick'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_sync')
        ->name('sync');
    Route::post('/leave', [MetaverseRealtimeController::class, 'leaveWorld'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_action')
        ->name('leave');
    Route::post('/emote', [MetaverseRealtimeController::class, 'emote'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_action')
        ->name('emote');
    Route::post('/dj-deck', [MetaverseRealtimeController::class, 'controlDjDeck'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_action')
        ->name('dj_deck.control');
    Route::match(['get', 'head'], '/dj-deck/stream/{trackId}', [MetaverseRealtimeController::class, 'streamDjTrack'])
        ->whereNumber('trackId')
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:600,1')
        ->name('dj_deck.stream');
    Route::post('/social/request', [MetaverseRealtimeController::class, 'requestConversation'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_action')
        ->name('social.request');
    Route::post('/social/decide', [MetaverseRealtimeController::class, 'decideConsent'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_action')
        ->name('social.decide');
    Route::post('/social/leave', [MetaverseRealtimeController::class, 'leaveGroup'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_action')
        ->name('social.leave');
    Route::post('/social/chat', [MetaverseRealtimeController::class, 'sendChat'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_sync')
        ->name('social.chat');
    Route::post('/voice/signal', [MetaverseRealtimeController::class, 'relayVoiceSignal'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_sync')
        ->name('voice.signal');
    Route::post('/social/dnd', [MetaverseRealtimeController::class, 'toggleDnd'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_action')
        ->name('social.dnd');
    Route::post('/social/block', [MetaverseRealtimeController::class, 'blockUser'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_action')
        ->name('social.block');
    Route::post('/social/report', [MetaverseRealtimeController::class, 'reportUser'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:metaverse_action')
        ->name('social.report');

    // Phase 6 & 7: Livestream LED Frame & Audio (0 Session Lock + 0 SQL!), Paid 3D Gifts, Paid MC Queue & Memory Wishes
    Route::get('/livestream/frame', [MetaverseCommerceController::class, 'latestLivestreamFrame'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:300,1')
        ->name('livestream.frame');
    Route::get('/livestream/audio', [MetaverseCommerceController::class, 'latestLivestreamAudio'])
        ->withoutMiddleware($statelessAssetExcludedMiddleware)
        ->middleware('throttle:300,1')
        ->name('livestream.audio');
    Route::post('/gifts/checkout', [MetaverseCommerceController::class, 'checkoutGift'])
        ->middleware('throttle:30,1')
        ->name('gifts.checkout');
    Route::post('/mc/checkout', [MetaverseCommerceController::class, 'checkoutMc'])
        ->middleware('throttle:20,1')
        ->name('mc.checkout');
    Route::post('/mc/start', [MetaverseCommerceController::class, 'startMcTurn'])
        ->middleware('throttle:30,1')
        ->name('mc.start');
    Route::post('/memory-wish', [MetaverseCommerceController::class, 'postMemoryWish'])
        ->middleware('throttle:20,1')
        ->name('memory.wish');
});

// Onboarding Wizard Cho Cặp Đôi Mới (Section 21.2 Master PRD V3)
Route::middleware('auth')->prefix('onboarding')->name('onboarding.')->group(function () {
    Route::get('/', [OnboardingController::class, 'index'])->name('index');
    Route::post('/luu-buoc', [OnboardingController::class, 'saveStep'])->middleware('throttle:30,1')->name('save_step');
    Route::post('/hoan-tat', [OnboardingController::class, 'complete'])->middleware('throttle:20,1')->name('complete');
    Route::post('/lam-lai', [OnboardingController::class, 'reset'])->name('reset');
});

// User Account Portal (Cặp đôi / Khách hàng)
Route::prefix('tai-khoan')->middleware('auth')->name('account.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('dashboard');
    Route::get('/thiep', [AccountController::class, 'invitations'])->name('invitations');
    Route::post('/thiep/{id}/xuat-ban', [AccountController::class, 'togglePublish'])->name('invitations.toggle_publish');
    Route::get('/thiep/{id}/vong-doi', [InvitationRenewalController::class, 'lifecycle'])->name('invitations.lifecycle');
    Route::post('/thiep/{id}/gia-han', [InvitationRenewalController::class, 'initiateRenewal'])->name('invitations.renew');
    Route::get('/thiep/{invitation}/tai-du-lieu', [WeddingArchiveExportController::class, 'download'])->middleware('throttle:10,1')->name('invitations.download_archive');
    Route::get('/don-hang', [AccountController::class, 'orders'])->name('orders');
    Route::get('/ho-so', [AccountController::class, 'profile'])->name('profile');
    Route::post('/ho-so', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::post('/doi-mat-khau', [AccountController::class, 'updatePassword'])->name('password.update');

    // Trung Tâm Hỗ Trợ & Yêu Cầu Cặp Đôi (Client Support Desk)
    Route::get('/ho-tro', [ClientSupportController::class, 'index'])->name('support.index');
    Route::post('/ho-tro', [ClientSupportController::class, 'store'])->name('support.store');
    Route::get('/ho-tro/{ticketCode}', [ClientSupportController::class, 'show'])->name('support.show');
    Route::post('/ho-tro/{ticketCode}/phan-hoi', [ClientSupportController::class, 'reply'])->name('support.reply');

    // Cài Đặt Chi Tiết & Nhân Bản Thiệp Cưới
    Route::get('/thiep/{id}/cai-dat', [AccountController::class, 'settings'])->name('invitations.settings');
    Route::post('/thiep/{id}/cai-dat', [AccountController::class, 'updateSettings'])->name('invitations.settings.update');
    Route::post('/thiep/{id}/nhan-ban', [AccountController::class, 'duplicate'])->name('invitations.duplicate');
    Route::get('/thiep/{id}/nhan-ban-le-tiec/options', [CeremonyForkController::class, 'options'])->name('ceremony.fork_options');
    Route::post('/thiep/{id}/nhan-ban-le-tiec', [CeremonyForkController::class, 'fork'])->name('ceremony.fork');
    Route::get('/thiep/{id}/ho-gia-dinh-bep-tiec', [HouseholdRsvpController::class, 'index'])->name('household.index');
    Route::get('/thiep/{id}/ho-gia-dinh-bep-tiec/in', [HouseholdRsvpController::class, 'printKitchenBrief'])->name('household.print');
    Route::get('/thiep/{id}/ho-gia-dinh-bep-tiec/xuat-csv', [HouseholdRsvpController::class, 'exportKitchenCsv'])->name('household.export');
    Route::get('/thiep/{id}/thiep-theo-nhom', [SmartGroupInvitationController::class, 'index'])->name('smart_groups.index');
    Route::post('/thiep/{id}/thiep-theo-nhom', [SmartGroupInvitationController::class, 'update'])->name('smart_groups.update');
    Route::get('/thiep/{id}/am-nhac', [WeddingMusicController::class, 'index'])->name('music.index');
    Route::post('/thiep/{id}/am-nhac', [WeddingMusicController::class, 'update'])->name('music.update');
    Route::post('/thiep/{id}/am-nhac/upload', [WeddingMusicController::class, 'upload'])->middleware('throttle:upload_actions')->name('music.upload');
    Route::get('/thiep/{id}/thong-bao-khan-cap', [WeddingBroadcastController::class, 'index'])->name('broadcast.index');
    Route::post('/thiep/{id}/thong-bao-khan-cap', [WeddingBroadcastController::class, 'update'])->name('broadcast.update');
    Route::post('/thiep/{id}/thong-bao-khan-cap/tat', [WeddingBroadcastController::class, 'deactivate'])->name('broadcast.deactivate');
    Route::get('/thiep/{id}/tem-sap-hoang-gia', [WeddingWaxSealController::class, 'index'])->name('wax_seal.index');
    Route::post('/thiep/{id}/tem-sap-hoang-gia', [WeddingWaxSealController::class, 'update'])->name('wax_seal.update');
    Route::get('/thiep/{id}/hanh-trinh-yeu', [LoveStoryController::class, 'index'])->name('love_story.index');
    Route::post('/thiep/{id}/hanh-trinh-yeu', [LoveStoryController::class, 'update'])->name('love_story.update');
    Route::post('/thiep/{id}/hanh-trinh-yeu/upload-photo', [LoveStoryController::class, 'uploadPhoto'])->middleware('throttle:upload_actions')->name('love_story.upload_photo');
    Route::get('/thiep/{id}/han-chot-khao-sat-rsvp', [RsvpEnforcementController::class, 'index'])->name('rsvp_enforcement.index');
    Route::post('/thiep/{id}/han-chot-khao-sat-rsvp', [RsvpEnforcementController::class, 'update'])->name('rsvp_enforcement.update');
    Route::get('/thiep/{id}/han-chot-khao-sat-rsvp/xuat-danh-sach-xe', [RsvpEnforcementController::class, 'exportShuttleManifest'])->name('rsvp_enforcement.export_shuttle');
    Route::get('/thiep/{id}/han-chot-khao-sat-rsvp/xuat-bep-thuc-don', [RsvpEnforcementController::class, 'exportDietaryManifest'])->name('rsvp_enforcement.export_dietary');
    Route::get('/thiep/{id}/bang-mau-dresscode', [WeddingDresscodeController::class, 'index'])->name('dresscode.index');
    Route::post('/thiep/{id}/bang-mau-dresscode', [WeddingDresscodeController::class, 'update'])->name('dresscode.update');
    Route::post('/thiep/{id}/bang-mau-dresscode/upload-moodboard', [WeddingDresscodeController::class, 'uploadMoodboard'])->middleware('throttle:upload_actions')->name('dresscode.upload_moodboard');
    Route::get('/thiep/{id}/lich-trinh-ngay-cuoi', [WeddingTimelineController::class, 'index'])->name('timeline.index');
    Route::post('/thiep/{id}/lich-trinh-ngay-cuoi', [WeddingTimelineController::class, 'update'])->name('timeline.update');
    Route::get('/thiep/{id}/lich-trinh-ngay-cuoi/tai-ics', [WeddingTimelineController::class, 'downloadIcs'])->name('timeline.download_ics');
    Route::get('/thiep/{id}/ban-do-thoi-tiet', [WeddingLocationAdvisoryController::class, 'index'])->name('location_advisory.index');
    Route::post('/thiep/{id}/ban-do-thoi-tiet', [WeddingLocationAdvisoryController::class, 'update'])->name('location_advisory.update');
    Route::get('/thiep/{id}/album-anh-cuoi', [WeddingGalleryController::class, 'index'])->name('gallery.index');
    Route::post('/thiep/{id}/album-anh-cuoi', [WeddingGalleryController::class, 'update'])->name('gallery.update');
    Route::post('/thiep/{id}/album-anh-cuoi/upload-anh', [WeddingGalleryController::class, 'uploadPhoto'])->middleware('throttle:upload_actions')->name('gallery.upload_photo');
    Route::get('/thiep/{id}/hop-mung-cuoi', [WeddingGiftRegistryController::class, 'index'])->name('gift_registry.index');
    Route::post('/thiep/{id}/hop-mung-cuoi', [WeddingGiftRegistryController::class, 'update'])->name('gift_registry.update');
    Route::post('/thiep/{id}/hop-mung-cuoi/upload-qr', [WeddingGiftRegistryController::class, 'uploadCustomQr'])->middleware('throttle:upload_actions')->name('gift_registry.upload_qr');
    Route::get('/thiep/{id}/so-ky-ten', [WeddingInteractiveEndingController::class, 'index'])->name('interactive_ending.index');
    Route::post('/thiep/{id}/so-ky-ten', [WeddingInteractiveEndingController::class, 'update'])->name('interactive_ending.update');
    Route::post('/thiep/{id}/so-ky-ten/kiem-duyet/{wishId}', [WeddingInteractiveEndingController::class, 'moderateWish'])->name('interactive_ending.moderate_wish');
    Route::get('/thiep/{id}/so-ky-ten/xuat-csv', [WeddingInteractiveEndingController::class, 'exportWishes'])->name('interactive_ending.export_wishes');
    Route::get('/thiep/{id}/nhac-hen', [GentleReminderController::class, 'index'])->name('reminder.index');
    Route::get('/thiep/{id}/nhac-hen/xem-truoc/{guestId}', [GentleReminderController::class, 'previewMessage'])->name('reminder.preview');
    Route::post('/thiep/{id}/nhac-hen/ghi-nhan/{guestId}', [GentleReminderController::class, 'record'])->name('reminder.record');
    Route::post('/thiep/{id}/nhac-hen/ghi-nhan-hang-loat', [GentleReminderController::class, 'batchRecord'])->name('reminder.batch_record');
    Route::get('/thiep/{id}/nhac-hen/xuat-csv', [GentleReminderController::class, 'exportCsv'])->name('reminder.export_csv');

    // Bác Sĩ Chất Lượng Thiệp & Diễn Tập Nghiệm Thu (IDEA-E01, TASK-VAL-08/10, Section 23/24 PRD V3 & Đề Án 141)
    Route::get('/thiep/{id}/bac-si-chat-luong', [QualityDoctorController::class, 'index'])->name('quality_doctor.index');
    Route::get('/thiep/{id}/bac-si-chat-luong/quet-lai', [QualityDoctorController::class, 'rescan'])->name('quality_doctor.rescan');
    Route::post('/thiep/{id}/bac-si-chat-luong/dien-tap', [QualityDoctorController::class, 'simulate'])->name('quality_doctor.simulate');

    // Tra Cứu Vị Trí Bàn Tiệc & Hướng Dẫn Chỗ Ngồi (IDEA-C04 & Đề Án 142)
    Route::get('/thiep/{id}/tra-cuu-ban-tiec', [GuestTableFinderController::class, 'index'])->name('table_finder.index');
    Route::post('/thiep/{id}/tra-cuu-ban-tiec', [GuestTableFinderController::class, 'update'])->name('table_finder.update');

    // Lọc Trùng Khách Mời & Gộp Bản Ghi Thông Minh (IDEA-B09 & Đề Án 143)
    Route::get('/thiep/{id}/loc-trung-khach', [DuplicateGuestController::class, 'index'])->name('duplicate_guests.index');
    Route::get('/thiep/{id}/loc-trung-khach/quet-lai', [DuplicateGuestController::class, 'scan'])->name('duplicate_guests.scan');
    Route::post('/thiep/{id}/loc-trung-khach/gop', [DuplicateGuestController::class, 'merge'])->name('duplicate_guests.merge');
    Route::get('/thiep/{id}/loc-trung-khach/xuat-csv', [DuplicateGuestController::class, 'exportCsv'])->name('duplicate_guests.export_csv');
    Route::post('/thiep/{id}/khoi-phuc-khan-cap', [AccountController::class, 'rollback'])->name('invitations.rollback');
    Route::delete('/thiep/{id}', [AccountController::class, 'destroy'])->name('invitations.destroy');
    Route::get('/thiep/{id}/bo-du-phong-ngay-cuoi', [AccountController::class, 'resilienceKit'])->name('invitations.resilience_kit');
    Route::get('/thiep/{id}/vendor-brief', [AccountController::class, 'vendorBrief'])->name('invitations.vendor_brief');

    // Tên Miền Riêng & Vanity Subdomain (TASK-V3-03)
    Route::get('/thiep/{id}/ten-mien', [CustomDomainController::class, 'show'])->name('invitations.domain');
    Route::match(['post', 'delete'], '/thiep/{id}/ten-mien', [CustomDomainController::class, 'storeOrUpdate'])->name('invitations.domain.destroy');
    Route::post('/thiep/{id}/ten-mien/subdomain', [CustomDomainController::class, 'updateSubdomain'])->middleware('throttle:20,1')->name('invitations.domain.subdomain');
    Route::post('/thiep/{id}/ten-mien/custom', [CustomDomainController::class, 'updateCustomDomain'])->middleware('throttle:20,1')->name('invitations.domain.custom');
    Route::post('/thiep/{id}/ten-mien/xac-minh-dns', [CustomDomainController::class, 'verifyDns'])->middleware('throttle:30,1')->name('invitations.domain.verify');
    Route::get('/thiep/{id}/ten-mien/trang-thai-dns', [CustomDomainController::class, 'checkDnsStatus'])->middleware('throttle:30,1')->name('invitations.domain.status');

    // Sổ Lưu Bút & Lời Chúc Cặp Đôi
    Route::get('/thiep/{id}/so-luu-but', [WishManagementController::class, 'index'])->name('wishes.index');
    Route::get('/thiep/{id}/so-luu-but/xuat-csv', [WishManagementController::class, 'exportCsv'])->name('wishes.export');
    Route::get('/thiep/{id}/so-luu-but/in', [WishManagementController::class, 'print'])->name('wishes.print');
    Route::post('/thiep/{id}/so-luu-but/{wishId}/phan-hoi', [WishManagementController::class, 'reply'])->name('wishes.reply');
    Route::post('/thiep/{id}/so-luu-but/{wishId}/an-hien', [WishManagementController::class, 'toggleVisibility'])->name('wishes.toggle_visibility');
    Route::post('/thiep/{id}/so-luu-but/{wishId}/ghim', [WishManagementController::class, 'togglePin'])->name('wishes.toggle_pin');
    Route::post('/thiep/{id}/so-luu-but/che-do-kiem-duyet', [WishManagementController::class, 'updateModerationMode'])->name('wishes.update_moderation_mode');
    Route::post('/thiep/{id}/so-luu-but/duyet-tat-ca', [WishManagementController::class, 'approveAll'])->name('wishes.approve_all');
    Route::delete('/thiep/{id}/so-luu-but/{wishId}', [WishManagementController::class, 'destroy'])->name('wishes.destroy');

    // Sổ Mừng Cưới & Quản Lý Tiền Mừng
    Route::get('/thiep/{id}/so-mung-cuoi', [GiftManagementController::class, 'index'])->name('gifts.index');
    Route::post('/thiep/{id}/so-mung-cuoi', [GiftManagementController::class, 'store'])->name('gifts.store');
    Route::post('/thiep/{id}/so-mung-cuoi/bat-tat-qr', [GiftManagementController::class, 'toggleQr'])->name('gifts.toggle_qr');
    Route::post('/thiep/{id}/so-mung-cuoi/tai-khoan-ngan-hang', [GiftManagementController::class, 'updateBanking'])->name('gifts.update_banking');
    Route::put('/thiep/{id}/so-mung-cuoi/{giftId}', [GiftManagementController::class, 'update'])->name('gifts.update');
    Route::post('/thiep/{id}/so-mung-cuoi/{giftId}/cam-on', [GiftManagementController::class, 'toggleAcknowledge'])->name('gifts.toggle_ack');
    Route::delete('/thiep/{id}/so-mung-cuoi/{giftId}', [GiftManagementController::class, 'destroy'])->name('gifts.destroy');
    Route::get('/thiep/{id}/so-mung-cuoi/xuat-csv', [GiftManagementController::class, 'exportCsv'])->name('gifts.export');
    Route::get('/thiep/{id}/so-mung-cuoi/in', [GiftManagementController::class, 'print'])->name('gifts.print');

    // Quản Lý Đa Sự Kiện Cưới (Multi-Event Architecture & Timelines - Master PRD V3)
    Route::get('/thiep/{id}/su-kien', [WeddingEventController::class, 'index'])->name('events.index');
    Route::post('/thiep/{id}/su-kien', [WeddingEventController::class, 'store'])->name('events.store');
    Route::put('/thiep/{id}/su-kien/{eventId}', [WeddingEventController::class, 'update'])->name('events.update');
    Route::delete('/thiep/{id}/su-kien/{eventId}', [WeddingEventController::class, 'destroy'])->name('events.destroy');

    // Tự Động Hóa & Outbound Webhook (Master PRD V3)
    Route::get('/thiep/{id}/webhooks', [WebhookController::class, 'index'])->name('webhooks.index');
    Route::post('/thiep/{id}/webhooks', [WebhookController::class, 'store'])->name('webhooks.store');
    Route::put('/thiep/{id}/webhooks/{webhookId}', [WebhookController::class, 'update'])->name('webhooks.update');
    Route::delete('/thiep/{id}/webhooks/{webhookId}', [WebhookController::class, 'destroy'])->name('webhooks.destroy');
    Route::post('/thiep/{id}/webhooks/{webhookId}/ping', [WebhookController::class, 'ping'])->middleware('throttle:10,1')->name('webhooks.ping');

    // Kế Hoạch & Sổ Dự Toán Ngân Sách Cưới (Wedding Planner & Budget Engine - Master PRD V3 Section 36)
    Route::get('/thiep/{id}/ke-hoach-cuoi', [WeddingPlannerController::class, 'index'])->name('planner.index');
    Route::post('/thiep/{id}/ke-hoach-cuoi/khoi-tao-mau', [WeddingPlannerController::class, 'seedDefaults'])->name('planner.seed_defaults');
    Route::post('/thiep/{id}/ke-hoach-cuoi/cong-viec', [WeddingPlannerController::class, 'storeTask'])->name('planner.tasks.store');
    Route::put('/thiep/{id}/ke-hoach-cuoi/cong-viec/{taskId}', [WeddingPlannerController::class, 'updateTask'])->name('planner.tasks.update');
    Route::post('/thiep/{id}/ke-hoach-cuoi/cong-viec/{taskId}/hoan-thanh', [WeddingPlannerController::class, 'toggleTask'])->name('planner.tasks.toggle');
    Route::delete('/thiep/{id}/ke-hoach-cuoi/cong-viec/{taskId}', [WeddingPlannerController::class, 'destroyTask'])->name('planner.tasks.destroy');
    Route::post('/thiep/{id}/ke-hoach-cuoi/ngan-sach', [WeddingPlannerController::class, 'storeBudgetItem'])->name('planner.budget.store');
    Route::put('/thiep/{id}/ke-hoach-cuoi/ngan-sach/{itemId}', [WeddingPlannerController::class, 'updateBudgetItem'])->name('planner.budget.update');
    Route::delete('/thiep/{id}/ke-hoach-cuoi/ngan-sach/{itemId}', [WeddingPlannerController::class, 'destroyBudgetItem'])->name('planner.budget.destroy');
    Route::post('/thiep/{id}/ke-hoach-cuoi/muc-tieu-ngan-sach', [WeddingPlannerController::class, 'updateTargetBudget'])->name('planner.budget.target');
    Route::get('/thiep/{id}/ke-hoach-cuoi/xuat-ngan-sach-csv', [WeddingPlannerController::class, 'exportBudgetCsv'])->name('planner.budget.export');
    Route::post('/thiep/{id}/ke-hoach-cuoi/nha-cung-cap', [WeddingPlannerController::class, 'storeVendor'])->name('planner.vendors.store');
    Route::put('/thiep/{id}/ke-hoach-cuoi/nha-cung-cap/{vendorId}', [WeddingPlannerController::class, 'updateVendor'])->name('planner.vendors.update');
    Route::delete('/thiep/{id}/ke-hoach-cuoi/nha-cung-cap/{vendorId}', [WeddingPlannerController::class, 'destroyVendor'])->name('planner.vendors.destroy');
    Route::post('/thiep/{id}/ke-hoach-cuoi/nha-cung-cap/{vendorId}/thanh-toan-coc', [WeddingPlannerController::class, 'depositVendor'])->name('planner.vendors.deposit');
    Route::post('/thiep/{id}/ke-hoach-cuoi/khoi-tao-nha-cung-cap-mau', [WeddingPlannerController::class, 'seedDefaultVendors'])->name('planner.vendors.seed_defaults');
    Route::get('/thiep/{id}/ke-hoach-cuoi/xuat-nha-cung-cap-csv', [WeddingPlannerController::class, 'exportVendorsCsv'])->name('planner.vendors.export');

    // Thông Báo Dời Lịch Cưới & Tái Xác Nhận RSVP (Luồng G - Master PRD V3 Section 61)
    Route::get('/thiep/{id}/thong-bao-doi-lich', [WeddingRescheduleController::class, 'index'])->name('reschedule.index');
    Route::post('/thiep/{id}/thong-bao-doi-lich/thuc-hien', [WeddingRescheduleController::class, 'submit'])->name('reschedule.submit');
    Route::get('/api/thiep/{id}/thong-bao-doi-lich/mau-tin/{guestId}', [WeddingRescheduleController::class, 'message'])->name('reschedule.message');

    // Kho Tệp Media & Quản Lý Dung Lượng Lưu Trữ Cưới (Master PRD V3 Section 26)
    Route::get('/thiep/{id}/kho-tep', [WeddingMediaController::class, 'index'])->name('wedding_media.index');
    Route::delete('/thiep/{id}/kho-tep', [WeddingMediaController::class, 'destroy'])->name('wedding_media.destroy');
    Route::get('/api/thiep/{id}/dung-luong', [WeddingMediaController::class, 'quota'])->name('wedding_media.quota');

    // Báo Cáo Phân Tích Hiệu Suất Tương Tác & Lượng Truy Cập Thiệp Cưới (Master PRD V3 Section 19 & 42)
    Route::get('/thiep/{id}/thong-ke', [InvitationAnalyticsController::class, 'index'])->name('invitations.analytics');
    Route::get('/thiep/{id}/thong-ke/xuat-csv', [InvitationAnalyticsController::class, 'exportCsv'])->name('invitations.analytics.export');

    // Lưu Giữ Kỷ Niệm Hậu Sự Kiện & Chế Độ Kỷ Niệm (Mục 2.8 Master Prompt & Section 36 PRD V3)
    Route::get('/thiep/{id}/luu-giu-ky-niem', [WeddingKeepsakeController::class, 'index'])->name('keepsake.index');
    Route::post('/thiep/{id}/luu-giu-ky-niem', [WeddingKeepsakeController::class, 'update'])->name('keepsake.update');
    Route::post('/thiep/{id}/luu-giu-ky-niem/toggle', [WeddingKeepsakeController::class, 'toggle'])->name('keepsake.toggle');
    Route::get('/thiep/{id}/luu-giu-ky-niem/xuat-so-luu-niem', [WeddingKeepsakeController::class, 'exportBook'])->name('keepsake.export');
    Route::get('/api/thiep/{id}/luu-giu-ky-niem/tin-nhan-cam-on/{guestId}', [WeddingKeepsakeController::class, 'getThankYouMessage'])->name('keepsake.thank_you_message');

    // Bóc Tách Thông Tin Thiệp Cưới Giấy Bằng AI & Rà Soát Thủ Công (Mục 2.9 Master Prompt & Section 21 PRD V3)
    Route::get('/thiep/{id}/quet-thiep-giay', [PaperInvitationScanController::class, 'create'])->name('paper_scan.create');
    Route::post('/thiep/{id}/quet-thiep-giay', [PaperInvitationScanController::class, 'store'])->middleware('throttle:20,1')->name('paper_scan.store');
    Route::get('/thiep/{id}/quet-thiep-giay/{scanId}/ra-soat', [PaperInvitationScanController::class, 'review'])->name('paper_scan.review');
    Route::post('/thiep/{id}/quet-thiep-giay/{scanId}/ap-dung', [PaperInvitationScanController::class, 'apply'])->name('paper_scan.apply');

    // Bộ Ấn Phẩm Đồng Bộ Đa Định Dạng (Mục 2.7 Master Prompt & Section 38 PRD V3)
    Route::get('/thiep/{id}/bo-thiep-dong-bo', [StationeryKitController::class, 'index'])->name('stationery.index');
    Route::post('/thiep/{id}/bo-thiep-dong-bo/log-download', [StationeryKitController::class, 'logDownload'])->middleware('throttle:30,1')->name('stationery.log_download');

    // Thẻ Kẹp Thiệp Giấy & QR Để Bàn Tiệc Cưới (Printable Companion & QR Card - IDEA-A06)
    Route::get('/thiep/{id}/the-kep-thiep-giay', [CompanionCardController::class, 'index'])->name('companion_card.index');
    Route::post('/thiep/{id}/the-kep-thiep-giay', [CompanionCardController::class, 'update'])->middleware('throttle:30,1')->name('companion_card.update');
    Route::get('/thiep/{id}/the-kep-thiep-giay/in', [CompanionCardController::class, 'print'])->name('companion_card.print');
    Route::get('/thiep/{id}/the-kep-thiep-giay/tai-svg', [CompanionCardController::class, 'downloadSvg'])->name('companion_card.download_svg');

    // Gói Dự Phòng Mất Mạng Ngày Cưới (Emergency Offline Pack - IDEA-C07)
    Route::get('/thiep/{id}/goi-ngoai-tuyen', [EmergencyOfflinePackController::class, 'index'])->name('offline_pack.index');
    Route::get('/thiep/{id}/goi-ngoai-tuyen/tai-html', [EmergencyOfflinePackController::class, 'downloadHtml'])->name('offline_pack.download_html');
    Route::get('/thiep/{id}/goi-ngoai-tuyen/tai-json', [EmergencyOfflinePackController::class, 'downloadJson'])->name('offline_pack.download_json');
    Route::post('/thiep/{id}/goi-ngoai-tuyen/dong-bo', [EmergencyOfflinePackController::class, 'sync'])->middleware('throttle:30,1')->name('offline_pack.sync');

    // Sổ Kiểm Toán Lịch Sử Biến Động RSVP & Dòng Thời Gian Khách Mời (RSVP Change History & Audit Ledger - IDEA-B05)
    Route::get('/thiep/{id}/lich-su-rsvp', [RsvpChangeHistoryController::class, 'index'])->name('rsvp_history.index');
    Route::get('/thiep/{id}/lich-su-rsvp/khach/{guestId}', [RsvpChangeHistoryController::class, 'guestTimeline'])->name('rsvp_history.guest_timeline');
    Route::get('/thiep/{id}/lich-su-rsvp/xuat-csv', [RsvpChangeHistoryController::class, 'export'])->name('rsvp_history.export');

    // Phân Quyền Gia Đình Hai Bên & Cổng Đồng Chủ Trì Quản Lý Khách Mời (Shared Family Guest List - IDEA-B06)
    Route::get('/thiep/{id}/cong-gia-dinh', [FamilyPortalController::class, 'index'])->name('family_portal.index');
    Route::post('/thiep/{id}/cong-gia-dinh', [FamilyPortalController::class, 'update'])->middleware('throttle:30,1')->name('family_portal.update');
    Route::post('/thiep/{id}/cong-gia-dinh/lam-moi-token/{side}', [FamilyPortalController::class, 'regenerateToken'])->middleware('throttle:30,1')->name('family_portal.regenerate_token');

    // Màn Hình Chào Mừng Lễ Tân & Kiosk Sảnh Cưới (Venue Welcome Kiosk - IDEA-C08)
    Route::get('/thiep/{id}/man-hinh-sanh-cuoi', [VenueWelcomeKioskController::class, 'index'])->name('welcome_kiosk.index');
    Route::post('/thiep/{id}/man-hinh-sanh-cuoi', [VenueWelcomeKioskController::class, 'update'])->middleware('throttle:30,1')->name('welcome_kiosk.update');
    Route::post('/thiep/{id}/man-hinh-sanh-cuoi/mo-phong', [VenueWelcomeKioskController::class, 'simulate'])->middleware('throttle:30,1')->name('welcome_kiosk.simulate');

    // Thanh Tra & So Sánh Bản Nháp vs Bản Xuất Bản (Publish Diff Inspector - IDEA-E05)
    Route::get('/thiep/{id}/so-sanh-ban-nhap', [PublishDiffController::class, 'index'])->name('publish_diff.index');
    Route::post('/thiep/{id}/so-sanh-ban-nhap/xuat-ban', [PublishDiffController::class, 'publish'])->middleware('throttle:20,1')->name('publish_diff.publish');
    Route::post('/thiep/{id}/so-sanh-ban-nhap/huy-nhap', [PublishDiffController::class, 'discard'])->middleware('throttle:30,1')->name('publish_diff.discard');
    Route::post('/thiep/{id}/so-sanh-ban-nhap/khoi-phuc/{revisionId}', [PublishDiffController::class, 'rollback'])->middleware('throttle:20,1')->name('publish_diff.rollback');
    Route::get('/api/thiep/{id}/so-sanh-ban-nhap/diff', [PublishDiffController::class, 'apiDiff'])->middleware('throttle:60,1')->name('publish_diff.api_diff');

    // Nhắc Hẹn Kỷ Niệm Ngày Cưới 1 Năm & Hàng Năm (1st Anniversary Keepsake Reminder - IDEA-D07)
    Route::get('/thiep/{id}/nhac-hen-ky-niem', [WeddingAnniversaryController::class, 'index'])->name('anniversary.index');
    Route::post('/thiep/{id}/nhac-hen-ky-niem', [WeddingAnniversaryController::class, 'update'])->middleware('throttle:30,1')->name('anniversary.update');
    Route::post('/thiep/{id}/nhac-hen-ky-niem/gui-thu', [WeddingAnniversaryController::class, 'testSend'])->middleware('throttle:15,1')->name('anniversary.test_send');

    // Báo Cáo Sĩ Số Bàn Tiệc & Điều Phối Chỗ Ngồi Thời Gian Thực (Table Capacity Wave - IDEA-C09)
    Route::get('/thiep/{id}/si-so-ban-tiec', [TableCapacityWaveController::class, 'index'])->name('table_capacity.index');
    Route::post('/thiep/{id}/si-so-ban-tiec/ke-ghe/{tableId}', [TableCapacityWaveController::class, 'addExtraSeat'])->middleware('throttle:30,1')->name('table_capacity.add_seat');
    Route::post('/thiep/{id}/si-so-ban-tiec/dieu-chuyen', [TableCapacityWaveController::class, 'dispatchGuest'])->middleware('throttle:30,1')->name('table_capacity.dispatch_guest');

    // Nhật Ký Thay Đổi Giờ Chót & Điều Phối Sự Cố Phát Sinh Ngày Cưới (Last-Minute Wedding Log - IDEA-C10)
    Route::get('/thiep/{id}/phat-sinh-gio-chot', [LastMinuteLogController::class, 'index'])->name('last_minute_logs.index');
    Route::post('/thiep/{id}/phat-sinh-gio-chot', [LastMinuteLogController::class, 'store'])->middleware('throttle:30,1')->name('last_minute_logs.store');
    Route::put('/thiep/{id}/phat-sinh-gio-chot/{logId}', [LastMinuteLogController::class, 'update'])->middleware('throttle:30,1')->name('last_minute_logs.update');
    Route::post('/thiep/{id}/phat-sinh-gio-chot/{logId}/trang-thai', [LastMinuteLogController::class, 'updateStatus'])->middleware('throttle:60,1')->name('last_minute_logs.update_status');
    Route::delete('/thiep/{id}/phat-sinh-gio-chot/{logId}', [LastMinuteLogController::class, 'destroy'])->name('last_minute_logs.destroy');
    Route::get('/thiep/{id}/phat-sinh-gio-chot/xuat-csv', [LastMinuteLogController::class, 'export'])->name('last_minute_logs.export');
    Route::get('/api/thiep/{id}/phat-sinh-gio-chot', [LastMinuteLogController::class, 'apiList'])->middleware('throttle:60,1')->name('last_minute_logs.api_list');

    // Lưu Giữ Bút Tích Chữ Ký Tay Quan Khách & Bức Tranh Ký Tên Vàng (Signature Canvas Archive - IDEA-D09)
    Route::get('/thiep/{id}/but-tich-chu-ky', [SignatureArchiveController::class, 'index'])->name('signature_archive.index');
    Route::post('/thiep/{id}/but-tich-chu-ky/cap-doi', [SignatureArchiveController::class, 'updateCouple'])->middleware('throttle:30,1')->name('signature_archive.update_couple');
    Route::post('/thiep/{id}/but-tich-chu-ky/{wishId}/ghim', [SignatureArchiveController::class, 'togglePin'])->middleware('throttle:60,1')->name('signature_archive.toggle_pin');
    Route::post('/thiep/{id}/but-tich-chu-ky/{wishId}/xoa', [SignatureArchiveController::class, 'destroySignature'])->middleware('throttle:30,1')->name('signature_archive.destroy');

    // Trợ Lý Tối Ưu Bố Cục Ảnh Cưới & Điểm Tiêu Cự Vàng (Smart Focal Point Photo Optimizer - IDEA-F06 & IDEA-E04)
    Route::get('/thiep/{id}/tieu-cu-anh', [SmartFocalPointController::class, 'index'])->name('focal_point.index');
    Route::post('/thiep/{id}/tieu-cu-anh', [SmartFocalPointController::class, 'update'])->middleware('throttle:60,1')->name('focal_point.update');
    Route::post('/thiep/{id}/tieu-cu-anh/dat-lai', [SmartFocalPointController::class, 'reset'])->middleware('throttle:60,1')->name('focal_point.reset');

    // Quản Trị Thiệp Cưới Đa Ngôn Ngữ & Bản Dịch Quốc Tế (Multilingual Studio - IDEA-A04 & Mục 2.10 DOCX)
    Route::get('/thiep/{id}/da-ngon-ngu', [MultilingualStudioController::class, 'index'])->name('multilingual.index');
    Route::post('/thiep/{id}/da-ngon-ngu', [MultilingualStudioController::class, 'update'])->middleware('throttle:30,1')->name('multilingual.update');
    Route::post('/thiep/{id}/da-ngon-ngu/dat-lai', [MultilingualStudioController::class, 'reset'])->middleware('throttle:30,1')->name('multilingual.reset');

    // Studio Cá Nhân Hóa Lời Ngỏ Theo Nhóm Khách (Invitation Persona Studio - IDEA-A01 & Mục 2.3 DOCX)
    Route::get('/thiep/{id}/loi-ngo-nhom', [InvitationPersonaStudioController::class, 'index'])->name('persona.index');
    Route::post('/thiep/{id}/loi-ngo-nhom', [InvitationPersonaStudioController::class, 'update'])->middleware('throttle:30,1')->name('persona.update');
    Route::post('/thiep/{id}/loi-ngo-nhom/dat-lai', [InvitationPersonaStudioController::class, 'resetGroup'])->middleware('throttle:30,1')->name('persona.reset_group');

    // Studio Soi Đa Thiết Bị Chuẩn Xác 100% (True Multi-Device Simulator - IDEA-E10)
    Route::get('/thiep/{id}/soi-thiet-bi', [MultiDeviceSimulatorController::class, 'index'])->name('device_simulator.index');

    // Bộ Công Cụ Chia Sẻ Zalo & Mạng Xã Hội Đa Kênh (Mục 2.5 Master Prompt, Mục 27 & 30 PRD V3)
    Route::get('/thiep/{id}/chia-se', [ZaloShareController::class, 'index'])->name('share.index');
    Route::post('/thiep/{id}/chia-se/compose', [ZaloShareController::class, 'compose'])->middleware('throttle:60,1')->name('share.compose');
    Route::post('/thiep/{id}/chia-se/log', [ZaloShareController::class, 'logShare'])->middleware('throttle:30,1')->name('share.log');

    // Gửi Đánh Giá & Cảm Nhận Khách Hàng (Mục 7.14 DOCX)
    Route::post('/thiep/{id}/danh-gia', [CustomerReviewController::class, 'store'])->middleware('throttle:10,1')->name('reviews.store');
});

// Guest Management & RSVP
Route::prefix('tai-khoan')->group(function () {
    Route::get('/thiep/{id}/khach-moi', [GuestController::class, 'index'])->name('guests.index');
    Route::post('/thiep/{id}/khach-moi', [GuestController::class, 'store'])->middleware('throttle:60,1')->name('guests.store');
    Route::post('/thiep/{id}/khach-moi/nhap-nhanh', [GuestController::class, 'batchStore'])->middleware('throttle:30,1')->name('guests.batch_store');
    Route::get('/thiep/{id}/khach-moi/mau-csv', [GuestController::class, 'downloadCsvTemplate'])->name('guests.csv_template');
    Route::post('/thiep/{id}/khach-moi/nhap-csv', [GuestController::class, 'importCsv'])->middleware('throttle:30,1')->name('guests.import_csv');
    Route::get('/thiep/{id}/khach-moi/xuat-csv', [GuestController::class, 'exportCsv'])->name('guests.export');
    Route::get('/thiep/{id}/khach-moi/in', [GuestController::class, 'print'])->name('guests.print');
    Route::get('/thiep/{id}/khach-moi/kiem-tra-truoc-gui', [GuestController::class, 'preSendValidation'])->middleware('throttle:30,1')->name('guests.pre_send_validation');
    Route::get('/thiep/{id}/khach-moi/ke-hoach-nhac-nho', [GuestController::class, 'reminderPlanner'])->middleware('throttle:30,1')->name('guests.reminder_planner');
    Route::get('/thiep/{id}/khach-moi/loi-cam-on-sau-cuoi', [GuestController::class, 'thankYouBuilder'])->middleware('throttle:30,1')->name('guests.thankyou_builder');
    Route::put('/khach-moi/{id}', [GuestController::class, 'update'])->middleware('throttle:60,1')->name('guests.update');
    Route::post('/khach-moi/{id}/toggle-sent', [GuestController::class, 'toggleSent'])->middleware('throttle:60,1')->name('guests.toggle_sent');
    Route::post('/khach-moi/{id}/rsvp-thu-cong', [GuestController::class, 'manualRsvp'])->middleware('throttle:60,1')->name('guests.manual_rsvp');
    Route::post('/khach-moi/{id}/tai-tao-token', [GuestController::class, 'regenerateToken'])->middleware('throttle:30,1')->name('guests.regenerate_token');
    Route::delete('/khach-moi/{id}', [GuestController::class, 'destroy'])->name('guests.destroy');

    // Phân Phối Thiệp Cưới & Quản Lý Kênh Gửi (Wedding Invitation Delivery & Campaign Dispatch - Section 30 Master PRD V3)
    Route::get('/thiep/{id}/phan-phoi/xem-truoc/{guestId}', [InvitationDeliveryController::class, 'preview'])->middleware('throttle:60,1')->name('guests.delivery.preview');
    Route::post('/khach-moi/{guestId}/phan-phoi', [InvitationDeliveryController::class, 'dispatchSingle'])->middleware('throttle:60,1')->name('guests.delivery.single');
    Route::post('/thiep/{id}/phan-phoi-hang-loat', [InvitationDeliveryController::class, 'dispatchBatch'])->middleware('throttle:30,1')->name('guests.delivery.batch');
    Route::get('/thiep/{id}/phan-phoi/thong-ke', [InvitationDeliveryController::class, 'stats'])->middleware('throttle:60,1')->name('guests.delivery.stats');
    Route::get('/thiep/{id}/phan-phoi/lich-su', [InvitationDeliveryController::class, 'history'])->middleware('throttle:60,1')->name('guests.delivery.history');

    // Bảng Điều Khiển Ngày Cưới Realtime (Live Command Center - TASK-V2-02)
    Route::get('/thiep/{id}/dieu-phoi', [LiveCoordinationController::class, 'index'])->name('coordination.index');
    Route::get('/api/thiep/{id}/dieu-phoi/stats', [LiveCoordinationController::class, 'liveStats'])->middleware('throttle:120,1')->name('coordination.stats');

    // Két Lưu Trữ Kỷ Niệm Số & Sách Kỷ Yếu (Digital Memory Vault - TASK-V2-03 & TASK-V2-04)
    Route::get('/thiep/{id}/ky-niem', [MemoryVaultController::class, 'settings'])->name('memory.settings');
    Route::post('/thiep/{id}/ky-niem', [MemoryVaultController::class, 'updateSettings'])->middleware('throttle:30,1')->name('memory.updateSettings');
    Route::post('/thiep/{id}/hau-su-kien', [MemoryVaultController::class, 'postWeddingLifecycle'])->middleware('throttle:30,1')->name('memory.post_wedding_lifecycle');
    Route::post('/thiep/{id}/hau-su-kien/xoa-du-lieu-nhay-cam', [MemoryVaultController::class, 'purgeGuestPii'])->middleware('throttle:10,1')->name('memory.purge_guest_pii');
    Route::get('/thiep/{id}/sach-ky-yeu', [MemoryVaultController::class, 'keepsakeBook'])->name('memory.keepsake_book');
    Route::get('/thiep/{id}/xuat-ky-niem-ngoai-tuyen', [MemoryVaultController::class, 'offlineArchive'])->middleware('throttle:10,1')->name('memory.offline_archive');

    // Quản Lý Album Ảnh Khách Chụp Ngày Cưới (Live Guest Photo Drop - TASK-V2-05)
    Route::get('/thiep/{id}/album-khach', [PhotoDropController::class, 'manage'])->name('photo_drop.manage');
    Route::post('/thiep/{id}/album-khach/{photoId}/duyet', [PhotoDropController::class, 'toggleApproval'])->name('photo_drop.toggleApproval');
    Route::post('/thiep/{id}/album-khach/duyet-tat-ca', [PhotoDropController::class, 'approveAll'])->name('photo_drop.approveAll');
    Route::delete('/thiep/{id}/album-khach/{photoId}', [PhotoDropController::class, 'destroy'])->name('photo_drop.destroy');
    Route::get('/thiep/{id}/album-khach/tai-zip', [PhotoDropController::class, 'downloadZip'])->middleware('throttle:10,1')->name('photo_drop.downloadZip');

    // Sơ Đồ Xếp Bàn Tiệc Trực Quan (Seating Planner Studio - TASK-V3-02)
    Route::get('/thiep/{id}/so-do-ban-tiec', [SeatingPlannerController::class, 'index'])->name('seating.index');
    Route::post('/thiep/{id}/so-do-ban-tiec/ban', [SeatingPlannerController::class, 'storeTable'])->middleware('throttle:30,1')->name('seating.storeTable');
    Route::put('/thiep/{id}/so-do-ban-tiec/ban/{tableId}', [SeatingPlannerController::class, 'updateTable'])->middleware('throttle:30,1')->name('seating.updateTable');
    Route::delete('/thiep/{id}/so-do-ban-tiec/ban/{tableId}', [SeatingPlannerController::class, 'deleteTable'])->name('seating.deleteTable');
    Route::post('/api/thiep/{id}/so-do-ban-tiec/vi-tri', [SeatingPlannerController::class, 'updatePositions'])->middleware('throttle:60,1')->name('seating.updatePositions');
    Route::post('/api/thiep/{id}/so-do-ban-tiec/xep-khach', [SeatingPlannerController::class, 'assignGuest'])->middleware('throttle:60,1')->name('seating.assignGuest');
    Route::get('/thiep/{id}/so-do-ban-tiec/in', [SeatingPlannerController::class, 'printChart'])->name('seating.print');
    Route::get('/api/thiep/{id}/so-do-ban-tiec/suc-khoe', [SeatingPlannerController::class, 'healthCheck'])->middleware('throttle:30,1')->name('seating.health_check');

    // Bàn Giao Ca Trực Lễ Tân (Staff Shift Handover - TASK-VAL-23)
    Route::get('/api/thiep/{id}/ca-truc-le-tan', [CheckInController::class, 'getShifts'])->middleware('throttle:60,1')->name('checkin.shifts.index');
    Route::post('/api/thiep/{id}/ca-truc-le-tan', [CheckInController::class, 'saveShift'])->middleware('throttle:30,1')->name('checkin.shifts.store');
    Route::delete('/api/thiep/{id}/ca-truc-le-tan/{shiftId}', [CheckInController::class, 'deleteShift'])->name('checkin.shifts.delete');

    // Bảng Radar Sẵn Sàng Tuần Lễ Cưới & Cam Kết Hỗ Trợ Kỹ Thuật (TASK-VAL-28)
    Route::get('/thiep/{id}/tuan-le-cuoi', [AccountController::class, 'weddingWeekReadiness'])->middleware('auth')->name('invitations.wedding_week');

    // Bức Tường Trình Chiếu Lễ Cưới Trực Tiếp (Live Wedding Projection Wall - TASK-V3-04)
    Route::get('/thiep/{id}/man-hinh-chieu', [LiveWallController::class, 'settings'])->middleware('auth')->name('live_wall.settings');
    Route::post('/thiep/{id}/man-hinh-chieu', [LiveWallController::class, 'updateSettings'])->middleware(['auth', 'throttle:30,1'])->name('live_wall.settings.update');

    // Hộp Thời Gian Kỷ Niệm Tương Lai (Wedding Time Capsule - TASK-V3-05)
    Route::get('/thiep/{id}/hop-thoi-gian', [TimeCapsuleController::class, 'index'])->middleware('auth')->name('account.time_capsule.index');
    Route::post('/thiep/{id}/hop-thoi-gian', [TimeCapsuleController::class, 'store'])->middleware(['auth', 'throttle:30,1'])->name('account.time_capsule.store');
    Route::post('/thiep/{id}/hop-thoi-gian/{capsuleId}/mo-khoa', [TimeCapsuleController::class, 'unseal'])->middleware('auth')->name('account.time_capsule.unseal');
    Route::delete('/thiep/{id}/hop-thoi-gian/{capsuleId}', [TimeCapsuleController::class, 'destroy'])->middleware('auth')->name('account.time_capsule.destroy');

    // Nhận Thiệp Cưới Từ Studio Bàn Giao
    Route::post('/nhan-thiep-doi-tac', [PartnerWeddingController::class, 'claim'])->middleware('throttle:15,1')->name('account.claim_partner_invitation');
    Route::post('/thiep/{id}/quyen-studio', [PartnerWeddingController::class, 'toggleStudioAccess'])->middleware(['auth', 'throttle:30,1'])->name('account.studio_access.toggle');

    // Trung Tâm Minh Bạch Quyền Riêng Tư & Bảo Mật Dữ Liệu (Privacy & Consent Center - TASK-VAL-24)
    Route::get('/thiep/{id}/trung-tam-quyen-rieng-tu', [PrivacyConsentController::class, 'show'])->name('privacy.show');
    Route::post('/thiep/{id}/trung-tam-quyen-rieng-tu', [PrivacyConsentController::class, 'update'])->middleware('throttle:30,1')->name('privacy.update');
    Route::get('/api/thiep/{id}/quyen-rieng-tu/kiem-toan', [PrivacyConsentController::class, 'auditReport'])->middleware('throttle:60,1')->name('privacy.audit');
});

// Bức Tường Trình Chiếu Lễ Cưới Trực Tiếp (Live Wedding Projection Wall Public)
Route::get('/trinh-chieu/{slug?}', [LiveWallController::class, 'show'])->name('live_wall.show');
Route::post('/trinh-chieu/{slug}/xac-thuc-pin', [LiveWallController::class, 'verifyPin'])->middleware('throttle:15,1')->name('live_wall.verify_pin');
Route::get('/api/trinh-chieu/{slug}/feed', [LiveWallController::class, 'liveFeed'])->middleware('throttle:120,1')->name('live_wall.feed');

// Trang Kỷ Niệm Ngày Cưới Công Khai (Digital Memory Vault Public)
Route::get('/ky-niem/{slug?}', [MemoryVaultController::class, 'show'])->name('memory.vault');

// Live Guest Photo Drop (Khách quét mã QR tại bàn tiệc tải ảnh tự nhiên)
Route::get('/photo-drop/{slug?}', [PhotoDropController::class, 'show'])->name('photo_drop.show');
Route::post('/api/photo-drop/{slug}/upload', [PhotoDropController::class, 'upload'])->middleware('throttle:20,1')->name('photo_drop.upload');

// Hộp Thời Gian Kỷ Niệm Tương Lai Công Khai (Wedding Time Capsule Public - TASK-V3-05)
Route::get('/hop-thoi-gian/{slug?}', [TimeCapsuleController::class, 'showPublic'])->name('time_capsule.public');
Route::get('/thiep/{slug}/hop-thoi-gian', [TimeCapsuleController::class, 'showPublic'])->name('time_capsule.public_slug');
Route::post('/thiep/{slug}/hop-thoi-gian', [TimeCapsuleController::class, 'storeGuest'])->middleware('throttle:20,1')->name('time_capsule.guest.store');

// Cổng Tiếp Tân Điểm Danh & Quét Mã QR Ngày Cưới (QR Check-in & Table Finder - TASK-V2-01)
Route::get('/diem-danh-tiec/{slug?}', [CheckInController::class, 'showPortal'])->name('checkin.portal');
Route::post('/diem-danh-tiec/{slug}/xac-thuc-pin', [CheckInController::class, 'verifyPin'])->middleware('throttle:15,1')->name('checkin.verifyPin');
Route::post('/api/diem-danh-tiec/{slug}/quet', [CheckInController::class, 'processScan'])->middleware('throttle:120,1')->name('checkin.scan');
Route::get('/api/diem-danh-tiec/{slug}/tim-nhanh', [CheckInController::class, 'quickSearch'])->middleware('throttle:60,1')->name('checkin.quickSearch');
Route::post('/api/diem-danh-tiec/{slug}/huy/{guestId}', [CheckInController::class, 'undo'])->middleware('throttle:60,1')->name('checkin.undo');
Route::post('/api/diem-danh-tiec/{slug}/ban-tiec/{guestId}', [CheckInController::class, 'updateTable'])->middleware('throttle:60,1')->name('checkin.updateTable');
Route::post('/diem-danh-tiec/{slug}/dien-tap/bat', [CheckInController::class, 'enableDryRun'])->name('checkin.dry_run.enable');
Route::post('/diem-danh-tiec/{slug}/dien-tap/tat', [CheckInController::class, 'disableDryRun'])->name('checkin.dry_run.disable');
Route::post('/diem-danh-tiec/{slug}/dien-tap/lam-moi', [CheckInController::class, 'resetDryRun'])->name('checkin.dry_run.reset');

// Bàn Xử Lý Ngoại Lệ Ngày Cưới (RSVP Exception Desk - TASK-VAL-21)
Route::post('/api/diem-danh-tiec/{slug}/ngoai-le/khach-phat-sinh', [CheckInController::class, 'walkInGuest'])->middleware('throttle:60,1')->name('checkin.exception.walk_in');
Route::post('/api/diem-danh-tiec/{slug}/ngoai-le/dieu-chinh-suat/{guestId}', [CheckInController::class, 'adjustAttendees'])->middleware('throttle:60,1')->name('checkin.exception.adjust_attendees');
Route::post('/api/diem-danh-tiec/{slug}/ngoai-le/chuyen-tham-du/{guestId}', [CheckInController::class, 'convertDeclined'])->middleware('throttle:60,1')->name('checkin.exception.convert_declined');

// Bàn Giao Ca Trực Lễ Tân (Staff Shift Handover - TASK-VAL-23)
Route::get('/api/diem-danh-tiec/{slug}/bien-ban-ban-giao', [CheckInController::class, 'getHandoverSummary'])->middleware('throttle:60,1')->name('checkin.shift.summary');
Route::post('/api/diem-danh-tiec/{slug}/ban-giao-ca', [CheckInController::class, 'submitShiftHandover'])->middleware('throttle:30,1')->name('checkin.shift.handover');
Route::post('/api/diem-danh-tiec/{slug}/dong-bo-ngoai-tuyen', [CheckInController::class, 'syncOffline'])->middleware('throttle:30,1')->name('checkin.sync_offline');

// Thẻ VIP & Tra Cứu Bàn Tiệc Khi Quét QR Cá Nhân
Route::get('/diem-danh/{token}', [CheckInController::class, 'directScan'])->name('checkin.direct');
Route::get('/khach-moi/{guestToken}', [CheckInController::class, 'guestConcierge'])->name('guest.concierge');
Route::get('/khach-moi/{guestToken}/lich-ics', [CheckInController::class, 'downloadIcs'])->name('guest.concierge.ics');

// Rà Soát Lễ Nghi & Duyệt Thiệp Gia Đình Hai Nhà (Two-Family Review - TASK-VAL-19)
Route::get('/gia-dinh-duyet/{token}', [FamilyApprovalController::class, 'review'])->name('family_approval.review');
Route::post('/gia-dinh-duyet/{token}/quyet-dinh', [FamilyApprovalController::class, 'submitDecision'])->middleware('throttle:20,1')->name('family_approval.submit');

// Cổng Phụ Huynh & Đồng Chủ Trì Quản Lý Khách Mời (Shared Family Co-Host Portal - IDEA-B06)
Route::get('/cong-gia-dinh/{slug}/{side}', [FamilyPortalController::class, 'show'])->name('family_portal.show');
Route::post('/cong-gia-dinh/{slug}/{side}/xac-thuc-pin', [FamilyPortalController::class, 'verifyPin'])->middleware('throttle:15,1')->name('family_portal.verify_pin');
Route::get('/cong-gia-dinh/{slug}/{side}/dang-xuat', [FamilyPortalController::class, 'logout'])->name('family_portal.logout');
Route::post('/cong-gia-dinh/{slug}/{side}/them-khach', [FamilyPortalController::class, 'storeGuest'])->middleware('throttle:30,1')->name('family_portal.store_guest');
Route::post('/cong-gia-dinh/{slug}/{side}/cap-nhat-rsvp/{guestId}', [FamilyPortalController::class, 'updateRsvp'])->middleware('throttle:60,1')->name('family_portal.update_rsvp');
Route::get('/cong-gia-dinh/{slug}/{side}/in', [FamilyPortalController::class, 'print'])->name('family_portal.print');

// Màn Hình Chào Mừng Kiosk Sảnh Cưới Toàn Màn Hình (Public Kiosk Display - IDEA-C08)
Route::get('/man-hinh-sanh-cuoi/{slug}', [VenueWelcomeKioskController::class, 'show'])->name('welcome_kiosk.show');
Route::get('/api/man-hinh-sanh-cuoi/{slug}/feed', [VenueWelcomeKioskController::class, 'feed'])->middleware('throttle:120,1')->name('welcome_kiosk.feed');

// Trang Kỷ Niệm Ngày Cưới 1 Năm & Hàng Năm (Anniversary Keepsake Lounge - IDEA-D07)
Route::get('/ky-niem-ngay-cuoi/{slug}', [WeddingAnniversaryController::class, 'lounge'])->name('anniversary.lounge');

// Màn Hình Tablet Điều Phối Chỗ Ngồi Sảnh Tiệc Cơ Động (Live Usher Tablet - IDEA-C09)
Route::get('/dieu-phoi-ban-tiec/{slug}', [TableCapacityWaveController::class, 'usherView'])->name('table_capacity.usher');
Route::get('/api/dieu-phoi-ban-tiec/{slug}/feed', [TableCapacityWaveController::class, 'feed'])->middleware('throttle:120,1')->name('table_capacity.feed');

// Màn Hình Trình Chiếu Bức Tranh Ký Tên Vàng Toàn Màn Hình (Signature Mosaic Wall - IDEA-D09)
Route::get('/thiep/{id}/tranh-ky-ten', [SignatureArchiveController::class, 'mosaic'])->name('signature_archive.mosaic');
Route::get('/api/thiep/{id}/tranh-ky-ten/feed', [SignatureArchiveController::class, 'feed'])->middleware('throttle:120,1')->name('signature_archive.feed');

// Marketing Informational Pages & SEO Hubs
Route::get('/cong-cu', [SeoLandingController::class, 'toolsHub'])->middleware('throttle:public_browse')->name('tools.hub');
Route::get('/slide-trinh-chieu-dam-cuoi', [SeoLandingController::class, 'slideshowLanding'])->middleware('throttle:public_browse')->name('slideshow.landing');
Route::get('/quan-ly-khach-moi-rsvp', [SeoLandingController::class, 'rsvpSeatingLanding'])->middleware('throttle:public_browse')->name('rsvp_seating.landing');
Route::get('/dich-vu', [PageController::class, 'services'])->name('services');
Route::get('/bang-gia', [PageController::class, 'pricing'])->name('pricing');
Route::get('/tu-van-goi-cuoi', [PlanAdvisorController::class, 'index'])->name('pricing.advisor');
Route::post('/api/tu-van-goi-cuoi/phan-tich', [PlanAdvisorController::class, 'analyze'])->middleware('throttle:30,1')->name('pricing.advisor.analyze');

// Vòng Lặp Phản Hồi Trải Nghiệm Khách Hàng (Customer Delight Feedback API - NXT-13)
Route::post('/api/feedback/submit', function (Request $request) {
    $validated = $request->validate([
        'milestone' => 'required|string|in:after_publish,after_payment,post_wedding,general',
        'rating' => 'required|integer|min:1|max:5',
        'category' => 'required|string|max:50',
        'comment' => 'nullable|string|max:1000',
        'wedding_id' => 'nullable|integer|exists:weddings,id',
    ]);

    $user = $request->user();
    if (! empty($validated['wedding_id'])) {
        $ownsWedding = $user && Wedding::query()
            ->where('id', (int) $validated['wedding_id'])
            ->where('user_id', $user->id)
            ->exists();

        if (! $ownsWedding) {
            $validated['wedding_id'] = null;
        }
    }

    $feedback = CustomerDelightService::recordFeedback($validated, $user);

    return response()->json([
        'success' => true,
        'message' => 'Cảm ơn bạn đã gửi ý kiến phản hồi cho '.PlatformSetting::getBrandName().'!',
        'feedback_id' => $feedback->id,
    ]);
})->middleware('throttle:10,1')->name('feedback.submit');
Route::permanentRedirect('/huong-dan', '/docs');
Route::permanentRedirect('/huong-dan-tao-thiep', '/docs');
Route::get('/ve-may-hen', [PageController::class, 'about'])->name('about');
Route::get('/lien-he', [PageController::class, 'contact'])->name('contact');
Route::post('/lien-he', [PageController::class, 'submitContact'])->middleware('throttle:10,1')->name('contact.submit');
Route::get('/cau-hoi-thuong-gap', [PageController::class, 'faq'])->name('faq');
Route::get('/dieu-khoan-dich-vu', [PageController::class, 'terms'])->name('terms');
Route::get('/chinh-sach-bao-mat', [PageController::class, 'privacy'])->name('privacy');
Route::get('/chinh-sach-cookie', [CookieConsentController::class, 'policy'])->name('policy.cookies');
Route::post('/api/cookie-consent', [CookieConsentController::class, 'store'])->middleware('throttle:30,1')->name('api.cookie_consent.store');
Route::get('/chinh-sach-giai-quyet-khieu-nai', [PageController::class, 'policyComplaints'])->name('policy.complaints');
Route::get('/chinh-sach-gia', [PageController::class, 'policyPricing'])->name('policy.pricing');
Route::get('/chinh-sach-thanh-toan', [PageController::class, 'policyPayment'])->name('policy.payment');
Route::get('/dieu-kien-cung-cap-dich-vu', [PageController::class, 'policyServiceConditions'])->name('policy.service_conditions');
Route::get('/chinh-sach-giao-hang-va-hoan-tien', [PageController::class, 'policyDeliveryRefund'])->name('policy.delivery_refund');
Route::get('/hinh-thuc-ho-tro-truc-tuyen', [PageController::class, 'policySupport'])->name('policy.support');
Route::permanentRedirect('/trang/chinh-sach-bao-mat', '/chinh-sach-bao-mat');
Route::get('/trang/{slug}', [PageController::class, 'showPage'])->name('page.show');

// Studio Co-branded Showcase & Public Portfolio (Đề Án 85 — Mục 8.3 DOCX & Section 38 PRD V3)
Route::get('/studio/{slug}', [StudioShowcaseController::class, 'show'])->name('studio.showcase');

// API Gói Từ Điển Đa Ngôn Ngữ Thiệp Cưới (Mục 2.10 DOCX & Đề Án 126)
Route::get('/api/thiep/{slug}/translations/{locale}', [MultilingualInvitationController::class, 'apiTranslations'])->name('api.invitation.translations');

// API Khách Mời Đăng Ký Món Quà Tân Hôn (Gift Registry Wishlist - IDEA-F07 & Đề Án 138)
Route::post('/api/thiep/{id}/hop-mung-cuoi/nhan-qua', [WeddingGiftRegistryController::class, 'reserveItem'])->middleware('throttle:30,1')->name('invitation.gift.reserve');

// API Khách Mời Lưu Chữ Ký Điện Tử Từ Canvas (Section 10 & Đề Án 139)
Route::post('/api/thiep/{id}/so-ky-ten/luu-chu-ky', [WeddingInteractiveEndingController::class, 'saveSignature'])->middleware('throttle:30,1')->name('invitation.signature.save');

// API Khách Mời Tra Cứu Vị Trí Bàn Tiệc & Khu Vực Ngồi (IDEA-C04 & Đề Án 142)
Route::post('/thiep/{slug}/tra-cuu-ban-tiec', [GuestTableFinderController::class, 'search'])->middleware('throttle:30,1')->name('invitation.table_finder.search');

// Đăng Ký Đối Tác Studio & Wedding Planner (Public)
Route::get('/doi-tac/dang-ky', [PartnerRegistrationController::class, 'create'])->name('partner.register');
Route::post('/doi-tac/dang-ky', [PartnerRegistrationController::class, 'store'])->middleware('throttle:10,1')->name('partner.register.store');

// Cộng Đồng Đối Tác Cưới Hỏi Mây Hẹn (/community)
// SEO Strict Policy: CHỈ /community (URL gốc sạch) được index, follow; /community/* & /community?... là noindex, follow hoặc noindex, nofollow
Route::prefix('community')->name('community.')->group(function () {
    Route::get('/', [CommunityController::class, 'index'])->middleware('throttle:public_browse')->name('index');
    Route::get('/feed', [CommunityController::class, 'feed'])->middleware('throttle:public_search')->name('feed');
    Route::get('/bai-viet/{slug}', [CommunityController::class, 'show'])->middleware('throttle:public_browse')->name('show');
    Route::get('/doi-tac/{slug}', [CommunityController::class, 'partnerProfile'])->middleware('throttle:public_browse')->name('partner');
    Route::get('/goi-doi-tac', [CommunityController::class, 'partnerPlans'])->middleware('throttle:public_browse')->name('partner_plans');

    // Khu vực cá nhân, cài đặt vị trí & thanh toán đối tác (noindex, nofollow + auth)
    Route::middleware('auth')->group(function () {
        Route::get('/cua-toi', [CommunityController::class, 'myPosts'])->name('my_posts');
        Route::get('/da-luu', [CommunityController::class, 'savedPosts'])->name('saved_posts');
        Route::get('/cai-dat', [CommunityController::class, 'settings'])->name('settings');
        Route::post('/cai-dat', [CommunityController::class, 'updateSettings'])->middleware('throttle:community_interact')->name('settings.update');
        Route::post('/goi-doi-tac/dang-ky', [CommunityController::class, 'subscribePartnerMonthly'])->middleware('throttle:community_post_create')->name('partner_subscribe');
        Route::get('/thanh-toan/{orderCode}/{token}', [CommunityController::class, 'checkout'])->name('checkout');

        Route::post('/posts', [CommunityController::class, 'storePost'])->middleware('throttle:community_post_create')->name('posts.store');
        Route::put('/posts/{uuid}', [CommunityController::class, 'updatePost'])->middleware('throttle:community_interact')->name('posts.update');
        Route::delete('/posts/{uuid}', [CommunityController::class, 'destroyPost'])->middleware('throttle:community_interact')->name('posts.destroy');

        Route::post('/posts/{uuid}/react', [CommunityController::class, 'toggleReaction'])->middleware('throttle:community_interact')->name('posts.react');
        Route::post('/posts/{uuid}/comments', [CommunityController::class, 'storeComment'])->middleware('throttle:community_comment')->name('posts.comments.store');
        Route::delete('/comments/{commentId}', [CommunityController::class, 'destroyComment'])->whereNumber('commentId')->middleware('throttle:community_interact')->name('comments.destroy');
        Route::post('/posts/{uuid}/save', [CommunityController::class, 'toggleSave'])->middleware('throttle:community_interact')->name('posts.save');
        Route::post('/posts/{uuid}/report', [CommunityController::class, 'storeReport'])->middleware('throttle:community_comment')->name('posts.report');

        // Tin 24h (Stories)
        Route::post('/stories', [CommunityStoryController::class, 'store'])->middleware('throttle:community_post_create')->name('stories.store');
        Route::post('/stories/{uuid}/react', [CommunityStoryController::class, 'react'])->middleware('throttle:community_interact')->name('stories.react');
        Route::delete('/stories/{uuid}', [CommunityStoryController::class, 'destroy'])->middleware('throttle:community_interact')->name('stories.destroy');

        Route::get('/payment/{orderCode}/status', [CommunityController::class, 'paymentStatus'])->middleware('throttle:community_interact')->name('payment.status');
        Route::post('/payment/{orderCode}/verify', [CommunityController::class, 'verifyPayment'])->middleware('throttle:community_payment_verify')->name('payment.verify');
    });

    // Tương tác công khai nhẹ (đọc bình luận, ghi nhận chia sẻ chống spam, xem tin 24h, lưu khu vực xem)
    Route::get('/posts/{uuid}/comments', [CommunityController::class, 'listComments'])->middleware('throttle:public_browse')->name('posts.comments.index');
    Route::post('/posts/{uuid}/share', [CommunityController::class, 'recordShare'])->middleware('throttle:community_interact')->name('posts.share');
    Route::post('/stories/{uuid}/view', [CommunityStoryController::class, 'markViewed'])->middleware('throttle:community_interact')->name('stories.view');
    Route::post('/viewer-location', [CommunityController::class, 'updateLocation'])->middleware('throttle:community_interact')->name('viewer_location');
});

// Reels Khoảnh Khắc Cưới Mây Hẹn (/reels — Ảnh & Video cưới ngắn dưới 1 phút)
// SEO Strict Policy: CHỈ URL gốc sạch /reels được index, follow; /reels/xem/* & /reels?... là noindex, follow; cá nhân/API là noindex, nofollow
Route::prefix('reels')->name('reels.')->group(function () {
    Route::get('/', [ReelController::class, 'index'])->middleware('throttle:public_browse')->name('index');
    Route::get('/xem/{slug}', [ReelController::class, 'show'])->middleware('throttle:public_browse')->name('show');
    Route::get('/feed', [ReelController::class, 'feed'])->middleware('throttle:public_search')->name('feed');
    Route::get('/items/{uuid}/comments', [ReelController::class, 'listComments'])->middleware('throttle:public_browse')->name('comments.index');
    Route::post('/items/{uuid}/view', [ReelController::class, 'recordView'])->middleware('throttle:community_interact')->name('view');
    Route::post('/items/{uuid}/share', [ReelController::class, 'recordShare'])->middleware('throttle:community_interact')->name('share');

    Route::middleware('auth')->group(function () {
        Route::get('/cua-toi', [ReelController::class, 'myReels'])->name('my_reels');
        Route::get('/da-luu', [ReelController::class, 'savedReels'])->name('saved_reels');
        Route::post('/items', [ReelController::class, 'store'])->middleware('throttle:community_post_create')->name('store');
        Route::delete('/items/{uuid}', [ReelController::class, 'destroy'])->middleware('throttle:community_interact')->name('destroy');
        Route::post('/items/{uuid}/like', [ReelController::class, 'toggleLike'])->middleware('throttle:community_interact')->name('like');
        Route::post('/items/{uuid}/save', [ReelController::class, 'toggleSave'])->middleware('throttle:community_interact')->name('save');
        Route::post('/items/{uuid}/comments', [ReelController::class, 'storeComment'])->middleware('throttle:community_comment')->name('comments.store');
        Route::delete('/comments/{commentId}', [ReelController::class, 'destroyComment'])->whereNumber('commentId')->middleware('throttle:community_interact')->name('comments.destroy');
    });
});

// Cổng Quản Trị Đối Tác Studio B2B (Protected by partner middleware)
Route::prefix('doi-tac')->name('partner.')->middleware('partner')->group(function () {
    Route::get('/', [PartnerDashboardController::class, 'index'])->name('index');
    Route::get('/tong-quan', [PartnerDashboardController::class, 'index'])->name('dashboard');

    // Quản lý danh sách thiệp cưới của khách hàng
    Route::get('/danh-sach-thiep', [PartnerWeddingController::class, 'index'])->name('weddings.index');
    Route::get('/tao-thiep', [PartnerWeddingController::class, 'create'])->name('weddings.create');
    Route::post('/tao-thiep', [PartnerWeddingController::class, 'store'])->middleware('throttle:30,1')->name('weddings.store');
    Route::get('/thiep/{id}/ban-giao', [PartnerWeddingController::class, 'handover'])->name('weddings.handover');
    Route::post('/thiep/{id}/ban-giao/lam-moi', [PartnerWeddingController::class, 'regenerateHandoverCode'])->name('weddings.regenerate');
    Route::post('/thiep/{id}/ban-giao/thu-hoi', [PartnerWeddingController::class, 'revokeHandoverCode'])->name('weddings.revoke');

    // Quản lý hoa hồng & chiết khấu B2B
    Route::get('/hoa-hong', [PartnerCommissionController::class, 'index'])->name('commissions.index');

    // Cài đặt hồ sơ Studio & Co-branding
    Route::get('/ho-so', [PartnerProfileController::class, 'edit'])->name('profile');
    Route::post('/ho-so', [PartnerProfileController::class, 'update'])->middleware('throttle:30,1')->name('profile.update');
});

// Documentation Center - Client Space
Route::prefix('docs')->name('docs.')->group(function () {
    Route::get('/', [ClientDocsController::class, 'index'])->name('index');
    Route::get('/search', [ClientDocsController::class, 'search'])->middleware('throttle:docs_search')->name('search');
    Route::get('/{category}/{slug}', [ClientDocsController::class, 'show'])->name('show');
});

// Mây Hẹn Intelligence Engine — Client API (Zero-Trust, không cho phép khách hàng tự đẩy text dạy AI)
Route::prefix('api/ai-chatbot')->name('client.ai_chatbot.')->middleware('ai_chat.not_banned')->group(function () {
    Route::post('/ask', [AiChatbotController::class, 'ask'])
        ->middleware('throttle:chatbot_messages')
        ->name('ask');
    Route::post('/feedback', [AiChatbotController::class, 'feedback'])
        ->middleware('throttle:chatbot_messages')
        ->name('feedback');
    Route::delete('/memory', [AiChatbotController::class, 'forgetMemory'])
        ->middleware('throttle:chatbot_messages')
        ->name('memory.forget');
});

// Đếm Ngày Yêu Online: /dem-ngay-yeu (Trang SEO công khai) & /dem-ngay-yeu/nhat-ky (Trang quản lý yêu riêng tư 2 email)
Route::prefix('dem-ngay-yeu')->name('love_counter.')->group(function () {
    Route::get('/', [LoveCounterController::class, 'index'])->middleware('throttle:public_browse')->name('index');
    Route::get('/manifest.webmanifest', [LoveCounterController::class, 'manifest'])->name('manifest');
    Route::get('/sw.js', [LoveCounterController::class, 'serviceWorker'])->name('sw');
    Route::get('/nhat-ky', [LoveCounterController::class, 'workspace'])->middleware('auth')->name('workspace');
    Route::get('/chap-nhan/{token}', [LoveCounterController::class, 'acceptInviteLink'])->middleware('throttle:20,1')->name('accept');

    Route::prefix('api')->middleware('auth')->group(function () {
        Route::get('/state', [LoveCounterController::class, 'state'])->middleware('throttle:editor_actions')->name('api.state');
        Route::post('/khoi-tao', [LoveCounterController::class, 'setupCouple'])->middleware('throttle:20,1')->name('api.setup');
        Route::post('/moi-nguoi-yeu', [LoveCounterController::class, 'invitePartner'])->middleware('throttle:10,1')->name('api.invite');
        Route::post('/chap-nhan-loi-moi', [LoveCounterController::class, 'acceptInviteApi'])->middleware('throttle:15,1')->name('api.accept');
        Route::post('/huy-loi-moi', [LoveCounterController::class, 'cancelInvite'])->middleware('throttle:15,1')->name('api.cancel_invite');
        Route::post('/huy-ghep-doi', [LoveCounterController::class, 'unpair'])->middleware('throttle:10,1')->name('api.unpair');

        Route::post('/cai-dat', [LoveCounterController::class, 'updateSettings'])->middleware('throttle:editor_actions')->name('api.settings');
        Route::post('/trang-thai', [LoveCounterController::class, 'updateStatus'])->middleware('throttle:editor_actions')->name('api.status');
        Route::post('/loi-nhan', [LoveCounterController::class, 'sendLoveNote'])->middleware('throttle:editor_actions')->name('api.note');
        Route::post('/thong-bao/da-doc', [LoveCounterController::class, 'markNotificationsRead'])->middleware('throttle:editor_actions')->name('api.notifications_read');

        Route::post('/ky-niem', [LoveCounterController::class, 'storeMemory'])->middleware('throttle:editor_actions')->name('api.memories.store');
        Route::put('/ky-niem/{memoryId}', [LoveCounterController::class, 'updateMemory'])->whereNumber('memoryId')->middleware('throttle:editor_actions')->name('api.memories.update');
        Route::delete('/ky-niem/{memoryId}', [LoveCounterController::class, 'destroyMemory'])->whereNumber('memoryId')->middleware('throttle:editor_actions')->name('api.memories.destroy');
        Route::post('/ky-niem/{memoryId}/thich', [LoveCounterController::class, 'toggleMemoryLike'])->whereNumber('memoryId')->middleware('throttle:editor_actions')->name('api.memories.like');
        Route::post('/ky-niem/{memoryId}/binh-luan', [LoveCounterController::class, 'addMemoryComment'])->whereNumber('memoryId')->middleware('throttle:editor_actions')->name('api.memories.comment');

        Route::post('/su-kien', [LoveCounterController::class, 'storeEvent'])->middleware('throttle:editor_actions')->name('api.events.store');
        Route::put('/su-kien/{eventId}', [LoveCounterController::class, 'updateEvent'])->whereNumber('eventId')->middleware('throttle:editor_actions')->name('api.events.update');
        Route::delete('/su-kien/{eventId}', [LoveCounterController::class, 'destroyEvent'])->whereNumber('eventId')->middleware('throttle:editor_actions')->name('api.events.destroy');

        Route::post('/uoc-nguyen', [LoveCounterController::class, 'storeWish'])->middleware('throttle:editor_actions')->name('api.wishes.store');
        Route::post('/uoc-nguyen/{wishId}', [LoveCounterController::class, 'toggleWish'])->whereNumber('wishId')->middleware('throttle:editor_actions')->name('api.wishes.toggle');
        Route::delete('/uoc-nguyen/{wishId}', [LoveCounterController::class, 'destroyWish'])->whereNumber('wishId')->middleware('throttle:editor_actions')->name('api.wishes.destroy');

        Route::post('/tam-trang', [LoveCounterController::class, 'storeMood'])->middleware('throttle:editor_actions')->name('api.moods.store');
        Route::post('/tai-anh', [LoveCounterController::class, 'uploadPhoto'])->middleware('throttle:upload_actions')->name('api.upload');
    });
});

// =========================================================================
// GIAN HÀNG ĐỐI TÁC (299.000đ/tháng) — Public Storefront, Giỏ hàng & Kênh Người Bán
// =========================================================================
Route::prefix('shops')->name('partner_shops.')->group(function () {
    Route::get('/{shopSlug}', [PartnerShopPublicController::class, 'show'])->name('show');
    Route::get('/{shopSlug}/categories', [PartnerShopPublicController::class, 'categories'])->name('categories');
    Route::get('/{shopSlug}/categories/{categorySlug}', [PartnerShopPublicController::class, 'category'])->name('category');
    Route::get('/{shopSlug}/products', [PartnerShopPublicController::class, 'products'])->name('products');
    Route::get('/{shopSlug}/products/{productSlug}', [PartnerShopPublicController::class, 'product'])->name('product');
    Route::get('/{shopSlug}/search', [PartnerShopPublicController::class, 'search'])->name('search');

    // Giỏ hàng & Đặt đơn đồng nhất theo từng gian hàng (/shops/{shopSlug}/cart)
    Route::get('/{shopSlug}/cart', [PartnerShopCartController::class, 'shopCart'])->name('shop_cart');
    Route::post('/{shopSlug}/cart/add', [PartnerShopCartController::class, 'add'])->name('shop_cart.add');
    Route::post('/{shopSlug}/cart/update', [PartnerShopCartController::class, 'update'])->name('shop_cart.update');
    Route::post('/{shopSlug}/cart/remove', [PartnerShopCartController::class, 'remove'])->name('shop_cart.remove');
    Route::post('/{shopSlug}/cart/checkout', [PartnerShopCartController::class, 'checkout'])->name('shop_cart.checkout');
    Route::get('/{shopSlug}/orders/{orderCode}', [PartnerShopCartController::class, 'shopOrderConfirmation'])->name('shop_order_confirmation');
});

Route::prefix('api/shops')->name('partner_shops.api.')->group(function () {
    Route::get('/{shopSlug}/products', [PartnerShopPublicController::class, 'apiShopProducts'])->name('products');
    Route::get('/products/{id}', [PartnerShopPublicController::class, 'apiProductById'])->whereNumber('id')->name('product_by_id');
});

Route::prefix('shops-cart')->name('partner_shops.cart.')->group(function () {
    Route::get('/', [PartnerShopCartController::class, 'index'])->name('index');
    Route::post('/add', [PartnerShopCartController::class, 'add'])->name('add');
    Route::post('/update', [PartnerShopCartController::class, 'update'])->name('update');
    Route::post('/remove', [PartnerShopCartController::class, 'remove'])->name('remove');
    Route::post('/checkout', [PartnerShopCartController::class, 'checkout'])->name('checkout');
    Route::get('/don-hang/{orderCode}', [PartnerShopCartController::class, 'orderConfirmation'])->name('order_confirmation');
});

Route::middleware('auth')->get('/tai-khoan/don-hang-gian-hang', [PartnerShopCartController::class, 'buyerOrders'])
    ->name('account.partner_shop_orders');

Route::middleware('auth')->prefix('seller')->name('seller.')->group(function () {
    Route::get('/register', [SellerShopController::class, 'showRegister'])->name('register');
    Route::post('/register', [SellerShopController::class, 'storeRegister'])->name('register.store');
    Route::get('/', [SellerShopController::class, 'dashboard'])->name('dashboard');
    Route::get('/preview', [SellerShopController::class, 'preview'])->name('preview');
    Route::get('/profile', [SellerShopController::class, 'editProfile'])->name('profile');
    Route::post('/profile', [SellerShopController::class, 'updateProfile'])->name('profile.update');

    Route::get('/categories', [SellerShopController::class, 'categories'])->name('categories');
    Route::post('/categories', [SellerShopController::class, 'storeCategory'])->name('categories.store');
    Route::put('/categories/{id}', [SellerShopController::class, 'updateCategory'])->whereNumber('id')->name('categories.update');
    Route::delete('/categories/{id}', [SellerShopController::class, 'destroyCategory'])->whereNumber('id')->name('categories.destroy');

    Route::get('/products', [SellerShopController::class, 'products'])->name('products');
    Route::get('/products/create', [SellerShopController::class, 'createProduct'])->name('products.create');
    Route::post('/products', [SellerShopController::class, 'storeProduct'])->name('products.store');
    Route::get('/products/{id}/edit', [SellerShopController::class, 'editProduct'])->whereNumber('id')->name('products.edit');
    Route::put('/products/{id}', [SellerShopController::class, 'updateProduct'])->whereNumber('id')->name('products.update');
    Route::post('/products/{id}/quick-update', [SellerShopController::class, 'quickUpdateProduct'])->whereNumber('id')->name('products.quick_update');
    Route::post('/products/{id}/duplicate', [SellerShopController::class, 'duplicateProduct'])->whereNumber('id')->name('products.duplicate');
    Route::delete('/products/{id}', [SellerShopController::class, 'destroyProduct'])->whereNumber('id')->name('products.destroy');
    Route::post('/products/bulk-action', [SellerShopController::class, 'bulkProductAction'])->name('products.bulk');

    Route::get('/orders', [SellerShopController::class, 'orders'])->name('orders');
    Route::post('/orders/{id}/status', [SellerShopController::class, 'updateOrderStatus'])->whereNumber('id')->name('orders.status');

    Route::get('/billing', [SellerShopController::class, 'billing'])->name('billing');
    Route::post('/billing/checkout', [SellerShopController::class, 'createBillingPayment'])->name('billing.checkout');
    Route::post('/billing/{id}/cancel', [SellerShopController::class, 'cancelBillingPayment'])->whereNumber('id')->name('billing.cancel');
});

// =========================================================================
// PARTNER CENTER TOÀN DIỆN (/partner/*) — Cô lập quyền theo gian hàng & nhân viên
// =========================================================================
Route::middleware('auth')->prefix('partner')->name('partner_center.')->group(function () {
    Route::get('/register', [PartnerCenterController::class, 'showRegister'])->name('register');
    Route::post('/register', [PartnerCenterController::class, 'storeRegister'])->middleware('throttle:10,1')->name('register.store');

    Route::get('/', [PartnerCenterController::class, 'dashboard'])->middleware('partner.center:dashboard.view')->name('dashboard');

    Route::get('/shop', [PartnerCenterController::class, 'shopProfile'])->middleware('partner.center:shop.manage')->name('shop');
    Route::post('/shop', [PartnerCenterController::class, 'updateShopProfile'])->middleware('partner.center:shop.manage')->name('shop.update');
    Route::get('/shop/settings', [PartnerCenterController::class, 'shopSettings'])->middleware('partner.center:shop.manage')->name('shop.settings');
    Route::post('/shop/settings', [PartnerCenterController::class, 'updateShopSettings'])->middleware('partner.center:shop.manage')->name('shop.settings.update');
    Route::get('/shop/preview', [PartnerCenterController::class, 'previewShop'])->middleware('partner.center:dashboard.view')->name('shop.preview');

    Route::get('/products', [PartnerCatalogController::class, 'products'])->middleware('partner.center:products.view')->name('products');
    Route::get('/products/create', [PartnerCatalogController::class, 'createProduct'])->middleware('partner.center:products.manage')->name('products.create');
    Route::post('/products', [PartnerCatalogController::class, 'storeProduct'])->middleware('partner.center:products.manage')->name('products.store');
    Route::get('/products/{id}/edit', [PartnerCatalogController::class, 'editProduct'])->whereNumber('id')->middleware('partner.center:products.manage')->name('products.edit');
    Route::put('/products/{id}', [PartnerCatalogController::class, 'updateProduct'])->whereNumber('id')->middleware('partner.center:products.manage')->name('products.update');
    Route::post('/products/{id}/quick-update', [PartnerCatalogController::class, 'quickUpdateProduct'])->whereNumber('id')->middleware('partner.center:products.manage')->name('products.quick_update');
    Route::post('/products/{id}/duplicate', [PartnerCatalogController::class, 'duplicateProduct'])->whereNumber('id')->middleware('partner.center:products.manage')->name('products.duplicate');
    Route::delete('/products/{id}', [PartnerCatalogController::class, 'destroyProduct'])->whereNumber('id')->middleware('partner.center:products.manage')->name('products.destroy');
    Route::post('/products/bulk', [PartnerCatalogController::class, 'bulkProductAction'])->middleware('partner.center:products.manage')->name('products.bulk');
    Route::get('/products/export', [PartnerCatalogController::class, 'exportProducts'])->middleware('partner.center:products.manage')->name('products.export');
    Route::post('/products/import', [PartnerCatalogController::class, 'importProducts'])->middleware(['partner.center:products.manage', 'throttle:10,1'])->name('products.import');

    Route::get('/categories', [PartnerCatalogController::class, 'categories'])->middleware('partner.center:categories.manage')->name('categories');
    Route::post('/categories', [PartnerCatalogController::class, 'storeCategory'])->middleware('partner.center:categories.manage')->name('categories.store');
    Route::put('/categories/{id}', [PartnerCatalogController::class, 'updateCategory'])->whereNumber('id')->middleware('partner.center:categories.manage')->name('categories.update');
    Route::delete('/categories/{id}', [PartnerCatalogController::class, 'destroyCategory'])->whereNumber('id')->middleware('partner.center:categories.manage')->name('categories.destroy');

    Route::get('/inventory', [PartnerCatalogController::class, 'inventory'])->middleware('partner.center:inventory.manage')->name('inventory');
    Route::post('/inventory/adjust', [PartnerCatalogController::class, 'adjustInventory'])->middleware('partner.center:inventory.manage')->name('inventory.adjust');

    Route::get('/orders', [PartnerOperationsController::class, 'orders'])->middleware('partner.center:orders.view')->name('orders');
    Route::get('/orders/export', [PartnerOperationsController::class, 'exportOrders'])->middleware('partner.center:orders.manage')->name('orders.export');
    Route::get('/orders/{id}', [PartnerOperationsController::class, 'showOrder'])->whereNumber('id')->middleware('partner.center:orders.view')->name('orders.show');
    Route::get('/orders/{id}/print', [PartnerOperationsController::class, 'printOrder'])->whereNumber('id')->middleware('partner.center:orders.view')->name('orders.print');
    Route::post('/orders/{id}', [PartnerOperationsController::class, 'updateOrder'])->whereNumber('id')->middleware('partner.center:orders.manage')->name('orders.update');

    Route::get('/customers', [PartnerOperationsController::class, 'customers'])->middleware('partner.center:customers.manage')->name('customers');
    Route::post('/customers/note', [PartnerOperationsController::class, 'saveCustomerNote'])->middleware('partner.center:customers.manage')->name('customers.note');

    Route::get('/reviews', [PartnerOperationsController::class, 'reviews'])->middleware('partner.center:reviews.manage')->name('reviews');
    Route::post('/reviews/{id}/reply', [PartnerOperationsController::class, 'replyReview'])->whereNumber('id')->middleware('partner.center:reviews.manage')->name('reviews.reply');
    Route::post('/reviews/{id}/report', [PartnerOperationsController::class, 'reportReview'])->whereNumber('id')->middleware('partner.center:reviews.manage')->name('reviews.report');

    Route::get('/promotions', [PartnerOperationsController::class, 'promotions'])->middleware('partner.center:promotions.manage')->name('promotions');
    Route::post('/promotions', [PartnerOperationsController::class, 'storePromotion'])->middleware('partner.center:promotions.manage')->name('promotions.store');
    Route::post('/promotions/{id}/toggle', [PartnerOperationsController::class, 'togglePromotion'])->whereNumber('id')->middleware('partner.center:promotions.manage')->name('promotions.toggle');
    Route::delete('/promotions/{id}', [PartnerOperationsController::class, 'destroyPromotion'])->whereNumber('id')->middleware('partner.center:promotions.manage')->name('promotions.destroy');

    Route::get('/media', [PartnerCatalogController::class, 'media'])->middleware('partner.center:media.manage')->name('media');
    Route::post('/media/upload', [PartnerCatalogController::class, 'uploadMedia'])->middleware(['partner.center:media.manage', 'throttle:20,1'])->name('media.upload');
    Route::delete('/media', [PartnerCatalogController::class, 'deleteMedia'])->middleware('partner.center:media.manage')->name('media.delete');

    Route::get('/analytics', [PartnerCenterController::class, 'analytics'])->middleware('partner.center:analytics.view')->name('analytics');

    Route::get('/billing', [PartnerCenterController::class, 'billing'])->middleware('partner.center:billing.view')->name('billing');
    Route::post('/billing/checkout', [PartnerCenterController::class, 'createBillingPayment'])->middleware(['partner.center:billing.manage', 'throttle:10,1'])->name('billing.checkout');
    Route::post('/billing/{id}/cancel', [PartnerCenterController::class, 'cancelBillingPayment'])->whereNumber('id')->middleware('partner.center:billing.manage')->name('billing.cancel');
    Route::get('/billing/history', [PartnerCenterController::class, 'billingHistory'])->middleware('partner.center:billing.view')->name('billing.history');

    Route::get('/notifications', [PartnerCenterController::class, 'notifications'])->middleware('partner.center:notifications.view')->name('notifications');
    Route::post('/notifications/read-all', [PartnerCenterController::class, 'markNotificationsRead'])->middleware('partner.center:notifications.view')->name('notifications.read_all');

    Route::get('/staff', [PartnerOperationsController::class, 'staff'])->middleware('partner.center:owner_only')->name('staff');
    Route::post('/staff', [PartnerOperationsController::class, 'inviteStaff'])->middleware('partner.center:owner_only')->name('staff.invite');
    Route::put('/staff/{id}', [PartnerOperationsController::class, 'updateStaff'])->whereNumber('id')->middleware('partner.center:owner_only')->name('staff.update');
    Route::post('/staff/{id}/revoke', [PartnerOperationsController::class, 'revokeStaff'])->whereNumber('id')->middleware('partner.center:owner_only')->name('staff.revoke');

    Route::get('/settings', [PartnerCenterController::class, 'accountSettings'])->middleware('partner.center:dashboard.view')->name('settings');
    Route::post('/settings', [PartnerCenterController::class, 'updateAccountSettings'])->middleware('partner.center:dashboard.view')->name('settings.update');

    Route::get('/security', [PartnerCenterController::class, 'security'])->middleware('partner.center:dashboard.view')->name('security');
    Route::post('/security/password', [PartnerCenterController::class, 'updatePassword'])->middleware(['partner.center:dashboard.view', 'throttle:6,1'])->name('security.password');

    Route::get('/activity', [PartnerCenterController::class, 'activity'])->middleware('partner.center:activity.view')->name('activity');

    Route::get('/support', [PartnerCenterController::class, 'support'])->middleware('partner.center:support.manage')->name('support');
    Route::post('/support', [PartnerCenterController::class, 'storeSupportTicket'])->middleware('partner.center:support.manage')->name('support.store');
});

// Public Partner API v1 (xác thực qua DeveloperApiKey: Authorization Bearer hoặc X-API-Key)
Route::prefix('api/v1')->name('api.v1.')->group(function () {
    Route::get('/ping', [DeveloperApiController::class, 'ping'])->middleware('dev.api')->name('ping');
    Route::get('/templates', [DeveloperApiController::class, 'templates'])->middleware('dev.api:templates:read')->name('templates');
    Route::get('/templates/{slug}', [DeveloperApiController::class, 'showTemplate'])->middleware('dev.api:templates:read')->name('templates.show');
    Route::get('/invitations', [DeveloperApiController::class, 'invitations'])->middleware('dev.api:invitations:read')->name('invitations');
    Route::get('/invitations/{slug}', [DeveloperApiController::class, 'showInvitation'])->middleware('dev.api:invitations:read')->name('invitations.show');
    Route::get('/orders', [DeveloperApiController::class, 'orders'])->middleware('dev.api:orders:read')->name('orders');
    Route::get('/guests', [DeveloperApiController::class, 'guests'])->middleware('dev.api:guests:read')->name('guests');
    Route::get('/rsvps', [DeveloperApiController::class, 'rsvps'])->middleware('dev.api:rsvps:read')->name('rsvps');
});

// Robots.txt (domain chính phục vụ public/robots.txt; subdomain/custom domain bị DetectCustomDomain chặn Disallow: /)
Route::get('/robots.txt', function () {
    $path = public_path('robots.txt');
    $content = is_file($path) ? (string) file_get_contents($path) : "User-agent: *\nDisallow:\n";

    return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots.txt');

// Admin Management Panel
// Xác thực 2 lớp dùng chung cho admin và nhân viên; nằm ngoài nhóm bị chặn để còn vào nhập mã được.
Route::prefix('xac-thuc-2-lop')->name('two_factor.')->middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::get('/', [TwoFactorController::class, 'challenge'])->name('challenge');
    Route::post('/', [TwoFactorController::class, 'verify'])->name('verify');
    Route::get('/thiet-lap', [TwoFactorController::class, 'setup'])->name('setup');
    Route::post('/bat', [TwoFactorController::class, 'enable'])->name('enable');
    Route::post('/tat', [TwoFactorController::class, 'disable'])->name('disable');
});

Route::prefix('admin')->name('admin.')->group(base_path('routes/admin.php'));
Route::prefix('staff')->name('staff.')->group(base_path('routes/staff.php'));
