<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationRevision;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Services\InvitationRevisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInvitationRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected Invitation $invitation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $wedding = Wedding::create([
            'user_id' => $this->customer->id,
            'groom_name' => 'Nguyễn Văn Nam',
            'bride_name' => 'Trần Thị Mai',
            'wedding_date' => now()->addDays(60),
        ]);

        $template = InvitationTemplate::create([
            'name' => 'Celestial Gold Atelier',
            'slug' => 'celestial-gold-atelier',
            'thumbnail_url' => '/assets/templates/celestial/thumb.webp',
            'version' => '1.0.0',
            'is_active' => true,
        ]);

        $this->invitation = Invitation::create([
            'wedding_id' => $wedding->id,
            'template_id' => $template->id,
            'slug' => 'nam-mai-test-wedding',
            'title' => 'Thiệp Cưới Nam & Mai',
            'is_published' => true,
            'custom_config' => [
                'hero' => ['groom_name' => 'Nguyễn Văn Nam', 'bride_name' => 'Trần Thị Mai'],
                'story' => ['quote' => 'Tình yêu là hành trình'],
                'events' => ['ceremony_time' => '11:00'],
            ],
            'draft_config' => [
                'hero' => ['groom_name' => 'Nguyễn Văn Nam', 'bride_name' => 'Trần Thị Mai'],
                'story' => ['quote' => 'Tình yêu là hành trình'],
                'events' => ['ceremony_time' => '11:00'],
            ],
        ]);
    }

    public function test_admin_can_view_invitation_revisions_dashboard(): void
    {
        $service = app(InvitationRevisionService::class);
        $service->createRevision($this->invitation, $this->invitation->custom_config, 'published', 'Xuất bản lần đầu', $this->admin->id);

        $response = $this->actingAs($this->admin)->get(route('admin.invitations.revisions.index', $this->invitation->id));

        $response->assertStatus(200);
        $response->assertSee('Lịch Sử Phiên Bản');
        $response->assertSee('Xuất bản lần đầu');
        $response->assertSee('Thiệp Cưới Nam &amp; Mai', false);
    }

    public function test_unauthorized_user_cannot_access_invitation_revisions(): void
    {
        // Khách vãng lai
        $guestResponse = $this->get(route('admin.invitations.revisions.index', $this->invitation->id));
        $guestResponse->assertRedirect(route('admin.login'));

        // Customer thường không có quyền truy cập admin panel
        $customerResponse = $this->actingAs($this->customer)->get(route('admin.invitations.revisions.index', $this->invitation->id));
        $customerResponse->assertRedirect(route('admin.login'));
    }

    public function test_service_creates_revision_increments_version_number(): void
    {
        $service = app(InvitationRevisionService::class);

        $v1 = $service->createRevision($this->invitation, [
            'hero' => ['groom' => 'Nam', 'bride' => 'Mai'],
        ], 'manual_save', 'Bản nháp 1', $this->admin->id);

        $this->assertEquals(1, $v1->version_number);

        $v2 = $service->createRevision($this->invitation, [
            'hero' => ['groom' => 'Nam', 'bride' => 'Mai'],
            'story' => ['quote' => 'Câu chuyện tình mới'],
        ], 'manual_save', 'Bản nháp 2', $this->admin->id);

        $this->assertEquals(2, $v2->version_number);
        $this->assertEquals($v2->id, $this->invitation->fresh()->revision_id);
    }

    public function test_service_deduplicates_identical_snapshots_checksum(): void
    {
        $service = app(InvitationRevisionService::class);

        $config = ['hero' => ['title' => 'Ngày Chung Đôi']];

        $v1 = $service->createRevision($this->invitation, $config, 'autosave', null, $this->admin->id);
        $this->assertEquals(1, $v1->version_number);

        // Tạo lại với dữ liệu y hệt -> Phải trả về chính bản $v1 mà không tạo thêm bản v2
        $v2 = $service->createRevision($this->invitation, $config, 'autosave', null, $this->admin->id);
        $this->assertEquals($v1->id, $v2->id);
        $this->assertEquals(1, InvitationRevision::where('invitation_id', $this->invitation->id)->count());
    }

    public function test_service_computes_diff_summary_accurately(): void
    {
        $service = app(InvitationRevisionService::class);

        $v1Config = [
            'hero' => ['groom' => 'Nam'],
            'story' => ['text' => 'Chuyện xưa'],
        ];
        $service->createRevision($this->invitation, $v1Config, 'manual_save', null, $this->admin->id);

        $v2Config = [
            'hero' => ['groom' => 'Nam'],
            'story' => ['text' => 'Chuyện mới'], // Đổi
            'events' => ['location' => 'GEM Center'], // Thêm
        ];
        $v2 = $service->createRevision($this->invitation, $v2Config, 'manual_save', null, $this->admin->id);

        $this->assertContains('story', $v2->diff_summary);
        $this->assertContains('events', $v2->diff_summary);
        $this->assertNotContains('hero', $v2->diff_summary);
    }

    public function test_admin_can_fetch_revision_diff_json(): void
    {
        $service = app(InvitationRevisionService::class);

        $v1 = $service->createRevision($this->invitation, [
            'hero' => ['venue' => 'Hà Nội'],
        ], 'published', 'Bản Hà Nội', $this->admin->id);

        $v2 = $service->createRevision($this->invitation, [
            'hero' => ['venue' => 'TP Hồ Chí Minh'],
        ], 'published', 'Bản TP HCM', $this->admin->id);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.invitations.revisions.diff', [
                'id' => $this->invitation->id,
                'revisionId' => $v2->id,
            ]));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'current' => ['version' => 2],
                'base' => ['version' => 1],
            ],
        ]);
    }

    public function test_admin_can_restore_invitation_to_previous_version(): void
    {
        $service = app(InvitationRevisionService::class);

        $initialConfig = ['hero' => ['venue' => 'Nhà Gái']];
        $v1 = $service->createRevision($this->invitation, $initialConfig, 'published', 'Bản Nhà Gái', $this->admin->id);

        $modifiedConfig = ['hero' => ['venue' => 'Nhà Trai']];
        $v2 = $service->createRevision($this->invitation, $modifiedConfig, 'manual_save', 'Bản Nhà Trai', $this->admin->id);

        // Phục hồi về v1
        $response = $this->actingAs($this->admin)
            ->post(route('admin.invitations.revisions.restore', [
                'id' => $this->invitation->id,
                'revisionId' => $v1->id,
            ]));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->invitation->refresh();
        $this->assertEquals($initialConfig, $this->invitation->custom_config);

        // Bản phục hồi phải tạo một phiên bản mới v3 với revision_type = 'restored'
        $latest = $this->invitation->revisions()->first();
        $this->assertEquals(3, $latest->version_number);
        $this->assertEquals('restored', $latest->revision_type);
        $this->assertStringContainsString('Phục hồi từ phiên bản v1', $latest->title);
    }

    public function test_service_detects_concurrent_editing_conflict(): void
    {
        $service = app(InvitationRevisionService::class);

        $v1 = $service->createRevision($this->invitation, ['hero' => ['step' => 1]], 'manual_save', null, $this->admin->id);
        $v2 = $service->createRevision($this->invitation, ['hero' => ['step' => 2]], 'manual_save', null, $this->admin->id);

        // Nếu client gửi lên base_revision_id = $v1->id mà server hiện tại đã lên tới $v2
        $conflictCheck = $service->detectConflict($this->invitation, $v1->id);

        $this->assertTrue($conflictCheck['has_conflict']);
        $this->assertEquals(2, $conflictCheck['latest_version']);

        // Nếu client gửi lên base_revision_id = $v2->id (đã đồng bộ mới nhất)
        $syncedCheck = $service->detectConflict($this->invitation, $v2->id);
        $this->assertFalse($syncedCheck['has_conflict']);
    }

    public function test_filter_revisions_by_type(): void
    {
        $service = app(InvitationRevisionService::class);

        $service->createRevision($this->invitation, ['hero' => ['a' => 1]], 'published', 'Bản xuất bản', $this->admin->id);
        $service->createRevision($this->invitation, ['hero' => ['a' => 2]], 'autosave', 'Bản nháp tự lưu', $this->admin->id);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.invitations.revisions.index', [
                'id' => $this->invitation->id,
                'type' => 'published',
            ]));

        $response->assertStatus(200);
        $response->assertSee('Bản xuất bản');
        $response->assertDontSee('Bản nháp tự lưu');
    }

    public function test_pruning_limits_autosaves_to_thirty_maximum(): void
    {
        $service = app(InvitationRevisionService::class);

        // Tạo 35 bản autosave liên tiếp có thay đổi
        for ($i = 1; $i <= 35; $i++) {
            $service->createRevision($this->invitation, [
                'hero' => ['tick' => $i],
            ], 'autosave', "Nháp autosave {$i}", $this->admin->id);
        }

        $autosaveCount = InvitationRevision::where('invitation_id', $this->invitation->id)
            ->where('revision_type', 'autosave')
            ->count();

        // Hệ thống tự động cắt tỉa chỉ giữ tối đa 30 bản nháp
        $this->assertEquals(30, $autosaveCount);
    }
}
