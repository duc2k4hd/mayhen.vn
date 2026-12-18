<?php

declare(strict_types=1);

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES_IN_REVERSE_ORDER = [
        'partner_shop_audit_logs',
        'partner_shop_order_items',
        'partner_shop_orders',
        'partner_shop_products',
        'partner_shop_categories',
        'partner_shop_periods',
        'partner_shop_payments',
        'partner_shop_entitlement_markers',
        'partner_shops',
    ];

    public function up(): void
    {
        SafeMigrationHelper::dropEmptyHalfCreatedTables(self::TABLES_IN_REVERSE_ORDER);

        // 1. Gian hàng đối tác
        if (SafeMigrationHelper::shouldCreateTable('partner_shops')) {
            Schema::create('partner_shops', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users');
                $table->string('name', 160);
                $table->string('slug', 120)->unique();
                $table->text('description')->nullable();
                $table->string('logo_url', 500)->nullable();

                // Thông tin công khai hiển thị trên gian hàng
                $table->string('public_phone', 30)->nullable();
                $table->string('public_email', 160)->nullable();
                $table->string('public_address', 300)->nullable();

                // Thông tin riêng phục vụ xử lý đơn & giao hàng (không công khai)
                $table->string('shipping_contact_name', 160)->nullable();
                $table->string('shipping_phone', 30)->nullable();
                $table->string('shipping_address', 400)->nullable();

                // Trạng thái độc lập với kỳ thanh toán
                $table->boolean('is_visible')->default(true);
                $table->boolean('is_locked')->default(false);
                $table->string('locked_reason', 500)->nullable();
                $table->timestamp('locked_at')->nullable();
                SafeMigrationHelper::foreignColumn($table, 'locked_by', 'users')->nullable();

                // Mốc thời hạn (lưu UTC, tính lịch theo Asia/Ho_Chi_Minh)
                $table->timestamp('first_registered_at')->nullable();
                $table->timestamp('trial_granted_at')->nullable();
                $table->timestamp('trial_ends_at')->nullable();
                $table->timestamp('current_period_starts_at')->nullable();
                $table->timestamp('current_period_ends_at')->nullable();

                // Tránh tạo trùng gian hàng đang hoạt động cho cùng 1 tài khoản (khi chưa soft delete)
                $table->string('active_owner_guard', 64)->nullable()->unique();

                $table->timestamps();
                $table->softDeletes();

                $table->index(['user_id', 'deleted_at']);
                $table->index(['is_visible', 'is_locked', 'current_period_ends_at'], 'pshop_public_period_idx');
                $table->index(['is_visible', 'is_locked', 'trial_ends_at'], 'pshop_public_trial_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'locked_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 2. Dấu mốc hưởng 7 ngày đầu bền vững theo đối tác (dù xóa gian hàng tạo lại cũng không cấp lại 7 ngày)
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_entitlement_markers')) {
            Schema::create('partner_shop_entitlement_markers', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->unique();
                SafeMigrationHelper::foreignColumn($table, 'first_shop_id', 'partner_shops')->nullable();
                $table->timestamp('first_registered_at');
                $table->timestamp('trial_granted_at');
                $table->timestamp('trial_ends_at');
                $table->timestamps();

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'first_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 3. Giao dịch thanh toán phí gian hàng (299.000 VND/tháng)
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_payments')) {
            Schema::create('partner_shop_payments', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->string('request_code', 40)->unique();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users');
                $table->unsignedInteger('amount_vnd')->default(299000);
                $table->unsignedInteger('received_amount_vnd')->nullable();
                $table->string('currency', 10)->default('VND');
                $table->string('payment_method', 40)->default('bank_transfer');
                $table->string('gateway_name', 40)->nullable();
                $table->string('provider_transaction_id', 120)->nullable()->unique();
                $table->string('status', 30)->default('pending'); // pending, paid, failed, cancelled, amount_mismatch
                $table->boolean('early_renewal_confirmed')->default(false);
                $table->timestamp('previous_ends_at')->nullable();
                $table->timestamp('expected_starts_at')->nullable();
                $table->timestamp('expected_ends_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                SafeMigrationHelper::foreignColumn($table, 'confirmed_by', 'users')->nullable();
                $table->string('admin_note', 500)->nullable();
                $table->json('raw_payload')->nullable();
                $table->timestamps();

                $table->index(['partner_shop_id', 'status']);
                $table->index(['status', 'created_at']);

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'confirmed_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 4. Lịch sử các kỳ bán hàng (mỗi giao dịch thành công chỉ tạo đúng 1 kỳ nhờ UNIQUE payment_id)
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_periods')) {
            Schema::create('partner_shop_periods', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                $table->string('source', 30); // trial, payment, manual_admin
                $table->timestamp('starts_at');
                $table->timestamp('ends_at');
                SafeMigrationHelper::foreignColumn($table, 'payment_id', 'partner_shop_payments')->nullable()->unique();
                $table->json('meta_json')->nullable();
                $table->timestamps();

                $table->index(['partner_shop_id', 'starts_at', 'ends_at'], 'pshop_period_range_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'payment_id', 'parent' => 'partner_shop_payments', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 5. Danh mục riêng của gian hàng
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_categories')) {
            Schema::create('partner_shop_categories', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                $table->string('name', 120);
                $table->string('slug', 120);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['partner_shop_id', 'slug']);
                $table->index(['partner_shop_id', 'is_active', 'sort_order'], 'pshop_cat_active_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ]);
            });
        }

        // 6. Sản phẩm của gian hàng (có thể liên kết tùy chọn tới sản phẩm chung shop_products)
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_products')) {
            Schema::create('partner_shop_products', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                SafeMigrationHelper::foreignColumn($table, 'category_id', 'partner_shop_categories')->nullable();
                SafeMigrationHelper::foreignColumn($table, 'shared_product_id', 'shop_products')->nullable();
                $table->string('name', 220);
                $table->string('slug', 160);
                $table->string('sku', 80)->nullable();
                $table->unsignedBigInteger('price_vnd');
                $table->unsignedBigInteger('original_price_vnd')->nullable();
                $table->unsignedInteger('stock_quantity')->default(0);
                $table->string('thumbnail_url', 500)->nullable();
                $table->json('gallery_json')->nullable();
                $table->string('short_description', 500)->nullable();
                $table->text('description')->nullable();
                $table->json('variants_json')->nullable(); // [{sku, label, price_vnd, stock_quantity}]
                $table->string('status', 20)->default('active'); // active, draft, hidden, locked
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['partner_shop_id', 'slug']);
                $table->index(['partner_shop_id', 'status', 'sort_order'], 'pshop_prod_status_idx');
                $table->index(['shared_product_id', 'status'], 'pshop_prod_shared_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'category_id', 'parent' => 'partner_shop_categories', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                    ['column' => 'shared_product_id', 'parent' => 'shop_products', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 7. Đơn hàng đặt mua từ gian hàng đối tác (tách riêng theo từng gian hàng)
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_orders')) {
            Schema::create('partner_shop_orders', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->string('order_code', 40)->unique();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                SafeMigrationHelper::foreignColumn($table, 'buyer_user_id', 'users')->nullable();
                $table->string('shop_name_snapshot', 160);
                $table->string('buyer_name', 160);
                $table->string('buyer_phone', 30);
                $table->string('buyer_email', 160)->nullable();
                $table->string('shipping_address', 400);
                $table->string('buyer_note', 500)->nullable();
                $table->unsignedBigInteger('subtotal_vnd');
                $table->unsignedBigInteger('shipping_fee_vnd')->default(0);
                $table->unsignedBigInteger('total_vnd');
                $table->string('status', 30)->default('pending'); // pending, confirmed, shipping, completed, cancelled, refunded
                $table->string('payment_method', 30)->default('cod'); // cod, bank_transfer
                $table->string('payment_status', 30)->default('unpaid'); // unpaid, paid, refunded
                $table->string('seller_note', 500)->nullable();
                $table->timestamps();

                $table->index(['partner_shop_id', 'status', 'created_at'], 'pshop_ord_shop_idx');
                $table->index(['buyer_user_id', 'created_at'], 'pshop_ord_buyer_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'buyer_user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 8. Chi tiết dòng sản phẩm trong đơn hàng (lưu snapshot để tra cứu đơn cũ kể cả khi sản phẩm đổi/xóa)
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_order_items')) {
            Schema::create('partner_shop_order_items', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_order_id', 'partner_shop_orders');
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_product_id', 'partner_shop_products')->nullable();
                $table->string('product_name_snapshot', 220);
                $table->string('sku_snapshot', 80)->nullable();
                $table->string('variant_label_snapshot', 120)->nullable();
                $table->string('thumbnail_snapshot', 500)->nullable();
                $table->unsignedBigInteger('unit_price_vnd');
                $table->unsignedInteger('quantity');
                $table->unsignedBigInteger('line_total_vnd');
                $table->timestamps();

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_order_id', 'parent' => 'partner_shop_orders', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'partner_shop_product_id', 'parent' => 'partner_shop_products', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 9. Lịch sử kiểm toán thay đổi quyền bán, khóa/mở khóa, xác nhận tiền thủ công
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_audit_logs')) {
            Schema::create('partner_shop_audit_logs', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                SafeMigrationHelper::foreignColumn($table, 'actor_user_id', 'users')->nullable();
                $table->string('action', 60);
                $table->string('reason', 500)->nullable();
                $table->json('before_json')->nullable();
                $table->json('after_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['partner_shop_id', 'created_at'], 'pshop_audit_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'actor_user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // Gắn Foreign Key an toàn trên MySQL/MariaDB
        SafeMigrationHelper::attachMySqlForeignKeys('partner_shops', [
            ['column' => 'user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ['column' => 'locked_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
        ]);
        SafeMigrationHelper::attachMySqlForeignKeys('partner_shop_entitlement_markers', [
            ['column' => 'user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ['column' => 'first_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'set null'],
        ]);
        SafeMigrationHelper::attachMySqlForeignKeys('partner_shop_payments', [
            ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ['column' => 'user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ['column' => 'confirmed_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
        ]);
        SafeMigrationHelper::attachMySqlForeignKeys('partner_shop_periods', [
            ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ['column' => 'payment_id', 'parent' => 'partner_shop_payments', 'parentColumn' => 'id', 'onDelete' => 'set null'],
        ]);
        SafeMigrationHelper::attachMySqlForeignKeys('partner_shop_categories', [
            ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
        ]);
        SafeMigrationHelper::attachMySqlForeignKeys('partner_shop_products', [
            ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ['column' => 'category_id', 'parent' => 'partner_shop_categories', 'parentColumn' => 'id', 'onDelete' => 'set null'],
            ['column' => 'shared_product_id', 'parent' => 'shop_products', 'parentColumn' => 'id', 'onDelete' => 'set null'],
        ]);
        SafeMigrationHelper::attachMySqlForeignKeys('partner_shop_orders', [
            ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ['column' => 'buyer_user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
        ]);
        SafeMigrationHelper::attachMySqlForeignKeys('partner_shop_order_items', [
            ['column' => 'partner_shop_order_id', 'parent' => 'partner_shop_orders', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ['column' => 'partner_shop_product_id', 'parent' => 'partner_shop_products', 'parentColumn' => 'id', 'onDelete' => 'set null'],
        ]);
        SafeMigrationHelper::attachMySqlForeignKeys('partner_shop_audit_logs', [
            ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ['column' => 'actor_user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
        ]);
    }

    public function down(): void
    {
        foreach (self::TABLES_IN_REVERSE_ORDER as $tableName) {
            Schema::dropIfExists($tableName);
        }
    }
};
