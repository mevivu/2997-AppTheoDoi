<?php

namespace App\Admin\Repositories\Transaction;

use App\Admin\Repositories\EloquentRepository;
use App\Enums\Transaction\TransactionEnumService;
use App\Enums\Transaction\TransactionStatus;
use App\Enums\Transaction\TransactionType;
use App\Models\Transaction;

class TransactionRepository extends EloquentRepository implements TransactionRepositoryInterface
{
    public function getModel(): string
    {
        return Transaction::class;
    }

    /**
     * Tạo bản ghi giao dịch rút tiền hoa hồng
     *
     * @param array $data Thông tin giao dịch rút tiền
     * @return Transaction Đối tượng giao dịch vừa tạo
     */
    public function createWithdrawTransaction(array $data): Transaction
    {
        $amount = (float) ($data['amount'] ?? 0);
        $taxAmount = isset($data['tax_amount']) ? (float) $data['tax_amount'] : round($amount * 0.10);
        $netAmount = isset($data['net_amount']) ? (float) $data['net_amount'] : max(0, $amount - $taxAmount);

        return $this->model->create([
            'code' => $data['code'],
            'user_id' => $data['user_id'],
            'package_id' => null,
            'amount' => $amount,
            'tax_amount' => $taxAmount,
            'net_amount' => $netAmount,
            'type' => TransactionType::Withdraw,
            'status' => TransactionStatus::Pending,
            'service' => TransactionEnumService::NORMAL,
            'bank_name' => trim($data['bank_name']),
            'bank_account_number' => trim($data['bank_account_number']),
            'bank_account_name' => strtoupper(trim($data['bank_account_name'])),
            'scheduled_payout_date' => $data['scheduled_payout_date'] ?? null,
            'admin_note' => $data['admin_note'] ?? ($data['user_note'] ?? null),
        ]);
    }

    /**
     * Tìm giao dịch và khóa dòng dữ liệu chống race condition
     *
     * @param int $id
     * @return Transaction|null
     */
    public function findForUpdate(int $id): ?Transaction
    {
        return $this->model->where('id', $id)->lockForUpdate()->first();
    }
}
