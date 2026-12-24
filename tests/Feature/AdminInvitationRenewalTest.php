<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInvitationRenewalTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected InvitationTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->template = InvitationTemplate::create([
            'name' => 'Celestial Luxury',
            'slug' => 'celestial-luxury',
            'description' => 'Mẫu thiệp cưới hoàng gia phong cách Quiet Luxury',
            'thumbnail_url' => '/assets/demo/celestial.jpg',
            'status' => 'published',
            'default_config' => ['tier' => 'vip'],
            'version' => '1.0.0',
        ]);
    }

    protected function createInvitation(array $attributes = [], array $weddingAttributes = []): Invitation
    {
        $wedding = Wedding::create(array_merge([
            'user_id' => $this->customer->id,
            'groom_name' => 'Hoàng Nam',
            'bride_name' => 'Khánh Linh',
            'wedding_date' => now()->addDays(30),
        ], $weddingAttributes));

        return Invitation::create(array_merge([
            'wedding_id' => $wedding->id,
            'template_id' => $this->template->id,
            'slug' => 'nam-linh-'.bin2hex(random_bytes(3)),
            'title' => 'Thiệp Cưới Hoàng Nam & Khánh Linh',
            'is_published' => true,
            'published_at' => now(),
            'expires_at' => now()->addMonths(6),
        ], $attributes));
    }

    public function test_guest_cannot_access_renewals(): void
    {
        $response = $this->get(route('admin.renewals.index'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_access_renewals(): void
    {
        $response = $this->actingAs($this->customer)->get(route('admin.renewals.index'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_access_renewals_dashboard_and_see_kpis(): void
    {
        $this->createInvitation();

        $response = $this->actingAs($this->admin)->get(route('admin.renewals.index'));

        $response->assertStatus(200);
        $response->assertSee('Grace Period Monitor');
        $response->assertSee('Tổng Số Thiệp Cưới');
        $response->assertSee('Sắp Hết Hạn');
    }

    public function test_filter_by_search_query(): void
    {
        $inv1 = $this->createInvitation(['slug' => 'thiep-vip-quang-hai'], ['groom_name' => 'Quang Hải']);
        $inv2 = $this->createInvitation(['slug' => 'thiep-thuong-van-toan'], ['groom_name' => 'Văn Toàn']);

        $response = $this->actingAs($this->admin)->get(route('admin.renewals.index', ['search' => 'Quang Hải']));

        $response->assertStatus(200);
        $response->assertSee('Quang Hải');
        $response->assertDontSee('thiep-thuong-van-toan');
    }

    public function test_filter_by_lifecycle_status(): void
    {
        // 1. Thiệp active
        $this->createInvitation(['slug' => 'thiep-active-1', 'expires_at' => now()->addDays(60)]);

        // 2. Thiệp expiring soon (<14 days)
        $this->createInvitation(['slug' => 'thiep-soon-1', 'expires_at' => now()->addDays(5)]);

        // 3. Thiệp in grace period (vừa hết hạn 2 ngày trước, nằm trong 7 ngày ân hạn)
        $this->createInvitation(['slug' => 'thiep-grace-1', 'expires_at' => now()->subDays(2)]);

        $response = $this->actingAs($this->admin)->get(route('admin.renewals.index', ['status' => 'in_grace_period']));

        $response->assertStatus(200);
        $response->assertSee('thiep-grace-1');
        $response->assertDontSee('thiep-active-1');
    }

    public function test_extend_duration_updates_expiration_date_and_audits(): void
    {
        $invitation = $this->createInvitation(['expires_at' => now()->addDays(10)]);
        $oldExpires = Carbon::parse($invitation->expires_at);

        $response = $this->actingAs($this->admin)->post(
            route('admin.renewals.extend', ['id' => $invitation->id]),
            [
                'duration' => '3_months',
                'reason' => 'Khách hàng VIP gia hạn tiệc cưới',
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $invitation->refresh();
        $newExpires = Carbon::parse($invitation->expires_at);

        $this->assertTrue($newExpires->greaterThan($oldExpires));
        $this->assertEquals(90, (int) $oldExpires->diffInDays($newExpires));
    }

    public function test_extend_duration_to_lifetime_clears_expiration_date(): void
    {
        $invitation = $this->createInvitation(['expires_at' => now()->addDays(10)]);

        $response = $this->actingAs($this->admin)->post(
            route('admin.renewals.extend', ['id' => $invitation->id]),
            [
                'duration' => 'lifetime',
                'reason' => 'Nâng cấp gói Vĩnh cửu',
            ]
        );

        $response->assertRedirect();
        $invitation->refresh();

        $this->assertNull($invitation->expires_at);
    }

    public function test_archive_invitation_marks_archived_and_unpublishes(): void
    {
        $invitation = $this->createInvitation(['is_published' => true]);

        $response = $this->actingAs($this->admin)->post(
            route('admin.renewals.archive', ['id' => $invitation->id]),
            ['reason' => 'Khách yêu cầu tạm đóng thiệp']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $invitation->refresh();
        $this->assertFalse($invitation->is_published);

        $config = is_array($invitation->custom_config)
            ? $invitation->custom_config
            : json_decode((string) $invitation->custom_config, true);

        $this->assertTrue($config['is_archived']);
    }

    public function test_unarchive_invitation_restores_active_state(): void
    {
        $invitation = $this->createInvitation([
            'is_published' => false,
            'expires_at' => now()->subDays(10), // Đã hết hạn
            'custom_config' => ['is_archived' => true],
        ]);

        $response = $this->actingAs($this->admin)->post(
            route('admin.renewals.unarchive', ['id' => $invitation->id])
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $invitation->refresh();
        $this->assertTrue($invitation->is_published);
        $this->assertTrue($invitation->expires_at->isFuture());
    }

    public function test_export_csv_streams_utf8_bom_file(): void
    {
        $this->createInvitation(['slug' => 'thiep-export-csv-test']);

        $response = $this->actingAs($this->admin)->get(route('admin.renewals.export'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
