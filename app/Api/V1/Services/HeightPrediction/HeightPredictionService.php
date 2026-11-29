<?php

namespace App\Api\V1\Services\HeightPrediction;


use App\Api\V1\Http\Resources\Child\ChildResource;
use App\Api\V1\Repositories\Child\ChildRepositoryInterface;
use App\Api\V1\Repositories\RatingPQ\RatingPQRepositoryInterface;
use App\Api\V1\Repositories\WeightHeightWho\WhoRepositoryInterface;
use App\Api\V1\Support\AuthServiceApi;
use App\Enums\ActiveStatus;
use App\Enums\User\Gender;
use App\Models\Bmi;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;


class HeightPredictionService implements HeightPredictionServiceInterface
{
    use  AuthServiceApi;

    /**
     * Current Object instance
     *
     * @var array
     */
    protected array $data;

    protected RatingPQRepositoryInterface $repository;
    protected ChildRepositoryInterface $childRepository;
    protected WhoRepositoryInterface $whoRepository;

    public function __construct(
        RatingPQRepositoryInterface $repository,
        ChildRepositoryInterface    $childRepository,
        WhoRepositoryInterface      $whoRepository,
    )
    {
        $this->repository = $repository;
        $this->childRepository = $childRepository;
        $this->whoRepository = $whoRepository;
    }

    /**
     * @throws Exception
     */
    public function index(Request $request): array
    {
        $data = $request->validated();
        $childId = $data['child_id'];

        $child = $this->childRepository->findOrFail($childId);
        $birthDay = $child->birthday;
        $gender = $child->gender;

        // Lấy bản ghi mới nhất của trẻ
        $latestRecord = $this->repository->getLatestByChildId($childId);
        $latestRecordDateCopy = $latestRecord ? $latestRecord->assessment_date->copy() : Carbon::now();

        $currentHeight = $latestRecord ? $latestRecord->height : 0;

        // Lấy ngày đánh giá mới nhất hoặc ngày hiện tại nếu không có bản ghi
        $latestDate = $latestRecord ? $latestRecord->assessment_date : Carbon::now();
        // Tính tháng từ ngày sinh đến latestDate
        $month = round($birthDay->diffInDays($latestDate) / 30.5);

        // Tính sự thay đổi chiều cao
        $resultSpeedHeightChange = $this->calculateSpeedHeightChange($currentHeight, $childId, $latestDate);
        $heightChange = $resultSpeedHeightChange['height_change'];
        $oldestRecord = $resultSpeedHeightChange['oldest_record'];
        $oldestRecordExists = (bool)$oldestRecord;

        $heightChangeLasted = $latestRecord ? $latestRecord->height : 0;


        // Lấy thông tin WHO cho độ tuổi và giới tính
        $who = $this->getWho($month, $gender);
        $heightChangeWho = $who->height_change;

        $pubertyMonths = isset($data['puberty_months']) ? (float)$data['puberty_months'] : 0.0;

        $adviceMessage = $this->getAdviceMessage($heightChange, $heightChangeWho);
        $predictingAdultHeight = $this->calculateMatureHeight($child, $currentHeight, $latestRecordDateCopy, $pubertyMonths);

        $heightWhoCurrent = round($heightChangeLasted - $who->height, 2);


        $growthEvaluation = $this->evaluateHeightGrowth($heightChange, $heightChangeWho);

        return [
            'advice_message' => $adviceMessage,
            'oldest_record_exists' => $oldestRecordExists,
            'speed_change' => max(0.0, (float)$heightChange),
            'predicting_adult_height' => $predictingAdultHeight,
            'puberty_months' => $pubertyMonths,
            'height_comparison' => [
                'height_who_current' => $heightWhoCurrent,
                'is_taller_than_who' => $heightWhoCurrent > 0,
                'message' => $growthEvaluation['message'],
            ],
            'child' => new ChildResource($child),
            'is_chart_unlocked' => true,
        ];
    }

    public function calculateMatureHeight($child, $currentHeight, $latestDate, float $pubertyMonths = 0.0): float
    {

        $heightFather = $child->user->father_height ?? 0;
        $heightMother = $child->user->mother_height ?? 0;
        $birthday = $child->birthday;

        // Dậy thì rút ngắn thời gian tăng trưởng: mỗi 12 tháng dậy thì giảm tương đương 1 năm tăng trưởng
        $pubertyYears = round($pubertyMonths / 12);
        $baseAdulthood = ($child->gender == Gender::Male ? 16.0 : 15.0);

        $oneYearBefore = $latestDate->copy()->subYear();


        $oldestRecord = $this->repository->getRecordInDateRange($child->id, $oneYearBefore, $latestDate, true);

        $currentAge = $latestDate->diffInDays($birthday) / 365.3;

        $Adulthood = max($currentAge, $baseAdulthood - $pubertyYears);
        $predictAdulthood = max(0.0, $Adulthood - $currentAge);

        $heightOneYearAgo = $oldestRecord ? $oldestRecord->height : 0;
        $countDays = $latestDate->diffInDays($oldestRecord ? $oldestRecord->assessment_date : $latestDate);
        if ($countDays == 0 || !$oldestRecord) {
            $increasedHeight = $currentHeight - $heightOneYearAgo;
        } else {
            $increasedHeight = ($currentHeight - $heightOneYearAgo) * (365.3 / $countDays);
        }
        $maxSpeed = $this->resolveMaxSpeed((float)$currentAge);
        $increasedHeight = max(0.0, min($maxSpeed, (float)$increasedHeight));


        $adultHeightPrediction = $predictAdulthood * $increasedHeight;


        $predictedHeightMale = ($heightFather + $heightMother + 13) / 2 + 5;
        $predictedHeightFemale = ($heightFather + $heightMother - 13) / 2 + 3;
        if ($child->age >= 5) {
            if ($increasedHeight == 0) {
                if ($child->gender == Gender::Male) {
                    return max($currentHeight, $predictedHeightMale);
                } else {
                    return max($currentHeight, $predictedHeightFemale);
                }
            }

            $CurrentHeightAttainmentForecast = $currentHeight + $adultHeightPrediction;
        } else {
            $ageCheckMonth = $child->gender == Gender::Male ? 24 : 18;
            $ratingPq = $this->repository->getQueryBuilder()
                ->where('child_id', $child->id)
                ->where('age_month', $ageCheckMonth)
                ->first();
            if ($ratingPq) {
                $CurrentHeightAttainmentForecast = $ratingPq->height * 2;
            } else {
                if ($child->gender == Gender::Male) {
                    $CurrentHeightAttainmentForecast = $predictedHeightMale;
                } else {
                    $CurrentHeightAttainmentForecast = $predictedHeightFemale;
                }

            }
        }

        $responseHeightParent = $child->gender == Gender::Male ? $predictedHeightMale * 0.3 : $predictedHeightFemale * 0.3;

        return round(($CurrentHeightAttainmentForecast * 0.7) + $responseHeightParent, 0);
    }

    public function calculateMatureHeightAt19($child, $currentHeight, $latestDate, float $pubertyMonths = 0.0): float
    {
        $birthday = $child->birthday;
        $gender = $child->gender;
        $pubertyYears = round($pubertyMonths / 12);
        $currentAge = round($latestDate->diffInDays($birthday) / 365.3, 1);

        $resultSpeedHeightChange = $this->calculateSpeedHeightChange($currentHeight, $child->id, $latestDate);
        $rawSpeed = (float)$resultSpeedHeightChange['height_change'];
        $maxSpeed = $this->resolveMaxSpeed($currentAge);
        $increasedHeight = max(0.0, min($maxSpeed, $rawSpeed));

        if ($increasedHeight <= 0) {
            $whoCurrent = $this->getWho(round($currentAge * 12), $gender);
            $effectiveSpeed = $this->resolveFallbackSpeed($whoCurrent, $currentAge, round($currentAge * 12));
        } else {
            $effectiveSpeed = $increasedHeight;
        }

        $basePubertyEndAge = ($gender == Gender::Male ? 16.0 : 14.0);
        $pubertyEndAge = $basePubertyEndAge - $pubertyYears;
        $pubertyEndAge = max($currentAge, $pubertyEndAge);

        $startAge = (int)floor($currentAge) + 1;
        if ($startAge < 5) {
            $startAge = 5;
        }
        if ($startAge > 18) {
            $startAge = 18;
        }
        $maxAge = 19;

        $whoHeights = [];
        for ($age = $startAge; $age <= $maxAge + (int)$pubertyYears; $age++) {
            $month = $age * 12;
            $who = $this->getWho($month, $gender);
            $whoHeights[$age] = $who ? (float)$who->height : ($whoHeights[$age - 1] ?? 0.0);
        }

        // Tính toán yếu tố di truyền 10% nếu có chiều cao cha mẹ
        $parentUser = $child->user;
        $fatherHeight = (float)($parentUser?->father_height ?? 0);
        $motherHeight = (float)($parentUser?->mother_height ?? 0);
        $genderVal = $gender instanceof Gender ? $gender->value : (int)$gender;
        $midParentHeight = 0.0;

        if ($fatherHeight > 0 && $motherHeight > 0) {
            if ($genderVal == 1) {
                $midParentHeight = round(($fatherHeight + $motherHeight + 13) / 2 + 5, 1);
            } else {
                $midParentHeight = round(($fatherHeight + $motherHeight - 13) / 2 + 3, 1);
            }
        }
        $whoAdultHeight = $whoHeights[$maxAge] ?? ($genderVal == 1 ? 176.5 : 163.2);
        if ($whoAdultHeight <= 0) {
            $wAdult = $this->getWho(19 * 12, $gender);
            $whoAdultHeight = $wAdult ? (float)$wAdult->height : ($genderVal == 1 ? 176.5 : 163.2);
        }
        $geneticRatio = ($midParentHeight > 0 && $whoAdultHeight > 0)
            ? round($midParentHeight / $whoAdultHeight, 4)
            : null;

        $weights = $this->resolvePredictionWeights($currentAge);
        $prevPredHeight = (float)$currentHeight;
        $prevFinalPredHeight = round((float)$currentHeight, 1);
        for ($age = $startAge; $age <= $maxAge; $age++) {
            if ($age < $pubertyEndAge) {
                $predH = $currentHeight + ($age - $currentAge) * $effectiveSpeed;
            } else {
                $shiftedAge = $age + (int)$pubertyYears;
                $whoDelta = 0.2;
                if (isset($whoHeights[$shiftedAge], $whoHeights[$shiftedAge - 1])) {
                    $whoDelta = max(0.0, $whoHeights[$shiftedAge] - $whoHeights[$shiftedAge - 1]);
                } elseif (isset($whoHeights[$age], $whoHeights[$age - 1])) {
                    $whoDelta = max(0.0, $whoHeights[$age] - $whoHeights[$age - 1]);
                }
                $predH = $prevPredHeight + $whoDelta;
            }
            $predH = max($predH, $prevPredHeight);
            $prevPredHeight = $predH;

            $whoAtAge = $whoHeights[$age] ?? 0.0;
            $geneticAtAge = $geneticRatio !== null ? round($whoAtAge * $geneticRatio, 1) : null;
            if ($geneticAtAge !== null) {
                $rawFinalPredH = round(($predH * $weights['pred_weight']) + ($geneticAtAge * $weights['genetic_weight']), 1);
            } else {
                $rawFinalPredH = ($weights['pred_weight'] <= 0.0 && $whoAtAge > 0)
                    ? round($whoAtAge, 1)
                    : round($predH, 1);
            }

            // Tối thiểu lấy bằng chiều cao năm liền trước: = Max(dự đoán ; CC năm liền trước)
            $prevFinalPredHeight = max($rawFinalPredH, $prevFinalPredHeight);
        }

        return $prevFinalPredHeight;
    }

    /**
     * Xác định trọng số kết hợp giữa Dự đoán thực tế và Tiềm năng di truyền theo độ tuổi:
     * - Nếu tuổi > 4: 90% Dự đoán thực tế (0.9) + 10% Tiềm năng di truyền (0.1)
     * - Nếu tuổi <= 4: 0% Dự đoán thực tế (0.0) + 100% Tiềm năng di truyền (1.0)
     */
    private function resolvePredictionWeights(float $currentAge): array
    {
        if ($currentAge > 4.0) {
            return [
                'pred_weight' => 0.9,
                'genetic_weight' => 0.1,
            ];
        }

        return [
            'pred_weight' => 0.0,
            'genetic_weight' => 1.0,
        ];
    }

    /**
     * Xác định giới hạn trần tốc độ tăng trưởng (Max cm/năm) theo độ tuổi:
     * - Nếu tuổi > 5: Max = 5.5 cm/năm
     * - Nếu tuổi <= 5: Max = 6.0 cm/năm
     */
    private function resolveMaxSpeed(float $currentAge): float
    {
        return $currentAge > 5.0 ? 5.5 : 6.0;
    }

    /**
     * Xác định tốc độ tăng trưởng fallback (cm/năm) khi trẻ chưa có lịch sử đo 1 năm (tốc độ thô <= 0):
     * - Nếu tuổi > 5: Fallback = 5.0 cm/năm
     * - Nếu tuổi <= 5: Fallback = 5.5 cm/năm
     *
     * @param object|null $whoCurrent
     * @param float $currentAge
     * @param int|float $month
     * @return float
     */
    private function resolveFallbackSpeed(?object $whoCurrent, float $currentAge, int|float $month): float
    {
        return $currentAge > 5.0 ? 5.0 : 5.5;
    }


    public function calculateSpeedHeightChange($currentHeight, $childId, $latestDate): array
    {
        $oneYearBefore = $latestDate->copy()->subYear();

        $oldestRecord = $this->repository->getRecordInDateRange($childId, $oneYearBefore, $latestDate, true);

        $countDays = $latestDate->diffInDays($oldestRecord ? $oldestRecord->assessment_date : $latestDate);
        if ($countDays == 0) {
            return [
                'height_change' => 0,
                'oldest_record' => $oldestRecord
            ];
        }

        $oldestHeight = $oldestRecord ? $oldestRecord->height : 0;

        $heightChange = max(0.0, round(($currentHeight - $oldestHeight) * (365.3 / $countDays), 1));
        return [
            'height_change' => $heightChange,
            'oldest_record' => $oldestRecord
        ];
    }


    public function getAdviceMessage($heightChange, $heightChangeWho): string
    {
        // Kiểm tra nếu dữ liệu bằng 0 (chưa có sự tăng trưởng hoặc chưa nhập dữ liệu)
        if ($heightChange == 0) {
            return "Bạn hãy cung cấp thêm dữ liệu chiều cao của con bạn trong vòng 6-12 tháng trước để có dự đoán và đánh giá chiều cao chính xác hơn.";
        }

        $result = $heightChangeWho * 0.75 * 12;

        if ($heightChange < $result) {
            return "Bố mẹ cần thay đổi chế độ dinh dưỡng và vận động cho con hoặc tốt nhất là đi khám bác sĩ dinh dưỡng.";
        } else {
            return "Bố mẹ nên duy trì hoặc làm tốt hơn chế độ dinh dưỡng và vận động cho con như hiện tại.";
        }
    }

    public function evaluateHeightGrowth($heightChange, $heightChangeWho): array
    {
        $result1 = $heightChangeWho * 0.75 * 12;
        $result2 = $heightChangeWho * 1.25 * 12;

        $isGoodGrowth = $heightChange >= $result1;

        if ($heightChange == 0) {
            $message = "Bạn hãy cung cấp thêm dữ liệu chiều cao của con bạn trong vòng 6-12 tháng trước để có dự đoán và đánh giá chiều cao chính xác hơn.";
        } elseif ($heightChange < $result1) {
            $message = "Tốc độ tăng chiều cao của con đang thấp hơn so với chuẩn WHO";
        } elseif ($heightChange > $result2) {
            $message = "Tốc độ tăng chiều cao của con đang cao hơn so với chuẩn WHO";
        } else {
            $message = "Tốc độ tăng chiều cao của con đang đạt chuẩn WHO";
        }

        return [
            'status' => $isGoodGrowth,
            'message' => $message,
        ];
    }


    public function getWho($month, $gender)
    {
        return $this->whoRepository->getBy(
            [
                'month' => $month,
                'gender' => $gender,
                'status' => ActiveStatus::Active,
            ]
        )->first();
    }

    /**
     * Tính toán dữ liệu biểu đồ phác đồ chiều cao (3 đường: Dự đoán, Chuẩn WHO, Mục tiêu)
     */
    public function chart(Request $request): array
    {
        $data = $request->validated();
        $childId = $data['child_id'];
        $targetHeight = (float)$data['target_height'];
        $pubertyMonths = isset($data['puberty_months']) ? (float)$data['puberty_months'] : 0.0;
        // Làm tròn số tháng dậy thì thành năm: < 6 tháng = 0 năm, >= 6 tháng = 1 năm, >= 18 tháng = 2 năm, v.v.
        // Khớp với cách tính trong Excel: round(tháng / 12)
        $pubertyYears = round($pubertyMonths / 12);

        $child = $this->childRepository->findOrFail($childId);
        $birthday = $child->birthday;
        $gender = $child->gender;

        // Lấy bản ghi mới nhất của trẻ
        $latestRecord = $this->repository->getLatestByChildId($childId);
        $latestRecordDateCopy = $latestRecord ? $latestRecord->assessment_date->copy() : Carbon::now();
        $currentHeight = $latestRecord ? (float)$latestRecord->height : 0.0;
        $latestDate = $latestRecord ? $latestRecord->assessment_date : Carbon::now();

        // Tuổi hiện tại (năm)
        $currentAge = round($latestDate->diffInDays($birthday) / 365.3, 1);

        // Tính tốc độ tăng trưởng hiện tại
        $resultSpeedHeightChange = $this->calculateSpeedHeightChange($currentHeight, $childId, $latestDate);
        $rawSpeed = (float)$resultSpeedHeightChange['height_change'];
        $maxSpeed = $this->resolveMaxSpeed($currentAge);
        $increasedHeight = max(0.0, min($maxSpeed, $rawSpeed));

        // Nếu tốc độ tăng = 0, fallback theo mức tăng trung bình WHO của lứa tuổi hiện tại
        if ($increasedHeight <= 0) {
            $whoCurrent = $this->getWho(round($currentAge * 12), $gender);
            $effectiveSpeed = $this->resolveFallbackSpeed($whoCurrent, $currentAge, round($currentAge * 12));
        } else {
            $effectiveSpeed = $increasedHeight;
        }

        // Tuổi kết thúc dậy thì: Excel formula = basePubertyEndAge - pubertyYears
        // Nam: kết thúc dậy thì mặc định 16 tuổi | Nữ: 14 tuổi
        $basePubertyEndAge = ($gender == Gender::Male ? 16.0 : 14.0);
        $pubertyEndAge = $basePubertyEndAge - $pubertyYears;
        $pubertyEndAge = max($currentAge, $pubertyEndAge);

        // Dự đoán chiều cao trưởng thành theo V1 có tính đến số tháng dậy thì
        $predictedAdultHeight = $this->calculateMatureHeight($child, $currentHeight, $latestRecordDateCopy, $pubertyMonths);

        // Khoảng tuổi hiển thị trên biểu đồ: từ (floor(currentAge) + 1) đến 19 tuổi
        $startAge = (int)floor($currentAge) + 1;
        if ($startAge < 5) {
            $startAge = 5;
        }
        if ($startAge > 18) {
            $startAge = 18;
        }
        $maxAge = 19;

        // 0. Mốc "Hiện tại"
        $whoCurrentRecord = $this->getWho(round($currentAge * 12), $gender);
        $whoCurrentHeight = $whoCurrentRecord ? (float)$whoCurrentRecord->height : $currentHeight;

        // 1. Lấy đường Chuẩn WHO cho các mốc tuổi
        $whoHeights = [];
        $whoLine = [
            [
                'age' => (float)$currentAge,
                'height' => round($whoCurrentHeight, 1),
                'is_current' => true,
            ],
        ];
        for ($age = $startAge; $age <= $maxAge; $age++) {
            $month = $age * 12;
            $who = $this->getWho($month, $gender);
            $h = $who ? (float)$who->height : 0.0;
            $whoHeights[$age] = $h;
            $whoLine[] = [
                'age' => (float)$age,
                'height' => round($h, 1),
                'is_current' => false,
            ];
        }

        // Pre-load WHO heights cho puberty-shifted delta (khi dậy thì kết thúc sớm N năm,
        // dùng WHO delta ở tuổi+N → cần load thêm data cho tuổi > 19)
        if ($pubertyYears > 0) {
            for ($extraAge = $maxAge + 1; $extraAge <= $maxAge + (int)$pubertyYears; $extraAge++) {
                $who = $this->getWho($extraAge * 12, $gender);
                // Nếu không có WHO data (sau 19 tuổi), dùng chiều cao cuối cùng (tăng trưởng dừng)
                $whoHeights[$extraAge] = $who ? (float)$who->height : ($whoHeights[$extraAge - 1] ?? 0.0);
            }
        }

        // 2. Tính đường DỰ ĐOÁN
        $predictionLine = [
            [
                'age' => (float)$currentAge,
                'height' => round($currentHeight, 1),
                'is_current' => true,
            ],
        ];
        $predictionHeights = [];
        $prevPredHeight = $currentHeight;
        $predAtPubertyEnd = $currentHeight + max(0.0, $pubertyEndAge - $currentAge) * $effectiveSpeed;

        for ($age = $startAge; $age <= $maxAge; $age++) {
            if ($age < $pubertyEndAge) {
                $predH = $currentHeight + ($age - $currentAge) * $effectiveSpeed;
            } else {
                // Sau tuổi hết dậy thì: dùng WHO delta shifted theo pubertyYears
                // Trẻ dậy thì sớm N năm → đường hậu dậy thì dịch lên N bậc trên bảng WHO
                // VD: PM=12 (1yr) tại tuổi 15 → dùng WHO delta ở tuổi 16 (shift +1)
                $shiftedAge = $age + (int)$pubertyYears;
                $whoDelta = 0.2;
                if (isset($whoHeights[$shiftedAge], $whoHeights[$shiftedAge - 1])) {
                    $whoDelta = max(0.0, $whoHeights[$shiftedAge] - $whoHeights[$shiftedAge - 1]);
                } elseif (isset($whoHeights[$age], $whoHeights[$age - 1])) {
                    $whoDelta = max(0.0, $whoHeights[$age] - $whoHeights[$age - 1]);
                }
                $predH = $prevPredHeight + $whoDelta;
            }
            $prevPredHeight = $predH;
            $predictionHeights[$age] = $predH;
            $predictionLine[] = [
                'age' => (float)$age,
                'height' => round($predH, 1),
                'is_current' => false,
            ];
        }

        // 3. Tính đường MỤC TIÊU
        // Đường mục tiêu uốn lượn và tăng trưởng theo hình dạng đường DỰ ĐOÁN:
        // Co giãn tỷ lệ tăng trưởng từ currentHeight -> finalTargetHeight theo tiến trình của đường Dự đoán
        // Điểm đầu: currentHeight (tại currentAge)
        // Điểm cuối: finalTargetHeight (tại maxAge = 19)
        $finalTargetHeight = max($targetHeight, (float)$predictedAdultHeight);
        $predMatureHeight = $prevPredHeight ? round($prevPredHeight, 1) : (float)$predictedAdultHeight;
        $predTotalGrowth = $predMatureHeight - $currentHeight;
        $targetTotalGrowth = $finalTargetHeight - $currentHeight;

        $targetLine = [
            [
                'age' => (float)$currentAge,
                'height' => round($currentHeight, 1),
                'is_current' => true,
            ],
        ];
        for ($age = $startAge; $age <= $maxAge; $age++) {
            $predH = isset($predictionHeights[$age]) ? $predictionHeights[$age] : $prevPredHeight;

            if ($age == $maxAge) {
                $tgtH = $finalTargetHeight;
            } elseif ($predTotalGrowth > 0.01) {
                // Tỷ lệ tiến trình tăng trưởng của đường Dự đoán tại mốc tuổi này (0.0 -> 1.0)
                $predProgress = ($predH - $currentHeight) / $predTotalGrowth;
                $predProgress = min(1.0, max(0.0, $predProgress));
                $tgtH = $currentHeight + $targetTotalGrowth * $predProgress;
            } else {
                $tgtH = $finalTargetHeight;
            }

            // Clamp: đường mục tiêu luôn >= đường dự đoán
            $tgtH = max($tgtH, $predH);

            $targetLine[] = [
                'age' => (float)$age,
                'height' => round($tgtH, 1),
                'is_current' => false,
            ];
        }

        return [
            'child' => new ChildResource($child),
            'current_age' => $currentAge,
            'current_height' => $currentHeight,
            'speed_change' => max(0.0, (float)$rawSpeed),
            'predicted_adult_height' => $predictedAdultHeight,
            'puberty_end_age' => $pubertyEndAge,
            'target_height' => $finalTargetHeight,
            'puberty_months' => $pubertyMonths,
            'prediction_line' => $predictionLine,
            'who_line' => $whoLine,
            'target_line' => $targetLine,
        ];
    }

    /**
     * Dự báo chiều cao V2
     * User nhập Tháng dậy thì bắt buộc trước khi xem kết quả.
     * Response chỉ trả về dự đoán chiều cao trưởng thành, không trả về lời khuyên/so sánh WHO/tốc độ.
     *
     * @param Request $request
     * @return array
     */
    public function indexV2(Request $request): array
    {
        $data = $request->validated();
        $childId = $data['child_id'];

        $child = $this->childRepository->findOrFail($childId);
        $birthDay = $child->birthday;
        $gender = $child->gender;

        // Lấy bản ghi mới nhất của trẻ
        $latestRecord = $this->repository->getLatestByChildId($childId);
        $latestRecordDateCopy = $latestRecord ? $latestRecord->assessment_date->copy() : Carbon::now();
        $currentHeight = $latestRecord ? $latestRecord->height : 0;

        // Lấy ngày đánh giá mới nhất hoặc ngày hiện tại nếu không có bản ghi
        $latestDate = $latestRecord ? $latestRecord->assessment_date : Carbon::now();
        $month = round($birthDay->diffInDays($latestDate) / 30.5);

        // Tính sự thay đổi chiều cao (tốc độ tăng trưởng trong năm qua)
        $resultSpeedHeightChange = $this->calculateSpeedHeightChange($currentHeight, $childId, $latestDate);
        $heightChange = $resultSpeedHeightChange['height_change'];
        $oldestRecord = $resultSpeedHeightChange['oldest_record'];
        $oldestRecordExists = (bool)$oldestRecord;

        $heightChangeLasted = $latestRecord ? $latestRecord->height : 0;

        // Lấy thông tin WHO cho độ tuổi và giới tính
        $who = $this->getWho($month, $gender);
        $heightChangeWho = $who ? $who->height_change : 0;

        $pubertyMonths = (float)$data['puberty_months'];
        $predictingAdultHeight = $this->calculateMatureHeightAt19($child, $currentHeight, $latestRecordDateCopy, $pubertyMonths);

        $heightWhoCurrent = $who ? round($heightChangeLasted - $who->height, 2) : 0;
        $growthEvaluation = $this->evaluateHeightGrowth($heightChange, $heightChangeWho);

        $latestHeightPayload = ($latestRecord && (float)($latestRecord->height ?? 0) > 0 && $latestRecord->assessment_date)
            ? [
                'id' => (int)$latestRecord->id,
                'assessment_date' => $latestRecord->assessment_date->format('Y-m-d'),
                'height' => round((float)$latestRecord->height, 1),
            ]
            : null;

        $pastRecord12Months = null;
        if ($latestRecord && $latestRecord->assessment_date) {
            $isDistinctOldest = $oldestRecord
                && (float)($oldestRecord->height ?? 0) > 0
                && $oldestRecord->assessment_date
                && (int)$oldestRecord->id !== (int)$latestRecord->id
                && $oldestRecord->assessment_date->toDateString() < $latestRecord->assessment_date->toDateString();

            if ($isDistinctOldest) {
                $pastRecord12Months = $oldestRecord;
            } else {
                $oneYearBeforeStr = $latestRecord->assessment_date->copy()->subYear()->toDateString();
                $latestDateStr = $latestRecord->assessment_date->toDateString();
                $pastRecord12Months = $this->repository->getQueryBuilder()
                    ->where('child_id', $childId)
                    ->where('height', '>', 0)
                    ->where('id', '!=', $latestRecord->id)
                    ->whereDate('assessment_date', '>=', $oneYearBeforeStr)
                    ->whereDate('assessment_date', '<', $latestDateStr)
                    ->orderBy('assessment_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->first();
            }
        }

        $height12MonthsPayload = ($pastRecord12Months && $pastRecord12Months->assessment_date)
            ? [
                'id' => (int)$pastRecord12Months->id,
                'assessment_date' => $pastRecord12Months->assessment_date->format('Y-m-d'),
                'height' => round((float)$pastRecord12Months->height, 1),
            ]
            : null;

        return [
            'oldest_record_exists' => $oldestRecordExists,
            'speed_change' => max(0.0, (float)$heightChange),
            'predicting_adult_height' => $predictingAdultHeight,
            'puberty_months' => $pubertyMonths,
            'latest_height_record' => $latestHeightPayload,
            'height_12_months_ago_record' => $height12MonthsPayload,
            'height_comparison' => [
                'height_who_current' => $heightWhoCurrent,
                'is_taller_than_who' => $heightWhoCurrent > 0,
                'message' => $growthEvaluation['message'],
            ],
            'child' => new ChildResource($child),
            'is_chart_unlocked' => true,
        ];
    }

    /**
     * Biểu đồ chiều cao V2 (2 đường: Dự đoán + WHO)
     * Bỏ hoàn toàn đường Mục tiêu và tham số target_height.
     *
     * @param Request $request
     * @return array
     */
    public function chartV2(Request $request): array
    {
        $data = $request->validated();
        $childId = $data['child_id'];
        $pubertyMonths = (float)$data['puberty_months'];

        // Làm tròn số tháng dậy thì thành năm: < 6 tháng = 0 năm, >= 6 tháng = 1 năm, >= 18 tháng = 2 năm, v.v.
        // Khớp với cách tính trong Excel: round(tháng / 12)
        $pubertyYears = round($pubertyMonths / 12);

        $child = $this->childRepository->findOrFail($childId);
        $birthday = $child->birthday;
        $gender = $child->gender;

        // Lấy bản ghi mới nhất của trẻ
        $latestRecord = $this->repository->getLatestByChildId($childId);
        $latestRecordDateCopy = $latestRecord ? $latestRecord->assessment_date->copy() : Carbon::now();
        $currentHeight = $latestRecord ? (float)$latestRecord->height : 0.0;
        $latestDate = $latestRecord ? $latestRecord->assessment_date : Carbon::now();

        // Tuổi hiện tại (năm)
        $currentAge = round($latestDate->diffInDays($birthday) / 365.3, 1);

        // Tính tốc độ tăng trưởng hiện tại
        $resultSpeedHeightChange = $this->calculateSpeedHeightChange($currentHeight, $childId, $latestDate);
        $rawSpeed = (float)$resultSpeedHeightChange['height_change'];
        $maxSpeed = $this->resolveMaxSpeed($currentAge);
        $increasedHeight = max(0.0, min($maxSpeed, $rawSpeed));

        // Nếu tốc độ tăng = 0, fallback theo mức tăng trung bình WHO của lứa tuổi hiện tại
        if ($increasedHeight <= 0) {
            $whoCurrent = $this->getWho(round($currentAge * 12), $gender);
            $effectiveSpeed = $this->resolveFallbackSpeed($whoCurrent, $currentAge, round($currentAge * 12));
        } else {
            $effectiveSpeed = $increasedHeight;
        }

        // Tuổi kết thúc dậy thì: Excel formula = basePubertyEndAge - pubertyYears
        // Nam: kết thúc dậy thì mặc định 16 tuổi | Nữ: 14 tuổi
        $basePubertyEndAge = ($gender == Gender::Male ? 16.0 : 14.0);
        $pubertyEndAge = $basePubertyEndAge - $pubertyYears;
        $pubertyEndAge = max($currentAge, $pubertyEndAge);

        // Dự đoán chiều cao trưởng thành khớp với mốc 19 tuổi của phác đồ
        $predictedAdultHeight = $this->calculateMatureHeightAt19($child, $currentHeight, $latestRecordDateCopy, $pubertyMonths);

        // Khoảng tuổi hiển thị trên biểu đồ: từ (floor(currentAge) + 1) đến 19 tuổi
        $startAge = (int)floor($currentAge) + 1;
        if ($startAge < 5) {
            $startAge = 5;
        }
        if ($startAge > 18) {
            $startAge = 18;
        }
        $maxAge = 19;

        // 0. Mốc "Hiện tại"
        $whoCurrentRecord = $this->getWho(round($currentAge * 12), $gender);
        $whoCurrentHeight = $whoCurrentRecord ? (float)$whoCurrentRecord->height : $currentHeight;

        // 1. Lấy đường Chuẩn WHO cho các mốc tuổi
        $whoHeights = [];
        $whoLine = [
            [
                'age' => (float)$currentAge,
                'height' => round($whoCurrentHeight, 1),
                'is_current' => true,
            ],
        ];
        for ($age = $startAge; $age <= $maxAge; $age++) {
            $month = $age * 12;
            $who = $this->getWho($month, $gender);
            $h = $who ? (float)$who->height : 0.0;
            $whoHeights[$age] = $h;
            $whoLine[] = [
                'age' => (float)$age,
                'height' => round($h, 1),
                'is_current' => false,
            ];
        }

        // Pre-load WHO heights cho puberty-shifted delta (khi dậy thì kết thúc sớm N năm,
        // dùng WHO delta ở tuổi+N → cần load thêm data cho tuổi > 19)
        if ($pubertyYears > 0) {
            for ($extraAge = $maxAge + 1; $extraAge <= $maxAge + (int)$pubertyYears; $extraAge++) {
                $who = $this->getWho($extraAge * 12, $gender);
                // Nếu không có WHO data (sau 19 tuổi), dùng chiều cao cuối cùng (tăng trưởng dừng)
                $whoHeights[$extraAge] = $who ? (float)$who->height : ($whoHeights[$extraAge - 1] ?? 0.0);
            }
        }

        // Tính toán di truyền cha mẹ
        $parentUser = $child->user;
        $fatherHeight = (float)($parentUser?->father_height ?? 0);
        $motherHeight = (float)($parentUser?->mother_height ?? 0);
        $genderVal = $gender instanceof Gender ? $gender->value : (int)$gender;
        $midParentHeight = 0.0;
        if ($fatherHeight > 0 && $motherHeight > 0) {
            if ($genderVal == 1) {
                $midParentHeight = round(($fatherHeight + $motherHeight + 13) / 2 + 5, 1);
            } else {
                $midParentHeight = round(($fatherHeight + $motherHeight - 13) / 2 + 3, 1);
            }
        }
        $whoAdultHeight = $whoHeights[$maxAge] ?? ($genderVal == 1 ? 176.5 : 163.2);
        if ($whoAdultHeight <= 0) {
            $wAdult = $this->getWho(19 * 12, $gender);
            $whoAdultHeight = $wAdult ? (float)$wAdult->height : ($genderVal == 1 ? 176.5 : 163.2);
        }
        $geneticRatio = ($midParentHeight > 0 && $whoAdultHeight > 0)
            ? round($midParentHeight / $whoAdultHeight, 4)
            : null;

        $currentGeneticHeight = $geneticRatio !== null ? round($whoCurrentHeight * $geneticRatio, 1) : null;

        // 2. Tính đường DỰ ĐOÁN (kết hợp 90% tăng trưởng + 10% di truyền nếu có thông tin cha mẹ)
        $predictionLine = [
            [
                'age' => (float)$currentAge,
                'height' => round($currentHeight, 1),
                'raw_height' => round($currentHeight, 1),
                'genetic_height' => $currentGeneticHeight,
                'is_current' => true,
            ],
        ];
        $weights = $this->resolvePredictionWeights($currentAge);
        $predictionHeights = [];
        $prevPredHeight = $currentHeight;
        $prevFinalPredHeight = round($currentHeight, 1);
        $predAtPubertyEnd = $currentHeight + max(0.0, $pubertyEndAge - $currentAge) * $effectiveSpeed;

        for ($age = $startAge; $age <= $maxAge; $age++) {
            if ($age < $pubertyEndAge) {
                $predH = $currentHeight + ($age - $currentAge) * $effectiveSpeed;
            } else {
                // Sau tuổi hết dậy thì: dùng WHO delta shifted theo pubertyYears
                // Trẻ dậy thì sớm N năm → đường hậu dậy thì dịch lên N bậc trên bảng WHO
                // VD: PM=12 (1yr) tại tuổi 15 → dùng WHO delta ở tuổi 16 (shift +1)
                $shiftedAge = $age + (int)$pubertyYears;
                $whoDelta = 0.2;
                if (isset($whoHeights[$shiftedAge], $whoHeights[$shiftedAge - 1])) {
                    $whoDelta = max(0.0, $whoHeights[$shiftedAge] - $whoHeights[$shiftedAge - 1]);
                } elseif (isset($whoHeights[$age], $whoHeights[$age - 1])) {
                    $whoDelta = max(0.0, $whoHeights[$age] - $whoHeights[$age - 1]);
                }
                $predH = $prevPredHeight + $whoDelta;
            }
            $predH = max($predH, $prevPredHeight);
            $prevPredHeight = $predH;

            $whoAtAge = $whoHeights[$age] ?? 0.0;
            $geneticAtAge = $geneticRatio !== null ? round($whoAtAge * $geneticRatio, 1) : null;
            if ($geneticAtAge !== null) {
                $rawFinalPredH = round(($predH * $weights['pred_weight']) + ($geneticAtAge * $weights['genetic_weight']), 1);
            } else {
                $rawFinalPredH = ($weights['pred_weight'] <= 0.0 && $whoAtAge > 0)
                    ? round($whoAtAge, 1)
                    : round($predH, 1);
            }

            // Tối thiểu lấy bằng chiều cao năm liền trước: = Max(dự đoán ; CC năm liền trước)
            $finalPredH = max($rawFinalPredH, $prevFinalPredHeight);
            $prevFinalPredHeight = $finalPredH;

            $predictionHeights[$age] = $finalPredH;
            $predictionLine[] = [
                'age' => (float)$age,
                'height' => $finalPredH,
                'raw_height' => round($predH, 1),
                'genetic_height' => $geneticAtAge,
                'is_current' => false,
            ];
        }

        // Dự đoán chiều cao trưởng thành khớp với mốc 19 tuổi của phác đồ
        $predictedAdultHeight = $predictionHeights[$maxAge] ?? $this->calculateMatureHeightAt19($child, $currentHeight, $latestRecordDateCopy, $pubertyMonths);

        // 3. Tính đường MỤC TIÊU (nếu có target_height)
        $rawTarget = isset($data['target_height']) && (float)$data['target_height'] > 0
            ? (float)$data['target_height']
            : null;

        $targetLine = null;
        $finalTargetHeight = null;

        if ($rawTarget !== null) {
            $predMatureHeight = (float)$predictedAdultHeight;
            // Không cho mục tiêu nhỏ hơn dự đoán: nếu nhỏ hơn thì lấy bằng dự đoán
            $finalTargetHeight = max($rawTarget, (float)$predMatureHeight);
            $predTotalGrowth = $predMatureHeight - $currentHeight;
            $targetTotalGrowth = $finalTargetHeight - $currentHeight;

            $targetLine = [
                [
                    'age' => (float)$currentAge,
                    'height' => round($currentHeight, 1),
                    'is_current' => true,
                ],
            ];
            for ($age = $startAge; $age <= $maxAge; $age++) {
                $predH = isset($predictionHeights[$age]) ? $predictionHeights[$age] : $prevPredHeight;

                if ($age == $maxAge) {
                    $tgtH = $finalTargetHeight;
                } elseif ($predTotalGrowth > 0.01) {
                    // Tỷ lệ tiến trình tăng trưởng của đường Dự đoán tại mốc tuổi này (0.0 -> 1.0)
                    $predProgress = ($predH - $currentHeight) / $predTotalGrowth;
                    $predProgress = min(1.0, max(0.0, $predProgress));
                    $tgtH = $currentHeight + $targetTotalGrowth * $predProgress;
                } else {
                    $tgtH = $finalTargetHeight;
                }

                // Clamp: đường mục tiêu luôn >= đường dự đoán
                $tgtH = max($tgtH, $predH);

                $targetLine[] = [
                    'age' => (float)$age,
                    'height' => round($tgtH, 1),
                    'is_current' => false,
                ];
            }
        }

        $regimenAdvice = $this->buildRegimenAdvice(
            $child,
            $currentAge,
            $currentHeight,
            $latestRecord,
            $predictedAdultHeight,
            $finalTargetHeight
        );

        $res = [
            'child' => new ChildResource($child),
            'current_age' => $currentAge,
            'current_height' => $currentHeight,
            'speed_change' => max(0.0, (float)$rawSpeed),
            'predicted_adult_height' => $predictedAdultHeight,
            'target_height' => $finalTargetHeight,
            'puberty_end_age' => $pubertyEndAge,
            'puberty_months' => $pubertyMonths,
            'prediction_line' => $predictionLine,
            'who_line' => $whoLine,
            'target_line' => $targetLine,
            'regimen_advice' => $regimenAdvice,
        ];

        return $res;
    }

    /**
     * Xây dựng nội dung và công thức lời khuyên phác đồ phát triển chiều cao (theo chuẩn file Loi nhan phat do.docx)
     */
    protected function buildRegimenAdvice($child, float $currentAge, float $currentHeight, $latestRecord, ?float $predictedAdultHeight, ?float $finalTargetHeight): array
    {
        $childName = $child->name ?? ($child->fullname ?? 'bé');
        $gender = $child->gender;
        $genderVal = $gender instanceof Gender ? $gender->value : $gender;

        // 1. Tính BMI hiện tại từ bản ghi mới nhất
        $currentWeight = $latestRecord && $latestRecord->weight ? (float)$latestRecord->weight : 0.0;
        $currentBmi = 0.0;
        if ($latestRecord && $latestRecord->bmi) {
            $currentBmi = (float)$latestRecord->bmi;
        } elseif ($currentHeight > 0 && $currentWeight > 0) {
            $currentBmi = round($currentWeight / pow($currentHeight / 100, 2), 1);
        }

        // 2. Tuổi tính toán tham chiếu bảng WHO BMI
        $childAgeYears = (int)round($currentAge);
        if ($childAgeYears < 1) $childAgeYears = 1;
        if ($childAgeYears > 19) $childAgeYears = 19;

        $bmiStandard = Bmi::where('age', $childAgeYears)
            ->where('gender', $genderVal)
            ->where('status', ActiveStatus::Active)
            ->first();

        if (!$bmiStandard) {
            $bmiStandard = Bmi::where('age', $childAgeYears)
                ->where('gender', $genderVal)
                ->first();
        }

        $bmiWho = $bmiStandard ? (float)$bmiStandard->z_score_0 : null;
        $bmiAssessment = 'Đạt chuẩn';
        $bmiAdvice = 'BMI ở mức trung bình so với bé cùng tuổi và giới tính. Tiếp tục duy trì chế độ ăn đa dạng, vận động phù hợp và thói quen sinh hoạt lành mạnh.';

        if ($bmiStandard && $currentBmi > 0) {
            if ($currentBmi <= (float)$bmiStandard->z_score_minus_3) {
                $bmiAssessment = 'Suy dinh dưỡng';
                $bmiAdvice = 'Bé có nguy cơ thiếu dinh dưỡng, cần chú ý chế độ ăn, sức khỏe và theo dõi tăng trưởng. Nếu tình trạng kéo dài, nên tham khảo bác sĩ hoặc chuyên gia dinh dưỡng..';
            } elseif ($currentBmi <= (float)$bmiStandard->z_score_minus_2) {
                $bmiAssessment = 'Quá gầy';
                $bmiAdvice = 'Cha mẹ nên đảm bảo bé được ăn đủ chất, đa dạng thực phẩm và theo dõi chiều cao, cân nặng định kỳ.';
            } elseif ($currentBmi <= (float)$bmiStandard->z_score_minus_1) {
                $bmiAssessment = 'Hơi gầy';
                $bmiAdvice = 'BMI hơi thấp nhưng vẫn có thể phù hợp với quá trình phát triển của bé. Duy trì chế độ ăn cân đối, vận động và theo dõi tăng trưởng thường xuyên.';
            } elseif ($currentBmi <= (float)$bmiStandard->z_score_plus_1) {
                $bmiAssessment = 'Đạt chuẩn';
                $bmiAdvice = 'BMI ở mức trung bình so với bé cùng tuổi và giới tính. Tiếp tục duy trì chế độ ăn đa dạng, vận động phù hợp và thói quen sinh hoạt lành mạnh.';
            } elseif ($currentBmi <= (float)$bmiStandard->z_score_plus_2) {
                $bmiAssessment = 'Hơi béo';
                $bmiAdvice = 'BMI hơi cao so với mức trung bình. Nên chú ý chất lượng khẩu phần, hạn chế thực phẩm nhiều đường và tăng cường vận động, đồng thời tiếp tục theo dõi tăng trưởng.';
            } elseif ($currentBmi <= (float)$bmiStandard->z_score_plus_3) {
                $bmiAssessment = 'Tương đối Béo';
                $bmiAdvice = 'BMI cao. Bé có nguy cơ thừa cân/béo phì tùy theo độ tuổi. Nên điều chỉnh thói quen ăn uống, tăng vận động và tham khảo chuyên gia nếu cần.';
            } else {
                $bmiAssessment = 'Béo phì';
                $bmiAdvice = 'BMI rất cao. Bé có nguy cơ béo phì cao. Nên được bác sĩ hoặc chuyên gia dinh dưỡng đánh giá để có hướng theo dõi và điều chỉnh phù hợp.';
            }
        }

        $displayTarget = $finalTargetHeight ? round($finalTargetHeight, 1) : null;
        $displayPred = $predictedAdultHeight ? round($predictedAdultHeight, 1) : null;

        return [
            'child_name' => $childName,
            'predicted_adult_height' => $displayPred,
            'target_height' => $displayTarget,
            'bmi' => $currentBmi > 0 ? $currentBmi : null,
            'bmi_who' => $bmiWho,
            'bmi_assessment' => $bmiAssessment,
            'bmi_advice' => $bmiAdvice,
            'intro' => "Lộ trình phát triển chiều cao của bạn {$childName} từ hiện tại đến tuổi 19, giúp bố mẹ theo dõi tiến trình và chủ động điều chỉnh mục tiêu theo từng giai đoạn.",
            'prediction_note' => "Theo dữ liệu hiện tại, chiều cao dự đoán của bạn {$childName} khi trưởng thành khoảng {$displayPred} cm (+/-5).\n\nĐây là giá trị dự đoán, được tính dựa trên tốc độ tăng trưởng, yếu tố di truyền và tình trạng phát triển hiện tại của bé. Kết quả có thể thay đổi theo dinh dưỡng, vận động, giấc ngủ và sinh hoạt trong những năm tiếp theo.\n\nBố mẹ nên cập nhật chiều cao của bé định kỳ, tốt nhất vào đầu mỗi tháng. CHĂM CON 360 sẽ tự động cập nhật lại dự đoán theo dữ liệu mới nhất.",
            'target_note' => $displayTarget ? "Đây là mục tiêu chiều cao trưởng thành {$displayTarget} cm mà bố mẹ đặt cho bé. Từ mục tiêu này, CHĂM CON 360 phân bổ thành các cột mốc theo từng năm để bố mẹ và bé dễ theo dõi và phấn đấu.\n\nMục tiêu không cố định. Nếu bé phát triển tốt hơn dự kiến, bố mẹ có thể điều chỉnh mục tiêu cao hơn; nếu tốc độ tăng trưởng chậm lại, có thể điều chỉnh cho phù hợp." : null,
            'target_header' => $displayTarget ? "Để đạt mục tiêu {$displayTarget} cm bé phải tập trung vào 3 việc: ăn đủ – vận động đều – sinh hoạt đúng:" : "Để phát huy tối đa tiềm năng chiều cao, bé cần tập trung vào 3 việc: ăn đủ – vận động đều – sinh hoạt đúng:",
            'target_actions' => [
                [
                    'title' => '1. Ăn đủ và đa dạng',
                    'content' => 'Cho con ăn đa dạng, đủ đạm từ thịt, cá, trứng, đậu; bổ sung thêm các thực phẩm giàu canxi như sữa. Kết hợp các loại rau xanh cung cấp đầy đủ các loại Vitamin (D3, K2) và khoáng chất (kẽm, Magie). Không dùng nước ngọt, bánh kẹo và đồ ăn quá nhiều đường.',
                ],
                [
                    'title' => '2. Vận động đều đặn',
                    'content' => 'Khuyến khích bé vận động khoảng 60 phút mỗi ngày, phù hợp với độ tuổi và thể trạng. Có thể lựa chọn nhảy dây, bóng rổ, cầu lông, bơi lội và các bài tập bổ trợ chiều cao trong CHĂM CON 360. Duy trì đều đặn quan trọng hơn tập một cách quá sức.',
                ],
                [
                    'title' => '3. Ngủ đủ và sinh hoạt lành mạnh',
                    'content' => 'Khuyến khích bé ngủ sớm trước 22 giờ, ngủ đủ theo độ tuổi 8-10 tiếng/ngày, vui chơi ngoài trời và duy trì tinh thần vui vẻ, thoải mái.',
                ],
            ],
            'bmi_general_note' => 'Trẻ béo hay gầy không chỉ dựa vào cân nặng để đánh giá mà phải dùng chỉ số BMI để đánh giá trẻ đang gầy, đạt chuẩn hay có xu hướng thừa cân. Bé cần duy trì chỉ số BMI hợp lý để giúp chiều cao phát triển tốt hơn.',
        ];
    }

    /**
     * Tra cứu chi tiết toàn bộ công thức, tham số và dữ liệu thô phục vụ Debug Phác đồ Chiều cao V2
     *
     * @param int $childId
     * @param float $pubertyMonths
     * @param float|null $targetHeight
     * @return array
     */
    public function debugHeightRegimen(int $childId, float $pubertyMonths = 0.0, ?float $targetHeight = null): array
    {
        $child = $this->childRepository->findOrFail($childId);
        $birthday = $child->birthday;
        $gender = $child->gender;
        $genderVal = $gender instanceof Gender ? $gender->value : (int)$gender;
        $genderName = ($genderVal == 1 ? 'Nam' : 'Nữ');

        $parentUser = $child->user;
        $fatherHeight = (float)($parentUser?->father_height ?? 0);
        $motherHeight = (float)($parentUser?->mother_height ?? 0);
        $midParentHeight = 0.0;
        $geneticFormula = '';
        if ($fatherHeight > 0 && $motherHeight > 0) {
            if ($genderVal == 1) {
                $midParentHeight = round(($fatherHeight + $motherHeight + 13) / 2 + 5, 1);
                $geneticFormula = "({$fatherHeight} + {$motherHeight} + 13) / 2 + 5 = {$midParentHeight} cm";
            } else {
                $midParentHeight = round(($fatherHeight + $motherHeight - 13) / 2 + 3, 1);
                $geneticFormula = "({$fatherHeight} + {$motherHeight} - 13) / 2 + 3 = {$midParentHeight} cm";
            }
        }

        // Lịch sử đo PQ
        $allPqRecords = $this->repository->getQueryBuilder()
            ->where('child_id', $childId)
            ->orderBy('assessment_date', 'desc')
            ->get();

        $latestRecord = $allPqRecords->first();
        $latestDate = $latestRecord ? $latestRecord->assessment_date->copy() : Carbon::now();
        $currentHeight = $latestRecord ? (float)$latestRecord->height : 0.0;
        $currentWeight = $latestRecord ? (float)$latestRecord->weight : 0.0;
        $currentBmi = 0.0;
        if ($latestRecord && $latestRecord->bmi) {
            $currentBmi = (float)$latestRecord->bmi;
        } elseif ($currentHeight > 0 && $currentWeight > 0) {
            $currentBmi = round($currentWeight / pow($currentHeight / 100, 2), 1);
        }

        $currentDaysLived = $birthday ? $latestDate->diffInDays($birthday) : 0;
        $currentAge = $birthday ? round($currentDaysLived / 365.3, 1) : 5.0;
        $currentAgeMonth = round($currentAge * 12);

        // Tính tốc độ tăng trưởng
        $resultSpeedHeightChange = $this->calculateSpeedHeightChange($currentHeight, $childId, $latestDate);
        $rawSpeed = (float)$resultSpeedHeightChange['height_change'];
        $oldestRecord = $resultSpeedHeightChange['oldest_record'];
        $countDays = $latestDate->diffInDays($oldestRecord ? $oldestRecord->assessment_date : $latestDate);
        $oldestHeight = $oldestRecord ? (float)$oldestRecord->height : 0.0;
        $rawHeightDiff = round($currentHeight - $oldestHeight, 2);

        $rawSpeedAnnualized = max(0.0, $rawSpeed);
        $speedFormula = '';
        if ($countDays > 0 && $oldestRecord) {
            if ($rawHeightDiff < 0) {
                $speedFormula = "({$currentHeight} - {$oldestHeight} < 0) -> Tốc độ tăng trưởng = 0 cm/năm";
            } else {
                $speedFormula = "({$currentHeight} - {$oldestHeight}) x (365.3 / {$countDays} ngày) = {$rawSpeedAnnualized} cm/năm";
            }
        } elseif ($oldestRecord) {
            $speedFormula = $rawHeightDiff < 0 ? "({$currentHeight} - {$oldestHeight} < 0) -> Tốc độ tăng trưởng = 0 cm/năm" : "{$currentHeight} - {$oldestHeight} = {$rawSpeedAnnualized} cm/năm";
        } else {
            $speedFormula = "Chưa có bản ghi PQ cách 1 năm -> Tốc độ = 0 cm/năm";
        }

        $maxSpeed = $this->resolveMaxSpeed($currentAge);
        $clampedSpeed = max(0.0, min($maxSpeed, $rawSpeedAnnualized));

        $whoCurrent = $this->getWho($currentAgeMonth, $gender);
        $whoCurrentHeight = $whoCurrent ? (float)$whoCurrent->height : $currentHeight;
        $whoCurrentSpeed = $this->resolveFallbackSpeed($whoCurrent, $currentAge, $currentAgeMonth);

        $isFallbackUsed = false;
        if ($clampedSpeed <= 0) {
            $effectiveSpeed = $whoCurrentSpeed;
            $isFallbackUsed = true;
        } else {
            $effectiveSpeed = $clampedSpeed;
        }

        // Tính toán dậy thì
        $pubertyYears = round($pubertyMonths / 12);
        $basePubertyEndAge = ($genderVal == 1 ? 16.0 : 14.0);
        $pubertyEndAge = max($currentAge, $basePubertyEndAge - $pubertyYears);
        $yearsRemainingInPuberty = max(0.0, round($pubertyEndAge - $currentAge, 1));
        $predictedPubertyGrowth = round($yearsRemainingInPuberty * $effectiveSpeed, 1);

        // Vòng lặp mô phỏng tăng trưởng theo tuổi (Tuổi hiện tại -> 19)
        $startAge = (int)floor($currentAge) + 1;
        if ($startAge < 5) $startAge = 5;
        if ($startAge > 18) $startAge = 18;
        $maxAge = 19;

        $whoHeights = [];
        for ($age = $startAge; $age <= $maxAge + (int)$pubertyYears; $age++) {
            $w = $this->getWho($age * 12, $gender);
            $whoHeights[$age] = $w ? (float)$w->height : ($whoHeights[$age - 1] ?? 0.0);
        }

        $weights = $this->resolvePredictionWeights($currentAge);
        $simulationMatrix = [];
        $prevPredH = $currentHeight;
        $prevFinalPredH = round($currentHeight, 1);
        $predictionHeights = [];

        // Tỷ lệ di truyền so với chuẩn WHO trưởng thành (mốc 19 tuổi)
        $whoAdultHeight = $whoHeights[$maxAge] ?? ($genderVal == 1 ? 176.5 : 163.2);
        if ($whoAdultHeight <= 0) {
            $wAdult = $this->getWho(19 * 12, $gender);
            $whoAdultHeight = $wAdult ? (float)$wAdult->height : ($genderVal == 1 ? 176.5 : 163.2);
        }
        $geneticRatio = ($midParentHeight > 0 && $whoAdultHeight > 0)
            ? round($midParentHeight / $whoAdultHeight, 4)
            : null;

        // Mốc hiện tại
        $currentGeneticHeight = $geneticRatio !== null ? round($whoCurrentHeight * $geneticRatio, 1) : null;
        $simulationMatrix[] = [
            'age' => (float)$currentAge,
            'label' => 'Hiện tại (' . $currentAge . 't)',
            'is_current' => true,
            'phase' => 'Điểm xuất phát',
            'formula' => 'Chiều cao đo thực tế tại đợt PQ mới nhất',
            'growth_delta' => 0.0,
            'pred_height' => round($currentHeight, 1),
            'who_height' => round($whoCurrentHeight, 1),
            'genetic_height' => $currentGeneticHeight,
            'final_pred_height' => round($currentHeight, 1),
            'target_height' => round($currentHeight, 1),
        ];

        for ($age = $startAge; $age <= $maxAge; $age++) {
            $isPubertyActive = ($age < $pubertyEndAge);
            if ($isPubertyActive) {
                $predH = $currentHeight + ($age - $currentAge) * $effectiveSpeed;
                $formula = "{$currentHeight} + (" . round($age - $currentAge, 1) . " x {$effectiveSpeed})";
                $whoDelta = 0.0;
            } else {
                $shiftedAge = $age + (int)$pubertyYears;
                $whoDelta = 0.2;
                if (isset($whoHeights[$shiftedAge], $whoHeights[$shiftedAge - 1])) {
                    $whoDelta = max(0.0, $whoHeights[$shiftedAge] - $whoHeights[$shiftedAge - 1]);
                } elseif (isset($whoHeights[$age], $whoHeights[$age - 1])) {
                    $whoDelta = max(0.0, $whoHeights[$age] - $whoHeights[$age - 1]);
                }
                $predH = $prevPredH + $whoDelta;
                $formula = round($prevPredH, 1) . " + Delta WHO(tuổi {$shiftedAge}: " . round($whoDelta, 2) . " cm)";
            }

            $predH = max($predH, $prevPredH);
            $prevPredH = $predH;

            $whoAtAge = $whoHeights[$age] ?? 0.0;
            $geneticAtAge = $geneticRatio !== null ? round($whoAtAge * $geneticRatio, 1) : null;
            if ($geneticAtAge !== null) {
                $rawFinalPredH = round(($predH * $weights['pred_weight']) + ($geneticAtAge * $weights['genetic_weight']), 1);
            } else {
                $rawFinalPredH = ($weights['pred_weight'] <= 0.0 && $whoAtAge > 0)
                    ? round($whoAtAge, 1)
                    : round($predH, 1);
            }

            // Tối thiểu lấy bằng chiều cao năm liền trước: = Max(dự đoán ; CC năm liền trước)
            $finalPredH = max($rawFinalPredH, $prevFinalPredH);
            if ($finalPredH > $rawFinalPredH) {
                $formula .= " → Max({$rawFinalPredH}; {$prevFinalPredH}) = {$finalPredH}";
            }
            $growthDelta = round($finalPredH - $prevFinalPredH, 1);
            $prevFinalPredH = $finalPredH;
            $predictionHeights[$age] = $finalPredH;

            $simulationMatrix[] = [
                'age' => (float)$age,
                'label' => $age . ' tuổi',
                'is_current' => false,
                'phase' => $isPubertyActive ? 'Tăng tốc Dậy thì' : 'Hậu dậy thì (Giảm tốc)',
                'formula' => $formula,
                'growth_delta' => $growthDelta,
                'pred_height' => round($predH, 1),
                'who_height' => round($whoAtAge, 1),
                'genetic_height' => $geneticAtAge,
                'final_pred_height' => $finalPredH,
                'target_height' => null,
            ];
        }

        $lastRow = end($simulationMatrix);
        $predictedAdultHeight = $lastRow['final_pred_height'] ?? round($prevPredH, 1);

        // Tính toán phân bổ đường mục tiêu
        $finalTargetHeight = null;
        $targetTotalGrowth = 0.0;
        $predTotalGrowth = $predictedAdultHeight - $currentHeight;

        if ($targetHeight && $targetHeight > 0) {
            $finalTargetHeight = max($targetHeight, (float)$predictedAdultHeight);
            $targetTotalGrowth = $finalTargetHeight - $currentHeight;

            foreach ($simulationMatrix as &$row) {
                $a = $row['age'];
                if ($row['is_current']) {
                    $row['target_height'] = round($currentHeight, 1);
                } elseif ($a == $maxAge) {
                    $row['target_height'] = round($finalTargetHeight, 1);
                } else {
                    $pH = $predictionHeights[$a] ?? $prevPredH;
                    $progress = $predTotalGrowth > 0.01 ? ($pH - $currentHeight) / $predTotalGrowth : 1.0;
                    $progress = min(1.0, max(0.0, $progress));
                    $tH = max($pH, $currentHeight + $targetTotalGrowth * $progress);
                    $row['target_height'] = round($tH, 1);
                }
            }
        }

        // Phân tích BMI Z-Score
        $childAgeYears = (int)round($currentAge);
        if ($childAgeYears < 1) $childAgeYears = 1;
        if ($childAgeYears > 19) $childAgeYears = 19;

        $bmiStandard = Bmi::where('age', $childAgeYears)
            ->where('gender', $genderVal)
            ->where('status', ActiveStatus::Active)
            ->first() ?? Bmi::where('age', $childAgeYears)->where('gender', $genderVal)->first();

        $bmiAssessment = 'Đạt chuẩn';
        if ($bmiStandard && $currentBmi > 0) {
            if ($currentBmi <= (float)$bmiStandard->z_score_minus_3) $bmiAssessment = 'Suy dinh dưỡng';
            elseif ($currentBmi <= (float)$bmiStandard->z_score_minus_2) $bmiAssessment = 'Quá gầy';
            elseif ($currentBmi <= (float)$bmiStandard->z_score_minus_1) $bmiAssessment = 'Hơi gầy';
            elseif ($currentBmi <= (float)$bmiStandard->z_score_plus_1) $bmiAssessment = 'Đạt chuẩn';
            elseif ($currentBmi <= (float)$bmiStandard->z_score_plus_2) $bmiAssessment = 'Hơi béo';
            elseif ($currentBmi <= (float)$bmiStandard->z_score_plus_3) $bmiAssessment = 'Tương đối Béo';
            else $bmiAssessment = 'Béo phì';
        }

        // Định dạng lịch sử đo PQ thô
        $formattedPqHistory = $allPqRecords->map(function ($r) {
            return [
                'id' => $r->id,
                'assessment_date' => $r->assessment_date ? $r->assessment_date->format('Y-m-d') : '',
                'age_month' => $r->age_month,
                'height' => (float)$r->height,
                'weight' => (float)$r->weight,
                'bmi' => (float)$r->bmi,
            ];
        })->toArray();

        return [
            'child_info' => [
                'id' => $child->id,
                'name' => $child->fullname,
                'gender' => $genderName,
                'birthday' => $birthday ? $birthday->format('Y-m-d') : '',
                'days_lived' => $currentDaysLived,
                'current_age_years' => $currentAge,
                'current_age_months' => $currentAgeMonth,
            ],
            'parents_info' => [
                'father_height' => $fatherHeight,
                'mother_height' => $motherHeight,
                'mid_parent_height' => $midParentHeight,
                'who_adult_height' => $whoAdultHeight,
                'genetic_ratio' => $geneticRatio,
                'pred_weight' => $weights['pred_weight'],
                'genetic_weight' => $weights['genetic_weight'],
                'formula' => $geneticFormula ?: 'Thiếu chiều cao Bố hoặc Mẹ',
            ],
            'speed_calculation' => [
                'latest_pq' => [
                    'date' => $latestDate->format('Y-m-d'),
                    'height' => $currentHeight,
                    'weight' => $currentWeight,
                    'bmi' => $currentBmi,
                ],
                'oldest_pq_in_year' => $oldestRecord ? [
                    'date' => $oldestRecord->assessment_date->format('Y-m-d'),
                    'height' => $oldestHeight,
                ] : null,
                'count_days' => $countDays,
                'raw_height_diff' => $rawHeightDiff,
                'raw_speed_annualized' => $rawSpeedAnnualized,
                'speed_formula' => $speedFormula,
                'max_speed' => $maxSpeed,
                'clamped_rule' => 'Max ' . $maxSpeed . ' cm/năm (' . ($currentAge > 5.0 ? 'Tuổi > 5' : 'Tuổi <= 5') . ')',
                'clamped_speed' => $clampedSpeed,
                'is_fallback_used' => $isFallbackUsed,
                'who_current_speed' => round($whoCurrentSpeed, 1),
                'effective_speed' => $effectiveSpeed,
            ],
            'puberty_calculation' => [
                'input_months' => $pubertyMonths,
                'puberty_years' => $pubertyYears,
                'base_puberty_end_age' => $basePubertyEndAge,
                'puberty_end_age' => $pubertyEndAge,
                'years_remaining' => $yearsRemainingInPuberty,
                'predicted_puberty_growth' => $predictedPubertyGrowth,
                'formula' => "Tuổi chốt ({$basePubertyEndAge}) - Dậy thì quy đổi ({$pubertyYears} năm) = {$pubertyEndAge} tuổi",
            ],
            'adulthood_calculation' => [
                'predicted_adult_height' => $predictedAdultHeight,
                'start_age' => $startAge,
                'max_age' => $maxAge,
                'who_adult_height' => $whoHeights[$maxAge] ?? 0.0,
                'diff_with_who' => round($predictedAdultHeight - ($whoHeights[$maxAge] ?? 0.0), 1),
            ],
            'target_calculation' => [
                'input_target' => $targetHeight,
                'final_target' => $finalTargetHeight,
                'pred_total_growth' => round($predTotalGrowth, 1),
                'target_total_growth' => round($targetTotalGrowth, 1),
                'formula' => $finalTargetHeight ? "Phân bổ theo tiến trình đường dự đoán: H_now + {$targetTotalGrowth} x ProgressRatio" : 'Chưa nhập mục tiêu',
            ],
            'bmi_calculation' => [
                'current_bmi' => $currentBmi,
                'table_age_years' => $childAgeYears,
                'standard_row' => $bmiStandard ? [
                    'z_minus_3' => (float)$bmiStandard->z_score_minus_3,
                    'z_minus_2' => (float)$bmiStandard->z_score_minus_2,
                    'z_minus_1' => (float)$bmiStandard->z_score_minus_1,
                    'z_0' => (float)$bmiStandard->z_score_0,
                    'z_plus_1' => (float)$bmiStandard->z_score_plus_1,
                    'z_plus_2' => (float)$bmiStandard->z_score_plus_2,
                    'z_plus_3' => (float)$bmiStandard->z_score_plus_3,
                ] : null,
                'assessment' => $bmiAssessment,
            ],
            'simulation_matrix' => $simulationMatrix,
            'raw_pq_history' => $formattedPqHistory,
        ];
    }
}
