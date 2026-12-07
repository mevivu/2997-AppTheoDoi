<?php

namespace App\Models;

use App\Admin\Support\Eloquent\Sluggable;
use App\Enums\Package\PackageStatus;
use App\Enums\Package\PackageType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;
use App\Enums\User\{Gender, UserStatus, UserServiceType, AffiliateRank, KycStatus, ParentRank};

class User extends Authenticatable implements JWTSubject
{
    use HasRoles, Sluggable, HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $columnSlug = 'fullname';

    

    protected $fillable = [
        /** Tên người dùng */
        'username',
        /** Mã người dùng */
        'code',
        /** Mã chia sẻ affiliate */
        'affiliate_code',
        /** ID người giới thiệu */
        'referrer_id',
        /** Cấp bậc đối tác tiếp thị liên kết (1: Bạc, 2: Vàng, 3: Bạch Kim, 4: Kim Cương) */
        'affiliate_rank',
        /** Tổng doanh số giới thiệu tích lũy (VNĐ) */
        'affiliate_total_sales',
        /** Số dư ví hoa hồng / thưởng Affiliate (VNĐ) */
        'wallet_balance',
        /** Đường dẫn tĩnh */
        'slug',
        /** Họ và tên */
        'fullname',
        /** Mật khẩu */
        'password',
        /** Email */
        'email',
        /** Số điện thoại */
        'phone',
        /** Ngày sinh */
        'birthday',
        /** Giới tính */
        'gender',
        /** Trạng thái hoạt động */
        'active',
        /** Số lần người dùng đã đăng nhập thành công */
        'login_count',
        /** Ảnh đại diện */
        'avatar',
        /** Trạng thái */
        'status',
        /** ID ngân hàng liên kết */
        'bank_id',
        /** Mã ngân hàng (VCB, MB, TCB...) */
        'bank_code',
        /** Tên ngân hàng */
        'bank_name',
        /** Số tài khoản ngân hàng */
        'bank_account_number',
        /** Tên chủ tài khoản */
        'bank_account_name',
        /** Hình thức đăng ký (Email, Google, Apple) */
        'service_type',
        /** Apple ID */
        'apple_id',
        /** Token thiết bị */
        'device_token',
        /** Thời gian xác thực email */
        'email_verified_at',
        /** Tên địa chỉ chi tiết*/
        'address',
        /** Vĩ độ */
        'lat',
        /** Kinh độ */
        'lng',
        /** Tên của bố */
        'father_name',
        /** Chiều cao của bố (cm) */
        'father_height',
        /** Ngày sinh của bố */
        'father_birthday',
        /** Tên của mẹ */
        'mother_name',
        /** Chiều cao của mẹ */
        'mother_height',
        /** Ngày sinh của mẹ */
        'mother_birthday',
        /** Ảnh CCCD mặt trước */
        'id_card_front',
        /** Ảnh CCCD mặt sau */
        'id_card_back',
        /** Mã số thuế cá nhân (MST) */
        'tax_code',
        /** Trạng thái xác minh CCCD */
        'kyc_status',
        /** Thời điểm gửi yêu cầu xác minh CCCD */
        'kyc_submitted_at',
        /** Thời điểm Admin xác minh KYC */
        'kyc_verified_at',
        /** Thời điểm Admin từ chối duyệt CCCD */
        'kyc_rejected_at',
        /** Lý do Admin từ chối duyệt CCCD */
        'kyc_rejection_reason',
        /** Đánh dấu user mới chưa hoàn thành hồ sơ con (chống gian lận) */
        'pending_referral_reward',
        /** Thời điểm user đồng ý Điều kiện & Điều khoản Affiliate */
        'affiliate_terms_accepted_at',
        /** Cấp bậc phụ huynh hiện tại */
        'parent_rank',
        /** Điểm phân hạng phụ huynh hiện tại */
        'parent_rank_points',
        /** Kỳ đánh giá gần nhất (YYYY-MM) */
        'parent_rank_period',
        /** Thời điểm cập nhật phân hạng phụ huynh */
        'parent_rank_updated_at',

    ];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'remember_token',
        'password'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'gender' => Gender::class,
        'active' => 'boolean',
        'login_count' => 'integer',
        'status' => UserStatus::class,
        'service_type' => UserServiceType::class,
        'affiliate_rank' => AffiliateRank::class,
        'affiliate_total_sales' => 'decimal:0',
        'wallet_balance' => 'decimal:0',
        'kyc_status' => KycStatus::class,
        'kyc_submitted_at' => 'datetime',
        'kyc_verified_at' => 'datetime',
        'kyc_rejected_at' => 'datetime',
        'pending_referral_reward' => 'boolean',
        'affiliate_terms_accepted_at' => 'datetime',
        'parent_rank' => ParentRank::class,
        'parent_rank_points' => 'float',
        'parent_rank_updated_at' => 'datetime',
    ];

    public function userPackages(): HasMany
    {
        return $this->hasMany(UserPackage::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class, 'user_id');
    }

    public function activeDevices(): HasMany
    {
        return $this->hasMany(UserDevice::class, 'user_id')->where('is_active', true);
    }

    /**
     * Người dùng đã giới thiệu tài khoản này
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    /**
     * Danh sách những người dùng do tài khoản này giới thiệu
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referrer_id');
    }

    /**
     * Lịch sử nhận hoa hồng / thưởng affiliate của tài khoản
     */
    public function affiliateHistories(): HasMany
    {
        return $this->hasMany(AffiliateHistory::class, 'user_id');
    }

    /**
     * Nhật ký hoạt động hàng ngày (thời gian, tần suất sử dụng)
     */
    public function dailyActivities(): HasMany
    {
        return $this->hasMany(UserDailyActivity::class, 'user_id');
    }

    /**
     * Lịch sử phân hạng phụ huynh qua các kỳ (tháng)
     */
    public function parentRankSnapshots(): HasMany
    {
        return $this->hasMany(ParentRankSnapshot::class, 'user_id');
    }

    /**
     * Xác định loại gói VIP thực tế từ Package (phòng trường hợp gói trả phí/sale bị cấu hình nhầm type = normal hoặc trial)
     */
    public static function resolveEffectiveVipType(Package $package): PackageType
    {
        $type = $package->type instanceof PackageType
            ? $package->type
            : PackageType::tryFrom((string) $package->type);

        $isPaidOrSale = ((float) ($package->price ?? 0) > 0)
            || ((float) ($package->final_price ?? 0) > 0)
            || (bool) ($package->is_sale ?? false);

        if ($type && !in_array($type, [PackageType::Normal, PackageType::Trial], true)) {
            return $type;
        }

        if (!$isPaidOrSale && $type) {
            return $type;
        }

        $days = (int) ($package->days ?? 0);
        $nameLower = mb_strtolower((string) ($package->name ?? '') . ' ' . (string) ($package->code ?? ''));

        if ($days >= 700 || str_contains($nameLower, '2 năm') || str_contains($nameLower, '24')) {
            return PackageType::TwoYear;
        }
        if ($days >= 300 || str_contains($nameLower, '1 năm') || str_contains($nameLower, '12') || str_contains($nameLower, 'year')) {
            return PackageType::OneYear;
        }
        if ($days >= 150 || str_contains($nameLower, '6 tháng') || str_contains($nameLower, '6month')) {
            return PackageType::SixMonths;
        }
        if ($days >= 80 || str_contains($nameLower, '3 tháng') || str_contains($nameLower, '3month')) {
            return PackageType::ThreeMonths;
        }

        return PackageType::OneMonth;
    }

    /**
     * Xác định số ngày hiệu lực thực tế của gói dịch vụ
     * (Bảo vệ trường hợp Admin nhập nhầm Số ngày = 1 cho gói 1 năm thay vì 365 ngày)
     */
    public static function resolveEffectiveDays(Package $package): int
    {
        $days = (int) ($package->days ?? 0);
        $effectiveType = self::resolveEffectiveVipType($package);

        $minDaysByType = match ($effectiveType) {
            PackageType::TwoYear => 730,
            PackageType::OneYear => 365,
            PackageType::SixMonths => 180,
            PackageType::ThreeMonths => 90,
            PackageType::OneMonth => 30,
            PackageType::Trial => 14,
            default => 30,
        };

        return max($days, $minDaysByType);
    }

    /**
     * Kích hoạt / Gia hạn gói dịch vụ cho người dùng (chỉ cộng dồn ngày khi gói VIP hiện tại còn hạn > now)
     */
    public function activatePackage(Package $package, ?\Carbon\Carbon $purchaseTime = null): UserPackage
    {
        $now = $purchaseTime ? \Carbon\Carbon::parse($purchaseTime) : now();
        $effectiveType = self::resolveEffectiveVipType($package);
        $days = self::resolveEffectiveDays($package);

        $currentUserPackage = $this->userPackages()
            ->where('status', \App\Enums\Package\PackageUserStatus::Active)
            ->orderByDesc('end_date')
            ->first() ?? $this->userPackages()->orderByDesc('id')->first();

        $hasActiveVipRemaining = $currentUserPackage
            && $currentUserPackage->status === \App\Enums\Package\PackageUserStatus::Active
            && $currentUserPackage->end_date
            && \Carbon\Carbon::parse($currentUserPackage->end_date)->gt($now)
            && !in_array($currentUserPackage->current_type, [
                PackageType::Normal,
                PackageType::Trial,
                PackageType::Normal->value,
                PackageType::Trial->value,
            ], true);

        if ($hasActiveVipRemaining) {
            $startDate = $currentUserPackage->start_date
                ? \Carbon\Carbon::parse($currentUserPackage->start_date)
                : $now;
            $endDate = \Carbon\Carbon::parse($currentUserPackage->end_date)->addDays($days);
        } else {
            $startDate = $now->copy();
            $endDate = $now->copy()->addDays($days);
        }

        if ($currentUserPackage) {
            $currentUserPackage->update([
                'package_id' => $package->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => \App\Enums\Package\PackageUserStatus::Active,
                'current_type' => $effectiveType,
            ]);
            $userPackage = $currentUserPackage->fresh();
        } else {
            $userPackage = $this->userPackages()->create([
                'package_id' => $package->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => \App\Enums\Package\PackageUserStatus::Active,
                'current_type' => $effectiveType,
            ]);
        }

        // Đồng bộ các bản ghi dư thừa (nếu có) để tránh lấy nhầm dòng cũ khi gọi first()
        $this->userPackages()
            ->where('id', '!=', $userPackage->id)
            ->update([
                'package_id' => $package->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => \App\Enums\Package\PackageUserStatus::Active,
                'current_type' => $effectiveType,
            ]);

        $this->unsetRelation('userPackages');

        return $userPackage;
    }

    /**
     * Tự động đối soát & bảo chứng gói VIP từ bảng giao dịch (transactions):
     * Nếu user có giao dịch thanh toán thành công (Confirmed) còn trong thời hạn hiệu lực,
     * đảm bảo user_packages luôn được nâng cấp VIP và có end_date chính xác.
     */
    public function reconcileActivePackage(): ?UserPackage
    {
        $now = now();
        $userPackage = $this->userPackages()
            ->where('status', \App\Enums\Package\PackageUserStatus::Active)
            ->orderByDesc('end_date')
            ->first() ?? $this->userPackages()->orderByDesc('id')->first();

        $latestConfirmedTx = $this->transactions()
            ->where('status', \App\Enums\Transaction\TransactionStatus::Confirmed)
            ->where('type', \App\Enums\Transaction\TransactionType::Payment)
            ->where('is_deleted', \App\Enums\DeleteStatus::NotDeleted)
            ->with('package')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        if ($latestConfirmedTx && $latestConfirmedTx->package) {
            $txPackage = $latestConfirmedTx->package;
            $days = self::resolveEffectiveDays($txPackage);
            $effectiveType = self::resolveEffectiveVipType($txPackage);
            $txCreatedAt = $latestConfirmedTx->created_at
                ? \Carbon\Carbon::parse($latestConfirmedTx->created_at)
                : $now;
            $expectedEndDate = $txCreatedAt->copy()->addDays($days);

            if ($expectedEndDate->gt($now)) {
                $currentEndDate = ($userPackage && $userPackage->end_date)
                    ? \Carbon\Carbon::parse($userPackage->end_date)
                    : null;

                $isCurrentlyNonVip = !$userPackage
                    || $userPackage->status !== \App\Enums\Package\PackageUserStatus::Active
                    || in_array($userPackage->current_type, [
                        PackageType::Normal,
                        PackageType::Trial,
                        PackageType::Normal->value,
                        PackageType::Trial->value,
                    ], true);

                $isEndDateShort = !$currentEndDate
                    || $currentEndDate->lt($expectedEndDate->copy()->subMinutes(5));

                if ($isCurrentlyNonVip || $isEndDateShort) {
                    $newEndDate = ($currentEndDate && $currentEndDate->gt($expectedEndDate))
                        ? $currentEndDate
                        : $expectedEndDate;

                    if ($userPackage) {
                        $userPackage->update([
                            'package_id' => $txPackage->id,
                            'start_date' => $txCreatedAt,
                            'end_date' => $newEndDate,
                            'status' => \App\Enums\Package\PackageUserStatus::Active,
                            'current_type' => $effectiveType,
                        ]);
                        $userPackage = $userPackage->fresh();
                    } else {
                        $userPackage = $this->userPackages()->create([
                            'package_id' => $txPackage->id,
                            'start_date' => $txCreatedAt,
                            'end_date' => $newEndDate,
                            'status' => \App\Enums\Package\PackageUserStatus::Active,
                            'current_type' => $effectiveType,
                        ]);
                    }

                    $this->userPackages()
                        ->where('id', '!=', $userPackage->id)
                        ->update([
                            'package_id' => $txPackage->id,
                            'start_date' => $txCreatedAt,
                            'end_date' => $newEndDate,
                            'status' => \App\Enums\Package\PackageUserStatus::Active,
                            'current_type' => $effectiveType,
                        ]);

                    $this->unsetRelation('userPackages');

                    \Illuminate\Support\Facades\Log::info("Auto-reconciled VIP package for user {$this->id} from transaction {$latestConfirmedTx->code}", [
                        'package_id' => $txPackage->id,
                        'current_type' => $effectiveType->value,
                        'end_date' => $newEndDate->toDateTimeString(),
                    ]);
                }
            }
        }

        return $userPackage;
    }

    /**
     * Lấy số lượng thiết bị tối đa được phép đăng nhập theo gói cước hiện tại
     */
    public function getMaxDevicesAllowed(): int
    {
        $this->reconcileActivePackage();

        // 1. Kiểm tra các gói đang hoạt động còn hạn, lấy số thiết bị lớn nhất
        $activeUserPackages = $this->userPackages()
            ->where('status', \App\Enums\Package\PackageUserStatus::Active)
            ->where('end_date', '>=', now())
            ->with('package')
            ->get();

        if ($activeUserPackages->isNotEmpty()) {
            $maxAllowed = (int) $activeUserPackages->max(function ($up) {
                $pkgMax = (int) ($up->package->max_devices ?? 1);
                $isVip = !in_array($up->current_type, [
                    PackageType::Normal,
                    PackageType::Trial,
                    PackageType::Normal->value,
                    PackageType::Trial->value,
                ], true);
                return $isVip ? max($pkgMax, 5) : $pkgMax;
            });
            if ($maxAllowed > 0) {
                return $maxAllowed;
            }
        }

        // 2. Nếu không có gói trả phí còn hạn, kiểm tra gói gần nhất
        $firstPackage = $this->userPackages()->latest()->first();
        if ($firstPackage && $firstPackage->package) {
            return (int) ($firstPackage->package->max_devices ?? 1);
        }

        // 3. Fallback: Gói Free / Cơ Bản mặc định
        $normalPackage = Package::getNormalPackage();
        if ($normalPackage) {
            return (int) ($normalPackage->max_devices ?? 1);
        }

        return 1;
    }

    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'user_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'user_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }



    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'model_has_roles', 'model_id', 'role_id')
            ->withPivot('model_type')
            ->wherePivot('model_type', self::class);
    }


    public function checkPermissions($permissionsArr): bool
    {
        foreach ($permissionsArr as $permission) {
            if ($this->can($permission)) {
                return true;
            }
        }
        return false;
    }


    public function getJWTIdentifier()
    {
        return $this->getKey();
    }


    public function getJWTCustomClaims(): array
    {
        return [];
    }

    protected static function booted(): void
    {
        // Tự động sinh mã affiliate CC001, CC002... khi tạo người dùng mới
        static::creating(function ($user) {
            if (empty($user->affiliate_code)) {
                $user->affiliate_code = static::generateAffiliateCode();
            }
        });

        // Tao package trial
        static::created(function ($user) {
            $trialPackage = Package::getTrialPackage();
            $user->userPackages()->create([
                'package_id' => $trialPackage->id,
                'start_date' => now(),
                'end_date' => now()->addDays($trialPackage->days),
                'status' => PackageStatus::Active,
                'current_type' => PackageType::Trial
            ]);
        });
    }

    /**
     * Tự động sinh mã chia sẻ affiliate định dạng CC001, CC002...
     */
    public static function generateAffiliateCode(): string
    {
        $maxCode = static::where('affiliate_code', 'LIKE', 'CC%')
            ->orderByRaw('CAST(SUBSTRING(affiliate_code, 3) AS UNSIGNED) DESC')
            ->value('affiliate_code');

        $nextNumber = 1;
        if ($maxCode && preg_match('/^CC(\d+)$/', $maxCode, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        }

        $code = sprintf('CC%03d', $nextNumber);

        while (static::where('affiliate_code', $code)->exists()) {
            $nextNumber++;
            $code = sprintf('CC%03d', $nextNumber);
        }

        return $code;
    }

    /**
     * Lấy tên hiển thị cấp bậc mẹ giới thiệu
     */
    public function getAffiliateRankName(): string
    {
        return $this->affiliate_rank?->name() ?? 'Bạc';
    }

    /**
     * Lấy class badge hiển thị cấp bậc mẹ giới thiệu trên Admin
     */
    public function getAffiliateRankBadge(): string
    {
        return $this->affiliate_rank?->badge() ?? 'bg-secondary-lt';
    }

    /**
     * Kiểm tra đối tác đã hoàn thành và được Admin phê duyệt xác minh KYC (CCCD + MST) thành công chưa
     */
    public function hasCompletedKyc(): bool
    {
        return $this->kyc_status === KycStatus::APPROVED || !empty($this->kyc_verified_at);
    }

    /**
     * Kiểm tra hồ sơ KYC có đang chờ Admin duyệt hay không
     */
    public function isKycPending(): bool
    {
        return $this->kyc_status === KycStatus::PENDING;
    }

    /**
     * Kiểm tra hồ sơ KYC có bị từ chối hay không
     */
    public function isKycRejected(): bool
    {
        return $this->kyc_status === KycStatus::REJECTED;
    }

    /**
     * Lấy class badge màu sắc của trạng thái KYC
     */
    public function getKycStatusBadge(): string
    {
        return $this->kyc_status?->badge() ?? 'bg-secondary-lt text-secondary';
    }

    /**
     * Kiểm tra user đã tạo ít nhất 1 hồ sơ con chưa
     */
    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }

    /**
     * Kiểm tra user đã đồng ý Điều kiện & Điều khoản Affiliate chưa
     */
    public function hasAcceptedAffiliateTerms(): bool
    {
        return !empty($this->affiliate_terms_accepted_at);
    }

    /**
     * Lấy số điện thoại đã giải mã AES an toàn
     */
    public function getDecryptedPhoneAttribute(): ?string
    {
        if (empty($this->phone)) {
            return null;
        }
        try {
            $decrypted = \App\AES\AESHelper::decrypt($this->phone);
            return ($decrypted !== false && !empty($decrypted)) ? $decrypted : $this->phone;
        } catch (\Throwable $e) {
            return $this->phone;
        }
    }

    /**
     * Lấy email đã giải mã AES an toàn
     */
    public function getDecryptedEmailAttribute(): ?string
    {
        if (empty($this->email)) {
            return null;
        }
        try {
            $decrypted = \App\AES\AESHelper::decrypt($this->email);
            return ($decrypted !== false && !empty($decrypted)) ? $decrypted : $this->email;
        } catch (\Throwable $e) {
            return $this->email;
        }
    }
}
