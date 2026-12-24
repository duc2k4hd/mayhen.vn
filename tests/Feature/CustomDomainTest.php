<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Partner;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingDomain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomDomainTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Wedding $wedding;

    private Invitation $invitation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'client',
        ]);

        $this->wedding = Wedding::create([
            'user_id' => $this->user->id,
            'groom_name' => 'Tuấn Anh',
            'bride_name' => 'Mai Lan',
            'wedding_date' => now()->addMonths(2)->format('Y-m-d'),
        ]);

        $template = InvitationTemplate::create([
            'name' => 'Giữa Muôn Ngàn Vì Sao',
            'slug' => 'giua-muon-ngan-vi-sao',
            'thumbnail_url' => '/assets/thumb.jpg',
            'version' => '1.0.0',
            'is_active' => true,
        ]);

        $this->invitation = Invitation::create([
            'wedding_id' => $this->wedding->id,
            'template_id' => $template->id,
            'slug' => 'dam-cuoi-tuan-anh-mai-lan',
            'is_published' => true,
        ]);
    }

    public function test_owner_can_view_custom_domain_settings(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('account.invitations.domain', $this->invitation->id));

        $response->assertStatus(200);
        $response->assertSee('Tuấn Anh');
        $response->assertSee('Mai Lan');
        $response->assertSee('Tên Miền Phụ Mây Hẹn (Vanity Subdomain)');
        $response->assertSee('Tên Miền Riêng Độc Bản (Custom Domain)');
    }

    public function test_unauthenticated_user_cannot_view_custom_domain_settings(): void
    {
        $response = $this->get(route('account.invitations.domain', $this->invitation->id));

        $response->assertRedirect(route('login'));
    }

    public function test_stranger_cannot_view_other_users_domain_settings(): void
    {
        $stranger = User::factory()->create(['role' => 'client']);

        $response = $this->actingAs($stranger)
            ->get(route('account.invitations.domain', $this->invitation->id));

        $response->assertStatus(404);
    }

    public function test_partner_can_manage_domain_for_their_wedding(): void
    {
        $partnerUser = User::factory()->create(['role' => 'partner']);
        $partner = Partner::create([
            'user_id' => $partnerUser->id,
            'business_name' => 'Élysee Studio',
            'slug' => 'elysee-studio',
            'partner_code' => 'MH-PARTNER-ELYSEE',
            'phone' => '0901234567',
            'email' => 'elysee@example.com',
            'status' => 'active',
        ]);

        $this->wedding->update([
            'partner_id' => $partner->id,
        ]);

        // Cặp đôi đang đứng tên: studio chỉ vào được khi họ cho phép.
        $this->actingAs($partnerUser)->get(route('account.invitations.domain', $this->invitation->id))->assertNotFound();
        $this->wedding->forceFill(['studio_access_granted' => true])->save();

        $response = $this->actingAs($partnerUser)
            ->get(route('account.invitations.domain', $this->invitation->id));

        $response->assertStatus(200);
    }

    public function test_owner_can_register_and_update_vanity_subdomain(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.subdomain', $this->invitation->id), [
                'subdomain' => 'tuan-lan',
            ]);

        $response->assertRedirect(route('account.invitations.domain', $this->invitation->id));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('wedding_domains', [
            'invitation_id' => $this->invitation->id,
            'wedding_id' => $this->wedding->id,
            'subdomain' => 'tuan-lan',
            'status' => 'active',
            'ssl_status' => 'active',
        ]);
    }

    public function test_subdomain_must_not_be_blacklisted(): void
    {
        foreach (['admin', 'thiepcuoi', 'demngayyeu', 'mayhenvn', 'thiep-cuoi', 'community'] as $reserved) {
            $response = $this->actingAs($this->user)
                ->post(route('account.invitations.domain.subdomain', $this->invitation->id), [
                    'subdomain' => $reserved,
                ]);

            $response->assertSessionHasErrors('subdomain');
            $this->assertDatabaseMissing('wedding_domains', [
                'subdomain' => $reserved,
            ]);
        }
    }

    public function test_subdomain_must_be_unique(): void
    {
        // Tạo một subdomain đã tồn tại của người khác
        $otherWedding = Wedding::create([
            'user_id' => User::factory()->create()->id,
            'groom_name' => 'Chú rể',
            'bride_name' => 'Cô dâu',
            'wedding_date' => now()->addMonth()->format('Y-m-d'),
        ]);

        WeddingDomain::create([
            'wedding_id' => $otherWedding->id,
            'invitation_id' => Invitation::create([
                'wedding_id' => $otherWedding->id,
                'template_id' => $this->invitation->template_id,
                'slug' => 'thiep-khac',
            ])->id,
            'subdomain' => 'tuanlan',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.subdomain', $this->invitation->id), [
                'subdomain' => 'tuanlan',
            ]);

        $response->assertSessionHasErrors('subdomain');
    }

    public function test_subdomain_format_validation(): void
    {
        // Quá ngắn (dưới 8 ký tự)
        $response = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.subdomain', $this->invitation->id), [
                'subdomain' => 'tuanlan',
            ]);
        $response->assertSessionHasErrors('subdomain');

        // Bắt đầu bằng dấu gạch ngang
        $response2 = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.subdomain', $this->invitation->id), [
                'subdomain' => '-tuanlan2026',
            ]);
        $response2->assertSessionHasErrors('subdomain');

        // Chứa 2 dấu gạch ngang liên tiếp (--)
        $response3 = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.subdomain', $this->invitation->id), [
                'subdomain' => 'tuan--lan2026',
            ]);
        $response3->assertSessionHasErrors('subdomain');

        // Kết thúc bằng dấu gạch ngang
        $response4 = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.subdomain', $this->invitation->id), [
                'subdomain' => 'tuanlan2026-',
            ]);
        $response4->assertSessionHasErrors('subdomain');
    }

    public function test_owner_can_register_custom_domain(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.custom', $this->invitation->id), [
                'custom_domain' => 'damcuoituanlan.vn',
            ]);

        $response->assertRedirect(route('account.invitations.domain', $this->invitation->id));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('wedding_domains', [
            'invitation_id' => $this->invitation->id,
            'wedding_id' => $this->wedding->id,
            'custom_domain' => 'damcuoituanlan.vn',
            'status' => 'pending',
        ]);
    }

    public function test_custom_domain_cannot_be_system_domain(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.custom', $this->invitation->id), [
                'custom_domain' => 'mayhen.vn',
            ]);

        $response->assertSessionHasErrors('custom_domain');
    }

    public function test_dns_verification_success_activates_custom_domain(): void
    {
        $domain = WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'custom_domain' => 'damcuoituanlan.vn',
            'status' => 'pending',
            'cname_target' => 'cname.mayhen.vn',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.verify', $this->invitation->id));

        $response->assertRedirect(route('account.invitations.domain', $this->invitation->id));
        $response->assertSessionHas('status');

        $domain->refresh();
        $this->assertTrue($domain->isActive());
        $this->assertNotNull($domain->dns_verified_at);
    }

    public function test_dns_verification_failure_marks_domain_failed(): void
    {
        $domain = WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'custom_domain' => 'fail-dns-test.wedding',
            'status' => 'pending',
            'cname_target' => 'cname.mayhen.vn',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.verify', $this->invitation->id));

        $response->assertRedirect(route('account.invitations.domain', $this->invitation->id));
        $response->assertSessionHas('error');

        $domain->refresh();
        $this->assertTrue($domain->isFailed());
    }

    public function test_owner_can_remove_subdomain_or_custom_domain(): void
    {
        $domain = WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'subdomain' => 'tuanlan',
            'custom_domain' => 'tuanlan.wedding',
            'status' => 'active',
        ]);

        // Gỡ riêng subdomain
        $response = $this->actingAs($this->user)
            ->delete(route('account.invitations.domain.destroy', $this->invitation->id), [
                'type' => 'subdomain',
            ]);

        $response->assertRedirect(route('account.invitations.domain', $this->invitation->id));
        $domain->refresh();
        $this->assertNull($domain->subdomain);
        $this->assertEquals('tuanlan.wedding', $domain->custom_domain);

        // Gỡ riêng custom domain
        $response = $this->actingAs($this->user)
            ->delete(route('account.invitations.domain.destroy', $this->invitation->id), [
                'type' => 'custom_domain',
            ]);

        $domain->refresh();
        $this->assertNull($domain->custom_domain);
    }

    public function test_post_method_on_base_domain_route_is_supported_and_does_not_throw_405(): void
    {
        WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'subdomain' => 'tuanlan',
            'status' => 'active',
        ]);

        // Gửi POST trực tiếp tới /tai-khoan/thiep/{id}/ten-mien với type=subdomain
        $response = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.destroy', $this->invitation->id), [
                'type' => 'subdomain',
            ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('account.invitations.domain', $this->invitation->id));
        $this->assertNull($this->wedding->fresh()->domain->subdomain);
    }

    public function test_detect_custom_domain_middleware_serves_invitation_on_subdomain(): void
    {
        WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'subdomain' => 'tuanlan',
            'status' => 'active',
        ]);

        // Mô phỏng request tới subdomain: tuanlan.mayhen.vn
        $response = $this->get('http://tuanlan.mayhen.vn/');

        $response->assertStatus(200);
        $response->assertSee('Tuấn Anh');
        $response->assertSee('Mai Lan');
    }

    public function test_detect_custom_domain_middleware_serves_invitation_on_custom_domain(): void
    {
        WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'custom_domain' => 'damcuoituanlan.wedding',
            'status' => 'active',
        ]);

        // Mô phỏng request tới custom domain: damcuoituanlan.wedding
        $response = $this->get('http://damcuoituanlan.wedding/');

        $response->assertStatus(200);
        $response->assertSee('Tuấn Anh');
        $response->assertSee('Mai Lan');
    }

    public function test_unregistered_custom_domain_shows_pending_page(): void
    {
        // Request tới custom domain chưa từng được đăng ký trong hệ thống
        $response = $this->get('http://unregistered-domain.wedding/');

        $response->assertStatus(404);
        $response->assertSee('Tên Miền Đang Chờ Kích Hoạt');
    }

    public function test_custom_domain_serves_memory_vault_photo_drop_and_checkin_without_type_error(): void
    {
        WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'custom_domain' => 'damcuoituanlan.wedding',
            'status' => 'active',
        ]);

        // Két kỷ niệm chỉ mở cho khách sau ngày cưới.
        $this->wedding->update(['wedding_date' => now()->subDay()]);

        // 1. /ky-niem
        $resMemory = $this->get('http://damcuoituanlan.wedding/ky-niem');
        $resMemory->assertOk();

        // 2. /photo-drop
        $resPhotoDrop = $this->get('http://damcuoituanlan.wedding/photo-drop');
        $resPhotoDrop->assertOk();

        // 3. /diem-danh-tiec (hiển thị trang nhập PIN tiếp tân)
        $resCheckin = $this->get('http://damcuoituanlan.wedding/diem-danh-tiec');
        $resCheckin->assertOk();

        // 4. /hop-thoi-gian
        $resCapsule = $this->get('http://damcuoituanlan.wedding/hop-thoi-gian');
        $resCapsule->assertOk();
    }

    public function test_custom_domain_serves_locked_view_when_invitation_is_locked(): void
    {
        $this->invitation->update([
            'custom_config' => [
                'is_locked' => true,
                'lock_reason' => 'Thiệp đang tạm khóa đối soát vi phạm.',
            ],
        ]);

        WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'custom_domain' => 'damcuoituanlan.wedding',
            'status' => 'active',
        ]);

        // 1. Trang chủ thiệp trên tên miền riêng
        $resHome = $this->get('http://damcuoituanlan.wedding/');
        $resHome->assertOk()
            ->assertViewIs('client.pages.invitation-locked')
            ->assertSee('Thiệp đang tạm khóa đối soát vi phạm.');

        // 2. Két kỷ niệm trên tên miền riêng
        $resVault = $this->get('http://damcuoituanlan.wedding/ky-niem');
        $resVault->assertOk()
            ->assertViewIs('client.pages.invitation-locked');

        // 3. Photo drop trên tên miền riêng
        $resDrop = $this->get('http://damcuoituanlan.wedding/photo-drop');
        $resDrop->assertOk()
            ->assertViewIs('client.pages.invitation-locked');

        // 4. Điểm danh trên tên miền riêng
        $resCheckin = $this->get('http://damcuoituanlan.wedding/diem-danh-tiec');
        $resCheckin->assertOk()
            ->assertViewIs('client.pages.invitation-locked');

        // 5. Hộp thời gian trên tên miền riêng
        $resCapsule = $this->get('http://damcuoituanlan.wedding/hop-thoi-gian');
        $resCapsule->assertOk()
            ->assertViewIs('client.pages.invitation-locked');
    }

    public function test_subdomain_keeps_working_when_custom_domain_is_pending_or_failed(): void
    {
        WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'subdomain' => 'tanhuyen2026',
            'custom_domain' => 'damcuoitanhuyen.vn',
            'status' => 'failed',
            'ssl_status' => 'failed',
        ]);

        // Subdomain nội bộ vẫn mở được thiệp ngay cả khi custom_domain đang failed/pending
        $this->get('http://tanhuyen2026.mayhen.vn/')->assertOk();

        // Tên miền riêng chưa active vẫn trả về trang chờ 404
        $this->get('http://damcuoitanhuyen.vn/')->assertStatus(404);
    }

    public function test_custom_domain_resolves_both_apex_and_www_host(): void
    {
        WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'custom_domain' => 'damcuoitanhuyen.vn',
            'status' => 'active',
            'ssl_status' => 'active',
        ]);

        $this->get('http://damcuoitanhuyen.vn/')->assertOk();
        $this->get('http://www.damcuoitanhuyen.vn/')->assertOk();
    }

    public function test_unregistered_custom_domain_is_rejected_before_saving(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('account.invitations.domain.custom', $this->invitation->id), [
                'custom_domain' => 'unregistered-fake-wedding.vn',
            ]);

        $response->assertSessionHasErrors('custom_domain');
        $this->assertDatabaseMissing('wedding_domains', [
            'custom_domain' => 'unregistered-fake-wedding.vn',
        ]);
    }

    public function test_live_dns_status_endpoint_verifies_and_activates_domain(): void
    {
        $domain = WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'custom_domain' => 'damcuoithanhcong.vn',
            'status' => 'pending',
            'cname_target' => 'cname.mayhen.vn',
        ]);

        $res = $this->actingAs($this->user)
            ->getJson(route('account.invitations.domain.status', $this->invitation->id));

        $res->assertOk()
            ->assertJsonPath('verified', true)
            ->assertJsonPath('status', 'active');

        $this->assertSame('active', $domain->fresh()->status);
    }

    public function test_cron_verify_custom_domains_activates_pending_and_degrades_broken_active_after_two_failures(): void
    {
        $pendingGood = WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'custom_domain' => 'damcuoicronok.vn',
            'status' => 'pending',
            'cname_target' => 'cname.mayhen.vn',
        ]);

        $brokenActive = WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'custom_domain' => 'fail-broken-dns.vn',
            'status' => 'active',
            'ssl_status' => 'active',
            'cname_target' => 'cname.mayhen.vn',
        ]);

        // Lần quét 1: kích hoạt pendingGood; brokenActive mới lỗi lần 1 nên chưa vội hạ
        $this->artisan('mayhen:verify-custom-domains')->assertExitCode(0);
        $this->assertSame('active', $pendingGood->fresh()->status);
        $this->assertSame('active', $brokenActive->fresh()->status);

        // Lần quét 2 liên tiếp: brokenActive bị hạ về failed để cảnh báo mất DNS
        $this->artisan('mayhen:verify-custom-domains')->assertExitCode(0);
        $this->assertSame('failed', $brokenActive->fresh()->status);
    }

    public function test_custom_domain_guide_reflects_admin_routing_settings_immediately(): void
    {
        PlatformSetting::setValue('routing', 'server_ip', '203.113.150.88');
        PlatformSetting::setValue('routing', 'cname_target', 'custom-cname.mayhen.vn');

        $this->actingAs($this->user)
            ->get(route('account.invitations.domain', $this->invitation->id))
            ->assertOk()
            ->assertSee('203.113.150.88')
            ->assertSee('custom-cname.mayhen.vn');
    }

    public function test_subdomain_blocks_main_site_routes_and_enforces_noindex_and_robots_disallow(): void
    {
        $this->invitation->update(['is_published' => true]);

        WeddingDomain::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'subdomain' => 'tanhuyen2026',
            'status' => 'active',
        ]);

        // 1. /robots.txt trên subdomain chặn 100% bot crawl + có X-Robots-Tag
        $this->get('http://tanhuyen2026.mayhen.vn/robots.txt')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee("User-agent: *\nDisallow: /", false);

        // 2. Các trang của domain chính bị chặn hoàn toàn (404 + noindex) trên subdomain thiệp và link điều hướng trỏ về domain chính
        $mainBaseUrl = rtrim((string) config('app.url', 'https://mayhen.vn'), '/');
        foreach (['/tu-vi', '/bang-gia', '/dang-nhap', '/admin', '/mau-thiep', '/thiep/thiep-cua-nguoi-khac'] as $blockedPath) {
            $this->get('http://tanhuyen2026.mayhen.vn'.$blockedPath)
                ->assertStatus(404)
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
                ->assertSee($mainBaseUrl.'/tao-thiep', false)
                ->assertDontSee('tanhuyen2026.mayhen.vn/tao-thiep', false);
        }

        // 3. API tương tác thuộc CHÍNH thiệp này vẫn hoạt động bình thường kèm X-Robots-Tag
        $this->get('http://tanhuyen2026.mayhen.vn/thiep/'.$this->invitation->slug.'/wishes')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        // 4. Subdomain không tồn tại trả 404 + noindex (không fallback về trang chủ mayhen.vn)
        $this->get('http://khong-ton-tai-999.mayhen.vn/')
            ->assertStatus(404)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }
}
