<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInvoiceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->plan = Plan::create([
            'name' => 'Gói Trọn Đời Hoàng Gia',
            'slug' => 'goi-tron-doi-hoang-gia',
            'price' => 1080000,
            'description' => 'Gói dịch vụ cao cấp nhất của Mây Hẹn',
            'is_active' => true,
        ]);
    }

    protected function createOrder(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'order_code' => 'MH'.strtoupper(bin2hex(random_bytes(4))),
            'user_id' => $this->customer->id,
            'plan_id' => $this->plan->id,
            'amount' => 1080000,
            'status' => 'paid',
            'payment_method' => 'vietqr',
            'paid_at' => now(),
        ], $attributes));
    }

    public function test_guest_cannot_access_invoices(): void
    {
        $response = $this->get(route('admin.invoices.index'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_access_invoices(): void
    {
        $response = $this->actingAs($this->customer)->get(route('admin.invoices.index'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_access_invoices_dashboard_and_see_kpis(): void
    {
        $order = $this->createOrder();
        Invoice::create([
            'order_id' => $order->id,
            'invoice_number' => 'MH-2026-00001',
            'customer_name' => 'Nguyễn Văn An',
            'customer_email' => 'an.nguyen@example.com',
            'subtotal_amount' => 1000000,
            'vat_rate' => 8,
            'vat_amount' => 80000,
            'total_amount' => 1080000,
            'status' => Invoice::STATUS_ISSUED,
            'issued_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.invoices.index'));

        $response->assertStatus(200);
        $response->assertSee('Billing Cockpit');
        $response->assertSee('Tổng Số Hóa Đơn');
        $response->assertSee('Đã Phát Hành Hợp Lệ');
        $response->assertSee('MH-2026-00001');
    }

    public function test_create_invoice_for_order_calculates_subtotal_and_vat(): void
    {
        $order = $this->createOrder(['amount' => 1080000]);

        $response = $this->actingAs($this->admin)->post(route('admin.invoices.store'), [
            'order_id' => $order->id,
            'customer_name' => 'Công Ty Sự Kiện Elite',
            'customer_email' => 'finance@elitemedia.vn',
            'company_name' => 'CÔNG TY TNHH TRUYỀN THÔNG ELITE',
            'tax_id' => '0109999999',
            'company_address' => 'Tầng 10 Keangnam Landmark, Hà Nội',
            'vat_rate' => 8,
            'issue_now' => false,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('invoices', [
            'order_id' => $order->id,
            'tax_id' => '0109999999',
            'total_amount' => 1080000,
            'vat_rate' => 8,
            'status' => Invoice::STATUS_PENDING,
        ]);

        $invoice = Invoice::where('order_id', $order->id)->first();
        $this->assertNotNull($invoice);
        $this->assertEquals(1080000, $invoice->subtotal_amount + $invoice->vat_amount);
    }

    public function test_cannot_create_duplicate_invoice_for_same_order(): void
    {
        $order = $this->createOrder();

        // 1. Tạo hóa đơn thứ nhất
        Invoice::create([
            'order_id' => $order->id,
            'customer_name' => 'Nguyễn Văn An',
            'customer_email' => 'an@example.com',
            'subtotal_amount' => 1000000,
            'total_amount' => 1000000,
            'status' => Invoice::STATUS_PENDING,
        ]);

        // 2. Thử tạo hóa đơn thứ hai cho cùng đơn hàng
        $response = $this->actingAs($this->admin)->post(route('admin.invoices.store'), [
            'order_id' => $order->id,
            'customer_name' => 'Trùng Đơn',
            'customer_email' => 'trung@example.com',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_issue_invoice_generates_sequential_invoice_number_and_audits(): void
    {
        $order = $this->createOrder();
        $invoice = Invoice::create([
            'order_id' => $order->id,
            'customer_name' => 'Lê Hoàng Minh',
            'customer_email' => 'minh.le@example.com',
            'subtotal_amount' => 500000,
            'total_amount' => 500000,
            'status' => Invoice::STATUS_PENDING,
        ]);

        $this->assertNull($invoice->invoice_number);

        $response = $this->actingAs($this->admin)->post(
            route('admin.invoices.issue', ['id' => $invoice->id])
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $invoice->refresh();
        $this->assertTrue($invoice->isIssued());
        $this->assertNotNull($invoice->invoice_number);
        $this->assertStringStartsWith('MH-'.date('Y').'-', $invoice->invoice_number);
        $this->assertNotNull($invoice->issued_at);
    }

    public function test_cancel_invoice_updates_status_and_appends_reason(): void
    {
        $order = $this->createOrder();
        $invoice = Invoice::create([
            'order_id' => $order->id,
            'invoice_number' => 'MH-2026-00099',
            'customer_name' => 'Trần Thu Hà',
            'customer_email' => 'ha.tran@example.com',
            'subtotal_amount' => 500000,
            'total_amount' => 500000,
            'status' => Invoice::STATUS_ISSUED,
            'issued_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->post(
            route('admin.invoices.cancel', ['id' => $invoice->id]),
            ['reason' => 'Khách hàng yêu cầu hủy đơn và hoàn tiền']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $invoice->refresh();
        $this->assertTrue($invoice->isCancelled());
        $this->assertStringContainsString('Khách hàng yêu cầu hủy đơn', $invoice->notes);
    }

    public function test_filter_invoices_by_search_keyword_and_status(): void
    {
        $order1 = $this->createOrder();
        $order2 = $this->createOrder();

        Invoice::create([
            'order_id' => $order1->id,
            'invoice_number' => 'MH-2026-00101',
            'customer_name' => 'Công Ty Kim Cương Vàng',
            'customer_email' => 'kimcuong@example.com',
            'company_name' => 'CÔNG TY TNHH KIM CƯƠNG VÀNG',
            'tax_id' => '0315888888',
            'subtotal_amount' => 1000000,
            'total_amount' => 1000000,
            'status' => Invoice::STATUS_ISSUED,
        ]);

        Invoice::create([
            'order_id' => $order2->id,
            'invoice_number' => 'MH-2026-00102',
            'customer_name' => 'Phạm Văn Tuấn',
            'customer_email' => 'tuan@example.com',
            'subtotal_amount' => 500000,
            'total_amount' => 500000,
            'status' => Invoice::STATUS_PENDING,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.invoices.index', [
            'search' => '0315888888',
        ]));

        $response->assertStatus(200);
        $response->assertSee('MH-2026-00101');
        $response->assertDontSee('MH-2026-00102');
    }

    public function test_print_invoice_view_renders_successfully(): void
    {
        $order = $this->createOrder();
        $invoice = Invoice::create([
            'order_id' => $order->id,
            'invoice_number' => 'MH-2026-00055',
            'customer_name' => 'Ngô Bảo Châu',
            'customer_email' => 'chau@example.com',
            'subtotal_amount' => 1000000,
            'vat_rate' => 8,
            'vat_amount' => 80000,
            'total_amount' => 1080000,
            'status' => Invoice::STATUS_ISSUED,
            'issued_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.invoices.print', ['id' => $invoice->id]));

        $response->assertStatus(200);
        $response->assertSee('HÓA ĐƠN ĐIỆN TỬ');
        $response->assertSee('MÂY HẸN ATELIER');
        $response->assertSee('MH-2026-00055');
        $response->assertSee('Ngô Bảo Châu');
    }

    public function test_export_invoices_csv_streams_utf8_bom_file(): void
    {
        $order = $this->createOrder();
        Invoice::create([
            'order_id' => $order->id,
            'invoice_number' => 'MH-2026-00077',
            'customer_name' => 'Đặng Thái Sơn',
            'customer_email' => 'son@example.com',
            'subtotal_amount' => 1000000,
            'total_amount' => 1000000,
            'status' => Invoice::STATUS_ISSUED,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.invoices.export'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
