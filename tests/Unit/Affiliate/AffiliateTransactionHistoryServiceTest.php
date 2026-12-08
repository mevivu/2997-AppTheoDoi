<?php

namespace Tests\Unit\Affiliate;

use App\Enums\Transaction\TransactionEnumService;
use App\Enums\Transaction\TransactionStatus;
use App\Enums\Transaction\TransactionType;
use App\Models\AffiliateHistory;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Affiliate\AffiliateTransactionHistoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AffiliateTransactionHistoryServiceTest extends TestCase
{
    protected AffiliateTransactionHistoryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        DB::purge('sqlite');
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');

        Schema::connection('sqlite')->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('fullname')->nullable();
            $table->unsignedBigInteger('referrer_id')->nullable();
            $table->decimal('wallet_balance', 15, 0)->default(0);
            $table->boolean('pending_referral_reward')->default(false);
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('affiliate_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('source_user_id')->nullable();
            $table->decimal('amount', 15, 0);
            $table->decimal('balance_after', 15, 0)->default(0);
            $table->string('type', 50);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('package_id')->nullable();
            $table->string('code', 191)->unique();
            $table->decimal('amount', 15, 0);
            $table->decimal('tax_amount', 15, 0)->default(0);
            $table->decimal('net_amount', 15, 0)->default(0);
            $table->string('type', 50)->default('payment');
            $table->string('is_deleted', 30)->default('deleted');
            $table->string('status', 30)->default('pending');
            $table->string('service', 50)->default('NORMAL');
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_name', 150)->nullable();
            $table->date('scheduled_payout_date')->nullable();
            $table->text('admin_note')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        $this->service = new AffiliateTransactionHistoryService();
    }

    protected function makeUser(array $attrs): User
    {
        $user = new User();
        $user->forceFill($attrs);
        User::withoutEvents(static function () use ($user) {
            $user->save();
        });
        return $user;
    }

    public function test_summary_excludes_withdraw_refund_from_total_earned_and_isolates_user(): void
    {
        $partner = $this->makeUser([
            'fullname' => 'Đối Tác Chính',
            'wallet_balance' => 1050000,
        ]);
        $f1Done = $this->makeUser([
            'fullname' => 'Mẹ Bỉm F1',
            'referrer_id' => $partner->id,
            'pending_referral_reward' => false,
        ]);
        $this->makeUser([
            'fullname' => 'Mẹ Mới Chờ Hồ Sơ Con',
            'referrer_id' => $partner->id,
            'pending_referral_reward' => true,
        ]);
        $otherPartner = $this->makeUser([
            'fullname' => 'Đối Tác Khác',
            'wallet_balance' => 9000000,
        ]);

        // 1) Dòng 0đ pending -> không được lọt vào danh sách giao dịch tiền tệ
        AffiliateHistory::create([
            'user_id' => $partner->id,
            'source_user_id' => $f1Done->id,
            'amount' => 0,
            'balance_after' => 0,
            'type' => 'referral_pending',
            'description' => 'Đang chờ tạo hồ sơ con',
        ]);

        // 2) Thưởng giới thiệu F1 (+50.000) + Hoa hồng mua gói (+3.000.000) = Tổng thực kiếm 3.050.000đ
        AffiliateHistory::create([
            'user_id' => $partner->id,
            'source_user_id' => $f1Done->id,
            'amount' => 50000,
            'balance_after' => 50000,
            'type' => 'referral_register',
            'description' => 'Thưởng giới thiệu F1',
        ]);
        AffiliateHistory::create([
            'user_id' => $partner->id,
            'source_user_id' => $f1Done->id,
            'amount' => 3000000,
            'balance_after' => 3050000,
            'type' => 'package_commission',
            'description' => 'Hoa hồng mua gói VIP 1 năm',
        ]);

        // 3) Lệnh rút 1.000.000đ ĐÃ CHI TRẢ (confirmed)
        AffiliateHistory::create([
            'user_id' => $partner->id,
            'amount' => -1000000,
            'balance_after' => 2050000,
            'type' => 'withdraw_request',
            'description' => 'Yêu cầu rút tiền [WD20261201AAAA1] về Vietcombank (STK: 0123456789)',
        ]);
        Transaction::create([
            'code' => 'WD20261201AAAA1',
            'user_id' => $partner->id,
            'amount' => 1000000,
            'tax_amount' => 100000,
            'net_amount' => 900000,
            'type' => TransactionType::Withdraw,
            'status' => TransactionStatus::Confirmed,
            'service' => TransactionEnumService::NORMAL,
            'bank_name' => 'Vietcombank',
            'bank_account_number' => '0123456789',
            'bank_account_name' => 'DOI TAC CHINH',
            'scheduled_payout_date' => '2026-12-03',
            'processed_at' => '2026-12-03 10:30:00',
            'admin_note' => 'UNC VCB 998877',
        ]);

        // 4) Lệnh rút 1.000.000đ BỊ TỪ CHỐI & HOÀN TIỀN (refunded + withdraw_refund)
        AffiliateHistory::create([
            'user_id' => $partner->id,
            'amount' => -1000000,
            'balance_after' => 1050000,
            'type' => 'withdraw_request',
            'description' => 'Yêu cầu rút tiền [WD20261202BBBB2] về MB Bank (STK: 999988887777)',
        ]);
        Transaction::create([
            'code' => 'WD20261202BBBB2',
            'user_id' => $partner->id,
            'amount' => 1000000,
            'type' => TransactionType::Withdraw,
            'status' => TransactionStatus::Refunded,
            'service' => TransactionEnumService::NORMAL,
            'bank_name' => 'MB Bank',
            'bank_account_number' => '999988887777',
            'bank_account_name' => 'DOI TAC CHINH',
            'admin_note' => 'Sai tên chủ tài khoản ngân hàng',
        ]);
        AffiliateHistory::create([
            'user_id' => $partner->id,
            'amount' => 1000000,
            'balance_after' => 2050000,
            'type' => 'withdraw_refund',
            'description' => 'Hoàn tiền lệnh rút [WD20261202BBBB2] do bị từ chối: Sai tên chủ tài khoản ngân hàng',
        ]);

        // 5) Lệnh rút 1.000.000đ ĐANG CHỜ CHI TRẢ (pending)
        AffiliateHistory::create([
            'user_id' => $partner->id,
            'amount' => -1000000,
            'balance_after' => 1050000,
            'type' => 'withdraw_request',
            'description' => 'Yêu cầu rút tiền [WD20261207CCCC3] về Vietcombank (STK: 0123456789)',
        ]);
        Transaction::create([
            'code' => 'WD20261207CCCC3',
            'user_id' => $partner->id,
            'amount' => 1000000,
            'type' => TransactionType::Withdraw,
            'status' => TransactionStatus::Pending,
            'service' => TransactionEnumService::NORMAL,
            'bank_name' => 'Vietcombank',
            'bank_account_number' => '0123456789',
            'bank_account_name' => 'DOI TAC CHINH',
            'scheduled_payout_date' => '2026-12-10',
        ]);

        // Giao dịch của user khác -> tuyệt đối không bị gộp vào
        AffiliateHistory::create([
            'user_id' => $otherPartner->id,
            'amount' => 9000000,
            'balance_after' => 9000000,
            'type' => 'package_commission',
            'description' => 'Hoa hồng user khác',
        ]);

        // Kiểm tra filter = all
        $allResult = $this->service->getHistoryForUser($partner, 'all', 1, 15);
        $this->assertSame(3050000.0, $allResult['summary']['total_earned']);
        $this->assertSame(1000000.0, $allResult['summary']['total_withdrawn']);
        $this->assertSame(1000000.0, $allResult['summary']['pending_withdraw']);
        $this->assertSame(1, $allResult['summary']['pending_referrals_count']);
        // 6 dòng tiền tệ (bỏ qua dòng 0đ referral_pending)
        $this->assertCount(6, $allResult['items']);

        // Đảm bảo STK ngân hàng được che bảo mật cả ở meta lẫn câu mô tả
        foreach ($allResult['items'] as $item) {
            $this->assertStringNotContainsString('0123456789', (string) $item['description']);
            $this->assertStringNotContainsString('999988887777', (string) $item['description']);
            if ($item['bank_account_masked'] !== null) {
                $this->assertStringStartsWith('****', $item['bank_account_masked']);
            }
        }

        // Kiểm tra filter = earning (chỉ 2 khoản thu thực, không lẫn withdraw_refund)
        $earningResult = $this->service->getHistoryForUser($partner, 'earning', 1, 15);
        $this->assertCount(2, $earningResult['items']);
        $this->assertSame('Mẹ Bỉm F1', $earningResult['items'][0]['source_user_name']);

        // Kiểm tra filter = withdraw (3 lệnh rút với đủ trạng thái pending / refunded / confirmed + tính fallback thuế 10%)
        $withdrawResult = $this->service->getHistoryForUser($partner, 'withdraw', 1, 15);
        $this->assertCount(3, $withdrawResult['items']);
        $this->assertSame('pending', $withdrawResult['items'][0]['status']);
        $this->assertSame(100000.0, $withdrawResult['items'][0]['tax_amount']);
        $this->assertSame(900000.0, $withdrawResult['items'][0]['net_amount']);
        $this->assertSame('****6789', $withdrawResult['items'][0]['bank_account_masked']);
    }
}
