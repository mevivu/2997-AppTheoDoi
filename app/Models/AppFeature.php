<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Cờ bật/tắt chức năng hiển thị trong app, theo từng nền tảng.
 */
class AppFeature extends Model
{
    public const CACHE_KEY = 'app_features_all';

    public const MODE_HIDE = 'hide';
    public const MODE_MAINTENANCE = 'maintenance';

    public const PLATFORM_ANDROID = 'android';
    public const PLATFORM_IOS = 'ios';
    public const PLATFORM_DEV = 'dev';

    public const GROUP_ADS = 'ads';
    public const CODE_ADMOB_MASTER = 'admob_banner';
    public const AD_PLACEMENT_CODES = [
        'admob_banner_home',
        'admob_banner_tool',
        'admob_banner_detail',
    ];
    public const AD_UNIT_SLOTS = [
        'admob_banner_home' => 'home',
        'admob_banner_tool' => 'tool',
        'admob_banner_detail' => 'detail',
    ];
    public const AD_UNIT_ID_REGEX = '/^ca-app-pub-\d{16}\/\d{10}$/';
    public const ADMOB_APP_IDS = [
        self::PLATFORM_ANDROID => 'ca-app-pub-8355736719031297~9517276831',
        self::PLATFORM_IOS => 'ca-app-pub-8355736719031297~8622132875',
    ];

    public const GROUPS = [
        self::GROUP_ADS => 'Quảng cáo (AdMob)',
        'home' => 'Trang chủ',
        'account' => 'Tài khoản',
        'education' => 'Giáo dục',
        'evaluation' => 'Đánh giá toàn diện',
        'utility' => 'Tiện ích',
    ];

    public const AD_META = [
        'admob_banner' => [
            'icon' => 'ti ti-ad-2',
            'color' => '#1F7A80',
            'scope' => 'Toàn bộ ứng dụng (ưu tiên cao nhất)',
            'description' => 'Tắt công tắc tổng sẽ ẩn toàn bộ quảng cáo trên nền tảng tương ứng (tương thích cả bản app cũ và mới). Tài khoản VIP luôn không có quảng cáo.',
        ],
        'admob_banner_home' => [
            'icon' => 'ti ti-home',
            'color' => '#0ea5e9',
            'scope' => 'Trang chủ (Tab Chăm con)',
            'description' => 'Thẻ banner Clay 3D hiển thị ngay dưới thẻ Video giới thiệu trên Trang chủ.',
        ],
        'admob_banner_tool' => [
            'icon' => 'ti ti-tools',
            'color' => '#f59e0b',
            'scope' => 'Tab Công cụ',
            'description' => 'Thẻ banner Clay 3D hiển thị trong màn hình Công cụ chăm con.',
        ],
        'admob_banner_detail' => [
            'icon' => 'ti ti-layout-bottombar',
            'color' => '#8b5cf6',
            'scope' => 'Các trang nội dung, đánh giá & giáo dục',
            'description' => 'Banner mảnh ghim đáy / thẻ trong luồng (tự ẩn khi mở bàn phím & không dính ảnh tải về): Bài viết/Kiến thức, Biểu đồ chiều cao, Phòng khám, Nhật ký & Hồ sơ y tế, Tiêm chủng, Đánh giá AQ/EQ/IQ/PQ, Lịch sử đánh giá, Video giáo dục, Sảnh Game Lật Thẻ.',
        ],
    ];

    protected $table = 'app_features';

    protected $guarded = [];

    protected $casts = [
        'enabled_android' => 'boolean',
        'enabled_ios' => 'boolean',
        'enabled_dev' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Toàn bộ cờ (cache). Dùng cho API public.
     */
    public static function allCached()
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            return static::query()->orderBy('sort_order')->orderBy('id')->get();
        });
    }

    public function isAdFeature(): bool
    {
        return $this->group === self::GROUP_ADS
            || $this->code === self::CODE_ADMOB_MASTER
            || in_array($this->code, self::AD_PLACEMENT_CODES, true);
    }

    public function isAdMaster(): bool
    {
        return $this->code === self::CODE_ADMOB_MASTER;
    }

    public function adMeta(): array
    {
        return self::AD_META[$this->code] ?? [
            'icon' => 'ti ti-ad-2',
            'color' => '#1F7A80',
            'scope' => 'Quảng cáo AdMob',
            'description' => '',
        ];
    }

    public static function isValidAdUnitId(?string $value): bool
    {
        if ($value === null) {
            return true;
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return true;
        }

        return preg_match(self::AD_UNIT_ID_REGEX, $trimmed) === 1;
    }

    public static function normalizeAdUnitId(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        return preg_match(self::AD_UNIT_ID_REGEX, $trimmed) === 1 ? $trimmed : null;
    }

    /**
     * Xây payload cấu hình Ad Unit ID theo từng nền tảng (Android / iOS)
     * để trả kèm trong GET /api/v1/app-features mà không tốn thêm query.
     */
    public static function adMobPayload(iterable $all): array
    {
        $android = ['home' => null, 'tool' => null, 'detail' => null];
        $ios = ['home' => null, 'tool' => null, 'detail' => null];

        foreach ($all as $feature) {
            if (!($feature instanceof self)) {
                continue;
            }
            $slot = self::AD_UNIT_SLOTS[$feature->code] ?? null;
            if ($slot === null) {
                continue;
            }
            $android[$slot] = self::normalizeAdUnitId($feature->ad_unit_id_android);
            $ios[$slot] = self::normalizeAdUnitId($feature->ad_unit_id_ios);
        }

        return [
            self::PLATFORM_ANDROID => $android,
            self::PLATFORM_IOS => $ios,
        ];
    }

    public function isEnabledFor(string $platform): bool
    {
        return match ($platform) {
            self::PLATFORM_IOS => (bool) $this->enabled_ios,
            self::PLATFORM_DEV => (bool) $this->enabled_dev,
            default => (bool) $this->enabled_android,
        };
    }

    public static function normalizePlatform(?string $platform, ?string $env = null): string
    {
        $target = strtolower((string) ($env ?: $platform));
        if ($target === self::PLATFORM_DEV || in_array($target, ['development', 'debug', 'local', 'staging'])) {
            return self::PLATFORM_DEV;
        }

        return $target === self::PLATFORM_IOS
            ? self::PLATFORM_IOS
            : self::PLATFORM_ANDROID;
    }
}
