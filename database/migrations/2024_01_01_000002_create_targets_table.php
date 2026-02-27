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
        Schema::create('targets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['domain', 'email', 'keyword', 'ip', 'username', 'phone'])->default('domain');
            $table->string('value');
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive', 'paused'])->default('active');
            $table->timestamp('last_checked_at')->nullable();
            $table->integer('check_frequency')->default(24)->comment('Hours between checks');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('client_id');
            $table->index('type');
            $table->index('status');
            $table->index('last_checked_at');
            $table->index(['client_id', 'type']);
            $table->index(['client_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('targets');
    }
};
