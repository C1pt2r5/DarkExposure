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
        // Add team_id column to leaks table if not exists
        if (Schema::hasTable('leaks') && !Schema::hasColumn('leaks', 'team_id')) {
            Schema::table('leaks', function (Blueprint $table) {
                $table->foreignUuid('team_id')->after('id')->nullable()->constrained('teams')->onDelete('cascade');
            });

            // Populate team_id from targets table (SQLite compatible way)
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('UPDATE leaks SET team_id = (SELECT team_id FROM targets WHERE targets.id = leaks.target_id)');
            } else {
                DB::statement('UPDATE leaks SET team_id = targets.team_id FROM targets WHERE targets.id = leaks.target_id');
            }

            // In production/PostgreSQL, we would make it NOT NULL here.
            // SQLite doesn't support ALTER COLUMN SET NOT NULL easily.
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE leaks ALTER COLUMN team_id SET NOT NULL');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('leaks') && Schema::hasColumn('leaks', 'team_id')) {
            Schema::table('leaks', function (Blueprint $table) {
                // For SQLite, we can't easily drop foreign keys or columns without recreation
                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeignKey(['team_id']);
                }
                $table->dropColumn('team_id');
            });
        }
    }
};
