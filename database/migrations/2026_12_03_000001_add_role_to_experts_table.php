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
        if (!Schema::hasColumn('experts', 'role')) {
            Schema::table('experts', function (Blueprint $table) {
                /** Vai trò đảm nhiệm của chuyên gia tại Chăm Con 360 */
                $table->text('role')->nullable()->after('title');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('experts', 'role')) {
            Schema::table('experts', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }
};
