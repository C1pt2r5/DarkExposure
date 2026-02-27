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
        Schema::table('teams', function (Blueprint $table) {
            $table->string('api_key', 64)->nullable()->unique();
            $table->integer('api_limit')->default(1000);
            $table->integer('api_usage')->default(0);
        });

        // Search tracking for monetization
        Schema::create('search_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('team_id')->nullable();
            $table->string('query');
            $table->json('filters')->nullable();
            $table->integer('results_count')->default(0);
            $table->string('source')->default('web'); // web, api, telegram
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('search_logs');
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn(['api_key', 'api_limit', 'api_usage']);
        });
    }
};
