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

        $now = now();

        $master = DB::table('app_features')->where('code', 'admob_banner')->first();
        if ($master) {
            DB::table('app_features')
                ->where('code', 'admob_banner')
                ->update([
                    'name' => 'Quảng cáo AdMob (Công tắc tổng)',
                    'group' => 'ads',
                    'disabled_mode' => 'hide',
                    'disabled_message' => null,
                    'sort_order' => 1,
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('app_features')->insert([
                'code' => 'admob_banner',
                'name' => 'Quảng cáo AdMob (Công tắc tổng)',
                'group' => 'ads',
                'enabled_android' => true,
                'enabled_ios' => true,
                'enabled_dev' => true,
                'disabled_mode' => 'hide',
                'disabled_message' => null,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $placements = [
            [
                'code' => 'admob_banner_home',
                'name' => 'Banner Trang chủ (Tab Chăm con)',
                'sort_order' => 2,
            ],
            [
                'code' => 'admob_banner_tool',
                'name' => 'Banner Tab Công cụ',
                'sort_order' => 3,
            ],
            [
                'code' => 'admob_banner_detail',
                'name' => 'Thanh banner đáy trang nội dung',
                'sort_order' => 4,
            ],
        ];

        foreach ($placements as $item) {
            $exists = DB::table('app_features')->where('code', $item['code'])->exists();
            if ($exists) {
                DB::table('app_features')
                    ->where('code', $item['code'])
                    ->update([
                        'name' => $item['name'],
                        'group' => 'ads',
                        'disabled_mode' => 'hide',
                        'disabled_message' => null,
                        'sort_order' => $item['sort_order'],
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table('app_features')->insert([
                    'code' => $item['code'],
                    'name' => $item['name'],
                    'group' => 'ads',
                    'enabled_android' => true,
                    'enabled_ios' => true,
                    'enabled_dev' => true,
                    'disabled_mode' => 'hide',
                    'disabled_message' => null,
                    'sort_order' => $item['sort_order'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        AppFeature::flushCache();
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_features')) {
            return;
        }

        DB::table('app_features')
            ->whereIn('code', ['admob_banner_home', 'admob_banner_tool', 'admob_banner_detail'])
            ->delete();

        DB::table('app_features')
            ->where('code', 'admob_banner')
            ->update([
                'name' => 'Banner quảng cáo AdMob',
                'group' => 'account',
                'sort_order' => 25,
                'updated_at' => now(),
            ]);

        AppFeature::flushCache();
    }
};
