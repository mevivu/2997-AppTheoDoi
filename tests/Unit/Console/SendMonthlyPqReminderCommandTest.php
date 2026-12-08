<?php

namespace Tests\Unit\Console;

use App\Console\Commands\SendMonthlyPqReminderCommand;
use App\Enums\Notification\NotificationStatus;
use App\Enums\User\UserStatus;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SendMonthlyPqReminderCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        DB::purge('sqlite');
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');

        Schema::connection('sqlite')->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('fullname')->nullable();
            $table->boolean('active')->default(true);
            $table->tinyInteger('status')->nullable();
            $table->string('device_token')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('title');
            $table->text('message');
            $table->tinyInteger('status')->default(NotificationStatus::NOT_READ->value);
            $table->string('type', 50)->default('unclassified');
            $table->boolean('is_pushed')->default(false);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_two_phase_0230_pregenerate_and_0800_release_push_is_idempotent_and_skips_locked_users(): void
    {
        // Giả lập 02:30 sáng ngày 01/01/2027
        Carbon::setTestNow(Carbon::create(2027, 1, 1, 2, 30, 0, 'Asia/Ho_Chi_Minh'));

        $activeUser1 = DB::table('users')->insertGetId([
            'fullname' => 'Bố Minh',
            'active' => true,
            'status' => UserStatus::Active->value,
        ]);
        $activeUser2 = DB::table('users')->insertGetId([
            'fullname' => 'Mẹ Lan',
            'active' => true,
            'status' => null,
        ]);
        // Tài khoản bị khóa -> không gửi
        $lockedUser = DB::table('users')->insertGetId([
            'fullname' => 'Tài Khoản Bị Khóa',
            'active' => true,
            'status' => UserStatus::Lock->value,
        ]);
        // Tài khoản bị vô hiệu hóa -> không gửi
        $inactiveFlagUser = DB::table('users')->insertGetId([
            'fullname' => 'Tài Khoản Tắt Active',
            'active' => false,
            'status' => UserStatus::Active->value,
        ]);

        // 1) Kiểm tra --dry-run không ghi DB
        $dryCode = Artisan::call('notification:monthly-pq-reminder', [
            '--defer-push' => true,
            '--dry-run' => true,
        ]);
        $this->assertSame(0, $dryCode);
        $this->assertSame(0, DB::table('notifications')->count());

        // 2) Ca 02:30 sáng: Tạo sẵn bản ghi với --defer-push (is_pushed = true để không reo chuông đêm)
        $exitCode = Artisan::call('notification:monthly-pq-reminder', [
            '--defer-push' => true,
            '--chunk' => 100,
        ]);
        $this->assertSame(0, $exitCode);

        $rows = DB::table('notifications')->orderBy('user_id')->get();
        $this->assertCount(2, $rows);
        $this->assertSame([$activeUser1, $activeUser2], $rows->pluck('user_id')->map(fn ($v) => (int) $v)->all());
        $this->assertFalse($rows->pluck('user_id')->contains($lockedUser));
        $this->assertFalse($rows->pluck('user_id')->contains($inactiveFlagUser));

        foreach ($rows as $row) {
            $this->assertSame('Đầu tháng rồi bố mẹ ơi!', $row->title);
            $this->assertStringContainsString('Chỉ số thể chất (PQ)', $row->message);
            $this->assertStringContainsString('Đội ngũ Chăm con 360', $row->message);
            $this->assertSame(1, (int) $row->is_pushed);
        }

        // 3) Chạy lại lần 2 trong cùng tháng -> Chống trùng 100% (vẫn chỉ 2 bản ghi)
        Artisan::call('notification:monthly-pq-reminder', ['--defer-push' => true]);
        $this->assertSame(2, DB::table('notifications')->count());

        // 4) Có thêm 1 khách hàng mới đăng ký lúc 07:15 sáng ngày 1
        Carbon::setTestNow(Carbon::create(2027, 1, 1, 7, 15, 0, 'Asia/Ho_Chi_Minh'));
        $newMorningUser = DB::table('users')->insertGetId([
            'fullname' => 'Mẹ Mới Đăng Ký Buổi Sáng',
            'active' => true,
            'status' => UserStatus::Active->value,
        ]);

        // 5) Đúng 08:00 sáng: chạy --release-push -> mở khóa 2 bản ghi cũ + bù 1 bản ghi mới sang is_pushed = false
        Carbon::setTestNow(Carbon::create(2027, 1, 1, 8, 0, 0, 'Asia/Ho_Chi_Minh'));
        $releaseCode = Artisan::call('notification:monthly-pq-reminder', [
            '--release-push' => true,
        ]);
        $this->assertSame(0, $releaseCode);

        $afterRelease = DB::table('notifications')->orderBy('user_id')->get();
        $this->assertCount(3, $afterRelease);
        $this->assertSame(
            [$activeUser1, $activeUser2, $newMorningUser],
            $afterRelease->pluck('user_id')->map(fn ($v) => (int) $v)->all()
        );
        foreach ($afterRelease as $row) {
            $this->assertSame(0, (int) $row->is_pushed);
        }

        // 6) Giả lập notification:send-push đã gửi xong (đổi is_pushed = true), sau đó ai đó gọi lại --release-push lúc 09:00
        // -> Cache kỳ tháng chặn lại, KHÔNG bật lại is_pushed = false lần 2!
        DB::table('notifications')->update(['is_pushed' => true]);
        Carbon::setTestNow(Carbon::create(2027, 1, 1, 9, 0, 0, 'Asia/Ho_Chi_Minh'));
        Artisan::call('notification:monthly-pq-reminder', ['--release-push' => true]);
        $this->assertSame(0, DB::table('notifications')->where('is_pushed', false)->count());
    }

    public function test_kernel_registers_monthly_0230_and_0800_schedules(): void
    {
        $schedule = app(Schedule::class);
        $events = collect($schedule->events());

        $deferEvent = $events->first(fn ($e) => str_contains($e->command ?? '', 'notification:monthly-pq-reminder --defer-push'));
        $releaseEvent = $events->first(fn ($e) => str_contains($e->command ?? '', 'notification:monthly-pq-reminder --release-push'));

        $this->assertNotNull($deferEvent, 'Phải có lịch chạy lúc 02:30 sáng ngày 1 hàng tháng');
        $this->assertSame('30 2 1 * *', $deferEvent->expression);

        $this->assertNotNull($releaseEvent, 'Phải có lịch mở khóa Push lúc 08:00 sáng ngày 1 hàng tháng');
        $this->assertSame('0 8 1 * *', $releaseEvent->expression);
    }
}
