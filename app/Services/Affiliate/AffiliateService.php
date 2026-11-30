<?php

namespace App\Services\Affiliate;

use App\Admin\Repositories\AffiliateHistory\AffiliateHistoryRepositoryInterface;
use App\Admin\Repositories\Setting\SettingRepositoryInterface;
use App\Admin\Repositories\User\UserRepositoryInterface;
use App\Api\V1\Services\Notification\NotificationServiceInterface;
use App\Enums\User\AffiliateRank;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Service Xử Lý Nghiệp Vụ Hoa Hồng Affiliate
 *
 * Chịu trách nhiệm thực hiện chính sách tính và cộng tiền thưởng hoa hồng
 * khi có thành viên mới đăng ký thông qua mã giới thiệu của người khác.
 */
class AffiliateService implements AffiliateServiceInterface
{
    /**
     * Repository thao tác với bảng lịch sử hoa hồng affiliate
     *
     * @var AffiliateHistoryRepositoryInterface
     */
    protected AffiliateHistoryRepositoryInterface $historyRepository;

    /**
     * Repository thao tác với bảng người dùng (users)
     *
     * @var UserRepositoryInterface
     */
    protected UserRepositoryInterface $userRepository;

    /**
     * Repository thao tác với bảng cấu hình hệ thống (settings)
     *
     * @var SettingRepositoryInterface
     */
    protected SettingRepositoryInterface $settingRepository;

    /**
     * Service xử lý gửi thông báo (in-app và Push notification Firebase)
     *
     * @var NotificationServiceInterface
     */
    protected NotificationServiceInterface $notificationService;

    /**
     * Khởi tạo Service với các Repository và Service phụ thuộc
     *
     * @param AffiliateHistoryRepositoryInterface $historyRepository
     * @param UserRepositoryInterface $userRepository
     * @param SettingRepositoryInterface $settingRepository
     * @param NotificationServiceInterface $notificationService
     */
    public function __construct(
        AffiliateHistoryRepositoryInterface $historyRepository,
        UserRepositoryInterface $userRepository,
        SettingRepositoryInterface $settingRepository,
        NotificationServiceInterface $notificationService
    ) {
        $this->historyRepository = $historyRepository;
        $this->userRepository = $userRepository;
        $this->settingRepository = $settingRepository;
        $this->notificationService = $notificationService;
    }

    /**
     * Xử lý cộng thưởng hoa hồng khi đăng ký tài khoản mới có mã giới thiệu
     *
     * Phương thức này chỉ được gọi trong luồng đăng ký tài khoản (khi người dùng nhập mã giới thiệu hợp lệ).
     * Quy trình xử lý:
     * 1. Kiểm tra người dùng mới có mã người giới thiệu (referrer_id) hay không.
     * 2. Kiểm tra cấu hình Admin: chương trình affiliate có đang bật hay không (affiliate_active).
     * 3. Lấy định mức tiền thưởng do Admin cấu hình (cho người giới thiệu và người mới).
     * 4. Mở Database Transaction với lockForUpdate để đảm bảo an toàn tuyệt đối số dư tài chính.
     * 5. Cộng số dư ví (wallet_balance) và lưu bản ghi lịch sử vào bảng affiliate_histories qua Repository.
     * 6. Gửi thông báo In-app và Push Notification (Firebase) cho người giới thiệu.
     *
     * @param User $newUser Thực thể người dùng mới vừa đăng ký
     * @return bool True nếu thành công, False nếu có lỗi
     */
    public function processRegistrationReward(User $newUser): bool
    {
        // Kiểm tra điều kiện tiên quyết: phải có người giới thiệu
        if (empty($newUser->referrer_id)) {
            return true;
        }

        try {
            // Đọc trạng thái chương trình Affiliate từ CSDL
            $activeSetting = $this->settingRepository->findByField('setting_key', 'affiliate_active');
            $isActive = $activeSetting ? ($activeSetting->plain_value === '1') : true;

            // Nếu Admin tắt chương trình trả thưởng thì dừng xử lý
            if (!$isActive) {
                return true;
            }

            // Đánh dấu user mới đang chờ hoàn thành hồ sơ con trước khi tính hoa hồng cho referrer
            // Cơ chế chống gian lận: không cộng tiền ngay khi đăng ký
            $newUser->pending_referral_reward = true;
            $newUser->save();

            // Ghi nhận lịch sử trạng thái chờ (để admin theo dõi)
            $referrer = User::find($newUser->referrer_id);
            if ($referrer) {
                $newUserName = $newUser->fullname ?: 'Thành viên mới';
                $userCode = $newUser->affiliate_code ?: ($newUser->code ?: 'ID:' . $newUser->id);

                $this->historyRepository->createHistory([
                    'user_id' => $referrer->id,
                    'source_user_id' => $newUser->id,
                    'amount' => 0,
                    'balance_after' => $referrer->wallet_balance ?? 0,
                    'type' => 'referral_pending',
                    'description' => "Thành viên {$newUserName} ({$userCode}) đã đăng ký qua mã giới thiệu — đang chờ hoàn thành hồ sơ con để tính hoa hồng",
                ]);
            }

            return true;
        } catch (Throwable $e) {
            // Ghi log chi tiết khi phát sinh lỗi
            Log::error("Lỗi khi xử lý đánh dấu pending referral reward: " . $e->getMessage(), [
                'user_id' => $newUser->id,
                'referrer_id' => $newUser->referrer_id,
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }

    /**
     * Chuẩn hóa an toàn giá trị số đọc từ bảng settings (xử lý cả chuỗi định dạng 1,000 VND / 12.5% / 12,5).
     */
    public static function parseNumericSetting(mixed $raw, float $default, bool $allowDecimal = false): float
    {
        if ($raw === null) {
            return $default;
        }

        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return $default;
        }

        // Bỏ ký tự tiền tệ, phần trăm và khoảng trắng
        $str = preg_replace('/\b(?:vnđ|vnd|đ)\b/iu', '', $str) ?? $str;
        $str = str_replace(['%', 'đ', 'Đ', ' ', "\u{00A0}"], '', $str);
        $str = trim($str);

        if ($str === '') {
            return $default;
        }

        if (!$allowDecimal) {
            // Chỉ bỏ phần thập phân .0 / .00 chuẩn DB DECIMAL (VD: "1000.00" hoặc "1,000.00" -> "1000"),
            // KHÔNG bao giờ cắt nhóm nghìn 3 chữ số (VD: "1,000" hoặc "1.000").
            if (preg_match('/^\d[\d,]*\.0{1,2}$/', $str)) {
                $str = preg_replace('/\.0{1,2}$/', '', $str) ?? $str;
            }
            $digits = preg_replace('/\D/', '', $str) ?? '';
            return $digits === '' ? $default : (float) $digits;
        }

        // Cho phép số thập phân (VD: % hoa hồng 12.5 hoặc 12,5), nhưng vẫn xử lý nhóm nghìn 1,000 / 1.000.000
        if (preg_match('/^\d+(?:[.,]\d{3})+$/', $str)) {
            $normalized = str_replace([',', '.'], '', $str);
            return is_numeric($normalized) ? (float) $normalized : $default;
        }

        if (preg_match('/^\d+[.,]\d{1,2}$/', $str)) {
            $normalized = str_replace(',', '.', $str);
            return is_numeric($normalized) ? (float) $normalized : $default;
        }

        $normalized = preg_replace('/[^0-9.]/', '', str_replace(',', '.', $str)) ?? '';
        return is_numeric($normalized) ? (float) $normalized : $default;
    }

    /**
     * Định dạng tỷ lệ % hoa hồng gọn gàng (20.0 -> "20%", 12.5 -> "12.5%").
     */
    public function formatCommissionPercent(float $percent): string
    {
        if (abs($percent - round($percent)) < 0.0001) {
            return ((int) round($percent)) . '%';
        }

        return rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.') . '%';
    }

    /**
     * Định dạng tiền tệ VNĐ ngắn gọn (1000 -> "1.000đ").
     */
    public function formatCurrencyVnd(float $amount): string
    {
        return number_format($amount, 0, ',', '.') . 'đ';
    }

    /**
     * Lấy toàn bộ cấu hình 4 cấp bậc mẹ giới thiệu từ CSDL (Doanh số, User F1, % CK hoa hồng, Thưởng user mới)
     *
     * @return array
     */
    public function getRankThresholds(): array
    {
        $keys = [
            'affiliate_sales_bronze', 'affiliate_sales_silver', 'affiliate_sales_gold', 'affiliate_sales_diamond',
            'affiliate_users_bronze', 'affiliate_users_silver', 'affiliate_users_gold', 'affiliate_users_diamond',
            'affiliate_commission_bronze', 'affiliate_commission_silver', 'affiliate_commission_gold', 'affiliate_commission_diamond',
            'affiliate_reward_user_bronze', 'affiliate_reward_user_silver', 'affiliate_reward_user_gold', 'affiliate_reward_user_diamond',
        ];

        $settings = DB::table('settings')->whereIn('setting_key', $keys)->pluck('plain_value', 'setting_key');

        return [
            'sales' => [
                'bronze' => self::parseNumericSetting($settings['affiliate_sales_bronze'] ?? null, 0),
                'silver' => self::parseNumericSetting($settings['affiliate_sales_silver'] ?? null, 10000000),
                'gold' => self::parseNumericSetting($settings['affiliate_sales_gold'] ?? null, 15000000),
                'diamond' => self::parseNumericSetting($settings['affiliate_sales_diamond'] ?? null, 20000000),
            ],
            'users' => [
                'bronze' => (int) round(self::parseNumericSetting($settings['affiliate_users_bronze'] ?? null, 0)),
                'silver' => (int) round(self::parseNumericSetting($settings['affiliate_users_silver'] ?? null, 6000)),
                'gold' => (int) round(self::parseNumericSetting($settings['affiliate_users_gold'] ?? null, 8000)),
                'diamond' => (int) round(self::parseNumericSetting($settings['affiliate_users_diamond'] ?? null, 10000)),
            ],
            'commissions' => [
                'bronze' => self::parseNumericSetting($settings['affiliate_commission_bronze'] ?? null, 10, true),
                'silver' => self::parseNumericSetting($settings['affiliate_commission_silver'] ?? null, 30, true),
                'gold' => self::parseNumericSetting($settings['affiliate_commission_gold'] ?? null, 40, true),
                'diamond' => self::parseNumericSetting($settings['affiliate_commission_diamond'] ?? null, 50, true),
            ],
            'rewards_user' => [
                'bronze' => self::parseNumericSetting($settings['affiliate_reward_user_bronze'] ?? null, 1000),
                'silver' => self::parseNumericSetting($settings['affiliate_reward_user_silver'] ?? null, 3000),
                'gold' => self::parseNumericSetting($settings['affiliate_reward_user_gold'] ?? null, 4000),
                'diamond' => self::parseNumericSetting($settings['affiliate_reward_user_diamond'] ?? null, 5000),
            ],
        ];
    }

    /**
     * Lấy danh sách các mốc doanh số cấu hình của 4 cấp bậc mẹ giới thiệu từ CSDL (VNĐ)
     *
     * @return array [ 'bronze' => float, 'silver' => float, 'gold' => float, 'diamond' => float ]
     */
    public function getRankSalesThresholds(): array
    {
        return $this->getRankThresholds()['sales'];
    }

    /**
     * Lấy danh sách cấu hình chuẩn hóa 4 cấp bậc (1..4) trực tiếp từ CMS settings
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRankConfigs(): array
    {
        $thresholds = $this->getRankThresholds();

        $mapping = [
            ['enum' => AffiliateRank::Silver, 'key' => 'silver', 'setting_key' => 'bronze', 'next_setting_key' => 'silver'],
            ['enum' => AffiliateRank::Gold, 'key' => 'gold', 'setting_key' => 'silver', 'next_setting_key' => 'gold'],
            ['enum' => AffiliateRank::Platinum, 'key' => 'platinum', 'setting_key' => 'gold', 'next_setting_key' => 'diamond'],
            ['enum' => AffiliateRank::Diamond, 'key' => 'diamond', 'setting_key' => 'diamond', 'next_setting_key' => null],
        ];

        $configs = [];
        foreach ($mapping as $item) {
            /** @var AffiliateRank $rankEnum */
            $rankEnum = $item['enum'];
            $settingKey = $item['setting_key'];
            $nextSettingKey = $item['next_setting_key'];
            $nextRankEnum = $rankEnum->getNextRank();

            $commission = (float) ($thresholds['commissions'][$settingKey] ?? 10);
            $rewardUser = (float) ($thresholds['rewards_user'][$settingKey] ?? 1000);
            $minUsers = (int) ($thresholds['users'][$settingKey] ?? 0);
            $minSales = (float) ($thresholds['sales'][$settingKey] ?? 0);

            $nextUsersTarget = $nextSettingKey !== null
                ? (int) ($thresholds['users'][$nextSettingKey] ?? 0)
                : $minUsers;
            $nextSalesTarget = $nextSettingKey !== null
                ? (float) ($thresholds['sales'][$nextSettingKey] ?? 0)
                : $minSales;

            $configs[] = [
                'rank' => $rankEnum->value,
                'key' => $item['key'],
                'setting_key' => $settingKey,
                'name' => $rankEnum->name(),
                'commission_percent' => $commission,
                'commission_formatted' => $this->formatCommissionPercent($commission),
                'reward_user' => $rewardUser,
                'reward_user_formatted' => $this->formatCurrencyVnd($rewardUser),
                'min_users' => $minUsers,
                'min_sales' => $minSales,
                'min_sales_formatted' => $this->formatCurrencyVnd($minSales),
                'next_rank_name' => $nextRankEnum ? $nextRankEnum->name() : '',
                'next_users_target' => $nextUsersTarget,
                'next_sales_target' => $nextSalesTarget,
                'next_sales_target_formatted' => $this->formatCurrencyVnd($nextSalesTarget),
            ];
        }

        return $configs;
    }

    /**
     * Lấy cấu hình quyền lợi của một cấp bậc cụ thể
     *
     * @param AffiliateRank|int|null $rank
     * @param array<int, array<string, mixed>>|null $rankConfigs
     * @return array<string, mixed>
     */
    public function getRankConfigForRank(AffiliateRank|int|null $rank, ?array $rankConfigs = null): array
    {
        $configs = $rankConfigs ?? $this->getRankConfigs();
        $rankValue = $rank instanceof AffiliateRank
            ? $rank->value
            : (int) ($rank ?: AffiliateRank::Silver->value);

        foreach ($configs as $cfg) {
            if ((int) ($cfg['rank'] ?? 0) === $rankValue) {
                return $cfg;
            }
        }

        return $configs[0];
    }

    /**
     * Đồng bộ tự động các con số chính sách (% hoa hồng, thưởng F1, mốc nâng hạng, hạn mức rút tiền)
     * vào nội dung HTML Quy định / Hướng dẫn trước khi trả ra API.
     *
     * @param string $html
     * @param array<int, array<string, mixed>>|null $rankConfigs
     * @param array<string, mixed>|null $withdrawSettings
     * @return string
     */
    public function syncPolicyHtmlWithSettings(string $html, ?array $rankConfigs = null, ?array $withdrawSettings = null): string
    {
        if (trim($html) === '') {
            return $html;
        }

        $ranks = $rankConfigs ?? $this->getRankConfigs();
        $ranksByIndex = [];
        foreach ($ranks as $r) {
            $ranksByIndex[(int) $r['rank']] = $r;
        }

        if ($withdrawSettings === null) {
            $rawWithdraw = DB::table('settings')
                ->whereIn('setting_key', [
                    'affiliate_withdraw_min_balance',
                    'affiliate_withdraw_step_multiple',
                    'affiliate_withdraw_payout_day',
                ])
                ->pluck('plain_value', 'setting_key');

            $minBalance = self::parseNumericSetting($rawWithdraw['affiliate_withdraw_min_balance'] ?? null, 1000000);
            $stepMultiple = self::parseNumericSetting($rawWithdraw['affiliate_withdraw_step_multiple'] ?? null, 1000000);
            $payoutDay = trim((string) ($rawWithdraw['affiliate_withdraw_payout_day'] ?? 'Thứ 5 hàng tuần'));
            if ($payoutDay === '') {
                $payoutDay = 'Thứ 5 hàng tuần';
            }
        } else {
            $minBalance = (float) ($withdrawSettings['min_balance'] ?? $withdrawSettings['withdraw_min_balance'] ?? 1000000);
            $stepMultiple = (float) ($withdrawSettings['step_multiple'] ?? $withdrawSettings['withdraw_step_multiple'] ?? 1000000);
            $payoutDay = trim((string) ($withdrawSettings['payout_day_text'] ?? $withdrawSettings['withdraw_payout_day'] ?? 'Thứ 5 hàng tuần'));
            if ($payoutDay === '') {
                $payoutDay = 'Thứ 5 hàng tuần';
            }
        }

        if ($stepMultiple > $minBalance && $minBalance > 0) {
            $stepMultiple = $minBalance;
        }
        if ($stepMultiple <= 0) {
            $stepMultiple = $minBalance > 0 ? $minBalance : 1000000;
        }

        $commissions = array_map(static fn (array $r) => (float) $r['commission_percent'], $ranks);
        $rewards = array_map(static fn (array $r) => (float) $r['reward_user'], $ranks);

        $minCommission = !empty($commissions) ? min($commissions) : 10.0;
        $maxCommission = !empty($commissions) ? max($commissions) : 50.0;
        $minReward = !empty($rewards) ? min($rewards) : 1000.0;
        $maxReward = !empty($rewards) ? max($rewards) : 5000.0;

        $minBalanceFmt = number_format($minBalance, 0, ',', '.');
        $stepMultipleFmt = number_format($stepMultiple, 0, ',', '.');
        $payoutDayEscaped = htmlspecialchars($payoutDay, ENT_QUOTES, 'UTF-8');

        // 1. Hỗ trợ placeholder động (nếu Admin sử dụng trong CKEditor)
        $placeholders = [
            '{{min_commission}}' => $this->formatCommissionPercent($minCommission),
            '{{max_commission}}' => $this->formatCommissionPercent($maxCommission),
            '{{min_reward}}' => $this->formatCurrencyVnd($minReward),
            '{{max_reward}}' => $this->formatCurrencyVnd($maxReward),
            '{{withdraw_min_balance}}' => $minBalanceFmt . ' VNĐ',
            '{{withdraw_step_multiple}}' => $stepMultipleFmt . ' VNĐ',
            '{{withdraw_payout_day}}' => $payoutDayEscaped,
        ];
        for ($i = 1; $i <= 4; $i++) {
            if (!isset($ranksByIndex[$i])) {
                continue;
            }
            $r = $ranksByIndex[$i];
            $placeholders["{{rank_{$i}_commission}}"] = (string) $r['commission_formatted'];
            $placeholders["{{rank_{$i}_reward}}"] = (string) $r['reward_user_formatted'];
            $placeholders["{{rank_{$i}_users}}"] = number_format((int) $r['min_users'], 0, ',', '.');
            $placeholders["{{rank_{$i}_sales}}"] = (string) $r['min_sales_formatted'];
        }
        $html = strtr($html, $placeholders);

        // 2. Đồng bộ tự động các hàng trong bảng 4 cấp bậc chuẩn của affiliate_terms
        $html = preg_replace_callback('/<tr\b[^>]*>.*?<\/tr>/is', function (array $match) use ($ranksByIndex): string {
            $rowHtml = $match[0];
            if (!preg_match_all('/<td\b[^>]*>.*?<\/td>/is', $rowHtml, $cellMatches) || count($cellMatches[0]) < 4) {
                return $rowHtml;
            }

            $firstCellPlain = trim(html_entity_decode(strip_tags($cellMatches[0][0]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $rankIndex = null;
            if (preg_match('/(?:^|\b)1\.\s*Bạc\b/iu', $firstCellPlain)) {
                $rankIndex = 1;
            } elseif (preg_match('/(?:^|\b)2\.\s*Vàng\b/iu', $firstCellPlain)) {
                $rankIndex = 2;
            } elseif (preg_match('/(?:^|\b)3\.\s*Bạch\s*Kim\b/iu', $firstCellPlain)) {
                $rankIndex = 3;
            } elseif (preg_match('/(?:^|\b)4\.\s*Kim\s*Cương\b/iu', $firstCellPlain)) {
                $rankIndex = 4;
            }

            if ($rankIndex === null || !isset($ranksByIndex[$rankIndex])) {
                return $rowHtml;
            }

            $rankData = $ranksByIndex[$rankIndex];
            $cells = $cellMatches[0];
            $updatedCells = $cells;

            // Cột 2: Điều kiện đạt cấp (HOẶC) cho cấp 2..4
            if ($rankIndex >= 2) {
                $usersFmt = number_format((int) $rankData['min_users'], 0, ',', '.');
                $salesFmt = (string) $rankData['min_sales_formatted'];
                $updatedCells[1] = preg_replace(
                    '/(Đạt\s*<strong[^>]*>)\s*[\d.,]+\s*F1\s*(<\/strong>\s*HOẶC\s*<strong[^>]*>)\s*[\d.,]+\s*(?:đ|VNĐ)\s*(<\/strong>)/iu',
                    '${1}' . $usersFmt . ' F1${2}' . $salesFmt . '${3}',
                    $updatedCells[1],
                    1
                ) ?? $updatedCells[1];
            }

            // Cột 3: Thưởng F1 mới
            $rewardFmt = number_format((float) $rankData['reward_user'], 0, ',', '.');
            $updatedCells[2] = preg_replace(
                '/[\d.,]+\s*(?:VNĐ|đ)\s*\/\s*F1/iu',
                $rewardFmt . ' VNĐ / F1',
                $updatedCells[2],
                1
            ) ?? $updatedCells[2];

            // Cột 4: Hoa hồng mua gói VIP
            $commissionFmt = (string) $rankData['commission_formatted'];
            $updatedCells[3] = preg_replace(
                '/[\d.,]+\s*%/u',
                $commissionFmt,
                $updatedCells[3],
                1
            ) ?? $updatedCells[3];

            $resultRow = $rowHtml;
            for ($c = 1; $c <= 3; $c++) {
                if ($updatedCells[$c] !== $cells[$c]) {
                    $pos = strpos($resultRow, $cells[$c]);
                    if ($pos !== false) {
                        $resultRow = substr_replace($resultRow, $updatedCells[$c], $pos, strlen($cells[$c]));
                    }
                }
            }

            return $resultRow;
        }, $html) ?? $html;

        // 3. Đồng bộ khoảng thưởng F1 & % hoa hồng trong bài Hướng dẫn
        $rewardRangeStr = abs($minReward - $maxReward) < 0.0001
            ? $this->formatCurrencyVnd($minReward) . '/F1'
            : $this->formatCurrencyVnd($minReward) . ' – ' . $this->formatCurrencyVnd($maxReward) . '/F1';

        $commissionRangeStr = abs($minCommission - $maxCommission) < 0.0001
            ? $this->formatCommissionPercent($minCommission)
            : $this->formatCommissionPercent($minCommission) . ' đến ' . $this->formatCommissionPercent($maxCommission);

        $html = preg_replace(
            '/(Nhận\s+từ\s*<strong[^>]*>)\s*[\d.,]+\s*đ\s*(?:[–-]\s*[\d.,]+\s*đ)?\s*\/\s*F1\s*(<\/strong>)/iu',
            '${1}' . $rewardRangeStr . '${2}',
            $html
        ) ?? $html;

        $html = preg_replace(
            '/(chiết\s+khấu\s+từ\s*<strong[^>]*>)\s*[\d.,]+\s*%(?:\s*(?:đến|[–-])\s*[\d.,]+\s*%)?\s*(<\/strong>)/iu',
            '${1}' . $commissionRangeStr . '${2}',
            $html
        ) ?? $html;

        // 4. Đồng bộ hạn mức rút tối thiểu, bội số rút và lịch chi trả
        $html = preg_replace(
            '/(đạt\s+(?:từ|tối\s+thiểu)\s*<strong[^>]*>)\s*[\d.,]+\s*(?:VNĐ|đ)\s*(<\/strong>)/iu',
            '${1}' . $minBalanceFmt . ' VNĐ${2}',
            $html
        ) ?? $html;

        $html = preg_replace(
            '/(bội\s+số\s+của\s*(?:<strong[^>]*>\s*)?)[\d.,]+\s*(?:VNĐ|đ)/iu',
            '${1}' . $stepMultipleFmt . ' VNĐ',
            $html
        ) ?? $html;

        $ex1 = $this->formatCurrencyVnd($stepMultiple);
        $ex2 = $this->formatCurrencyVnd($stepMultiple * 2);
        $ex3 = $this->formatCurrencyVnd($stepMultiple * 3);
        $html = preg_replace(
            '/\(Ví\s+dụ:\s*[\d.,]+đ,\s*[\d.,]+đ,\s*[\d.,]+đ,\.\.\.\)/iu',
            "(Ví dụ: {$ex1}, {$ex2}, {$ex3},...)",
            $html
        ) ?? $html;

        $html = preg_replace(
            '/(chuyển\s+khoản(?:\s+chi\s+trả)?\s+định\s+kỳ\s+vào\s*<strong[^>]*>)[^<]+(<\/strong>)/iu',
            '${1}' . $payoutDayEscaped . '${2}',
            $html
        ) ?? $html;

        return $html;
    }

    /**
     * Xác định Cấp bậc tương ứng theo điều kiện HOẶC:
     * Đạt mốc số lượng User F1 HOẶC đạt mốc Doanh số F1 tích lũy
     *
     * @param float $sales Doanh số F1 tích lũy (VNĐ)
     * @param int $totalUsers Tổng số user F1 đã giới thiệu
     * @return AffiliateRank
     */
    public function calculateRank(float $sales, int $totalUsers = 0): AffiliateRank
    {
        $thresholds = $this->getRankThresholds();
        $salesTh = $thresholds['sales'];
        $usersTh = $thresholds['users'];

        // Cấp 4: Kim Cương: 10.000 user HOẶC 20 triệu VNĐ
        if (($usersTh['diamond'] > 0 && $totalUsers >= $usersTh['diamond']) || ($salesTh['diamond'] > 0 && $sales >= $salesTh['diamond'])) {
            return AffiliateRank::Diamond;
        }

        // Cấp 3: Bạch Kim: 8.000 user HOẶC 15 triệu VNĐ
        if (($usersTh['gold'] > 0 && $totalUsers >= $usersTh['gold']) || ($salesTh['gold'] > 0 && $sales >= $salesTh['gold'])) {
            return AffiliateRank::Platinum;
        }

        // Cấp 2: Vàng: 6.000 user HOẶC 10 triệu VNĐ
        if (($usersTh['silver'] > 0 && $totalUsers >= $usersTh['silver']) || ($salesTh['silver'] > 0 && $sales >= $salesTh['silver'])) {
            return AffiliateRank::Gold;
        }

        // Cấp 1 mặc định: Bạc
        return AffiliateRank::Silver;
    }

    /**
     * Xác định Cấp bậc tương ứng chỉ theo mức doanh số (Hỗ trợ tương thích ngược)
     *
     * @param float $sales Doanh số F1 tích lũy
     * @return AffiliateRank
     */
    public function calculateRankForSales(float $sales): AffiliateRank
    {
        return $this->calculateRank($sales, 0);
    }

    /**
     * Ghi nhận doanh số từ giao dịch mua gói của F1, tính chiết khấu hoa hồng vào ví
     * và tự động kiểm tra nâng hạng cho Người giới thiệu
     *
     * @param User $payingUser Người dùng F1 thanh toán mua gói
     * @param float $amount Số tiền thanh toán thành công (VNĐ)
     * @param string|null $packageName Tên gói dịch vụ đã mua (tùy chọn)
     * @return bool
     */
    public function recordSalesAndCheckRankUpgrade(User $payingUser, float $amount, ?string $packageName = null): bool
    {
        if (empty($payingUser->referrer_id) || $amount <= 0) {
            return true;
        }

        try {
            return DB::transaction(function () use ($payingUser, $amount, $packageName) {
                $referrer = User::where('id', $payingUser->referrer_id)->lockForUpdate()->first();
                if (!$referrer) {
                    return true;
                }

                $thresholds = $this->getRankThresholds();

                // Cấp bậc hiện tại của Người giới thiệu
                $currentRank = $referrer->affiliate_rank instanceof AffiliateRank
                    ? $referrer->affiliate_rank
                    : (AffiliateRank::tryFrom((int) $referrer->affiliate_rank) ?? AffiliateRank::Silver);

                $rankKey = match ($currentRank) {
                    AffiliateRank::Diamond => 'diamond',
                    AffiliateRank::Platinum => 'gold',
                    AffiliateRank::Gold => 'silver',
                    default => 'bronze',
                };

                // 1. Tính và cộng hoa hồng mua gói (% CK) theo cấp bậc hiện tại của Người giới thiệu
                // Bạc: 10%, Vàng: 30%, Bạch Kim: 40%, Kim Cương: 50%
                $commissionPercent = (float) ($thresholds['commissions'][$rankKey] ?? 10);
                $commissionAmount = round($amount * ($commissionPercent / 100));

                $payingUserName = $payingUser->fullname ?: 'Thành viên F1';
                $pkgName = $packageName ?: 'Gói thành viên VIP';

                if ($commissionAmount > 0) {
                    $referrer->wallet_balance = ($referrer->wallet_balance ?? 0) + $commissionAmount;

                    $this->historyRepository->createHistory([
                        'user_id' => $referrer->id,
                        'source_user_id' => $payingUser->id,
                        'amount' => $commissionAmount,
                        'balance_after' => $referrer->wallet_balance,
                        'type' => 'package_commission',
                        'description' => "Hoa hồng {$commissionPercent}% ({$currentRank->name()}) từ đơn hàng {$pkgName} của thành viên {$payingUserName}",
                    ]);

                    // Gửi thông báo In-app và Push FCM cho Người giới thiệu
                    $this->notificationService->sendAffiliatePackageCommissionNotification(
                        $referrer,
                        $commissionAmount,
                        $commissionPercent,
                        $payingUserName,
                        $pkgName
                    );
                }

                // 2. Cộng dồn doanh số giới thiệu tích lũy
                $oldSales = (float) ($referrer->affiliate_total_sales ?? 0);
                $newSales = $oldSales + $amount;
                $referrer->affiliate_total_sales = $newSales;

                // 3. Tự động kiểm tra nâng hạng theo điều kiện HOẶC (Doanh số HOẶC Số lượng User F1)
                $totalUsers = User::where('referrer_id', $referrer->id)->count();
                $targetRank = $this->calculateRank($newSales, $totalUsers);

                // Nếu đạt cấp bậc mới cao hơn cấp hiện tại -> Thăng hạng
                $isUpgraded = false;
                if ($targetRank->value > $currentRank->value) {
                    $referrer->affiliate_rank = $targetRank;
                    $isUpgraded = true;

                    // Lưu lịch sử thăng hạng
                    $this->historyRepository->createHistory([
                        'user_id' => $referrer->id,
                        'source_user_id' => $payingUser->id,
                        'amount' => 0,
                        'balance_after' => $referrer->wallet_balance ?? 0,
                        'type' => 'rank_upgrade',
                        'description' => "Thăng cấp lên {$targetRank->name()} (Doanh số tích lũy đạt " . number_format($newSales, 0, ',', '.') . "đ, F1: {$totalUsers} thành viên)",
                    ]);
                }

                $referrer->save();

                // 4. Bắn thông báo chúc mừng thăng hạng cho người mẹ nếu có thăng cấp
                if ($isUpgraded) {
                    $this->notificationService->sendAffiliateRankUpgradeNotification(
                        $referrer,
                        $targetRank->name(),
                        $newSales
                    );
                }

                return true;
            });
        } catch (Throwable $e) {
            Log::error("Lỗi khi ghi nhận doanh số và nâng cấp bậc affiliate: " . $e->getMessage(), [
                'paying_user_id' => $payingUser->id,
                'referrer_id' => $payingUser->referrer_id,
                'amount' => $amount,
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }

    /**
     * Xử lý cộng hoa hồng cho người giới thiệu khi user mới hoàn thành tạo hồ sơ con
     *
     * Phương thức này được gọi tự động khi user mới tạo hồ sơ con lần đầu tiên.
     * Chống gian lận: chỉ tính hoa hồng khi user mới thực sự sử dụng app (tạo hồ sơ con).
     *
     * @param User $user Người dùng mới vừa hoàn thành tạo hồ sơ con
     * @return bool
     */
    public function processCompletedChildProfile(User $user): bool
    {
        // Kiểm tra điều kiện: phải có pending_referral_reward = true và có referrer_id
        if (!$user->pending_referral_reward || empty($user->referrer_id)) {
            return true;
        }

        try {
            // Đọc trạng thái chương trình Affiliate từ CSDL
            $activeSetting = $this->settingRepository->findByField('setting_key', 'affiliate_active');
            $isActive = $activeSetting ? ($activeSetting->plain_value === '1') : true;

            if (!$isActive) {
                // Chương trình tắt → chỉ xóa flag pending, không cộng tiền
                $user->pending_referral_reward = false;
                $user->save();
                return true;
            }

            // Lấy toàn bộ cấu hình 4 cấp bậc
            $thresholds = $this->getRankThresholds();

            // Lấy số tiền thưởng chào mừng cho người mới
            $rewardRefereeSetting = $this->settingRepository->findByField('setting_key', 'affiliate_reward_referee');
            $rewardReferee = $rewardRefereeSetting ? (float) $rewardRefereeSetting->plain_value : 0;

            return DB::transaction(function () use ($user, $thresholds, $rewardReferee) {
                // 1. Khóa và xử lý thưởng hoa hồng cho Người giới thiệu (Referrer)
                $referrer = User::where('id', $user->referrer_id)->lockForUpdate()->first();
                if ($referrer) {
                    $newUserName = $user->fullname ?: 'Thành viên mới';
                    $userCode = $user->affiliate_code ?: ($user->code ?: 'ID:' . $user->id);

                    // Xác định rank hiện tại của referrer
                    $currentRank = $referrer->affiliate_rank instanceof AffiliateRank
                        ? $referrer->affiliate_rank
                        : (AffiliateRank::tryFrom((int) $referrer->affiliate_rank) ?? AffiliateRank::Silver);

                    $rankKey = match ($currentRank) {
                        AffiliateRank::Diamond => 'diamond',
                        AffiliateRank::Platinum => 'gold',
                        AffiliateRank::Gold => 'silver',
                        default => 'bronze',
                    };

                    // Thưởng F1 theo cấp bậc: Bạc (1k), Vàng (3k), Bạch Kim (4k), Kim Cương (5k)
                    $rewardReferrer = (float) ($thresholds['rewards_user'][$rankKey] ?? 1000);

                    if ($rewardReferrer > 0) {
                        $referrer->wallet_balance = ($referrer->wallet_balance ?? 0) + $rewardReferrer;

                        $this->historyRepository->createHistory([
                            'user_id' => $referrer->id,
                            'source_user_id' => $user->id,
                            'amount' => $rewardReferrer,
                            'balance_after' => $referrer->wallet_balance,
                            'type' => 'referral_register',
                            'description' => "Thưởng giới thiệu thành viên {$newUserName} ({$userCode}) theo cấp {$currentRank->name()} (đã xác minh hồ sơ con)",
                        ]);
                    }

                    // Kiểm tra thăng hạng
                    $totalUsers = User::where('referrer_id', $referrer->id)->count();
                    $totalSales = (float) ($referrer->affiliate_total_sales ?? 0);
                    $targetRank = $this->calculateRank($totalSales, $totalUsers);

                    $isUpgraded = false;
                    if ($targetRank->value > $currentRank->value) {
                        $referrer->affiliate_rank = $targetRank;
                        $isUpgraded = true;

                        $this->historyRepository->createHistory([
                            'user_id' => $referrer->id,
                            'source_user_id' => $user->id,
                            'amount' => 0,
                            'balance_after' => $referrer->wallet_balance ?? 0,
                            'type' => 'rank_upgrade',
                            'description' => "Thăng cấp lên {$targetRank->name()} (Số F1 đạt {$totalUsers} thành viên)",
                        ]);
                    }

                    $referrer->save();

                    // Gửi thông báo
                    if ($rewardReferrer > 0) {
                        $this->notificationService->sendAffiliateRewardNotification($referrer, $rewardReferrer, $newUserName);
                    }
                    if ($isUpgraded) {
                        $this->notificationService->sendAffiliateRankUpgradeNotification(
                            $referrer,
                            $targetRank->name(),
                            $totalSales
                        );
                    }
                }

                // 2. Thưởng chào mừng cho Người mới nếu Admin cấu hình > 0
                if ($rewardReferee > 0) {
                    $freshUser = User::where('id', $user->id)->lockForUpdate()->first();
                    if ($freshUser) {
                        $freshUser->wallet_balance = ($freshUser->wallet_balance ?? 0) + $rewardReferee;
                        $freshUser->pending_referral_reward = false;
                        $freshUser->save();

                        $this->historyRepository->createHistory([
                            'user_id' => $freshUser->id,
                            'source_user_id' => $user->referrer_id,
                            'amount' => $rewardReferee,
                            'balance_after' => $freshUser->wallet_balance,
                            'type' => 'welcome_register',
                            'description' => "Thưởng chào mừng khi hoàn thành hồ sơ con (đăng ký qua mã giới thiệu)",
                        ]);
                    }
                } else {
                    // Không có thưởng chào mừng nhưng vẫn phải xóa flag pending
                    $user->pending_referral_reward = false;
                    $user->save();
                }

                return true;
            });
        } catch (Throwable $e) {
            Log::error("Lỗi khi xử lý hoa hồng sau hoàn thành hồ sơ con: " . $e->getMessage(), [
                'user_id' => $user->id,
                'referrer_id' => $user->referrer_id,
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }
}
