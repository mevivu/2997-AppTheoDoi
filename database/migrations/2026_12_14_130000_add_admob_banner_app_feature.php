<?php

use App\Models\AppFeature;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_features')) {
            return;
        }

        $exists = DB::table('app_features')->where('code', 'admob_banner')->exists();
        if (!$exists) {
            $now = now();
            DB::table('app_features')->insert([
                'code' => 'admob_banner',
                'name' => 'Banner quảng cáo AdMob',
                'group' => 'account',
                'enabled_android' => true,
                'enabled_ios' => true,
                'enabled_dev' => true,
                'disabled_mode' => 'hide',
                'disabled_message' => null,
                'sort_order' => 25,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            AppFeature::flushCache();
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_features')) {
            return;
        }

        DB::table('app_features')->where('code', 'admob_banner')->delete();
        AppFeature::flushCache();
    }
};
