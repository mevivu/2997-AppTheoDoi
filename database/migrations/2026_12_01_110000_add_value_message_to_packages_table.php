<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEFAULT_SUFFIX = 'Giúp cha mẹ đồng hành cùng con phát triển toàn diện Thân – Tâm – Trí, khám phá tiềm năng và định hướng nghề nghiệp tương lai.';

    public function up(): void
    {
        if (!Schema::hasTable('packages')) {
            return;
        }

        if (!Schema::hasColumn('packages', 'value_message')) {
            Schema::table('packages', function (Blueprint $table) {
                $table->string('value_message', 500)
                    ->nullable()
                    ->after('description')
                    ->comment('Thông điệp giá trị hiển thị trên thẻ gói (hỗ trợ biến {daily_price})');
            });
        }

        // Seed giá trị khởi tạo an toàn cho các gói trả phí hiện có chưa nhập value_message
        // (không ghi đè nếu Admin đã cấu hình trước đó).
        $packages = DB::table('packages')
            ->whereNull('value_message')
            ->whereNotIn('type', ['0', 'trial', 'normal'])
            ->get(['id', 'type', 'price', 'discount_type', 'discount_value']);

        foreach ($packages as $pkg) {
            $months = is_numeric($pkg->type) ? (int) $pkg->type : 0;
            if ($months <= 0) {
                continue;
            }

            $price = (float) ($pkg->price ?? 0);
            $discountValue = (float) ($pkg->discount_value ?? 0);
            $finalPrice = $price;

            if (($pkg->discount_type ?? 'none') === 'percent' && $discountValue > 0) {
                $finalPrice = max(0, round($price - ($price * ($discountValue / 100))));
            } elseif (($pkg->discount_type ?? 'none') === 'fixed' && $discountValue > 0) {
                $finalPrice = max(0, round($price - $discountValue));
            }

            $days = $months * 30;
            $daily = ($days > 0 && $finalPrice > 0) ? (int) round($finalPrice / $days) : 0;

            $message = $daily > 0
                ? 'Chỉ ' . number_format($daily, 0, ',', '.') . ' đ/ngày - ' . self::DEFAULT_SUFFIX
                : self::DEFAULT_SUFFIX;

            DB::table('packages')
                ->where('id', $pkg->id)
                ->update(['value_message' => $message]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('packages')) {
            return;
        }

        if (Schema::hasColumn('packages', 'value_message')) {
            Schema::table('packages', function (Blueprint $table) {
                $table->dropColumn('value_message');
            });
        }
    }
};
