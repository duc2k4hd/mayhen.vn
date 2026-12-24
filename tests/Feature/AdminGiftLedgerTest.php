<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingGift;
use App\Services\AdminGiftLedgerService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGiftLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected Wedding $wedding;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->wedding = Wedding::create([
            'user_id' => $this->customer->id,
            'groom_name' => 'Nguyễn Minh Quân',
            'bride_name' => 'Lê Phương Thảo',
            'wedding_date' => Carbon::today()->addDays(10),
            'bank_name' => 'Vietcombank',
            'bank_account_number' => '1029384756',
            'bank_account_name' => 'NGUYEN MINH QUAN',
        ]);
    }

    public function test_admin_can_view_gift_ledger_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.gifts.index', [
            'wedding_id' => $this->wedding->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Sổ Mừng Cưới Kỹ Thuật Số &amp; Quản Lý Quà Mừng', false);
        $response->assertSee('Nguyễn Minh Quân');
        $response->assertSee('Lê Phương Thảo');
        $response->assertSee('Vietcombank');
        // Đảm bảo số tài khoản được che (Masked)
        $response->assertSee('******4756');
    }

    public function test_unauthorized_user_cannot_access_gift_ledger(): void
    {
        $normalUser = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($normalUser)->get(route('admin.gifts.index'));

        $response->assertRedirect(route('admin.login'));
    }

    public function test_mask_account_number_hides_sensitive_digits(): void
    {
        $service = app(AdminGiftLedgerService::class);

        $this->assertEquals('******7890', $service->maskAccountNumber('0912347890'));
        $this->assertEquals('****', $service->maskAccountNumber('1234'));
        $this->assertEquals('—', $service->maskAccountNumber(null));
        $this->assertEquals('—', $service->maskAccountNumber(''));
    }

    public function test_gift_ledger_calculates_financial_kpis_accurately(): void
    {
        // 1. Quà tiền mặt: 1.000.000 đ (Đã cảm ơn)
        WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Bác Ba Hàng Xóm',
            'amount' => 1000000,
            'payment_method' => 'cash',
            'is_acknowledged' => true,
        ]);

        // 2. Chuyển khoản VietQR: 2.000.000 đ (Chưa cảm ơn)
        WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Bạn Thân Cấp 3',
            'amount' => 2000000,
            'payment_method' => 'bank_transfer',
            'is_acknowledged' => false,
        ]);

        // 3. Quà hiện vật: 0 đ (Chưa cảm ơn)
        WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Cô Sáu',
            'amount' => 0,
            'payment_method' => 'other',
            'notes' => 'Bộ ấm chén Bát Tràng',
            'is_acknowledged' => false,
        ]);

        $service = app(AdminGiftLedgerService::class);
        $data = $service->getLedgerData(['wedding_id' => $this->wedding->id]);

        $stats = $data['stats'];
        $this->assertEquals(3000000, $stats['total_amount']);
        $this->assertEquals(3, $stats['total_count']);
        $this->assertEquals(1000000, $stats['cash_amount']);
        $this->assertEquals(1, $stats['cash_count']);
        $this->assertEquals(2000000, $stats['transfer_amount']);
        $this->assertEquals(1, $stats['transfer_count']);
        $this->assertEquals(1, $stats['other_count']);
        $this->assertEquals(1, $stats['acknowledged_count']);
        $this->assertEquals(33.3, $stats['acknowledged_rate']);
    }

    public function test_admin_can_record_new_gift_manually(): void
    {
        $guest = Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Trần Văn Hoàng',
            'group_name' => 'Bạn Chú Rể',
            'table_name' => 'Bàn 05',
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.gifts.store'), [
            'wedding_id' => $this->wedding->id,
            'guest_id' => $guest->id,
            'sender_name' => 'Trần Văn Hoàng',
            'sender_group' => 'Bạn Chú Rể',
            'amount' => 1500000,
            'payment_method' => 'cash',
            'notes' => 'Phong bì mừng tại bàn tiếp tân',
            'is_acknowledged' => true,
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('gift.amount', 1500000);

        $this->assertDatabaseHas('wedding_gifts', [
            'wedding_id' => $this->wedding->id,
            'guest_id' => $guest->id,
            'sender_name' => 'Trần Văn Hoàng',
            'amount' => 1500000,
            'payment_method' => 'cash',
            'is_acknowledged' => true,
        ]);
    }

    public function test_admin_can_update_existing_gift(): void
    {
        $gift = WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Nguyễn Văn Cũ',
            'amount' => 500000,
            'payment_method' => 'cash',
            'is_acknowledged' => false,
        ]);

        $response = $this->actingAs($this->admin)->putJson(route('admin.gifts.update', $gift->id), [
            'sender_name' => 'Nguyễn Văn Mới',
            'amount' => 1000000,
            'payment_method' => 'bank_transfer',
            'notes' => 'Đính chính chuyển khoản VietQR',
            'is_acknowledged' => true,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $gift->refresh();
        $this->assertEquals('Nguyễn Văn Mới', $gift->sender_name);
        $this->assertEquals(1000000, $gift->amount);
        $this->assertEquals('bank_transfer', $gift->payment_method);
        $this->assertTrue($gift->is_acknowledged);
    }

    public function test_admin_can_toggle_gift_acknowledgement(): void
    {
        $gift = WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Lê Thị Mai',
            'amount' => 500000,
            'payment_method' => 'cash',
            'is_acknowledged' => false,
        ]);

        // Lần 1: Chuyển thành true
        $res1 = $this->actingAs($this->admin)->postJson(route('admin.gifts.toggle_acknowledgement', $gift->id));
        $res1->assertStatus(200);
        $res1->assertJsonPath('is_acknowledged', true);
        $this->assertTrue($gift->fresh()->is_acknowledged);

        // Lần 2: Chuyển lại false
        $res2 = $this->actingAs($this->admin)->postJson(route('admin.gifts.toggle_acknowledgement', $gift->id));
        $res2->assertStatus(200);
        $res2->assertJsonPath('is_acknowledged', false);
        $this->assertFalse($gift->fresh()->is_acknowledged);
    }

    public function test_admin_can_batch_acknowledge_gifts(): void
    {
        $gift1 = WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Khách 1',
            'amount' => 500000,
            'is_acknowledged' => false,
        ]);

        $gift2 = WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Khách 2',
            'amount' => 500000,
            'is_acknowledged' => false,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.gifts.batch_acknowledge'), [
            'gift_ids' => [$gift1->id, $gift2->id],
        ]);

        $response->assertSessionHas('success');
        $this->assertTrue($gift1->fresh()->is_acknowledged);
        $this->assertTrue($gift2->fresh()->is_acknowledged);
    }

    public function test_admin_can_delete_gift_and_batch_delete(): void
    {
        $gift1 = WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Khách Xóa 1',
            'amount' => 300000,
        ]);

        $gift2 = WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Khách Xóa 2',
            'amount' => 300000,
        ]);

        // Xóa đơn lẻ
        $this->actingAs($this->admin)->delete(route('admin.gifts.destroy', $gift1->id));
        $this->assertDatabaseMissing('wedding_gifts', ['id' => $gift1->id]);

        // Xóa hàng loạt
        $this->actingAs($this->admin)->post(route('admin.gifts.batch_delete'), [
            'gift_ids' => [$gift2->id],
        ]);
        $this->assertDatabaseMissing('wedding_gifts', ['id' => $gift2->id]);
    }

    public function test_admin_can_export_gift_ledger_csv_with_utf8_bom(): void
    {
        WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Người Mừng Cưới Xuất CSV',
            'amount' => 2500000,
            'payment_method' => 'bank_transfer',
            'is_acknowledged' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.gifts.export', [
            'wedding_id' => $this->wedding->id,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Người Mừng Cưới Xuất CSV', $content);
        $this->assertStringContainsString('2500000', $content);
        $this->assertStringContainsString('Chuyển khoản VietQR', $content);
        $this->assertStringContainsString('Đã cảm ơn', $content);
    }
}
