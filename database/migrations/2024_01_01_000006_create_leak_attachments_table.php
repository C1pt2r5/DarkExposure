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
        Schema::create('leak_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuidMorphs('leakable');
            $table->string('path');
            $table->text('url')->nullable();
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->bigInteger('size')->default(0);
            $table->string('hash', 64)->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leak_attachments');
    }
};
