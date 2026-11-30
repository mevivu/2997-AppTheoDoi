<?php

use App\Enums\Setting\SettingGroup;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function settings(): array
    {
        $now = now();
        $group = defined(SettingGroup::class . '::Evaluation') ? SettingGroup::Evaluation : 13;

        return [
            [
                'setting_key' => 'app_intro_tour_video',
                'setting_name' => 'Video giới thiệu tính năng ứng dụng (Màn hình chính)',
                'plain_value' => '',
                'desc' => 'Đường dẫn video tour giới thiệu tổng quan các chức năng chính của ứng dụng Chăm Con 360 trên Màn hình chính (Cloudflare R2 hoặc YouTube). Để trống sẽ tự ẩn thẻ video trên App.',
                'type_input' => 1,
                'type_data' => null,
                'group' => $group,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'setting_key' => 'app_intro_tour_title',
                'setting_name' => 'Tiêu đề thẻ Video giới thiệu ứng dụng',
                'plain_value' => 'Khám phá Chăm Con 360',
                'desc' => 'Tiêu đề hiển thị trên thẻ Video giới thiệu ở Màn hình chính và màn xem video',
                'type_input' => 1,
                'type_data' => null,
                'group' => $group,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'setting_key' => 'app_intro_tour_desc',
                'setting_name' => 'Mô tả nội dung Video giới thiệu ứng dụng',
                'plain_value' => '<p>Video tour ngắn gọn giúp ba mẹ nắm nhanh toàn bộ tính năng nổi bật trên <strong>Chăm Con 360</strong>:</p><ul><li><strong>Đánh giá 5 chỉ số vàng</strong>: Thể chất (PQ), Trí tuệ (IQ), Cảm xúc (EQ), Vượt khó (AQ) và Học bạ (GPA).</li><li><strong>Dự đoán chiều cao chuẩn WHO</strong> &amp; theo dõi tăng trưởng định kỳ cho bé.</li><li><strong>Lịch tiêm chủng, Sổ tay y tế &amp; Nhật ký khoảnh khắc</strong> đồng hành trọn hành trình khôn lớn.</li><li><strong>Cẩm nang chăm sóc bé</strong> và kho kiến thức nuôi dạy con khoa học.</li></ul>',
                'desc' => 'Nội dung tóm tắt các chức năng chính hiển thị bên dưới video giới thiệu ứng dụng trên App',
                'type_input' => 6,
                'type_data' => null,
                'group' => $group,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];
    }

    public function up(): void
    {
        $group = defined(SettingGroup::class . '::Evaluation') ? SettingGroup::Evaluation : 13;

        foreach ($this->settings() as $setting) {
            $exists = DB::table('settings')
                ->where('setting_key', $setting['setting_key'])
                ->exists();

            if (!$exists) {
                DB::table('settings')->insert($setting);
            } else {
                DB::table('settings')
                    ->where('setting_key', $setting['setting_key'])
                    ->update(['group' => $group]);
            }
        }

        if (defined(Setting::class . '::CACHE_KEY_GET_ALL')) {
            Cache::forget(Setting::CACHE_KEY_GET_ALL);
        }
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('setting_key', array_column($this->settings(), 'setting_key'))
            ->delete();

        if (defined(Setting::class . '::CACHE_KEY_GET_ALL')) {
            Cache::forget(Setting::CACHE_KEY_GET_ALL);
        }
    }
};
