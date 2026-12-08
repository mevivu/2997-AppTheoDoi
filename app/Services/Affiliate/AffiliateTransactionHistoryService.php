<?php

namespace App\Services\Affiliate;

use App\Enums\Transaction\TransactionStatus;
use App\Enums\Transaction\TransactionType;
use App\Models\AffiliateHistory;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Service tổng hợp thống kê thu nhập & lịch sử giao dịch ví Affiliate của Đối tác:
 * - Số tiền kiếm được (hoa hồng đăng ký F1, hoa hồng F1 mua gói, thưởng chào mừng, cộng ví BQT)
 * - Lịch sử rút tiền (chờ chi trả, đã chi trả, từ chối & hoàn ví) kèm chi tiết thuế TNCN 10% & thực nhận
 * - Dòng thời gian biến động số dư ví thống nhất
 */
class AffiliateTransactionHistoryService
{
    public const FILTER_ALL = 'all';
    public const FILTER_EARNING = 'earning';
    public const FILTER_WITHDRAW = 'withdraw';

    public const DEFAULT_TAX_RATE = 10;

    /**
     * Lấy thống kê tổng hợp + danh sách giao dịch phân trang cho đối tác đang đăng nhập.
     * Hỗ trợ lọc theo khoảng thời gian (`from_date`, `to_date` định dạng `Y-m-d` hoặc `d/m/Y`)
     * áp dụng đồng nhất cho cả cụm tổng hợp (`summary`) lẫn danh sách giao dịch (`items`).
     */
    public function getHistoryForUser(
        User $user,
        string $filter = self::FILTER_ALL,
        int $page = 1,
        int $limit = 15,
        ?string $fromDate = null,
        ?string $toDate = null
    ): array {
        $normalizedFilter = $this->normalizeFilter($filter);
        $safePage = max(1, $page);
        $safeLimit = max(1, min(50, $limit));
        [$startAt, $endAt] = $this->resolveDateRange($fromDate, $toDate);

        $summary = $this->buildSummary($user, $startAt, $endAt);

        if ($normalizedFilter === self::FILTER_EARNING) {
            $paginator = $this->queryEarningPaginator($user->id, $safePage, $safeLimit, $startAt, $endAt);
            $items = $this->transformHistoryRows($paginator->getCollection());
        } elseif ($normalizedFilter === self::FILTER_WITHDRAW) {
            $paginator = $this->queryWithdrawPaginator($user->id, $safePage, $safeLimit, $startAt, $endAt);
            $items = $this->transformWithdrawTransactionRows($user->id, $paginator->getCollection());
        } else {
            $hasHistoryRows = AffiliateHistory::where('user_id', $user->id)
                ->where('amount', '!=', 0)
                ->exists();

            if ($hasHistoryRows) {
                $paginator = $this->queryAllHistoryPaginator($user->id, $safePage, $safeLimit, $startAt, $endAt);
                $items = $this->transformHistoryRows($paginator->getCollection());
            } else {
                // Fallback an toàn cho tài khoản cũ chỉ có bản ghi bên bảng transactions
                $paginator = $this->queryWithdrawPaginator($user->id, $safePage, $safeLimit, $startAt, $endAt);
                $items = $this->transformWithdrawTransactionRows($user->id, $paginator->getCollection());
            }
        }

        return [
            'filter' => $normalizedFilter,
            'date_range' => [
                'from_date' => $startAt?->toDateString(),
                'to_date' => $endAt?->toDateString(),
            ],
            'summary' => $summary,
            'items' => $items,
            'pagination' => $this->buildPaginationMeta($paginator),
        ];
    }

    /**
     * Chuẩn hóa cặp ngày lọc (từ 00:00:00 ngày bắt đầu đến 23:59:59 ngày kết thúc).
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    public function resolveDateRange(?string $fromDate, ?string $toDate): array
    {
        $start = $this->parseDateBoundary($fromDate, true);
        $end = $this->parseDateBoundary($toDate, false);

        if ($start !== null && $end !== null && $start->gt($end)) {
            $tmpStart = $end->copy()->startOfDay();
            $tmpEnd = $start->copy()->endOfDay();
            $start = $tmpStart;
            $end = $tmpEnd;
        }

        return [$start, $end];
    }

    protected function parseDateBoundary(?string $raw, bool $startOfDay): ?Carbon
    {
        $clean = trim((string) $raw);
        if ($clean === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $fmt) {
            try {
                $parsed = Carbon::createFromFormat($fmt, $clean);
                if ($parsed !== false) {
                    return $startOfDay ? $parsed->startOfDay() : $parsed->endOfDay();
                }
            } catch (\Throwable $e) {
                // Thử định dạng tiếp theo
            }
        }

        try {
            $parsed = Carbon::parse($clean);
            return $startOfDay ? $parsed->startOfDay() : $parsed->endOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function applyDateRangeFilter($query, ?Carbon $startAt, ?Carbon $endAt, string $column = 'created_at'): void
    {
        if ($startAt !== null && $endAt !== null) {
            $query->whereBetween($column, [$startAt->toDateTimeString(), $endAt->toDateTimeString()]);
        } elseif ($startAt !== null) {
            $query->where($column, '>=', $startAt->toDateTimeString());
        } elseif ($endAt !== null) {
            $query->where($column, '<=', $endAt->toDateTimeString());
        }
    }

    public function normalizeFilter(?string $filter): string
    {
        $clean = strtolower(trim((string) $filter));
        return in_array($clean, [self::FILTER_ALL, self::FILTER_EARNING, self::FILTER_WITHDRAW], true)
            ? $clean
            : self::FILTER_ALL;
    }

    /**
     * Tổng hợp các chỉ số KPI tài chính trung thực 100% từ CSDL (theo khoảng thời gian nếu có chọn).
     */
    public function buildSummary(User $user, ?Carbon $startAt = null, ?Carbon $endAt = null): array
    {
        $walletBalance = (float) ($user->wallet_balance ?? 0);

        // Tổng tiền thực kiếm được: chỉ cộng các khoản thu dương thực sự, KHÔNG cộng trùng khoản hoàn tiền rút (withdraw_refund)
        $earnedQuery = AffiliateHistory::where('user_id', $user->id)
            ->where('amount', '>', 0)
            ->where('type', '!=', 'withdraw_refund');
        $this->applyDateRangeFilter($earnedQuery, $startAt, $endAt);
        $totalEarned = (float) $earnedQuery->sum('amount');

        $withdrawnQuery = Transaction::where('user_id', $user->id)
            ->where('type', TransactionType::Withdraw->value)
            ->where('status', TransactionStatus::Confirmed->value);
        $this->applyDateRangeFilter($withdrawnQuery, $startAt, $endAt);
        $totalWithdrawn = (float) $withdrawnQuery->sum('amount');

        $pendingQuery = Transaction::where('user_id', $user->id)
            ->where('type', TransactionType::Withdraw->value)
            ->where('status', TransactionStatus::Pending->value);
        $this->applyDateRangeFilter($pendingQuery, $startAt, $endAt);
        $pendingWithdraw = (float) $pendingQuery->sum('amount');

        $pendingReferralsCount = 0;
        if (Schema::hasColumn('users', 'pending_referral_reward')) {
            $pendingReferralsCount = (int) User::where('referrer_id', $user->id)
                ->where('pending_referral_reward', true)
                ->count();
        }

        return [
            'wallet_balance' => $walletBalance,
            'wallet_balance_formatted' => $this->formatVnd($walletBalance),
            'total_earned' => $totalEarned,
            'total_earned_formatted' => $this->formatVnd($totalEarned),
            'total_withdrawn' => $totalWithdrawn,
            'total_withdrawn_formatted' => $this->formatVnd($totalWithdrawn),
            'pending_withdraw' => $pendingWithdraw,
            'pending_withdraw_formatted' => $this->formatVnd($pendingWithdraw),
            'pending_referrals_count' => $pendingReferralsCount,
        ];
    }

    protected function queryAllHistoryPaginator(
        int $userId,
        int $page,
        int $limit,
        ?Carbon $startAt = null,
        ?Carbon $endAt = null
    ): LengthAwarePaginator {
        $query = AffiliateHistory::with('sourceUser:id,fullname')
            ->where('user_id', $userId)
            ->where('amount', '!=', 0);
        $this->applyDateRangeFilter($query, $startAt, $endAt);

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($limit, ['*'], 'page', $page);
    }

    protected function queryEarningPaginator(
        int $userId,
        int $page,
        int $limit,
        ?Carbon $startAt = null,
        ?Carbon $endAt = null
    ): LengthAwarePaginator {
        $query = AffiliateHistory::with('sourceUser:id,fullname')
            ->where('user_id', $userId)
            ->where('amount', '>', 0)
            ->where('type', '!=', 'withdraw_refund');
        $this->applyDateRangeFilter($query, $startAt, $endAt);

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($limit, ['*'], 'page', $page);
    }

    protected function queryWithdrawPaginator(
        int $userId,
        int $page,
        int $limit,
        ?Carbon $startAt = null,
        ?Carbon $endAt = null
    ): LengthAwarePaginator {
        $query = Transaction::where('user_id', $userId)
            ->where('type', TransactionType::Withdraw->value);
        $this->applyDateRangeFilter($query, $startAt, $endAt);

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($limit, ['*'], 'page', $page);
    }

    /**
     * Chuẩn hóa danh sách từ bảng affiliate_histories, đồng thời gắn kèm thông tin đối soát lệnh rút từ bảng transactions (nếu có).
     */
    protected function transformHistoryRows(Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $userId = (int) $rows->first()->user_id;
        $codes = [];
        foreach ($rows as $row) {
            $extracted = $this->extractTransactionCode($row->description);
            if ($extracted !== null) {
                $codes[] = $extracted;
            }
        }

        $transactionsByCode = collect();
        if (!empty($codes)) {
            $transactionsByCode = Transaction::where('user_id', $userId)
                ->whereIn('code', array_values(array_unique($codes)))
                ->get()
                ->keyBy('code');
        }

        $items = [];
        foreach ($rows as $row) {
            $rawAmount = (float) $row->amount;
            $absAmount = abs($rawAmount);
            $isPositive = $rawAmount >= 0;
            $type = trim((string) $row->type);
            $txCode = $this->extractTransactionCode($row->description);
            /** @var Transaction|null $linkedTx */
            $linkedTx = $txCode ? $transactionsByCode->get($txCode) : null;

            $category = $this->resolveHistoryCategory($type, $isPositive);
            $title = $this->resolveHistoryTitle($type, $isPositive);

            // Trạng thái hiển thị: nếu là lệnh rút tiền, ưu tiên trạng thái thực tế của lệnh rút bên bảng transactions
            [$status, $statusLabel] = $this->resolveHistoryStatus($type, $isPositive, $linkedTx);

            $withdrawMeta = $linkedTx ? $this->extractWithdrawMeta($linkedTx) : null;

            $items[] = [
                'id' => 'ah_' . $row->id,
                'record_id' => (int) $row->id,
                'category' => $category,
                'sub_type' => $type,
                'code' => $linkedTx?->code ?? $txCode,
                'title' => $title,
                'description' => $this->cleanDescription($row->description),
                'source_user_name' => $row->sourceUser?->fullname,
                'direction' => $isPositive ? 'in' : 'out',
                'amount' => $absAmount,
                'signed_amount' => $rawAmount,
                'amount_formatted' => ($isPositive ? '+' : '-') . $this->formatVnd($absAmount),
                'balance_after' => (float) ($row->balance_after ?? 0),
                'balance_after_formatted' => $this->formatVnd((float) ($row->balance_after ?? 0)),
                'status' => $status,
                'status_label' => $statusLabel,
                'tax_amount' => $withdrawMeta['tax_amount'] ?? null,
                'tax_amount_formatted' => $withdrawMeta['tax_amount_formatted'] ?? null,
                'net_amount' => $withdrawMeta['net_amount'] ?? null,
                'net_amount_formatted' => $withdrawMeta['net_amount_formatted'] ?? null,
                'bank_name' => $withdrawMeta['bank_name'] ?? null,
                'bank_account_masked' => $withdrawMeta['bank_account_masked'] ?? null,
                'bank_account_name' => $withdrawMeta['bank_account_name'] ?? null,
                'scheduled_payout_date' => $withdrawMeta['scheduled_payout_date'] ?? null,
                'processed_at' => $withdrawMeta['processed_at'] ?? null,
                'admin_note' => $withdrawMeta['admin_note'] ?? null,
                'created_at' => $row->created_at ? Carbon::parse($row->created_at)->format('d/m/Y H:i') : '',
                'created_at_iso' => $row->created_at ? Carbon::parse($row->created_at)->toIso8601String() : null,
            ];
        }

        return $items;
    }

    /**
     * Chuẩn hóa danh sách chuyên biệt cho bộ lọc Lịch sử rút tiền từ bảng transactions.
     */
    protected function transformWithdrawTransactionRows(int $userId, Collection $transactions): array
    {
        if ($transactions->isEmpty()) {
            return [];
        }

        // Tìm số dư sau giao dịch từ affiliate_histories tương ứng (nếu có)
        $withdrawHistories = AffiliateHistory::where('user_id', $userId)
            ->whereIn('type', ['withdraw_request', 'admin_withdraw'])
            ->get(['id', 'type', 'balance_after', 'description']);

        $balanceByCode = [];
        foreach ($withdrawHistories as $wh) {
            $code = $this->extractTransactionCode($wh->description);
            if ($code !== null) {
                $balanceByCode[$code] = (float) ($wh->balance_after ?? 0);
            }
        }

        $items = [];
        foreach ($transactions as $tx) {
            /** @var Transaction $tx */
            $absAmount = abs((float) $tx->amount);
            $isPartnerBankWithdraw = !empty($tx->bank_account_number);
            $meta = $this->extractWithdrawMeta($tx);
            [$status, $statusLabel] = $this->resolveTransactionStatus($tx);

            $balanceAfter = $tx->code && array_key_exists($tx->code, $balanceByCode)
                ? $balanceByCode[$tx->code]
                : null;

            $description = $isPartnerBankWithdraw
                ? trim(implode(' • ', array_filter([
                    $meta['bank_name'],
                    $meta['bank_account_masked'],
                    $meta['net_amount_formatted'] ? 'Thực nhận ' . $meta['net_amount_formatted'] : null,
                ])))
                : ($meta['admin_note'] ?: 'Điều chỉnh trừ số dư ví từ Ban Quản Trị');

            $items[] = [
                'id' => 'tx_' . $tx->id,
                'record_id' => (int) $tx->id,
                'category' => 'withdraw',
                'sub_type' => $isPartnerBankWithdraw ? 'withdraw_request' : 'admin_withdraw',
                'code' => $tx->code,
                'title' => $isPartnerBankWithdraw ? 'Rút tiền hoa hồng' : 'Trừ ví từ Ban Quản Trị',
                'description' => $description,
                'source_user_name' => null,
                'direction' => 'out',
                'amount' => $absAmount,
                'signed_amount' => -$absAmount,
                'amount_formatted' => '-' . $this->formatVnd($absAmount),
                'balance_after' => $balanceAfter,
                'balance_after_formatted' => $balanceAfter !== null ? $this->formatVnd($balanceAfter) : null,
                'status' => $status,
                'status_label' => $statusLabel,
                'tax_amount' => $meta['tax_amount'],
                'tax_amount_formatted' => $meta['tax_amount_formatted'],
                'net_amount' => $meta['net_amount'],
                'net_amount_formatted' => $meta['net_amount_formatted'],
                'bank_name' => $meta['bank_name'],
                'bank_account_masked' => $meta['bank_account_masked'],
                'bank_account_name' => $meta['bank_account_name'],
                'scheduled_payout_date' => $meta['scheduled_payout_date'],
                'processed_at' => $meta['processed_at'],
                'admin_note' => $meta['admin_note'],
                'created_at' => $tx->created_at ? Carbon::parse($tx->created_at)->format('d/m/Y H:i') : '',
                'created_at_iso' => $tx->created_at ? Carbon::parse($tx->created_at)->toIso8601String() : null,
            ];
        }

        return $items;
    }

    protected function extractWithdrawMeta(Transaction $tx): array
    {
        $amount = abs((float) $tx->amount);
        $isPartnerBankWithdraw = !empty($tx->bank_account_number);

        $storedTax = (float) ($tx->tax_amount ?? 0);
        $storedNet = (float) ($tx->net_amount ?? 0);

        if ($isPartnerBankWithdraw) {
            if ($storedTax <= 0 && $storedNet <= 0 && $amount > 0) {
                $taxAmount = round($amount * (self::DEFAULT_TAX_RATE / 100));
                $netAmount = max(0, $amount - $taxAmount);
            } else {
                $taxAmount = $storedTax;
                $netAmount = $storedNet > 0 ? $storedNet : max(0, $amount - $taxAmount);
            }
        } else {
            $taxAmount = 0.0;
            $netAmount = $amount;
        }

        $scheduledDate = $tx->scheduled_payout_date
            ? Carbon::parse($tx->scheduled_payout_date)->format('d/m/Y')
            : null;
        $processedAt = $tx->processed_at
            ? Carbon::parse($tx->processed_at)->format('d/m/Y H:i')
            : null;

        return [
            'tax_amount' => $taxAmount,
            'tax_amount_formatted' => $this->formatVnd($taxAmount),
            'net_amount' => $netAmount,
            'net_amount_formatted' => $this->formatVnd($netAmount),
            'bank_name' => $tx->bank_name ? trim((string) $tx->bank_name) : null,
            'bank_account_masked' => $this->maskBankAccount($tx->bank_account_number),
            'bank_account_name' => $tx->bank_account_name ? trim((string) $tx->bank_account_name) : null,
            'scheduled_payout_date' => $scheduledDate,
            'processed_at' => $processedAt,
            'admin_note' => $this->cleanAdminNote($tx->admin_note),
        ];
    }

    public function maskBankAccount(?string $raw): ?string
    {
        $clean = preg_replace('/\s+/', '', trim((string) $raw)) ?? '';
        if ($clean === '') {
            return null;
        }

        $len = strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', max(1, $len - 1)) . substr($clean, -1);
        }

        return '****' . substr($clean, -4);
    }

    protected function extractTransactionCode(?string $description): ?string
    {
        if (empty($description)) {
            return null;
        }
        if (preg_match('/\[([A-Za-z0-9_-]{4,40})\]/', $description, $matches)) {
            return $matches[1];
        }
        return null;
    }

    protected function resolveHistoryCategory(string $type, bool $isPositive): string
    {
        return match ($type) {
            'withdraw_request', 'admin_withdraw' => 'withdraw',
            'withdraw_refund' => 'refund',
            'admin_deposit' => 'adjustment',
            default => $isPositive ? 'earning' : 'withdraw',
        };
    }

    protected function resolveHistoryTitle(string $type, bool $isPositive): string
    {
        return match ($type) {
            'referral_register' => 'Thưởng giới thiệu thành viên mới',
            'package_commission' => 'Hoa hồng thành viên mua gói VIP',
            'welcome_register' => 'Thưởng chào mừng thành viên mới',
            'admin_deposit' => 'Cộng tiền từ Ban Quản Trị',
            'withdraw_request' => 'Yêu cầu rút tiền hoa hồng',
            'withdraw_refund' => 'Hoàn tiền lệnh rút bị từ chối',
            'admin_withdraw' => 'Trừ ví từ Ban Quản Trị',
            default => $isPositive ? 'Cộng tiền vào ví' : 'Trừ tiền từ ví',
        };
    }

    protected function resolveHistoryStatus(string $type, bool $isPositive, ?Transaction $linkedTx): array
    {
        if ($type === 'withdraw_request' && $linkedTx !== null) {
            return $this->resolveTransactionStatus($linkedTx);
        }

        if ($type === 'withdraw_refund') {
            return ['completed', 'Đã hoàn ví'];
        }

        if ($type === 'admin_withdraw') {
            return ['confirmed', 'Đã trừ ví'];
        }

        return $isPositive ? ['completed', 'Đã cộng ví'] : ['pending', 'Chờ chi trả'];
    }

    protected function resolveTransactionStatus(Transaction $tx): array
    {
        $statusEnum = $tx->status instanceof TransactionStatus
            ? $tx->status
            : TransactionStatus::tryFrom((string) $tx->status);

        return match ($statusEnum) {
            TransactionStatus::Confirmed => ['confirmed', 'Đã chi trả'],
            TransactionStatus::Refunded => ['refunded', 'Từ chối • Đã hoàn ví'],
            default => ['pending', 'Chờ chi trả'],
        };
    }

    protected function cleanDescription(?string $raw): string
    {
        $desc = trim((string) $raw);
        if ($desc === '') {
            return '';
        }

        // Ẩn số tài khoản đầy đủ nếu có trong câu mô tả lịch sử rút tiền để bảo mật thông tin đối tác
        return preg_replace_callback('/\(STK:\s*([A-Za-z0-9\s]{5,})\)/iu', function (array $m): string {
            $masked = $this->maskBankAccount($m[1]) ?? '****';
            return "(STK: {$masked})";
        }, $desc) ?? $desc;
    }

    protected function cleanAdminNote(?string $raw): ?string
    {
        $note = trim((string) $raw);
        if ($note === '') {
            return null;
        }
        $cleaned = preg_replace('/^Admin\s*\[[^\]]*\]:\s*/iu', '', $note) ?? $note;
        return trim($cleaned) !== '' ? trim($cleaned) : null;
    }

    protected function buildPaginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'has_more' => $paginator->hasMorePages(),
        ];
    }

    public function formatVnd(float $amount): string
    {
        return number_format($amount, 0, ',', '.') . 'đ';
    }
}
