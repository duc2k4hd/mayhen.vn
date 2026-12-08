<?php

declare(strict_types=1);

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SafeMigrationHelper::dropEmptyHalfCreatedTables([
            'shop_outbound_clicks',
            'shop_products',
            'shop_categories',
        ]);

        if (SafeMigrationHelper::shouldCreateTable('shop_categories')) {
            Schema::create('shop_categories', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->string('name', 150);
                $table->string('slug', 160)->unique();
                $table->string('icon_url', 255)->nullable();
                $table->string('short_description', 350)->nullable();
                $table->text('seo_intro_html')->nullable();
                $table->string('meta_title', 180)->nullable();
                $table->string('meta_description', 320)->nullable();
                $table->string('meta_keywords', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (SafeMigrationHelper::shouldCreateTable('shop_products')) {
            $productForeignKeys = [
                ['column' => 'category_id', 'parent' => 'shop_categories', 'onDelete' => 'cascade'],
            ];

            Schema::create('shop_products', function (Blueprint $table) use ($productForeignKeys): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'category_id', 'shop_categories')->index();
                $table->string('public_code', 20)->unique();
                $table->string('name', 220);
                $table->string('slug', 190)->unique();
                $table->string('sku', 60)->nullable()->index();

                // Giá & khuyến mãi (100% số nguyên VND)
                $table->unsignedBigInteger('price_vnd')->default(0)->index();
                $table->unsignedBigInteger('original_price_vnd')->nullable();
                $table->unsignedTinyInteger('discount_percent')->default(0)->index();
                $table->string('voucher_code', 80)->nullable();
                $table->string('voucher_note', 220)->nullable();

                // Link Affiliate bí mật — chỉ đọc ở Server khi POST /shop/di/{publicCode}
                $table->text('affiliate_url');
                $table->string('platform_label', 80)->default('Gian Hàng Chính Hãng');
                $table->string('sold_display', 60)->nullable();

                // Hình ảnh WebP cục bộ 100% trên mayhen.vn
                $table->string('thumbnail_url', 255)->nullable();
                $table->string('cover_image_url', 255)->nullable();
                $table->string('image_alt', 220)->nullable();
                $table->json('gallery_json')->nullable();

                // Nội dung biên tập giá trị cưới hỏi (chống Thin Affiliate)
                $table->string('short_summary', 400)->nullable();
                $table->json('highlights_json')->nullable();
                $table->json('specs_json')->nullable();
                $table->string('wedding_stage_tag', 80)->nullable()->index();
                $table->unsignedSmallInteger('recommended_days_before')->nullable();
                $table->string('wedding_tip_note', 360)->nullable();
                $table->longText('content_html')->nullable();
                $table->decimal('editorial_rating', 2, 1)->nullable();
                $table->text('editorial_review_note')->nullable();

                // SEO & vận hành
                $table->string('meta_title', 180)->nullable();
                $table->string('meta_description', 320)->nullable();
                $table->string('meta_keywords', 255)->nullable();
                $table->string('canonical_override', 255)->nullable();
                $table->boolean('is_featured')->default(false)->index();
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('in_stock')->default(true);
                $table->unsignedInteger('sort_order')->default(0)->index();
                $table->unsignedBigInteger('view_count')->default(0);
                $table->unsignedBigInteger('click_count')->default(0)->index();
                $table->json('related_product_ids_json')->nullable();
                $table->timestamps();

                $table->index(['is_active', 'sort_order'], 'shop_products_active_sort_idx');
                $table->index(['category_id', 'is_active'], 'shop_products_cat_active_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $productForeignKeys);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('shop_products', $productForeignKeys);
        }

        if (SafeMigrationHelper::shouldCreateTable('shop_outbound_clicks')) {
            $clickForeignKeys = [
                ['column' => 'product_id', 'parent' => 'shop_products', 'onDelete' => 'cascade'],
            ];

            Schema::create('shop_outbound_clicks', function (Blueprint $table) use ($clickForeignKeys): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'product_id', 'shop_products')->index();
                $table->string('placement', 40)->default('grid_card')->index();
                $table->string('device_type', 20)->default('mobile')->index();
                $table->string('referer_path', 255)->nullable();
                $table->string('ip_hash', 64)->nullable()->index();
                $table->timestamp('clicked_at')->useCurrent()->index();

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $clickForeignKeys);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('shop_outbound_clicks', $clickForeignKeys);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_outbound_clicks');
        Schema::dropIfExists('shop_products');
        Schema::dropIfExists('shop_categories');
    }
};
