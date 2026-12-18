<?php

declare(strict_types=1);

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NEW_TABLES_REVERSE = [
        'partner_shop_support_tickets',
        'partner_shop_notifications',
        'partner_shop_customer_notes',
        'partner_shop_reviews',
        'partner_shop_promotions',
        'partner_shop_inventory_logs',
        'partner_shop_staff',
    ];

    public function up(): void
    {
        SafeMigrationHelper::dropEmptyHalfCreatedTables(self::NEW_TABLES_REVERSE);

        // 1. Mở rộng bảng partner_shops
        Schema::table('partner_shops', function (Blueprint $table): void {
            if (! Schema::hasColumn('partner_shops', 'cover_url')) {
                $table->string('cover_url', 500)->nullable()->after('logo_url');
            }
            if (! Schema::hasColumn('partner_shops', 'working_hours')) {
                $table->string('working_hours', 255)->nullable()->after('shipping_address');
            }
            if (! Schema::hasColumn('partner_shops', 'sales_policy')) {
                $table->text('sales_policy')->nullable()->after('working_hours');
            }
            if (! Schema::hasColumn('partner_shops', 'warranty_policy')) {
                $table->text('warranty_policy')->nullable()->after('sales_policy');
            }
            if (! Schema::hasColumn('partner_shops', 'return_policy')) {
                $table->text('return_policy')->nullable()->after('warranty_policy');
            }
            if (! Schema::hasColumn('partner_shops', 'social_links_json')) {
                $table->json('social_links_json')->nullable()->after('return_policy');
            }
            if (! Schema::hasColumn('partner_shops', 'moderation_status')) {
                $table->string('moderation_status', 30)->default('approved')->after('is_locked');
            }
            if (! Schema::hasColumn('partner_shops', 'moderation_note')) {
                $table->string('moderation_note', 500)->nullable()->after('moderation_status');
            }
            if (! Schema::hasColumn('partner_shops', 'view_count')) {
                $table->unsignedBigInteger('view_count')->default(0)->after('moderation_note');
            }
        });

        // 2. Mở rộng bảng partner_shop_categories (danh mục cha-con, mô tả, ảnh)
        Schema::table('partner_shop_categories', function (Blueprint $table): void {
            if (! Schema::hasColumn('partner_shop_categories', 'parent_id')) {
                SafeMigrationHelper::foreignColumn($table, 'parent_id', 'partner_shop_categories')->nullable()->after('partner_shop_id');
            }
            if (! Schema::hasColumn('partner_shop_categories', 'description')) {
                $table->text('description')->nullable()->after('slug');
            }
            if (! Schema::hasColumn('partner_shop_categories', 'image_url')) {
                $table->string('image_url', 500)->nullable()->after('description');
            }
        });

        // 3. Mở rộng bảng partner_shop_products (bản nháp, thông số kỹ thuật, ngưỡng cảnh báo tồn, lượt xem)
        Schema::table('partner_shop_products', function (Blueprint $table): void {
            if (! Schema::hasColumn('partner_shop_products', 'attributes_json')) {
                $table->json('attributes_json')->nullable();
            }
            if (! Schema::hasColumn('partner_shop_products', 'is_draft')) {
                $table->boolean('is_draft')->default(false);
            }
            if (! Schema::hasColumn('partner_shop_products', 'low_stock_threshold')) {
                $table->unsignedInteger('low_stock_threshold')->default(5);
            }
            if (! Schema::hasColumn('partner_shop_products', 'view_count')) {
                $table->unsignedBigInteger('view_count')->default(0);
            }
        });

        // 4. Mở rộng bảng partner_shop_orders (vận chuyển, ghi chú nội bộ, lịch sử trạng thái, đổi trả, khuyến mãi)
        Schema::table('partner_shop_orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('partner_shop_orders', 'discount_vnd')) {
                $table->unsignedInteger('discount_vnd')->default(0);
            }
            if (! Schema::hasColumn('partner_shop_orders', 'coupon_code')) {
                $table->string('coupon_code', 40)->nullable();
            }
            if (! Schema::hasColumn('partner_shop_orders', 'shipping_carrier')) {
                $table->string('shipping_carrier', 100)->nullable();
            }
            if (! Schema::hasColumn('partner_shop_orders', 'tracking_code')) {
                $table->string('tracking_code', 100)->nullable();
            }
            if (! Schema::hasColumn('partner_shop_orders', 'internal_note')) {
                $table->text('internal_note')->nullable();
            }
            if (! Schema::hasColumn('partner_shop_orders', 'status_history_json')) {
                $table->json('status_history_json')->nullable();
            }
            if (! Schema::hasColumn('partner_shop_orders', 'cancel_reason')) {
                $table->string('cancel_reason', 500)->nullable();
            }
            if (! Schema::hasColumn('partner_shop_orders', 'return_status')) {
                $table->string('return_status', 30)->nullable();
            }
            if (! Schema::hasColumn('partner_shop_orders', 'return_reason')) {
                $table->string('return_reason', 500)->nullable();
            }
        });

        // 5. Mở rộng bảng partner_shop_audit_logs (đầy đủ trường kiểm toán Mục 15)
        Schema::table('partner_shop_audit_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('partner_shop_audit_logs', 'actor_role')) {
                $table->string('actor_role', 40)->nullable();
            }
            if (! Schema::hasColumn('partner_shop_audit_logs', 'resource_type')) {
                $table->string('resource_type', 60)->nullable();
            }
            if (! Schema::hasColumn('partner_shop_audit_logs', 'resource_id')) {
                $table->unsignedBigInteger('resource_id')->nullable();
            }
            if (! Schema::hasColumn('partner_shop_audit_logs', 'result')) {
                $table->string('result', 20)->default('success');
            }
            if (! Schema::hasColumn('partner_shop_audit_logs', 'ip_address')) {
                $table->string('ip_address', 45)->nullable();
            }
            if (! Schema::hasColumn('partner_shop_audit_logs', 'user_agent')) {
                $table->string('user_agent', 255)->nullable();
            }
            if (! Schema::hasColumn('partner_shop_audit_logs', 'request_id')) {
                $table->string('request_id', 64)->nullable();
            }
        });

        // 6. Nhân viên gian hàng (Partner Staff)
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_staff')) {
            Schema::create('partner_shop_staff', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users');
                $table->string('role_key', 40)->default('product_manager');
                $table->json('permissions_json')->nullable();
                $table->string('status', 20)->default('active'); // active, disabled, revoked
                SafeMigrationHelper::foreignColumn($table, 'invited_by', 'users')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamp('last_active_at')->nullable();
                $table->timestamps();

                $table->unique(['partner_shop_id', 'user_id'], 'pshop_staff_shop_user_uq');
                $table->index(['user_id', 'status'], 'pshop_staff_user_status_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'invited_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 7. Lịch sử tồn kho và thay đổi giá
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_inventory_logs')) {
            Schema::create('partner_shop_inventory_logs', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                SafeMigrationHelper::foreignColumn($table, 'product_id', 'partner_shop_products');
                $table->string('variant_label', 120)->nullable();
                SafeMigrationHelper::foreignColumn($table, 'actor_user_id', 'users')->nullable();
                $table->string('change_type', 30); // import, export, adjustment, order_deduct, order_restore, price_change
                $table->integer('quantity_before')->default(0);
                $table->integer('quantity_after')->default(0);
                $table->integer('quantity_delta')->default(0);
                $table->unsignedInteger('price_before_vnd')->nullable();
                $table->unsignedInteger('price_after_vnd')->nullable();
                $table->string('reason', 400)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['partner_shop_id', 'created_at'], 'pshop_inv_shop_time_idx');
                $table->index(['product_id', 'created_at'], 'pshop_inv_prod_time_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'product_id', 'parent' => 'partner_shop_products', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'actor_user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 8. Chương trình khuyến mãi & mã giảm giá riêng của gian hàng
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_promotions')) {
            Schema::create('partner_shop_promotions', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                $table->string('name', 160);
                $table->string('code', 40);
                $table->string('type', 20)->default('percent'); // percent, fixed
                $table->unsignedInteger('discount_value')->default(0);
                $table->unsignedInteger('max_discount_vnd')->nullable();
                $table->unsignedInteger('min_order_vnd')->default(0);
                $table->unsignedInteger('budget_vnd')->nullable();
                $table->unsignedInteger('used_budget_vnd')->default(0);
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->string('scope', 20)->default('all'); // all, categories, products
                $table->json('scope_ids_json')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['partner_shop_id', 'code'], 'pshop_promo_shop_code_uq');
                $table->index(['partner_shop_id', 'is_active'], 'pshop_promo_shop_active_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ]);
            });
        }

        // 9. Đánh giá sản phẩm thuộc gian hàng
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_reviews')) {
            Schema::create('partner_shop_reviews', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                SafeMigrationHelper::foreignColumn($table, 'product_id', 'partner_shop_products');
                SafeMigrationHelper::foreignColumn($table, 'order_id', 'partner_shop_orders')->nullable();
                SafeMigrationHelper::foreignColumn($table, 'buyer_user_id', 'users')->nullable();
                $table->string('buyer_name', 120);
                $table->unsignedTinyInteger('rating')->default(5);
                $table->text('comment')->nullable();
                $table->text('seller_reply')->nullable();
                $table->timestamp('replied_at')->nullable();
                SafeMigrationHelper::foreignColumn($table, 'replied_by', 'users')->nullable();
                $table->boolean('is_reported')->default(false);
                $table->string('report_reason', 400)->nullable();
                $table->timestamp('reported_at')->nullable();
                $table->string('status', 20)->default('published'); // published, hidden
                $table->timestamps();

                $table->index(['partner_shop_id', 'rating', 'created_at'], 'pshop_reviews_shop_rating_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'product_id', 'parent' => 'partner_shop_products', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'order_id', 'parent' => 'partner_shop_orders', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                    ['column' => 'buyer_user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                    ['column' => 'replied_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 10. Ghi chú chăm sóc khách hàng theo gian hàng
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_customer_notes')) {
            Schema::create('partner_shop_customer_notes', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                $table->string('customer_key', 80);
                SafeMigrationHelper::foreignColumn($table, 'customer_user_id', 'users')->nullable();
                $table->string('customer_name', 160)->nullable();
                $table->string('customer_phone', 30)->nullable();
                $table->text('note')->nullable();
                SafeMigrationHelper::foreignColumn($table, 'updated_by', 'users')->nullable();
                $table->timestamps();

                $table->unique(['partner_shop_id', 'customer_key'], 'pshop_cust_note_uq');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'customer_user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                    ['column' => 'updated_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        // 11. Thông báo trong Partner Center (chống trùng bằng dedupe_key)
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_notifications')) {
            Schema::create('partner_shop_notifications', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                $table->string('type', 40)->default('system'); // billing, order, inventory, review, admin, system
                $table->string('title', 200);
                $table->text('body');
                $table->string('action_url', 400)->nullable();
                $table->string('dedupe_key', 120)->nullable()->unique();
                $table->timestamp('read_at')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['partner_shop_id', 'read_at', 'created_at'], 'pshop_notif_shop_read_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ]);
            });
        }

        // 12. Yêu cầu hỗ trợ & Báo cáo vi phạm
        if (SafeMigrationHelper::shouldCreateTable('partner_shop_support_tickets')) {
            Schema::create('partner_shop_support_tickets', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'partner_shop_id', 'partner_shops');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->nullable();
                $table->string('type', 30)->default('support'); // support, violation_report
                $table->string('subject', 200);
                $table->text('message');
                $table->string('status', 20)->default('open'); // open, in_progress, resolved, closed
                $table->text('admin_reply')->nullable();
                SafeMigrationHelper::foreignColumn($table, 'resolved_by', 'users')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['partner_shop_id', 'status'], 'pshop_tickets_shop_status_idx');
                $table->index(['type', 'status'], 'pshop_tickets_type_status_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                    ['column' => 'user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                    ['column' => 'resolved_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ]);
            });
        }

        $mysqlForeignKeys = [
            'partner_shop_staff' => [
                ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ['column' => 'invited_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
            ],
            'partner_shop_inventory_logs' => [
                ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ['column' => 'product_id', 'parent' => 'partner_shop_products', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ['column' => 'actor_user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
            ],
            'partner_shop_promotions' => [
                ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ],
            'partner_shop_reviews' => [
                ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ['column' => 'product_id', 'parent' => 'partner_shop_products', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ['column' => 'order_id', 'parent' => 'partner_shop_orders', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ['column' => 'buyer_user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ['column' => 'replied_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
            ],
            'partner_shop_customer_notes' => [
                ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ['column' => 'customer_user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ['column' => 'updated_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
            ],
            'partner_shop_notifications' => [
                ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
            ],
            'partner_shop_support_tickets' => [
                ['column' => 'partner_shop_id', 'parent' => 'partner_shops', 'parentColumn' => 'id', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
                ['column' => 'resolved_by', 'parent' => 'users', 'parentColumn' => 'id', 'onDelete' => 'set null'],
            ],
        ];

        foreach ($mysqlForeignKeys as $tableName => $fks) {
            SafeMigrationHelper::attachMySqlForeignKeys($tableName, $fks);
        }
    }

    public function down(): void
    {
        foreach (self::NEW_TABLES_REVERSE as $table) {
            Schema::dropIfExists($table);
        }
    }
};
