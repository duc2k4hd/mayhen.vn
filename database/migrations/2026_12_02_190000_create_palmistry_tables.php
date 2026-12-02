<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('palmistry_sources')) {
            Schema::create('palmistry_sources', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('source_key', 64)->unique();
                $table->string('title', 255);
                $table->string('author', 180);
                $table->string('edition', 180)->nullable();
                $table->string('reference', 255)->nullable();
                $table->string('url', 500)->nullable();
                $table->string('method_family', 80)->default('classical_mixed');
                $table->string('license', 120)->default('Public Domain');
                $table->string('review_status', 32)->default('APPROVED');
                $table->text('limitations')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_rules')) {
            Schema::create('palmistry_rules', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('rule_key', 64)->unique();
                $table->string('method_version', 40)->default('PALM_METHOD_V1');
                $table->string('feature_type', 48)->index();
                $table->json('condition_json');
                $table->text('traditional_interpretation');
                $table->text('modern_reflection')->nullable();
                $table->text('contraindications')->nullable();
                $table->text('limitations')->nullable();
                $table->foreignId('source_id')->nullable()->constrained('palmistry_sources')->nullOnDelete();
                $table->string('version', 24)->default('1.0');
                $table->string('status', 24)->default('ACTIVE')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_model_configs')) {
            Schema::create('palmistry_model_configs', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('role', 32)->index(); // vision | interpretation
                $table->string('provider', 40)->default('ninerouter');
                $table->string('model_alias', 140);
                $table->json('config_json')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->string('status', 24)->default('ACTIVE')->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_prompt_versions')) {
            Schema::create('palmistry_prompt_versions', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('prompt_key', 64)->index();
                $table->longText('content');
                $table->string('schema_version', 24)->default('1.0');
                $table->unsignedInteger('version')->default(1);
                $table->string('status', 24)->default('ACTIVE')->index(); // DRAFT | TESTING | APPROVED | ACTIVE | ARCHIVED
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('approved_by')->nullable()->index();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->unique(['prompt_key', 'version']);
            });
        }

        if (! Schema::hasTable('palmistry_settings')) {
            Schema::create('palmistry_settings', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('setting_key', 80)->unique();
                $table->text('setting_value')->nullable();
                $table->string('value_type', 24)->default('string'); // string | integer | boolean | float | json
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_requests')) {
            Schema::create('palmistry_requests', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->uuid('uuid')->unique();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('subscription_id')->nullable()->index();
                $table->string('plan_snapshot', 32)->default('premium');
                $table->string('status', 32)->default('CREATED')->index();
                $table->string('current_stage', 32)->default('INIT');
                $table->string('message_key', 64)->nullable();
                $table->json('config_snapshot_json')->nullable();
                $table->string('idempotency_key', 120)->nullable();
                $table->unsignedBigInteger('reused_from_request_id')->nullable();
                $table->string('error_code', 64)->nullable()->index();
                $table->string('trace_id', 64)->nullable()->index();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'idempotency_key']);
                $table->index(['user_id', 'status']);
                $table->index(['user_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('palmistry_images')) {
            Schema::create('palmistry_images', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('request_id')->unique()->constrained('palmistry_requests')->cascadeOnDelete();
                $table->string('storage_disk', 40)->default('palmistry_private');
                $table->string('quarantine_path', 255)->nullable();
                $table->string('sanitized_path', 255)->nullable();
                $table->string('storage_path', 255)->nullable();
                $table->string('thumbnail_path', 255)->nullable();
                $table->string('mime_type', 64)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->unsignedInteger('width')->default(0);
                $table->unsignedInteger('height')->default(0);
                $table->string('sha256', 64)->nullable()->index();
                $table->string('canonical_pixel_hash', 64)->nullable()->index();
                $table->string('perceptual_hash', 32)->nullable()->index();
                $table->string('normalization_version', 24)->default('NORM_V1');
                $table->timestamp('retention_until')->nullable()->index();
                $table->string('moderation_status', 32)->default('QUARANTINE')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_quality_checks')) {
            Schema::create('palmistry_quality_checks', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('request_id')->constrained('palmistry_requests')->cascadeOnDelete();
                $table->string('detector_version', 32)->default('CV_GD_V1');
                $table->json('blur_metrics')->nullable();
                $table->json('exposure_metrics')->nullable();
                $table->json('palm_roi_metrics')->nullable();
                $table->string('result', 24)->index(); // PASS | REJECT
                $table->json('reason_codes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_vision_results')) {
            Schema::create('palmistry_vision_results', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('request_id')->constrained('palmistry_requests')->cascadeOnDelete();
                $table->foreignId('model_config_id')->nullable()->constrained('palmistry_model_configs')->nullOnDelete();
                $table->string('prompt_version', 48);
                $table->string('schema_version', 24)->default('1.0');
                $table->string('decision', 24)->index(); // PASS | REJECT | UNCERTAIN
                $table->json('validated_output')->nullable();
                $table->string('validation_status', 32)->index(); // VALID | INVALID_SCHEMA | CONTRADICTION | REJECTED
                $table->json('validation_errors')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_canonical_data')) {
            Schema::create('palmistry_canonical_data', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('request_id')->unique()->constrained('palmistry_requests')->cascadeOnDelete();
                $table->unsignedInteger('version')->default(1);
                $table->json('data_json');
                $table->string('data_hash', 64)->index();
                $table->timestamp('locked_at');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_features')) {
            Schema::create('palmistry_features', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('canonical_data_id')->constrained('palmistry_canonical_data')->cascadeOnDelete();
                $table->string('feature_key', 24);
                $table->string('feature_type', 48)->index();
                $table->string('visibility', 24);
                $table->json('attributes_json')->nullable();
                $table->json('geometry_json')->nullable();
                $table->string('verification_status', 32)->default('ACCEPTED');
                $table->timestamps();

                $table->unique(['canonical_data_id', 'feature_key']);
            });
        }

        if (! Schema::hasTable('palmistry_reports')) {
            Schema::create('palmistry_reports', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('request_id')->constrained('palmistry_requests')->cascadeOnDelete();
                $table->foreignId('canonical_data_id')->constrained('palmistry_canonical_data')->cascadeOnDelete();
                $table->unsignedInteger('version')->default(1);
                $table->json('report_json');
                $table->json('display_json');
                $table->json('overlay_json')->nullable();
                $table->json('mesh_config_json')->nullable();
                $table->string('report_hash', 64)->index();
                $table->string('validation_status', 32)->default('APPROVED')->index();
                $table->timestamp('completed_at');
                $table->timestamps();

                $table->unique(['request_id', 'version']);
            });
        }

        if (! Schema::hasTable('palmistry_report_assets')) {
            Schema::create('palmistry_report_assets', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('report_id')->constrained('palmistry_reports')->cascadeOnDelete();
                $table->string('asset_type', 32); // overlay | geometry | mesh_config | export_json
                $table->string('storage_path', 255);
                $table->unsignedInteger('version')->default(1);
                $table->string('checksum', 64)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_quota_reservations')) {
            Schema::create('palmistry_quota_reservations', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('request_id')->unique()->constrained('palmistry_requests')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('subscription_id')->nullable();
                $table->string('period_key', 64)->index();
                $table->string('reservation_status', 24)->default('RESERVED')->index(); // RESERVED | CONSUMED | RELEASED
                $table->timestamp('reserved_at');
                $table->timestamp('consumed_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'period_key', 'reservation_status'], 'idx_palm_quota_user_period_status');
            });
        }

        if (! Schema::hasTable('palmistry_usage_ledger')) {
            Schema::create('palmistry_usage_ledger', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('subscription_id')->nullable();
                $table->foreignId('request_id')->nullable()->constrained('palmistry_requests')->nullOnDelete();
                $table->string('event_type', 32)->index(); // RESERVED | CONSUMED | RELEASED | REUSED_SNAPSHOT
                $table->integer('quantity')->default(1);
                $table->timestamp('occurred_at')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_attempt_logs')) {
            Schema::create('palmistry_attempt_logs', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->foreignId('request_id')->nullable()->constrained('palmistry_requests')->nullOnDelete();
                $table->string('attempt_type', 32)->index(); // UPLOAD | QUALITY | VISION | INTERPRETATION | RETRY
                $table->string('result', 24)->index(); // PASS | REJECT | FAILED
                $table->string('reason_code', 64)->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_ai_logs')) {
            Schema::create('palmistry_ai_logs', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('request_id')->nullable()->constrained('palmistry_requests')->nullOnDelete();
                $table->string('stage', 32)->index(); // VISION | INTERPRETATION | ADMIN_TEST
                $table->string('model_alias', 140);
                $table->string('resolved_model_version', 140)->nullable();
                $table->string('prompt_version', 64)->nullable();
                $table->string('provider_request_id', 128)->nullable();
                $table->string('status', 32)->index();
                $table->string('finish_reason', 40)->nullable();
                $table->unsignedInteger('input_tokens')->default(0);
                $table->unsignedInteger('output_tokens')->default(0);
                $table->unsignedInteger('latency_ms')->default(0);
                $table->decimal('estimated_cost', 10, 6)->default(0);
                $table->string('error_code', 64)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_abuse_flags')) {
            Schema::create('palmistry_abuse_flags', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('request_id')->nullable()->constrained('palmistry_requests')->nullOnDelete();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('category', 48)->index();
                $table->string('severity', 24)->default('MEDIUM')->index(); // LOW | MEDIUM | HIGH | CRITICAL
                $table->json('details_json')->nullable();
                $table->string('review_status', 24)->default('OPEN')->index(); // OPEN | REVIEWED | DISMISSED | ACTIONED
                $table->unsignedBigInteger('reviewed_by')->nullable()->index();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('palmistry_audit_logs')) {
            Schema::create('palmistry_audit_logs', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('actor_id')->nullable()->index();
                $table->string('action', 80)->index();
                $table->string('target_type', 80)->nullable();
                $table->string('target_id', 80)->nullable();
                $table->json('changed_fields')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('palmistry_audit_logs');
        Schema::dropIfExists('palmistry_abuse_flags');
        Schema::dropIfExists('palmistry_ai_logs');
        Schema::dropIfExists('palmistry_attempt_logs');
        Schema::dropIfExists('palmistry_usage_ledger');
        Schema::dropIfExists('palmistry_quota_reservations');
        Schema::dropIfExists('palmistry_report_assets');
        Schema::dropIfExists('palmistry_reports');
        Schema::dropIfExists('palmistry_features');
        Schema::dropIfExists('palmistry_canonical_data');
        Schema::dropIfExists('palmistry_vision_results');
        Schema::dropIfExists('palmistry_quality_checks');
        Schema::dropIfExists('palmistry_images');
        Schema::dropIfExists('palmistry_requests');
        Schema::dropIfExists('palmistry_settings');
        Schema::dropIfExists('palmistry_prompt_versions');
        Schema::dropIfExists('palmistry_model_configs');
        Schema::dropIfExists('palmistry_rules');
        Schema::dropIfExists('palmistry_sources');
    }
};
