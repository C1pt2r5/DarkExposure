<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Complete DarkExposure Database Schema Migration
 * 
 * This migration creates the complete multi-tenant dark web monitoring platform schema.
 * All tables use UUID primary keys, timestampTz for timezone awareness, and JSONB for JSON columns.
 * 
 * Partitioning Strategy:
 * - leaks: Range partition by discovered_at (monthly) when exceeding 10M rows
 * - searches: Range partition by created_at (weekly)
 * - audit_logs: Range partition by created_at (monthly)
 * - alert_logs: Range partition by created_at (monthly)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Enable PostgreSQL extensions
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS "uuid-ossp"');
            DB::statement('CREATE EXTENSION IF NOT EXISTS "pg_trgm"'); // For fuzzy text search
        }

        // =====================================================
        // TABLE: users
        // Purpose: Authentication + authorization for all platform users
        // =====================================================
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 100)->nullable(false);
            $table->string('email', 255)->nullable(false);
            $table->timestampTz('email_verified_at')->nullable();
            $table->string('password', 255)->nullable()->comment('Null for magic link users');
            $table->string('avatar_path', 500)->nullable()->comment('S3 path, null until uploaded');
            $table->text('two_factor_secret')->nullable()->comment('Encrypted TOTP secret');
            $table->timestampTz('two_factor_confirmed_at')->nullable();
            $table->text('two_factor_recovery_codes')->nullable()->comment('Encrypted recovery codes');
            $table->string('locale', 5)->default('en')->comment('ISO 639-1');
            $table->string('timezone', 50)->default('UTC')->comment('IANA timezone');
            $table->timestampTz('last_login_at')->nullable();
            $table->string('last_login_ip_hash', 64)->nullable()->comment('SHA-256 of IP, never store raw IP');
            $table->boolean('is_platform_admin')->default(false)->comment('Superadmin flag');
            $table->string('remember_token', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Unique constraint
            $table->unique('email', 'unq_users_email');
            
            // Indexes
            $table->index('is_platform_admin', 'idx_users_is_platform_admin');
        });

        // =====================================================
        // TABLE: teams
        // Purpose: Multi-tenant organization container
        // =====================================================
        Schema::create('teams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 150)->nullable(false);
            $table->string('company', 200)->nullable()->comment('Null for individual users');
            $table->string('slug', 100)->nullable(false);
            $table->enum('tier', ['free', 'basic', 'pro', 'enterprise'])->default('free')->nullable(false);
            $table->integer('daily_searches_limit')->default(3)->nullable(false);
            $table->integer('monthly_api_calls_limit')->default(0)->nullable(false);
            $table->integer('domain_limit')->default(1)->nullable(false);
            $table->boolean('whitelabel_enabled')->default(false)->nullable(false);
            $table->string('custom_domain', 255)->nullable()->comment('e.g., intel.acmecorp.onion');
            $table->string('custom_logo_path', 500)->nullable()->comment('S3 path');
            $table->string('custom_primary_color', 7)->nullable()->comment('Hex color like #8B00FF');
            $table->jsonb('notification_channels')->default('["email"]')->nullable(false);
            $table->string('telegram_chat_id', 50)->nullable()->comment('Null until Telegram connected');
            $table->text('telegram_bot_token')->nullable()->comment('Encrypted custom bot per enterprise');
            $table->string('slack_webhook_url', 500)->nullable();
            $table->string('custom_webhook_url', 500)->nullable();
            $table->string('webhook_secret', 64)->nullable()->comment('HMAC secret for webhook signatures');
            $table->string('billing_email', 255)->nullable()->comment('Null = use owner email');
            $table->string('stripe_customer_id', 50)->nullable()->comment('Null until Stripe connected');
            $table->timestampTz('trial_ends_at')->nullable()->comment('Null = no trial, +7 days on signup');
            $table->timestampTz('onboarded_at')->nullable()->comment('Null until onboarding complete');
            $table->timestampTz('suspended_at')->nullable()->comment('Null = active');
            $table->string('suspension_reason', 255)->nullable();
            $table->jsonb('settings')->default('{}')->nullable(false);
            $table->timestamps();
            $table->softDeletes();

            // Unique constraints
            $table->unique('slug', 'unq_teams_slug');
            
            // Indexes
            $table->index('tier', 'idx_teams_tier');
            $table->index('stripe_customer_id', 'idx_teams_stripe_customer_id');
            $table->index('trial_ends_at', 'idx_teams_trial_ends_at');
            $table->index('suspended_at', 'idx_teams_suspended_at');
        });

        // =====================================================
        // TABLE: team_user (pivot)
        // Purpose: Many-to-many relationship with role assignment
        // =====================================================
        Schema::create('team_user', function (Blueprint $table) {
            $table->uuid('team_id')->nullable(false);
            $table->uuid('user_id')->nullable(false);
            $table->enum('role', ['owner', 'admin', 'analyst', 'viewer'])->default('viewer')->nullable(false);
            $table->timestampTz('invited_at')->nullable();
            $table->timestampTz('accepted_at')->nullable();
            $table->uuid('invited_by')->nullable();
            $table->timestamps();

            // Composite primary key
            $table->primary(['team_id', 'user_id']);
            
            // Foreign keys
            $table->foreign('team_id', 'fk_team_user_teams')
                ->references('id')->on('teams')
                ->onDelete('cascade');
            $table->foreign('user_id', 'fk_team_user_users')
                ->references('id')->on('users')
                ->onDelete('cascade');
            $table->foreign('invited_by', 'fk_team_user_invited_by')
                ->references('id')->on('users')
                ->onDelete('set null');
            
            // Indexes
            $table->index('role', 'idx_team_user_role');
        });

        // =====================================================
        // TABLE: targets
        // Purpose: Assets/identifiers being monitored
        // =====================================================
        Schema::create('targets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('team_id')->nullable(false);
            $table->enum('type', [
                'domain', 'email', 'email_pattern', 'username', 'keyword',
                'ip_address', 'ip_range', 'bitcoin_address', 'ethereum_address',
                'phone_number', 'brand_name'
            ])->nullable(false);
            $table->string('value', 500)->nullable(false);
            $table->string('normalized_value', 500)->nullable(false)->comment('Lowercase, trimmed for matching');
            $table->string('label', 100)->nullable()->comment('Human-friendly name');
            $table->boolean('is_active')->default(true)->nullable(false);
            $table->boolean('is_compromised')->default(false)->nullable(false);
            $table->timestampTz('first_seen_at')->nullable();
            $table->timestampTz('last_seen_at')->nullable();
            $table->unsignedInteger('total_mentions')->default(0)->nullable(false);
            $table->unsignedSmallInteger('highest_risk_score')->default(0)->nullable(false);
            $table->jsonb('match_config')->default('{}')->nullable(false);
            $table->jsonb('metadata')->default('{}')->nullable(false);
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('team_id', 'fk_targets_teams')
                ->references('id')->on('teams')
                ->onDelete('cascade');
            
            // Indexes
            $table->index(['team_id', 'type', 'is_active'], 'idx_targets_team_type_active');
            $table->index('normalized_value', 'idx_targets_normalized_value');
            $table->index('last_seen_at', 'idx_targets_last_seen_at');
            $table->index('highest_risk_score', 'idx_targets_highest_risk');
            
            // Unique constraint
            $table->unique(['team_id', 'type', 'normalized_value'], 'unq_targets_team_type_value');
        });

        // =====================================================
        // TABLE: keywords
        // Purpose: Additional search terms for targets
        // =====================================================
        Schema::create('keywords', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('target_id')->nullable(false);
            $table->string('phrase', 300)->nullable(false);
            $table->string('normalized_phrase', 300)->nullable(false);
            $table->boolean('case_sensitive')->default(false)->nullable(false);
            $table->boolean('regex_enabled')->default(false)->nullable(false);
            $table->boolean('is_negative')->default(false)->nullable(false)->comment('Reduces match confidence');
            $table->unsignedSmallInteger('priority')->default(50)->nullable(false);
            $table->unsignedInteger('match_count')->default(0)->nullable(false);
            $table->timestamps();

            // Foreign keys
            $table->foreign('target_id', 'fk_keywords_targets')
                ->references('id')->on('targets')
                ->onDelete('cascade');
            
            // Indexes
            $table->index('target_id', 'idx_keywords_target_id');
            $table->index('normalized_phrase', 'idx_keywords_normalized_phrase');
            
            // Unique constraint
            $table->unique(['target_id', 'normalized_phrase'], 'unq_keywords_target_phrase');
        });

        // =====================================================
        // TABLE: leaks (CRITICAL TABLE)
        // Purpose: Every detected dark web leak/exposure
        // Partitioning: Consider range partition by discovered_at (monthly)
        // =====================================================
        Schema::create('leaks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('team_id')->nullable(false);
            $table->uuid('target_id')->nullable()->comment('Null if target deleted');
            $table->string('title', 500)->nullable(false);
            $table->text('content')->nullable(false)->comment('Full post content');
            $table->string('content_preview', 1000)->nullable(false)->comment('First 1000 chars');
            $table->string('content_hash', 64)->nullable(false)->comment('SHA-256 for deduplication');
            $table->string('language', 5)->default('en')->nullable(false);
            $table->string('source_forum', 100)->nullable(false);
            $table->text('source_url')->nullable(false)->comment('Full .onion URL');
            $table->string('source_post_id', 100)->nullable();
            $table->string('author_username', 200)->default('Anonymous')->nullable(false);
            $table->string('author_reputation', 50)->nullable();
            $table->timestampTz('author_join_date')->nullable();
            $table->unsignedSmallInteger('risk_score')->default(0)->nullable(false);
            $table->enum('risk_level', ['critical', 'high', 'medium', 'low', 'info'])->default('info')->nullable(false);
            $table->jsonb('risk_factors')->default('{}')->nullable(false);
            $table->enum('status', [
                'new', 'auto_reviewing', 'analyst_reviewing', 'confirmed',
                'false_positive', 'remediated', 'takedown_requested', 'taken_down', 'processing_failed'
            ])->default('new')->nullable(false);
            $table->timestampTz('posted_at')->nullable();
            $table->timestampTz('discovered_at')->nullable(false)->useCurrent();
            $table->timestampTz('confirmed_at')->nullable();
            $table->timestampTz('remediated_at')->nullable();
            $table->jsonb('ai_summary')->nullable();
            $table->string('ai_provider', 20)->nullable()->comment('grok, claude, openai');
            $table->jsonb('extracted_data')->nullable();
            $table->string('evidence_package_path', 500)->nullable()->comment('S3 path to ZIP');
            $table->timestampTz('evidence_package_generated_at')->nullable();
            $table->timestampTz('evidence_package_expires_at')->nullable();
            $table->unsignedInteger('view_count')->default(0)->nullable(false);
            $table->boolean('is_pinned')->default(false)->nullable(false);
            $table->text('internal_notes')->nullable()->comment('Analyst notes only');
            $table->uuid('reviewed_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('team_id', 'fk_leaks_teams')
                ->references('id')->on('teams')
                ->onDelete('cascade');
            $table->foreign('target_id', 'fk_leaks_targets')
                ->references('id')->on('targets')
                ->onDelete('set null');
            $table->foreign('reviewed_by', 'fk_leaks_reviewed_by')
                ->references('id')->on('users')
                ->onDelete('set null');
            
            // Unique constraint
            $table->unique('content_hash', 'unq_leaks_content_hash');
            
            // Indexes
            $table->index(['team_id', 'status', 'risk_score'], 'idx_leaks_team_status_risk');
            $table->index(['team_id', 'discovered_at'], 'idx_leaks_team_discovered');
            $table->index('source_forum', 'idx_leaks_source_forum');
            $table->index('risk_score', 'idx_leaks_risk_score');
            $table->index('status', 'idx_leaks_status');
            $table->index('discovered_at', 'idx_leaks_discovered_at');
            $table->index('target_id', 'idx_leaks_target_id');
        });

        // Add PostgreSQL full-text search indexes for leaks
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE INDEX idx_leaks_content_fts ON leaks USING GIN (to_tsvector('english', content))");
            DB::statement("CREATE INDEX idx_leaks_title_fts ON leaks USING GIN (to_tsvector('english', title))");
            DB::statement('CREATE INDEX idx_leaks_extracted_data_gin ON leaks USING GIN (extracted_data)');
            DB::statement('CREATE INDEX idx_leaks_risk_factors_gin ON leaks USING GIN (risk_factors)');
        }

        // =====================================================
        // TABLE: leak_snapshots
        // Purpose: Visual screenshots from dark web pages
        // =====================================================
        Schema::create('leak_snapshots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('leakable_type', 100)->nullable(false);
            $table->uuid('leakable_id')->nullable(false);
            $table->string('storage_disk', 20)->default('s3')->nullable(false);
            $table->string('storage_path', 500)->nullable(false);
            $table->string('filename', 255)->nullable(false);
            $table->string('mime_type', 50)->default('image/png')->nullable(false);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable(false);
            $table->text('ocr_text')->nullable()->comment('Tesseract-extracted text');
            $table->string('ocr_language', 5)->default('eng')->nullable(false);
            $table->decimal('ocr_confidence', 5, 2)->nullable()->comment('0.00-100.00');
            $table->enum('snapshot_type', [
                'fullpage', 'element', 'cloudflare_challenge', 'captcha_solved', 'partial', 'thumbnail'
            ])->default('fullpage')->nullable(false);
            $table->unsignedInteger('viewport_width')->default(1920)->nullable(false);
            $table->unsignedInteger('viewport_height')->default(1080)->nullable(false);
            $table->timestampTz('captured_at')->nullable(false)->useCurrent();
            $table->unsignedInteger('capture_duration_ms')->nullable();
            $table->string('tor_exit_node', 45)->nullable()->comment('IP of Tor exit node');
            $table->text('error_message')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['leakable_type', 'leakable_id'], 'idx_snapshots_leakable');
            $table->index('snapshot_type', 'idx_snapshots_snapshot_type');
            $table->index('captured_at', 'idx_snapshots_captured_at');
        });

        // Add PostgreSQL full-text search for OCR text
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE INDEX idx_snapshots_ocr_fts ON leak_snapshots USING GIN (to_tsvector('english', ocr_text))");
        }

        // =====================================================
        // TABLE: leak_attachments
        // Purpose: Files downloaded from dark web posts
        // =====================================================
        Schema::create('leak_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('leakable_type', 100)->nullable(false);
            $table->uuid('leakable_id')->nullable(false);
            $table->string('storage_disk', 20)->default('s3')->nullable(false);
            $table->string('storage_path', 500)->nullable(false);
            $table->string('original_filename', 500)->nullable(false);
            $table->string('sanitized_filename', 500)->nullable(false);
            $table->string('mime_type', 100)->nullable(false);
            $table->string('extension', 20)->nullable(false);
            $table->unsignedBigInteger('size_bytes')->nullable(false);
            $table->string('sha256_hash', 64)->nullable(false);
            $table->string('md5_hash', 32)->nullable()->comment('For VirusTotal lookups');
            $table->boolean('is_encrypted')->default(false)->nullable(false);
            $table->string('encryption_password', 100)->nullable()->comment('If we set password');
            $table->boolean('is_malware')->default(false)->nullable(false);
            $table->enum('malware_scan_status', ['pending', 'scanning', 'clean', 'infected', 'error', 'skipped'])
                ->default('pending')->nullable(false);
            $table->jsonb('malware_scan_result')->nullable();
            $table->timestampTz('malware_scanned_at')->nullable();
            $table->unsignedInteger('download_count')->default(0)->nullable(false);
            $table->timestampTz('last_downloaded_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['leakable_type', 'leakable_id'], 'idx_attachments_leakable');
            $table->index('sha256_hash', 'idx_attachments_sha256');
            $table->index('malware_scan_status', 'idx_attachments_malware_status');
        });

        // =====================================================
        // TABLE: leak_reposts
        // Purpose: Track cross-referenced reposts
        // =====================================================
        Schema::create('leak_reposts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('original_leak_id')->nullable(false);
            $table->string('source_forum', 100)->nullable(false);
            $table->text('source_url')->nullable(false);
            $table->string('source_post_id', 100)->nullable();
            $table->string('author_username', 200)->nullable();
            $table->timestampTz('reposted_at')->nullable();
            $table->timestampTz('discovered_at')->nullable(false)->useCurrent();
            $table->decimal('content_similarity_score', 5, 4)->nullable()->comment('0.0000-1.0000');
            $table->timestamps();

            // Foreign keys
            $table->foreign('original_leak_id', 'fk_reposts_leaks')
                ->references('id')->on('leaks')
                ->onDelete('cascade');
            
            // Indexes
            $table->index('original_leak_id', 'idx_reposts_original_leak_id');
            $table->index('source_forum', 'idx_reposts_source_forum');
            
            // Unique constraint
            $table->unique(['original_leak_id', 'source_url'], 'unq_reposts_leak_source_url');
        });

        // =====================================================
        // TABLE: alert_logs
        // Purpose: Complete audit trail of every notification sent
        // NO SoftDeletes - permanent audit records
        // =====================================================
        Schema::create('alert_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('team_id')->nullable(false);
            $table->uuid('leak_id')->nullable(false);
            $table->uuid('user_id')->nullable()->comment('Specific user notified, null for channel-wide');
            $table->enum('channel', ['email', 'telegram', 'slack', 'webhook', 'sms', 'in_app'])->nullable(false);
            $table->string('recipient', 500)->nullable(false)->comment('Email, chat ID, webhook URL, phone');
            $table->string('subject', 500)->nullable();
            $table->string('message_preview', 1000)->nullable();
            $table->enum('status', ['queued', 'sending', 'sent', 'delivered', 'failed', 'bounced', 'rate_limited'])
                ->default('queued')->nullable(false);
            $table->string('provider_message_id', 200)->nullable()->comment('Telegram message_id, Mailgun ID');
            $table->string('payload_hash', 64)->nullable()->comment('SHA-256 for deduplication');
            $table->text('error_message')->nullable();
            $table->string('error_code', 50)->nullable();
            $table->unsignedSmallInteger('retry_count')->default(0)->nullable(false);
            $table->unsignedSmallInteger('max_retries')->default(3)->nullable(false);
            $table->timestampTz('queued_at')->nullable(false)->useCurrent();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('failed_at')->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('team_id', 'fk_alert_logs_teams')
                ->references('id')->on('teams')
                ->onDelete('cascade');
            $table->foreign('leak_id', 'fk_alert_logs_leaks')
                ->references('id')->on('leaks')
                ->onDelete('cascade');
            $table->foreign('user_id', 'fk_alert_logs_users')
                ->references('id')->on('users')
                ->onDelete('set null');
            
            // Indexes
            $table->index(['team_id', 'channel', 'status'], 'idx_alerts_team_channel_status');
            $table->index('leak_id', 'idx_alerts_leak_id');
            $table->index('status', 'idx_alerts_status');
            $table->index('sent_at', 'idx_alerts_sent_at');
            $table->index('queued_at', 'idx_alerts_queued_at');
        });

        // =====================================================
        // TABLE: subscriptions
        // Purpose: Billing subscription management (Stripe)
        // =====================================================
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('team_id')->nullable(false);
            $table->string('stripe_subscription_id', 100)->nullable()->unique();
            $table->string('stripe_price_id', 100)->nullable();
            $table->enum('plan', ['free', 'basic', 'pro', 'enterprise'])->nullable(false);
            $table->decimal('amount', 12, 2)->nullable(false);
            $table->string('currency', 3)->default('usd')->nullable(false);
            $table->enum('billing_cycle', ['monthly', 'yearly'])->default('monthly')->nullable(false);
            $table->enum('status', ['active', 'canceled', 'past_due', 'trialing', 'expired', 'incomplete', 'paused'])
                ->default('active')->nullable(false);
            $table->timestampTz('current_period_start')->nullable();
            $table->timestampTz('current_period_end')->nullable();
            $table->timestampTz('trial_start')->nullable();
            $table->timestampTz('trial_end')->nullable();
            $table->timestampTz('canceled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->boolean('cancel_at_period_end')->default(false)->nullable(false);
            $table->timestampTz('paused_at')->nullable();
            $table->timestampTz('resumed_at')->nullable();
            $table->jsonb('metadata')->default('{}')->nullable(false);
            $table->timestamps();

            // Foreign keys
            $table->foreign('team_id', 'fk_subscriptions_teams')
                ->references('id')->on('teams')
                ->onDelete('cascade');
            
            // Indexes
            $table->index('team_id', 'idx_subscriptions_team_id');
            $table->unique('stripe_subscription_id', 'unq_subscriptions_stripe_id');
            $table->index('status', 'idx_subscriptions_status');
            $table->index('current_period_end', 'idx_subscriptions_current_period_end');
        });

        // =====================================================
        // TABLE: invoices
        // Purpose: Payment history and billing records
        // =====================================================
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('team_id')->nullable(false);
            $table->uuid('subscription_id')->nullable();
            $table->string('stripe_invoice_id', 100)->nullable()->unique();
            $table->string('number', 50)->nullable(false)->comment('INV-2025-00001 format');
            $table->string('description', 500)->nullable();
            $table->decimal('subtotal', 12, 2)->nullable(false);
            $table->decimal('tax', 12, 2)->default(0.00)->nullable(false);
            $table->decimal('total', 12, 2)->nullable(false);
            $table->string('currency', 3)->default('usd')->nullable(false);
            $table->enum('status', ['draft', 'open', 'paid', 'void', 'uncollectible'])
                ->default('draft')->nullable(false);
            $table->timestampTz('paid_at')->nullable();
            $table->timestampTz('due_date')->nullable();
            $table->timestampTz('period_start')->nullable();
            $table->timestampTz('period_end')->nullable();
            $table->string('pdf_path', 500)->nullable()->comment('S3 path to PDF');
            $table->jsonb('line_items')->default('[]')->nullable(false);
            $table->jsonb('metadata')->default('{}')->nullable(false);
            $table->timestamps();

            // Foreign keys
            $table->foreign('team_id', 'fk_invoices_teams')
                ->references('id')->on('teams')
                ->onDelete('cascade');
            $table->foreign('subscription_id', 'fk_invoices_subscriptions')
                ->references('id')->on('subscriptions')
                ->onDelete('set null');
            
            // Indexes
            $table->index('team_id', 'idx_invoices_team_id');
            $table->index('status', 'idx_invoices_status');
            $table->unique('number', 'unq_invoices_number');
            $table->unique('stripe_invoice_id', 'unq_invoices_stripe_id');
        });

        // =====================================================
        // TABLE: searches
        // Purpose: Track searches for rate limiting and analytics
        // Prunable: Delete records older than 90 days
        // =====================================================
        Schema::create('searches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('team_id')->nullable()->comment('Null for anonymous');
            $table->uuid('user_id')->nullable();
            $table->string('query', 500)->nullable(false);
            $table->string('query_hash', 64)->nullable(false)->comment('SHA-256 for analytics');
            $table->enum('search_type', ['email_check', 'domain_check', 'keyword_search', 'full_text', 'api_search'])
                ->default('full_text')->nullable(false);
            $table->unsignedInteger('results_count')->default(0)->nullable(false);
            $table->unsignedInteger('results_shown')->default(0)->nullable(false);
            $table->boolean('hit_paywall')->default(false)->nullable(false);
            $table->enum('conversion_event', ['none', 'clicked_upgrade', 'started_trial', 'purchased'])
                ->default('none')->nullable(false);
            $table->string('tor_circuit_fingerprint', 64)->nullable()->comment('For anonymous rate limiting');
            $table->string('ip_hash', 64)->nullable()->comment('SHA-256 of IP');
            $table->string('user_agent_hash', 64)->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('team_id', 'fk_searches_teams')
                ->references('id')->on('teams')
                ->onDelete('cascade');
            $table->foreign('user_id', 'fk_searches_users')
                ->references('id')->on('users')
                ->onDelete('set null');
            
            // Indexes
            $table->index(['team_id', 'created_at'], 'idx_searches_team_created');
            $table->index(['tor_circuit_fingerprint', 'created_at'], 'idx_searches_tor_fingerprint_created');
            $table->index('query_hash', 'idx_searches_query_hash');
            $table->index('search_type', 'idx_searches_search_type');
            $table->index('hit_paywall', 'idx_searches_hit_paywall');
            $table->index('created_at', 'idx_searches_created_at');
        });

        // =====================================================
        // TABLE: tor_circuits
        // Purpose: Track Tor circuit rotations
        // NO SoftDeletes - circuits are expendable
        // =====================================================
        Schema::create('tor_circuits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('circuit_id', 100)->nullable(false);
            $table->string('exit_node_ip', 45)->nullable()->comment('IPv4 or IPv6');
            $table->string('exit_node_country', 2)->nullable()->comment('ISO 3166-1 alpha-2');
            $table->string('exit_node_as_number', 20)->nullable()->comment('Autonomous System number');
            $table->string('exit_node_fingerprint', 64)->nullable();
            $table->unsignedInteger('requests_count')->default(0)->nullable(false);
            $table->unsignedBigInteger('bytes_transferred')->default(0)->nullable(false);
            $table->unsignedInteger('errors_count')->default(0)->nullable(false);
            $table->boolean('is_active')->default(true)->nullable(false);
            $table->enum('health_status', ['healthy', 'slow', 'failing', 'dead'])
                ->default('healthy')->nullable(false);
            $table->unsignedInteger('average_response_ms')->nullable();
            $table->timestampTz('created_at')->nullable(false)->useCurrent();
            $table->timestampTz('renewed_at')->nullable(false)->useCurrent();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('deactivated_at')->nullable();

            // Unique constraint
            $table->unique('circuit_id', 'unq_circuits_circuit_id');
            
            // Indexes
            $table->index('is_active', 'idx_circuits_is_active');
            $table->index('created_at', 'idx_circuits_created_at');
            $table->index('exit_node_country', 'idx_circuits_exit_country');
        });

        // =====================================================
        // TABLE: scrape_logs
        // Purpose: Audit trail for every scraping operation
        // NO SoftDeletes
        // =====================================================
        Schema::create('scrape_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('source', 100)->nullable(false);
            $table->string('scraper_class', 200)->nullable(false);
            $table->enum('status', ['started', 'running', 'completed', 'failed', 'partial', 'rate_limited', 'blocked'])
                ->nullable(false);
            $table->unsignedInteger('pages_scraped')->default(0)->nullable(false);
            $table->unsignedInteger('posts_found')->default(0)->nullable(false);
            $table->unsignedInteger('posts_matched')->default(0)->nullable(false);
            $table->unsignedInteger('leaks_created')->default(0)->nullable(false);
            $table->unsignedInteger('duplicates_skipped')->default(0)->nullable(false);
            $table->unsignedInteger('errors_encountered')->default(0)->nullable(false);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedInteger('memory_peak_mb')->nullable();
            $table->string('circuit_id', 100)->nullable();
            $table->text('error_message')->nullable();
            $table->text('error_trace')->nullable()->comment('Stack trace, non-production only');
            $table->jsonb('metadata')->default('{}')->nullable(false);
            $table->timestampTz('started_at')->nullable(false)->useCurrent();
            $table->timestampTz('completed_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['source', 'status'], 'idx_scrape_logs_source_status');
            $table->index('started_at', 'idx_scrape_logs_started_at');
            $table->index('status', 'idx_scrape_logs_status');
        });

        // =====================================================
        // TABLE: audit_logs
        // Purpose: Complete audit trail for compliance
        // NO SoftDeletes, NO updated_at - immutable append-only
        // =====================================================
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('team_id')->nullable();
            $table->uuid('user_id')->nullable();
            $table->string('action', 100)->nullable(false);
            $table->string('auditable_type', 100)->nullable();
            $table->uuid('auditable_id')->nullable();
            $table->string('description', 500)->nullable();
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->jsonb('metadata')->default('{}')->nullable(false);
            $table->timestampTz('created_at')->nullable(false)->useCurrent();

            // Foreign keys
            $table->foreign('team_id', 'fk_audit_logs_teams')
                ->references('id')->on('teams')
                ->onDelete('set null');
            $table->foreign('user_id', 'fk_audit_logs_users')
                ->references('id')->on('users')
                ->onDelete('set null');
            
            // Indexes
            $table->index(['team_id', 'created_at'], 'idx_audit_team_created');
            $table->index(['user_id', 'created_at'], 'idx_audit_user_created');
            $table->index('action', 'idx_audit_action');
            $table->index(['auditable_type', 'auditable_id'], 'idx_audit_auditable');
            $table->index('created_at', 'idx_audit_created_at');
        });

        // =====================================================
        // TABLE: api_tokens
        // Purpose: API key management for programmatic access
        // =====================================================
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('team_id')->nullable(false);
            $table->uuid('user_id')->nullable(false);
            $table->string('name', 100)->nullable(false)->comment('User-defined label');
            $table->string('token', 64)->nullable(false)->unique()->comment('SHA-256 hash');
            $table->jsonb('abilities')->default('["*"]')->nullable(false);
            $table->timestampTz('last_used_at')->nullable();
            $table->string('last_used_ip_hash', 64)->nullable();
            $table->unsignedInteger('requests_this_month')->default(0)->nullable(false);
            $table->timestampTz('expires_at')->nullable()->comment('Null = never expires');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('team_id', 'fk_api_tokens_teams')
                ->references('id')->on('teams')
                ->onDelete('cascade');
            $table->foreign('user_id', 'fk_api_tokens_users')
                ->references('id')->on('users')
                ->onDelete('cascade');
            
            // Indexes
            $table->unique('token', 'unq_api_tokens_token');
            $table->index('team_id', 'idx_api_tokens_team_id');
            $table->index('revoked_at', 'idx_api_tokens_revoked_at');
        });

        // =====================================================
        // TABLE: notification_preferences
        // Purpose: Per-user notification preferences within a team
        // =====================================================
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable(false);
            $table->uuid('team_id')->nullable(false);
            $table->boolean('email_enabled')->default(true)->nullable(false);
            $table->enum('email_frequency', ['instant', 'hourly_digest', 'daily_digest', 'weekly_digest', 'never'])
                ->default('instant')->nullable(false);
            $table->boolean('telegram_enabled')->default(false)->nullable(false);
            $table->string('telegram_chat_id', 50)->nullable();
            $table->boolean('slack_enabled')->default(false)->nullable(false);
            $table->boolean('in_app_enabled')->default(true)->nullable(false);
            $table->unsignedSmallInteger('minimum_risk_score')->default(50)->nullable(false);
            $table->boolean('notify_on_new_leak')->default(true)->nullable(false);
            $table->boolean('notify_on_status_change')->default(true)->nullable(false);
            $table->boolean('notify_on_evidence_ready')->default(true)->nullable(false);
            $table->time('quiet_hours_start')->nullable()->comment('e.g., 22:00');
            $table->time('quiet_hours_end')->nullable()->comment('e.g., 08:00');
            $table->string('quiet_hours_timezone', 50)->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('user_id', 'fk_notification_prefs_users')
                ->references('id')->on('users')
                ->onDelete('cascade');
            $table->foreign('team_id', 'fk_notification_prefs_teams')
                ->references('id')->on('teams')
                ->onDelete('cascade');
            
            // Unique constraint
            $table->unique(['user_id', 'team_id'], 'unq_notification_prefs_user_team');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop tables in reverse order
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('scrape_logs');
        Schema::dropIfExists('tor_circuits');
        Schema::dropIfExists('searches');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('alert_logs');
        Schema::dropIfExists('leak_reposts');
        Schema::dropIfExists('leak_attachments');
        Schema::dropIfExists('leak_snapshots');
        Schema::dropIfExists('leaks');
        Schema::dropIfExists('keywords');
        Schema::dropIfExists('targets');
        Schema::dropIfExists('team_user');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('users');
    }
};