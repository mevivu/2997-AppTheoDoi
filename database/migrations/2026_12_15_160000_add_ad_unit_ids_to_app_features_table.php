<?php

use App\Models\AppFeature;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_features')) {
            return;
        }

        Schema::table('app_features', function (Blueprint $table) {
            if (!Schema::hasColumn('app_features', 'ad_unit_id_android')) {
                $table->string('ad_unit_id_android', 100)
                    ->nullable()
                    ->after('disabled_message')
                    ->comment('Google AdMob Banner Ad Unit ID cho Android (ca-app-pub-.../...)');
            }
            if (!Schema::hasColumn('app_features', 'ad_unit_id_ios')) {
                $table->string('ad_unit_id_ios', 100)
                    ->nullable()
                    ->after('ad_unit_id_android')
                    ->comment('Google AdMob Banner Ad Unit ID cho iOS (ca-app-pub-.../...)');
            }
        });

        $defaults = [
            'admob_banner_home' => [
                'ad_unit_id_android' => 'ca-app-pub-8355736719031297/6365198291',
                'ad_unit_id_ios' => 'ca-app-pub-8355736719031297/5620565019',
            ],
            'admob_banner_tool' => [
                'ad_unit_id_android' => 'ca-app-pub-8355736719031297/9291753697',
                'ad_unit_id_ios' => 'ca-app-pub-8355736719031297/4307483349',
            ],
            'admob_banner_detail' => [
                'ad_unit_id_android' => null,
                'ad_unit_id_ios' => null,
            ],
        ];

        $now = now();
        foreach ($defaults as $code => $values) {
            $row = DB::table('app_features')->where('code', $code)->first();
            if (!$row) {
                continue;
            }
            $update = [];
            if (empty($row->ad_unit_id_android) && !empty($values['ad_unit_id_android'])) {
                $update['ad_unit_id_android'] = $values['ad_unit_id_android'];
            }
            if (empty($row->ad_unit_id_ios) && !empty($values['ad_unit_id_ios'])) {
                $update['ad_unit_id_ios'] = $values['ad_unit_id_ios'];
            }
            if (!empty($update)) {
                $update['updated_at'] = $now;
                DB::table('app_features')->where('code', $code)->update($update);
            }
        }

        AppFeature::flushCache();
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_features')) {
            return;
        }

        Schema::table('app_features', function (Blueprint $table) {
            if (Schema::hasColumn('app_features', 'ad_unit_id_ios')) {
                $table->dropColumn('ad_unit_id_ios');
            }
            if (Schema::hasColumn('app_features', 'ad_unit_id_android')) {
                $table->dropColumn('ad_unit_id_android');
            }
        });

        AppFeature::flushCache();
    }
};
