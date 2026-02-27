<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('leaks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained()->onDelete('cascade');
            // targets.id is a UUID primary key, so use foreignUuid for the relation
            $table->foreignUuid('target_id')->constrained()->onDelete('cascade');
            $table->text('source_url');
            $table->string('source_type')->default('unknown')->comment('e.g., forum, paste, marketplace');
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('content')->nullable();
            $table->timestamp('discovered_at');
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('status', ['new', 'investigating', 'confirmed', 'false_positive', 'resolved'])->default('new');
            $table->string('hash', 64)->unique()->comment('SHA256 hash for deduplication');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('team_id');
            $table->index('target_id');
            $table->index('severity');
            $table->index('status');
            $table->index('discovered_at');
            $table->index('hash');
            $table->index(['team_id', 'status']);
            $table->index(['target_id', 'status']);
        });

        // Add full-text search index for PostgreSQL only
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX leaks_fulltext_idx ON leaks USING GIN (to_tsvector(\'english\', title || \' \' || COALESCE(description, \'\') || \' \' || COALESCE(content, \'\')))');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS leaks_fulltext_idx');
        }
        Schema::dropIfExists('leaks');
    }
};
