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
        if (Schema::hasTable('app_feedbacks')) {
            if (!Schema::hasColumn('app_feedbacks', 'feedback_type')) {
                Schema::table('app_feedbacks', function (Blueprint $table) {
                    $table->string('feedback_type', 30)
                        ->default('vip_survey')
                        ->after('id')
                        ->index()
                        ->comment('vip_survey: Khảo sát nhận VIP | quick_feedback: Góp ý chưa hài lòng từ popup 2 nhánh');
                });
            }

            $driver = DB::getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE app_feedbacks MODIFY user_id BIGINT UNSIGNED NULL');
                DB::statement('ALTER TABLE app_feedbacks MODIFY favorite_feature VARCHAR(150) NULL');
            }
        }

        if (Schema::hasTable('app_features')) {
            $exists = DB::table('app_features')->where('code', 'app_review_prompt')->exists();
            if (!$exists) {
                $now = now();
                DB::table('app_features')->insert([
                    'code' => 'app_review_prompt',
                    'name' => 'Phản hồi 2 nhánh & Đánh giá ứng dụng',
                    'group' => 'account',
                    'enabled_android' => true,
                    'enabled_ios' => true,
                    'enabled_dev' => true,
                    'disabled_mode' => 'hide',
                    'disabled_message' => null,
                    'sort_order' => 20,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                AppFeature::flushCache();
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_feedbacks') && Schema::hasColumn('app_feedbacks', 'feedback_type')) {
            Schema::table('app_feedbacks', function (Blueprint $table) {
                $table->dropIndex(['feedback_type']);
                $table->dropColumn('feedback_type');
            });
        }

        if (Schema::hasTable('app_features')) {
            DB::table('app_features')->where('code', 'app_review_prompt')->delete();
            AppFeature::flushCache();
        }
    }
};
