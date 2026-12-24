<?php

namespace Tests\Feature;

use App\Models\PaperInvitationScan;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPaperScanTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $regularUser;

    protected Wedding $wedding;

    protected PaperInvitationScan $scan;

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

        $this->wedding = Wedding::create([
            'user_id' => $this->admin->id,
            'title' => 'Lễ Cưới Minh & Linh',
            'groom_name' => 'Nguyễn Nhật Minh',
            'bride_name' => 'Lê Khánh Linh',
            'wedding_date' => now()->addDays(45),
            'venue_name' => 'Riverside Palace',
            'status' => 'active',
        ]);

        $this->scan = PaperInvitationScan::create([
            'user_id' => $this->admin->id,
            'wedding_id' => $this->wedding->id,
            'image_path' => 'paper_scans/sample_scan.jpg',
            'raw_extracted_text' => 'Trân trọng kính mời dự lễ thành hôn của Nguyễn Nhật Minh và Lê Khánh Linh tại Riverside Palace',
            'parsed_data' => [
                'groom_name' => 'Nguyễn Nhật Minh',
                'bride_name' => 'Lê Khánh Linh',
                'wedding_date' => now()->addDays(45)->format('Y-m-d'),
                'venue_name' => 'Riverside Palace',
                'venue_address' => '360D Bến Vân Đồn, Q.4, TP.HCM',
            ],
            'confidence_score' => 0.88,
            'status' => 'parsed',
            'ai_model' => 'heuristic_vision_parser',
        ]);
    }

    public function test_admin_can_view_paper_scans_index_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.paper_scans.index'));

        $response->assertOk();
        $response->assertSee('Đài Giám Sát Quét Thiệp Giấy AI OCR');
        $response->assertSee('Nguyễn Nhật Minh');
        $response->assertSee('Lê Khánh Linh');
        $response->assertSee('Riverside Palace');
    }

    public function test_unauthorized_user_cannot_access_paper_scans(): void
    {
        $response = $this->actingAs($this->regularUser)->get(route('admin.paper_scans.index'));
        $response->assertRedirect();

        $guestResponse = $this->get(route('admin.paper_scans.index'));
        $guestResponse->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_filter_paper_scans_by_status_and_confidence(): void
    {
        PaperInvitationScan::create([
            'user_id' => $this->admin->id,
            'image_path' => 'paper_scans/other.jpg',
            'raw_extracted_text' => 'Khác',
            'parsed_data' => [],
            'confidence_score' => 0.40,
            'status' => 'failed',
        ]);

        $filterResponse = $this->actingAs($this->admin)->get(route('admin.paper_scans.index', [
            'status' => 'parsed',
            'confidence' => 'high',
        ]));

        $filterResponse->assertOk();
        $filterResponse->assertSee('Nguyễn Nhật Minh');
        $filterResponse->assertDontSee('Thất Bại');
    }

    public function test_admin_can_view_scan_details_via_json(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('admin.paper_scans.show', $this->scan->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'scan' => [
                'id' => $this->scan->id,
                'status' => 'parsed',
                'confidence_percent' => 88,
                'ai_model' => 'heuristic_vision_parser',
            ],
        ]);
    }

    public function test_admin_can_update_verified_data(): void
    {
        $verifiedData = [
            'groom_name' => 'Nguyễn Nhật Minh (Đã Hiệu Đính)',
            'bride_name' => 'Lê Khánh Linh',
            'wedding_date' => now()->addDays(50)->format('Y-m-d'),
            'venue_name' => 'White Palace Hoàng Văn Thụ',
            'venue_address' => '194 Hoàng Văn Thụ, Q.Phú Nhuận',
        ];

        $response = $this->actingAs($this->admin)->putJson(route('admin.paper_scans.update_verified', $this->scan->id), [
            'verified_data' => $verifiedData,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->scan->refresh();
        $this->assertEquals('Nguyễn Nhật Minh (Đã Hiệu Đính)', $this->scan->verified_data['groom_name']);
        $this->assertEquals('White Palace Hoàng Văn Thụ', $this->scan->verified_data['venue_name']);
    }

    public function test_admin_can_apply_scan_to_existing_wedding(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.paper_scans.apply', $this->scan->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->scan->refresh();
        $this->assertEquals('applied', $this->scan->status);
        $this->assertNotNull($this->scan->applied_at);

        $this->wedding->refresh();
        $this->assertEquals('Nguyễn Nhật Minh', $this->wedding->groom_name);
        $this->assertEquals('Riverside Palace', $this->wedding->venue_name);
    }

    public function test_admin_can_apply_scan_and_auto_create_new_wedding(): void
    {
        $newScan = PaperInvitationScan::create([
            'user_id' => $this->admin->id,
            'wedding_id' => null, // Chưa gắn wedding
            'image_path' => 'paper_scans/scan_new.jpg',
            'raw_extracted_text' => 'Lễ cưới Nam & Hương',
            'parsed_data' => [
                'groom_name' => 'Trần Thành Nam',
                'bride_name' => 'Đỗ Lan Hương',
                'wedding_date' => now()->addMonths(3)->format('Y-m-d'),
                'venue_name' => 'Melisa Center',
            ],
            'confidence_score' => 0.85,
            'status' => 'parsed',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.paper_scans.apply', $newScan->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $newScan->refresh();
        $this->assertEquals('applied', $newScan->status);
        $this->assertNotNull($newScan->wedding_id);

        $this->assertDatabaseHas('weddings', [
            'id' => $newScan->wedding_id,
            'groom_name' => 'Trần Thành Nam',
            'bride_name' => 'Đỗ Lan Hương',
        ]);
    }

    public function test_admin_can_delete_scan_record(): void
    {
        $response = $this->actingAs($this->admin)->delete(route('admin.paper_scans.destroy', $this->scan->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('paper_invitation_scans', [
            'id' => $this->scan->id,
        ]);
    }

    public function test_admin_can_export_scans_csv_with_utf8_bom(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.paper_scans.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Nguyễn Nhật Minh', $content);
        $this->assertStringContainsString('Riverside Palace', $content);
        $this->assertStringContainsString('88%', $content);
    }

    public function test_validation_errors_when_updating_invalid_verified_data(): void
    {
        $response = $this->actingAs($this->admin)->putJson(route('admin.paper_scans.update_verified', $this->scan->id), [
            'verified_data' => [
                'wedding_date' => 'not-a-valid-date',
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['verified_data.wedding_date']);
    }
}
