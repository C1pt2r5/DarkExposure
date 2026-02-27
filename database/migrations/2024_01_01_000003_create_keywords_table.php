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
        Schema::create('keywords', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('target_id')->constrained()->onDelete('cascade');
            $table->string('keyword');
            $table->boolean('case_sensitive')->default(false);
            $table->boolean('exact_match')->default(false);
            $table->integer('priority')->default(1)->comment('1=low, 5=critical');
            $table->timestamps();

            $table->index('target_id');
            $table->index('keyword');
            $table->index(['target_id', 'keyword']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('keywords');
    }
};
