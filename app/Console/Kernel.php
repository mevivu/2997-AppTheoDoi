<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param Schedule $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
        $schedule->command('package:update-expired')->everyMinute();
        $schedule->command('otp:clean')->daily();
        $schedule->command('notification:send-push')->everyMinute()->withoutOverlapping();
        $schedule->command('session:clean-deleted --days=0')->everyMinute();
        $schedule->command('notification:clean-old --days=7')->dailyAt('02:00')->withoutOverlapping();
        $schedule->command('memo:calculate-rankings')->everyTwoHours()->withoutOverlapping();
        $schedule->command('parent-rank:calculate')->dailyAt('01:00')->withoutOverlapping();
        $schedule->command('parent-rank:calculate --period=prev --finalize')->cron('30 0 1 1,4,7,10 *')->withoutOverlapping();

        // Thông báo nhắc cập nhật Chỉ số thể chất (PQ) ngày 01 hàng tháng:
        // - 02:30 sáng (giờ thấp điểm, sau khi dọn thông báo cũ lúc 02:00): khởi tạo sẵn bản ghi vào DB theo batch.
        // - 08:00 sáng: mở khóa cờ đẩy Push FCM ra điện thoại phụ huynh đúng giờ sinh hoạt buổi sáng.
        $schedule->command('notification:monthly-pq-reminder --defer-push')
            ->monthlyOn(1, '02:30')
            ->withoutOverlapping();
        $schedule->command('notification:monthly-pq-reminder --release-push')
            ->monthlyOn(1, '08:00')
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
