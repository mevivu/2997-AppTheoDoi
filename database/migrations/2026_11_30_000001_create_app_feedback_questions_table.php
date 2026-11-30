<?php

use App\Enums\Feedback\AppFeedbackFeature;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_feedback_questions')) {
            Schema::create('app_feedback_questions', function (Blueprint $table) {
                $table->id();
                $table->string('question_key', 64)
                    ->nullable()
                    ->unique()
                    ->comment('Khóa nhận diện cho 3 câu mặc định (rating, favorite_feature, improvement_feedback); null với câu thêm mới');
                $table->string('title', 500)->comment('Nội dung câu hỏi khảo sát');
                $table->string('description', 500)->nullable()->comment('Mô tả hoặc gợi ý ngắn bên dưới câu hỏi');
                $table->string('type', 30)->index()->comment('rating | single_choice | multiple_choice | text');
                $table->json('options')->nullable()->comment('Danh sách đáp án lựa chọn (cho single_choice / multiple_choice)');
                $table->string('placeholder', 255)->nullable()->comment('Placeholder gợi ý cho câu nhập văn bản');
                $table->unsignedSmallInteger('max_length')->nullable()->comment('Giới hạn ký tự tối đa cho câu nhập văn bản');
                $table->boolean('is_required')->default(true)->comment('Bắt buộc trả lời hay không');
                $table->boolean('is_active')->default(true)->index()->comment('Bật/tắt hiển thị câu hỏi trên App');
                $table->unsignedInteger('sort_order')->default(0)->index()->comment('Thứ tự hiển thị trên App');
                $table->timestamps();
            });
        }

        // Seed 3 câu hỏi mặc định tương ứng bài khảo sát hiện hành nếu bảng đang trống
        if (Schema::hasTable('app_feedback_questions') && DB::table('app_feedback_questions')->count() === 0) {
            $now = now();
            DB::table('app_feedback_questions')->insert([
                [
                    'question_key' => 'rating',
                    'title' => 'Mức độ hài lòng của bạn với Chăm Con 360?',
                    'description' => null,
                    'type' => 'rating',
                    'options' => null,
                    'placeholder' => null,
                    'max_length' => null,
                    'is_required' => true,
                    'is_active' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'question_key' => 'favorite_feature',
                    'title' => 'Tính năng nào bạn hài lòng nhất khi sử dụng ứng dụng?',
                    'description' => null,
                    'type' => 'single_choice',
                    'options' => json_encode(AppFeedbackFeature::options(), JSON_UNESCAPED_UNICODE),
                    'placeholder' => null,
                    'max_length' => null,
                    'is_required' => true,
                    'is_active' => true,
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'question_key' => 'improvement_feedback',
                    'title' => 'Bạn mong muốn Chăm Con 360 cải thiện điều gì nhất?',
                    'description' => null,
                    'type' => 'text',
                    'options' => null,
                    'placeholder' => 'Nhập góp ý hoặc mong muốn cải thiện của bạn (tối đa 500 ký tự)...',
                    'max_length' => 500,
                    'is_required' => true,
                    'is_active' => true,
                    'sort_order' => 3,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (Schema::hasTable('app_feedbacks')) {
            if (!Schema::hasColumn('app_feedbacks', 'answers')) {
                Schema::table('app_feedbacks', function (Blueprint $table) {
                    $table->json('answers')
                        ->nullable()
                        ->after('improvement_feedback')
                        ->comment('Snapshot danh sách câu hỏi & đáp án động tại thời điểm người dùng gửi khảo sát');
                });
            }

            // Laravel 9 không cài doctrine/dbal -> dùng raw ALTER TABLE cho MySQL/MariaDB để nới lỏng các cột legacy
            $driver = DB::getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE app_feedbacks MODIFY rating TINYINT UNSIGNED NULL DEFAULT NULL');
                DB::statement('ALTER TABLE app_feedbacks MODIFY favorite_feature VARCHAR(255) NULL DEFAULT NULL');
                DB::statement('ALTER TABLE app_feedbacks MODIFY improvement_feedback TEXT NULL');
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_feedbacks') && Schema::hasColumn('app_feedbacks', 'answers')) {
            Schema::table('app_feedbacks', function (Blueprint $table) {
                $table->dropColumn('answers');
            });
        }

        Schema::dropIfExists('app_feedback_questions');
    }
};
