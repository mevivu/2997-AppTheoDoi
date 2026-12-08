<?php

namespace App\Console\Commands;

use App\Enums\Notification\MessageType;
use App\Enums\Notification\NotificationStatus;
use App\Enums\User\UserStatus;
use App\Traits\UseLog;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Cronjob định kỳ ngày 01 hàng tháng nhắc phụ huynh cân đo & cập nhật Chỉ số thể chất (PQ):
 * - Pha 1 (02:30 sáng ngày 1 — --defer-push): Chạy giờ thấp điểm, quét chunkById(1000) và bulk-insert
 *   vào bảng notifications với is_pushed = true để không làm đổ chuông điện thoại phụ huynh lúc 2h30 sáng.
 * - Pha 2 (08:00 sáng ngày 1 — --release-push): Bù các tài khoản mới đăng ký (nếu có) và mở khóa
 *   is_pushed = false bằng 1 câu lệnh SQL nhẹ để notification:send-push đẩy FCM Multicast đúng 08:00 sáng.
 */
class SendMonthlyPqReminderCommand extends Command
{
    use UseLog;

    public const DEFAULT_TITLE = 'Đầu tháng rồi bố mẹ ơi!';
    public const DEFAULT_MESSAGE = "Đừng quên cân đo và nhập chiều cao, cân nặng của con vào app Chăm con 360 tại mục Chỉ số thể chất (PQ), để theo dõi sát sao quá trình phát triển của bé nhé.\nNgoài ra phụ huynh hãy dành thêm chút thời gian đo sức bền và sức mạnh cho con để cập nhật cùng chiều cao, cân nặng hàng tháng (xem HDSD trong app).\nCập nhật xong bố mẹ vào tiện ích dự đoán, xem thử con mình trưởng thành cao được bao nhiêu!\nMỗi lần cập nhật là thêm một bước đồng hành cùng con cao lớn, khỏe mạnh.\nTrân trọng,\nĐội ngũ Chăm con 360";

    protected $signature = 'notification:monthly-pq-reminder
                            {--chunk=1000 : Số lượng khách hàng xử lý mỗi batch (mặc định: 1000)}
                            {--user-id= : Chỉ gửi thử nghiệm cho 1 user_id cụ thể}
                            {--defer-push : Tạo sẵn bản ghi vào DB nhưng giữ is_pushed = true để chờ --release-push lúc 08:00 sáng}
                            {--release-push : Mở khóa is_pushed = false cho lô thông báo đầu tháng để bắn Push FCM}
                            {--force : Bỏ qua kiểm tra chống trùng trong tháng khi cần test thủ công}
                            {--dry-run : Quét và đếm số khách hàng hợp lệ mà không ghi DB}';

    protected $description = 'Tạo và điều phối gửi thông báo nhắc cập nhật Chỉ số thể chất (PQ) định kỳ ngày 1 hàng tháng';

    public function handle(): int
    {
        $startTime = microtime(true);

        try {
            $chunkSize = max(100, (int) $this->option('chunk'));
            $targetUserId = $this->option('user-id') !== null && $this->option('user-id') !== ''
                ? (int) $this->option('user-id')
                : null;
            $deferPush = (bool) $this->option('defer-push');
            $releasePush = (bool) $this->option('release-push');
            $force = (bool) $this->option('force');
            $dryRun = (bool) $this->option('dry-run');

            $title = (string) config('notifications.monthly_pq_reminder.title', self::DEFAULT_TITLE);
            $message = (string) config('notifications.monthly_pq_reminder.message', self::DEFAULT_MESSAGE);
            $now = Carbon::now();

            if ($releasePush) {
                return $this->handleReleasePush(
                    title: $title,
                    message: $message,
                    now: $now,
                    chunkSize: $chunkSize,
                    targetUserId: $targetUserId,
                    force: $force,
                    dryRun: $dryRun,
                    startTime: $startTime
                );
            }

            return $this->handleGenerateNotifications(
                title: $title,
                message: $message,
                now: $now,
                chunkSize: $chunkSize,
                targetUserId: $targetUserId,
                deferPush: $deferPush,
                force: $force,
                dryRun: $dryRun,
                startTime: $startTime
            );
        } catch (Throwable $e) {
            $this->error('Lỗi khi chạy notification:monthly-pq-reminder: ' . $e->getMessage());
            $this->logError('[notification:monthly-pq-reminder] Failed: ' . $e->getMessage(), $e);
            return self::FAILURE;
        }
    }

    /**
     * Pha tạo bản ghi thông báo hàng loạt theo lô chunkById (O(1) RAM).
     */
    protected function handleGenerateNotifications(
        string $title,
        string $message,
        Carbon $now,
        int $chunkSize,
        ?int $targetUserId,
        bool $deferPush,
        bool $force,
        bool $dryRun,
        float $startTime
    ): int {
        $query = $this->buildEligibleUsersQuery(
            title: $title,
            now: $now,
            targetUserId: $targetUserId,
            ignoreMonthlyDuplicateCheck: $force
        );

        $totalEligible = (clone $query)->count();
        $modeLabel = $deferPush
            ? 'TẠO SẴN DB GIỜ THẤP ĐIỂM (CHỜ 08:00 SÁNG ĐẨY PUSH)'
            : 'TẠO DB & ĐẨY PUSH NGAY';

        $this->info('=================================================');
        $this->info('THÔNG BÁO ĐỊNH KỲ ĐẦU THÁNG: CHỈ SỐ THỂ CHẤT (PQ)');
        $this->info('=================================================');
        $this->info("Chế độ vận hành        : {$modeLabel}");
        $this->info("Tháng áp dụng          : {$now->format('m/Y')}");
        $this->info("Kích thước mỗi batch   : {$chunkSize} khách hàng");
        $this->info("Số khách hàng hợp lệ   : {$totalEligible}");

        if ($totalEligible === 0) {
            $this->info('Tất cả khách hàng hợp lệ đã có thông báo PQ trong tháng này hoặc danh sách trống.');
            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->warn("[DRY RUN] Sẽ tạo {$totalEligible} thông báo (không ghi vào DB).");
            return self::SUCCESS;
        }

        $insertedCount = 0;
        $batchIndex = 0;
        $hasTypeColumn = Schema::hasColumn('notifications', 'type');
        $hasIsPushedColumn = Schema::hasColumn('notifications', 'is_pushed');
        $timestampStr = $now->toDateTimeString();

        $query->select('users.id')
            ->orderBy('users.id')
            ->chunkById($chunkSize, function ($users) use (
                $title,
                $message,
                $deferPush,
                $hasTypeColumn,
                $hasIsPushedColumn,
                $timestampStr,
                &$insertedCount,
                &$batchIndex,
                $totalEligible
            ) {
                $rows = [];
                foreach ($users as $user) {
                    $row = [
                        'user_id' => $user->id,
                        'title' => $title,
                        'message' => $message,
                        'status' => NotificationStatus::NOT_READ->value,
                        'created_at' => $timestampStr,
                        'updated_at' => $timestampStr,
                    ];
                    if ($hasTypeColumn) {
                        $row['type'] = MessageType::UNCLASSIFIED->value;
                    }
                    if ($hasIsPushedColumn) {
                        // Khi --defer-push = true (chạy lúc 02:30 sáng), tạm đánh dấu is_pushed = true
                        // để ngăn notification:send-push bắn chuông điện thoại lúc nửa đêm.
                        $row['is_pushed'] = $deferPush;
                    }
                    $rows[] = $row;
                }

                if (!empty($rows)) {
                    DB::table('notifications')->insert($rows);
                    $batchCount = count($rows);
                    $insertedCount += $batchCount;
                    $batchIndex++;
                    $this->line("-> Batch #{$batchIndex}: đã tạo {$batchCount} thông báo ({$insertedCount}/{$totalEligible})");
                }
            }, 'users.id', 'id');

        $elapsed = round(microtime(true) - $startTime, 2);
        $summary = "Đã tạo {$insertedCount} thông báo PQ đầu tháng ({$modeLabel}) trong {$elapsed}s.";
        $this->info($summary);
        $this->logInfo("[notification:monthly-pq-reminder] {$summary}");

        return self::SUCCESS;
    }

    /**
     * Pha mở khóa lúc 08:00 sáng:
     * 1. Tự động bù thông báo cho các khách hàng mới đăng ký từ sau 02:30 sáng (hoặc dự phòng nếu ca 02:30 chưa chạy).
     * 2. Chuyển các bản ghi tạo sẵn ở ca rạng sáng sang is_pushed = false (chỉ mở khóa 1 lần duy nhất mỗi kỳ tháng).
     */
    protected function handleReleasePush(
        string $title,
        string $message,
        Carbon $now,
        int $chunkSize,
        ?int $targetUserId,
        bool $force,
        bool $dryRun,
        float $startTime
    ): int {
        $releaseCacheKey = sprintf(
            'monthly_pq_reminder_released_%s_%s',
            $now->format('Y_m'),
            $targetUserId !== null ? 'u' . $targetUserId : 'all'
        );

        if (!$force && !$dryRun && Cache::get($releaseCacheKey) === true) {
            $this->info("Lô thông báo PQ tháng {$now->format('m/Y')} đã được mở khóa đẩy Push trước đó. Bỏ qua.");
            return self::SUCCESS;
        }

        $monthStart = $now->copy()->startOfMonth()->toDateTimeString();
        $releaseTimestamp = $now->toDateTimeString();

        $unlockQuery = DB::table('notifications')
            ->where('title', $title)
            ->where('is_pushed', true)
            ->whereBetween('created_at', [$monthStart, $releaseTimestamp]);

        if ($targetUserId !== null) {
            $unlockQuery->where('user_id', $targetUserId);
        }

        $preGeneratedCount = (clone $unlockQuery)->count();

        // Kiểm tra thêm khách hàng mới chưa có bản ghi trong tháng này (đăng ký sau 02:30 hoặc fallback)
        $missingUsersQuery = $this->buildEligibleUsersQuery(
            title: $title,
            now: $now,
            targetUserId: $targetUserId,
            ignoreMonthlyDuplicateCheck: false
        );
        $missingCount = (clone $missingUsersQuery)->count();

        if ($dryRun) {
            $this->warn("[DRY RUN] Sẽ mở khóa Push cho {$preGeneratedCount} bản ghi tạo sẵn và tạo bù {$missingCount} bản ghi mới.");
            return self::SUCCESS;
        }

        $unlockedCount = 0;
        if ($preGeneratedCount > 0) {
            $unlockedCount = $unlockQuery->update([
                'is_pushed' => false,
                'created_at' => $releaseTimestamp,
                'updated_at' => $releaseTimestamp,
            ]);
        }

        $toppedUpCount = 0;
        if ($missingCount > 0) {
            $hasTypeColumn = Schema::hasColumn('notifications', 'type');
            $hasIsPushedColumn = Schema::hasColumn('notifications', 'is_pushed');

            $missingUsersQuery->select('users.id')
                ->orderBy('users.id')
                ->chunkById($chunkSize, function ($users) use (
                    $title,
                    $message,
                    $hasTypeColumn,
                    $hasIsPushedColumn,
                    $releaseTimestamp,
                    &$toppedUpCount
                ) {
                    $rows = [];
                    foreach ($users as $user) {
                        $row = [
                            'user_id' => $user->id,
                            'title' => $title,
                            'message' => $message,
                            'status' => NotificationStatus::NOT_READ->value,
                            'created_at' => $releaseTimestamp,
                            'updated_at' => $releaseTimestamp,
                        ];
                        if ($hasTypeColumn) {
                            $row['type'] = MessageType::UNCLASSIFIED->value;
                        }
                        if ($hasIsPushedColumn) {
                            $row['is_pushed'] = false;
                        }
                        $rows[] = $row;
                    }
                    if (!empty($rows)) {
                        DB::table('notifications')->insert($rows);
                        $toppedUpCount += count($rows);
                    }
                }, 'users.id', 'id');
        }

        // Đánh dấu đã mở khóa Push của kỳ tháng này (TTL 35 ngày) để chống bắn lại nếu gọi nhầm lần 2
        Cache::put($releaseCacheKey, true, $now->copy()->addDays(35));

        $elapsed = round(microtime(true) - $startTime, 2);
        $summary = "Đã mở khóa đẩy Push FCM cho {$unlockedCount} thông báo tạo sẵn và tạo bù {$toppedUpCount} thông báo mới trong {$elapsed}s.";
        $this->info($summary);
        $this->logInfo("[notification:monthly-pq-reminder --release-push] {$summary}");

        return self::SUCCESS;
    }

    /**
     * Xây dựng query lọc khách hàng hợp lệ (không bị khóa, đang active, chưa nhận thông báo PQ trong tháng này).
     */
    protected function buildEligibleUsersQuery(
        string $title,
        Carbon $now,
        ?int $targetUserId,
        bool $ignoreMonthlyDuplicateCheck
    ): Builder {
        $query = DB::table('users');

        if ($targetUserId !== null) {
            $query->where('users.id', $targetUserId);
        } else {
            if (Schema::hasColumn('users', 'active')) {
                $query->where('users.active', true);
            }
            if (Schema::hasColumn('users', 'status')) {
                $query->where(function (Builder $q) {
                    $q->whereNull('users.status')
                        ->orWhere('users.status', '!=', UserStatus::Lock->value);
                });
            }
        }

        if (!$ignoreMonthlyDuplicateCheck) {
            $monthStart = $now->copy()->startOfMonth()->toDateTimeString();
            $monthEnd = $now->copy()->endOfMonth()->toDateTimeString();

            $query->whereNotExists(function (Builder $sub) use ($title, $monthStart, $monthEnd) {
                $sub->select(DB::raw(1))
                    ->from('notifications')
                    ->whereColumn('notifications.user_id', 'users.id')
                    ->where('notifications.title', $title)
                    ->whereBetween('notifications.created_at', [$monthStart, $monthEnd]);
            });
        }

        return $query;
    }
}
