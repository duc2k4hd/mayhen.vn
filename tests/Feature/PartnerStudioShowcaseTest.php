<?php

use App\Models\InvitationTemplate;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('it displays partner studio showcase page successfully for active partner', function () {
    $user = User::factory()->create(['role' => 'partner']);
    $partner = Partner::create([
        'user_id' => $user->id,
        'business_name' => 'Élysee Wedding Studio',
        'slug' => 'elysee-wedding-studio',
        'partner_code' => 'ELYSEE88',
        'phone' => '0901234567',
        'email' => 'elysee@example.com',
        'address' => '123 Phố Huế, Hai Bà Trưng, Hà Nội',
        'website' => 'https://elyseewedding.vn',
        'tier' => 'gold',
        'commission_rate' => 15.00,
        'wallet_balance' => 0.00,
        'status' => 'active',
        'custom_config' => [
            'branding' => ['footer_text' => 'Bảo chứng bởi Élysee Wedding Studio', 'show_badge' => true],
            'showcase' => [
                'bio' => 'Studio chuyên ảnh cưới lãng mạn phong cách châu Âu tinh tế.',
                'exclusive_perk' => 'Tặng trọn bộ thiệp lưu niệm cao cấp cho khách hàng chụp ảnh cưới trọn gói.',
            ],
        ],
    ]);

    $template = InvitationTemplate::create([
        'slug' => 'celestial-charlotte',
        'name' => 'Celestial Charlotte',
        'category' => 'classic',
        'thumbnail_url' => '/assets/client/images/sample.jpg',
        'is_active' => true,
        'is_featured' => true,
        'current_version' => '1.0.0',
        'release_status' => 'stable',
        'rollout_percentage' => 100,
    ]);

    $response = $this->get(route('studio.showcase', $partner->slug));

    $response->assertOk()
        ->assertSee('Élysee Wedding Studio')
        ->assertSee('ELYSEE88')
        ->assertSee('0901234567')
        ->assertSee('Studio chuyên ảnh cưới lãng mạn phong cách châu Âu tinh tế.')
        ->assertSee('Celestial Charlotte')
        ->assertSee('ĐỐI TÁC CHỨNG NHẬN');
});

test('it automatically stores partner referral code and id into session upon visiting showcase', function () {
    $user = User::factory()->create(['role' => 'partner']);
    $partner = Partner::create([
        'user_id' => $user->id,
        'business_name' => 'The Planners Vietnam',
        'slug' => 'the-planners-vietnam',
        'partner_code' => 'PLANNERSVN',
        'phone' => '0988776655',
        'email' => 'contact@theplanners.vn',
        'tier' => 'platinum',
        'commission_rate' => 20.00,
        'wallet_balance' => 0.00,
        'status' => 'active',
    ]);

    $response = $this->get(route('studio.showcase', $partner->slug));

    $response->assertOk();
    $this->assertEquals($partner->id, session('partner_referral_id'));
    $this->assertEquals('PLANNERSVN', session('partner_referral_code'));
});

test('it aborts 404 when partner slug does not exist or partner is suspended or pending', function () {
    // Slug không tồn tại
    $this->get('/studio/non-existent-studio')->assertNotFound();

    // Đối tác đang chờ duyệt (pending)
    $pendingUser = User::factory()->create(['role' => 'partner']);
    $pendingPartner = Partner::create([
        'user_id' => $pendingUser->id,
        'business_name' => 'Pending Bridal Studio',
        'slug' => 'pending-bridal',
        'partner_code' => 'PENDING01',
        'phone' => '0911223344',
        'email' => 'pending@example.com',
        'tier' => 'standard',
        'commission_rate' => 10.00,
        'wallet_balance' => 0.00,
        'status' => 'pending',
    ]);
    $this->get(route('studio.showcase', $pendingPartner->slug))->assertNotFound();

    // Đối tác bị tạm ngưng (suspended)
    $suspendedUser = User::factory()->create(['role' => 'partner']);
    $suspendedPartner = Partner::create([
        'user_id' => $suspendedUser->id,
        'business_name' => 'Suspended Studio',
        'slug' => 'suspended-studio',
        'partner_code' => 'SUSPEND01',
        'phone' => '0922334455',
        'email' => 'suspended@example.com',
        'tier' => 'standard',
        'commission_rate' => 10.00,
        'wallet_balance' => 0.00,
        'status' => 'suspended',
    ]);
    $this->get(route('studio.showcase', $suspendedPartner->slug))->assertNotFound();
});

test('it displays only curated templates when partner specifies curated template ids', function () {
    $t1 = InvitationTemplate::create([
        'slug' => 'curated-template-one',
        'name' => 'Curated Template One',
        'category' => 'classic',
        'thumbnail_url' => '/assets/client/images/sample1.jpg',
        'is_active' => true,
        'is_featured' => true,
        'current_version' => '1.0.0',
        'release_status' => 'stable',
        'rollout_percentage' => 100,
    ]);

    $t2 = InvitationTemplate::create([
        'slug' => 'other-template-two',
        'name' => 'Other Template Two',
        'category' => 'modern',
        'thumbnail_url' => '/assets/client/images/sample2.jpg',
        'is_active' => true,
        'is_featured' => false,
        'current_version' => '1.0.0',
        'release_status' => 'stable',
        'rollout_percentage' => 100,
    ]);

    $user = User::factory()->create(['role' => 'partner']);
    $partner = Partner::create([
        'user_id' => $user->id,
        'business_name' => 'LAmour Wedding Atelier',
        'slug' => 'lamour-wedding',
        'partner_code' => 'LAMOUR99',
        'phone' => '0933445566',
        'email' => 'lamour@example.com',
        'tier' => 'gold',
        'commission_rate' => 15.00,
        'wallet_balance' => 0.00,
        'status' => 'active',
        'custom_config' => [
            'showcase' => [
                'curated_template_ids' => [$t1->id],
            ],
        ],
    ]);

    $response = $this->get(route('studio.showcase', $partner->slug));

    $response->assertOk()
        ->assertSee('Curated Template One')
        ->assertDontSee('Other Template Two');
});

test('it allows partner to update bio, exclusive perks and curated templates in profile', function () {
    $user = User::factory()->create(['role' => 'partner']);
    $partner = Partner::create([
        'user_id' => $user->id,
        'business_name' => 'Bella Bridal Studio',
        'slug' => 'bella-bridal',
        'partner_code' => 'BELLA2026',
        'phone' => '0944556677',
        'email' => 'bella@example.com',
        'tier' => 'standard',
        'commission_rate' => 10.00,
        'wallet_balance' => 0.00,
        'status' => 'active',
    ]);

    $template = InvitationTemplate::create([
        'slug' => 'bella-featured-sample',
        'name' => 'Bella Featured Sample',
        'category' => 'editorial',
        'thumbnail_url' => '/assets/client/images/bella.jpg',
        'is_active' => true,
        'current_version' => '1.0.0',
        'release_status' => 'stable',
        'rollout_percentage' => 100,
    ]);

    $response = $this->actingAs($user)->post(route('partner.profile.update'), [
        'business_name' => 'Bella Bridal Luxury Studio',
        'phone' => '0944556677',
        'email' => 'bella.luxury@example.com',
        'bio' => 'Studio chuyên phong cách phóng sự cưới tự nhiên và tinh tế.',
        'exclusive_perk' => 'Giảm 10% gói thiết kế thiệp cao cấp.',
        'curated_template_ids' => [$template->id],
        'footer_text' => 'Thiết kế bởi Bella Bridal Luxury',
        'show_badge' => 1,
    ]);

    $response->assertRedirect()
        ->assertSessionHas('success');

    $partner->refresh();
    expect($partner->business_name)->toBe('Bella Bridal Luxury Studio');
    expect($partner->custom_config['showcase']['bio'])->toBe('Studio chuyên phong cách phóng sự cưới tự nhiên và tinh tế.');
    expect($partner->custom_config['showcase']['exclusive_perk'])->toBe('Giảm 10% gói thiết kế thiệp cao cấp.');
    expect($partner->custom_config['showcase']['curated_template_ids'])->toBe([$template->id]);
});
