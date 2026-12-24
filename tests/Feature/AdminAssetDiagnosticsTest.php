<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Services\AdminAssetDiagnosticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAssetDiagnosticsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $regularUser;

    protected Wedding $wedding;

    protected InvitationTemplate $template;

    protected Invitation $invitation;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->regularUser = User::factory()->create([
            'role' => 'user',
        ]);

        $this->template = InvitationTemplate::create([
            'name' => 'Celestial Luxury',
            'slug' => 'celestial-luxury',
            'description' => 'Mẫu thiệp hoàng gia Quiet Luxury',
            'thumbnail_url' => '/assets/demo/celestial.jpg',
            'status' => 'published',
            'default_config' => [],
            'version' => '1.0.0',
        ]);

        $this->wedding = Wedding::create([
            'user_id' => $this->admin->id,
            'title' => 'Lễ Cưới Mẫu Anh & Em',
            'groom_name' => 'Nguyễn Văn Anh',
            'bride_name' => 'Trần Thị Em',
            'wedding_date' => now()->addDays(30),
            'status' => 'active',
        ]);

        $this->invitation = Invitation::create([
            'wedding_id' => $this->wedding->id,
            'template_id' => $this->template->id,
            'user_id' => $this->admin->id,
            'title' => 'Thiệp Cưới Anh & Em',
            'slug' => 'anh-em-wedding',
            'status' => 'published',
            'is_published' => true,
            'custom_config' => [
                'hero_photo_url' => '/storage/invitations/non_existent_hero.jpg',
                'groom_photo_url' => 'https://ladicdn.com/untrusted/groom.jpg',
                'bride_photo_url' => '/mau-thiep/celestial-luxury/assets/images/bride.webp',
            ],
        ]);
    }

    public function test_admin_can_view_asset_diagnostics_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.assets.diagnostics.index'));

        $response->assertOk();
        $response->assertSee('Chẩn Đoán Lỗi Ảnh Thiệp');
        $response->assertSee('Thiệp Cưới Anh & Em');
        $response->assertSee('Celestial Luxury');
    }

    public function test_unauthorized_user_cannot_access_diagnostics(): void
    {
        $response = $this->actingAs($this->regularUser)->get(route('admin.assets.diagnostics.index'));
        $response->assertRedirect();

        $guestResponse = $this->get(route('admin.assets.diagnostics.index'));
        $guestResponse->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_filter_diagnostics_by_keyword_and_template(): void
    {
        $otherWedding = Wedding::create([
            'user_id' => $this->admin->id,
            'title' => 'Lễ Cưới Tuấn & Mai',
            'groom_name' => 'Tuấn',
            'bride_name' => 'Mai',
            'wedding_date' => now()->addDays(60),
            'status' => 'active',
        ]);

        Invitation::create([
            'wedding_id' => $otherWedding->id,
            'template_id' => $this->template->id,
            'user_id' => $this->admin->id,
            'title' => 'Thiệp Khác Hoàn Toàn',
            'slug' => 'thiep-khac',
            'status' => 'published',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.assets.diagnostics.index', [
            'q' => 'Anh & Em',
            'template_id' => $this->template->id,
        ]));

        $response->assertOk();
        $response->assertSee('Thiệp Cưới Anh & Em');
        $response->assertDontSee('Thiệp Khác Hoàn Toàn');
    }

    public function test_diagnostics_detects_missing_local_file(): void
    {
        $service = app(AdminAssetDiagnosticsService::class);
        $report = $service->inspectInvitationAssets($this->invitation);

        $this->assertTrue($report['has_issues']);
        $this->assertGreaterThanOrEqual(1, $report['critical_count']);

        $missingIssue = collect($report['issues'])->firstWhere('type', 'missing_local_file');
        $this->assertNotNull($missingIssue);
        $this->assertStringContainsString('non_existent_hero.jpg', $missingIssue['url']);
    }

    public function test_diagnostics_detects_untrusted_external_url(): void
    {
        $service = app(AdminAssetDiagnosticsService::class);
        $report = $service->inspectInvitationAssets($this->invitation);

        $externalIssue = collect($report['issues'])->firstWhere('type', 'external_untrusted');
        $this->assertNotNull($externalIssue);
        $this->assertStringContainsString('ladicdn.com', $externalIssue['url']);
    }

    public function test_admin_can_scan_single_invitation_via_json(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('admin.assets.diagnostics.scan', $this->invitation->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'report' => [
                'invitation_id' => $this->invitation->id,
                'has_issues' => true,
            ],
        ]);
    }

    public function test_admin_can_apply_fallback_asset(): void
    {
        $fallbackUrl = '/mau-thiep/celestial-luxury/assets/images/cover.webp';

        $response = $this->actingAs($this->admin)->postJson(route('admin.assets.diagnostics.apply_fallback', $this->invitation->id), [
            'field' => 'custom_config.hero_photo_url',
            'fallback_url' => $fallbackUrl,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->invitation->refresh();
        $this->assertEquals($fallbackUrl, $this->invitation->custom_config['hero_photo_url']);
    }

    public function test_admin_can_localize_external_asset_via_mock(): void
    {
        Http::fake([
            'https://ladicdn.com/*' => Http::response('fake-binary-image-content', 200),
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.assets.diagnostics.localize', $this->invitation->id), [
            'field' => 'custom_config.groom_photo_url',
            'external_url' => 'https://ladicdn.com/untrusted/groom.jpg',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->invitation->refresh();
        $this->assertStringStartsWith('/storage/invitations/'.$this->invitation->id.'/', $this->invitation->custom_config['groom_photo_url']);
    }

    public function test_admin_can_batch_repair_invitation_assets(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.assets.diagnostics.batch_repair', $this->invitation->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->invitation->refresh();
        $this->assertStringContainsString('/mau-thiep/celestial-luxury/assets/', $this->invitation->custom_config['hero_photo_url']);
    }

    public function test_admin_can_export_diagnostics_csv_with_utf8_bom(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.assets.diagnostics.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Thiệp Cưới Anh & Em', $content);
        $this->assertStringContainsString('ladicdn.com', $content);
    }
}
