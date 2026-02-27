<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Rename clients to teams
        Schema::rename('clients', 'teams');

        Schema::table('teams', function (Blueprint $table) {
            // SaaS Billing (Laravel Cashier)
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();
            $table->timestamp('trial_ends_at')->nullable();

            // White-Labeling
            $table->string('custom_domain')->nullable()->unique();
            $table->string('custom_logo_url')->nullable();
            $table->string('custom_email_from')->nullable();
            $table->boolean('is_white_labeled')->default(false);

            // Magic Link Login
            $table->string('magic_link_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
        });

        // 2. Rename client_id to team_id in targets and alert_logs table
        if (Schema::hasTable('targets') && Schema::hasColumn('targets', 'client_id')) {
            Schema::table('targets', function (Blueprint $table) {
                $table->renameColumn('client_id', 'team_id');
            });
        }

        if (Schema::hasTable('alert_logs') && Schema::hasColumn('alert_logs', 'client_id')) {
            Schema::table('alert_logs', function (Blueprint $table) {
                $table->renameColumn('client_id', 'team_id');
            });
        }

        // 3. Create Users / Team Members table
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('role')->default('analyst'); // admin, analyst, viewer
            $table->rememberToken();
            $table->timestamps();
        });

        // 4. Subscriptions table for Cashier
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('type');
            $table->string('stripe_id')->unique();
            $table->string('stripe_status');
            $table->string('stripe_price')->nullable();
            $table->integer('quantity')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'stripe_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('users');

        // Only rename if the column exists
        if (Schema::hasTable('targets') && Schema::hasColumn('targets', 'team_id')) {
            Schema::table('targets', function (Blueprint $table) {
                $table->renameColumn('team_id', 'client_id');
            });
        }

        Schema::rename('teams', 'clients');
    }
};
