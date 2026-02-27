<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     * Creates: teams extended columns, team_user pivot, searches, tor_circuits, scrape_logs
     */
    public function up(): void
    {
        // 1. Enhance teams table with extended SaaS columns
        Schema::table('teams', function (Blueprint $table) {
            // Add slug if not exists
            if (!Schema::hasColumn('teams', 'slug')) {
                $table->string('slug')->unique()->nullable()->after('name');
            }

            // Add tier enum if not exists
            if (!Schema::hasColumn('teams', 'tier')) {
                $table->enum('tier', ['free', 'basic', 'pro', 'enterprise'])->default('free')->after('slug');
            }

            // Add limits columns if not exists
            if (!Schema::hasColumn('teams', 'daily_searches_limit')) {
                $table->integer('daily_searches_limit')->default(3)->after('tier');
            }
            if (!Schema::hasColumn('teams', 'domain_limit')) {
                $table->integer('domain_limit')->default(1)->after('daily_searches_limit');
            }
            if (!Schema::hasColumn('teams', 'whitelabel_enabled')) {
                $table->boolean('whitelabel_enabled')->default(false)->after('domain_limit');
            }

            // Add notification channels if not exists
            if (!Schema::hasColumn('teams', 'notification_channels')) {
                $table->json('notification_channels')->nullable()->after('whitelabel_enabled');
            }
            if (!Schema::hasColumn('teams', 'telegram_chat_id')) {
                $table->string('telegram_chat_id')->nullable()->after('notification_channels');
            }
            if (!Schema::hasColumn('teams', 'slack_webhook_url')) {
                $table->string('slack_webhook_url')->nullable()->after('telegram_chat_id');
            }
            if (!Schema::hasColumn('teams', 'custom_webhook_url')) {
                $table->string('custom_webhook_url')->nullable()->after('slack_webhook_url');
            }

            // Rename stripe_id to stripe_customer_id if exists
            if (Schema::hasColumn('teams', 'stripe_id') && !Schema::hasColumn('teams', 'stripe_customer_id')) {
                $table->renameColumn('stripe_id', 'stripe_customer_id');
            }

            // Add logo_path if not exists
            if (!Schema::hasColumn('teams', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('custom_domain');
            }
        });

        // 2. Create team_user pivot table (many-to-many)
        Schema::create('team_user', function (Blueprint $table) {
            $table->uuid('team_id');
            $table->uuid('user_id');
            $table->enum('role', ['owner', 'admin', 'analyst', 'viewer'])->default('viewer');
            $table->timestamps();

            $table->primary(['team_id', 'user_id']);
            $table->foreign('team_id')->references('id')->on('teams')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            $table->index('role');
        });

        // 3. Create searches table
        Schema::create('searches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('team_id')->nullable();
            $table->string('tor_circuit_fingerprint')->nullable();
            $table->string('ip_hash')->nullable();
            $table->string('query');
            $table->integer('results_count')->default(0);
            $table->boolean('hit_paywall')->default(false);
            $table->timestamps();

            $table->index(['team_id', 'created_at']);
            $table->index(['tor_circuit_fingerprint', 'created_at']);
        });

        // 4. Create tor_circuits table
        Schema::create('tor_circuits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('circuit_id')->unique();
            $table->string('exit_node_ip')->nullable();
            $table->string('exit_node_country')->nullable();
            $table->string('exit_node_fingerprint')->nullable();
            $table->integer('requests_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('renewed_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();

            $table->index('is_active');
            $table->index('created_at');
        });

        // 5. Create scrape_logs table
        Schema::create('scrape_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('source');
            $table->enum('status', ['started', 'completed', 'failed', 'partial'])->default('started');
            $table->integer('posts_found')->default(0);
            $table->integer('posts_matched')->default(0);
            $table->integer('leaks_created')->default(0);
            $table->integer('duration_seconds')->nullable();
            $table->text('error_message')->nullable();
            $table->string('circuit_id')->nullable();
            $table->timestamps();

            $table->index('source');
            $table->index('status');
            $table->index('created_at');
        });

        // 6. Update subscriptions table to match requirements
        if (Schema::hasTable('subscriptions')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                // Rename existing columns if needed
                if (Schema::hasColumn('subscriptions', 'type') && !Schema::hasColumn('subscriptions', 'plan')) {
                    $table->renameColumn('type', 'plan');
                }
                if (Schema::hasColumn('subscriptions', 'stripe_status') && !Schema::hasColumn('subscriptions', 'status')) {
                    $table->renameColumn('stripe_status', 'status');
                }

                // Add missing columns
                if (!Schema::hasColumn('subscriptions', 'amount')) {
                    $table->decimal('amount', 10, 2)->nullable()->after('plan');
                }
                if (!Schema::hasColumn('subscriptions', 'currency')) {
                    $table->string('currency')->default('usd')->after('amount');
                }
                if (!Schema::hasColumn('subscriptions', 'billing_cycle')) {
                    $table->enum('billing_cycle', ['monthly', 'yearly'])->nullable()->after('currency');
                }
                if (!Schema::hasColumn('subscriptions', 'current_period_start')) {
                    $table->timestamp('current_period_start')->nullable()->after('billing_cycle');
                }
                if (!Schema::hasColumn('subscriptions', 'current_period_end')) {
                    $table->timestamp('current_period_end')->nullable()->after('current_period_start');
                }
                if (!Schema::hasColumn('subscriptions', 'canceled_at')) {
                    $table->timestamp('canceled_at')->nullable()->after('current_period_end');
                }
            });
        }

        // 7. Update targets table with additional columns if needed
        if (Schema::hasTable('targets')) {
            Schema::table('targets', function (Blueprint $table) {
                if (!Schema::hasColumn('targets', 'last_seen_at')) {
                    $table->timestamp('last_seen_at')->nullable()->after('is_active');
                }
                if (!Schema::hasColumn('targets', 'total_mentions')) {
                    $table->integer('total_mentions')->default(0)->after('last_seen_at');
                }
                if (!Schema::hasColumn('targets', 'metadata')) {
                    $table->json('metadata')->nullable()->after('total_mentions');
                }
            });
        }

        // 8. Update leaks table with additional columns if needed
        if (Schema::hasTable('leaks')) {
            Schema::table('leaks', function (Blueprint $table) {
                if (!Schema::hasColumn('leaks', 'author_username')) {
                    $table->string('author_username')->nullable()->after('source_url');
                }
                if (!Schema::hasColumn('leaks', 'risk_factors')) {
                    $table->json('risk_factors')->nullable()->after('risk_score');
                }
                if (!Schema::hasColumn('leaks', 'posted_at')) {
                    $table->timestamp('posted_at')->nullable()->after('risk_factors');
                }
                if (!Schema::hasColumn('leaks', 'discovered_at')) {
                    $table->timestamp('discovered_at')->useCurrent()->after('posted_at');
                }
                if (!Schema::hasColumn('leaks', 'ai_summary')) {
                    $table->json('ai_summary')->nullable()->after('discovered_at');
                }
                if (!Schema::hasColumn('leaks', 'extracted_data')) {
                    $table->json('extracted_data')->nullable()->after('ai_summary');
                }
                if (!Schema::hasColumn('leaks', 'view_count')) {
                    $table->integer('view_count')->default(0)->after('extracted_data');
                }
                if (!Schema::hasColumn('leaks', 'evidence_package_path')) {
                    $table->string('evidence_package_path')->nullable()->after('view_count');
                }
            });
        }

        // 9. Update leak_snapshots table if needed
        if (Schema::hasTable('leak_snapshots')) {
            Schema::table('leak_snapshots', function (Blueprint $table) {
                if (!Schema::hasColumn('leak_snapshots', 'snapshot_type')) {
                    $table->enum('snapshot_type', ['fullpage', 'element', 'cloudflare_challenge', 'captcha', 'partial'])->default('fullpage')->after('ocr_text');
                }
            });
        }

        // 10. Update alert_logs table if needed
        if (Schema::hasTable('alert_logs')) {
            Schema::table('alert_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('alert_logs', 'payload')) {
                    $table->json('payload')->nullable()->after('status');
                }
                if (!Schema::hasColumn('alert_logs', 'error_message')) {
                    $table->text('error_message')->nullable()->after('payload');
                }
                if (!Schema::hasColumn('alert_logs', 'sent_at')) {
                    $table->timestamp('sent_at')->nullable()->after('error_message');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scrape_logs');
        Schema::dropIfExists('tor_circuits');
        Schema::dropIfExists('searches');
        Schema::dropIfExists('team_user');

        // Reverse teams table changes
        Schema::table('teams', function (Blueprint $table) {
            $columnsToDrop = [
                'slug', 'tier', 'daily_searches_limit', 'domain_limit',
                'whitelabel_enabled', 'notification_channels', 'telegram_chat_id',
                'slack_webhook_url', 'custom_webhook_url', 'logo_path'
            ];
            
            foreach ($columnsToDrop as $column) {
                if (Schema::hasColumn('teams', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
