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
        Schema::create('alert_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('team_id')->index(); // Changed to team_id for consistency
            $table->uuidMorphs('alertable');
            $table->string('alert_type')->default('leak_detected');
            $table->string('title');
            $table->text('message');
            $table->timestamp('sent_at')->nullable();
            $table->enum('status', ['pending', 'sent', 'failed', 'bounced'])->default('pending');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->string('recipient')->nullable();
            $table->string('channel')->default('email');
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        // Add extra features to existing tables here of in 000008
        Schema::table('leaks', function (Blueprint $table) {
            $table->integer('risk_score')->default(0)->after('severity');
            $table->text('summary')->nullable()->after('content');
            $table->string('source_forum')->nullable()->after('source_type');
            $table->json('targets_hit')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leaks', function (Blueprint $table) {
            $table->dropColumn(['risk_score', 'summary', 'source_forum', 'targets_hit']);
        });
        Schema::dropIfExists('alert_logs');
    }
};
