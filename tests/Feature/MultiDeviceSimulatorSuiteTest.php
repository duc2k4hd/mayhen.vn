<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiDeviceSimulatorSuiteTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $otherUser;

    protected Wedding $wedding;

    protected InvitationTemplate $template;

    protected Invitation $invitation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();

        $this->wedding = Wedding::create([
            'user_id' => $this->user->id,
            'groom_name' => 'Tuấn Khải',
            'bride_name' => 'Minh Thư',
            'wedding_date' => now()->addDays(30)->toDateString(),
            'event_address' => 'White Palace, TP.HCM',
        ]);

        $this->template = InvitationTemplate::create([
            'name' => 'Celestial Romance',
            'slug' => 'celestial-romance-'.uniqid(),
            'category' => 'modern',
            'thumbnail_url' => 'templates/celestial.jpg',
            'is_active' => true,
        ]);

        $this->invitation = Invitation::create([
            'wedding_id' => $this->wedding->id,
            'template_id' => $this->template->id,
            'user_id' => $this->user->id,
            'title' => 'Thiệp Cưới Tuấn Khải & Minh Thư',
            'slug' => 'tuan-khai-minh-thu-'.uniqid(),
            'is_published' => true,
        ]);
    }

    public function test_owner_can_access_device_simulator(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('account.device_simulator.index', $this->invitation->id));

        $response->assertOk();
        $response->assertSee('Phòng Kiểm Định');
        $response->assertSee('Soi Thiệp Đa Thiết Bị');
        $response->assertSee('mayhen_device_frame', false);
    }

    public function test_other_user_forbidden_from_device_simulator(): void
    {
        $response = $this->actingAs($this->otherUser)
            ->get(route('account.device_simulator.index', $this->invitation->id));

        $response->assertForbidden();
    }

    public function test_simulator_switches_target_device_via_query(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('account.device_simulator.index', [
                'id' => $this->invitation->id,
                'device' => 'ipad_air',
            ]));

        $response->assertOk();
        $response->assertSee('iPad Air');
    }
}
