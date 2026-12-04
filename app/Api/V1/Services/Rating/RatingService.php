<?php

namespace App\Api\V1\Services\Rating;


use App\Admin\Services\File\FileService;
use App\Api\V1\Repositories\Answer\AnswerRepositoryInterface;
use App\Api\V1\Repositories\Child\ChildRepositoryInterface;
use App\Api\V1\Repositories\Quiz\QuizRepositoryInterface;
use App\Api\V1\Repositories\Rating\RatingRepositoryInterface;
use App\Api\V1\Support\AuthServiceApi;
use App\Api\V1\Support\AuthSupport;
use App\Enums\Group\GroupType;
use App\Enums\Question\QuestionType;
use App\Enums\VerifiedStatus;
use App\Models\Quiz;
use Exception;
use Illuminate\Http\Request;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;


class RatingService implements RatingServiceInterface
{
    use AuthSupport, AuthServiceApi;

    /**
     * Current Object instance
     *
     * @var array
     */
    protected array $data;

    protected RatingRepositoryInterface $repository;
    protected AnswerRepositoryInterface $answerRepository;
    protected ChildRepositoryInterface $childRepository;
    protected QuizRepositoryInterface $quizRepository;

    protected FileService $fileService;

    public function __construct(
        RatingRepositoryInterface $repository,
        AnswerRepositoryInterface $answerRepository,
        ChildRepositoryInterface  $childRepository,
        FileService               $fileService,
        QuizRepositoryInterface   $quizRepository
    )
    {
        $this->repository = $repository;
        $this->answerRepository = $answerRepository;
        $this->childRepository = $childRepository;
        $this->fileService = $fileService;
        $this->quizRepository = $quizRepository;
    }


    public function index(Request $request)
    {
        $data = $request->validated();
        $limit = $data['limit'] ?? 10;
        $page = $data['page'] ?? 1;
        $type = $data['type'];

        $query = $this->repository->getQueryBuilder();
        $query->where('child_id', $data['child_id']);
        $query->where('type', $type);

        if ($type === QuestionType::IQ->value) {
            $query->orderBy('age', 'asc');
        } else {
            $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        }
        return $query->paginate($limit, ['*'], 'page', $page);
    }

    /**
     * @throws Exception
     */
    public function storeIQ(Request $request): object
    {
        $data = $request->validated();
        $answers = $data['answers'] ?? [];
        $childId = $data['child_id'];
        $quizId = $data['quiz_id'];
        $quiz = $this->quizRepository->findOrFail($quizId);
        $quizQuestions = $quiz->questions()->with('group')->get();
        $totalCount = $quizQuestions->count();
        $ratingId = $data['rating_id'];
        $child = $this->childRepository->findOrFail($childId);
        $childName = $child->fullname;
        $type = QuestionType::IQ->value;

        $groupTotals = [
            'linguistic' => 0,
            'logic_math' => 0,
            'visual' => 0,
            'memory' => 0,
        ];
        foreach ($quizQuestions as $q) {
            if ($q->group) {
                $gt = is_object($q->group->type) ? $q->group->type->value : $q->group->type;
                if (isset($groupTotals[$gt])) {
                    $groupTotals[$gt]++;
                }
            }
        }

        $groupCorrects = [
            'linguistic' => 0,
            'logic_math' => 0,
            'visual' => 0,
            'memory' => 0,
        ];
        $quizQuestionIds = $quizQuestions->pluck('id')->toArray();
        $correctCount = 0;
        $processedQuestions = [];
        foreach ($answers as $answer) {
            $qId = (int) ($answer['question_id'] ?? 0);
            $ansId = (int) ($answer['answer_id'] ?? 0);

            if (!$qId || !in_array($qId, $quizQuestionIds) || isset($processedQuestions[$qId])) {
                continue;
            }
            $processedQuestions[$qId] = true;

            $correct = $this->answerRepository->getByQueryBuilder(
                [
                    'id' => $ansId,
                    'question_id' => $qId,
                    'is_correct' => true
                ]
            )->exists();
            if ($correct) {
                $correctCount++;
                $q = $quizQuestions->firstWhere('id', $qId);
                if ($q && $q->group) {
                    $gt = is_object($q->group->type) ? $q->group->type->value : $q->group->type;
                    if (isset($groupCorrects[$gt])) {
                        $groupCorrects[$gt]++;
                    }
                }
            }
        }

        foreach (['linguistic', 'logic_math', 'visual', 'memory'] as $gk) {
            $tot = $groupTotals[$gk];
            $cor = $groupCorrects[$gk];
            $data[$gk] = $tot > 0 ? "{$cor}/{$tot}" : null;
        }

        $correctCount = min($totalCount, $correctCount);
        $result = $totalCount > 0 ? "{$correctCount}/{$totalCount}" : "0/0";

        // Xác định độ tuổi của bé để tra cứu bảng chuẩn Wechsler (Gaussian Norm)
        $childAge = $child->birthday ? \Carbon\Carbon::parse($child->birthday)->age : (int) ($quiz->age ?? 5);
        if ($childAge < 1) {
            $childAge = 1;
        }

        $iqNorm = \App\Models\IqNorm::getNormForAge($childAge);
        $wechslerIq = $iqNorm
            ? $iqNorm->calculateIqFromCounts((float) $correctCount, (float) $totalCount)
            : \App\Models\IqNorm::fallbackIq((float) $correctCount, (float) $totalCount);

        $data['score'] = $wechslerIq;
        $data['result'] = $result;
        $data['type'] = $type;

        // Lưu snapshot điểm chi tiết các nhóm năng lực IQ
        $data['category_scores'] = \App\Services\Assessment\CategoryScoreCalculator::calculateIq($groupTotals, $groupCorrects);

        // Phân bậc điểm, nhãn, nhận định và hành động cho bố mẹ theo chuẩn Wechsler
        $band = \App\Services\Assessment\AssessmentBandResolver::resolve($type, $wechslerIq);
        $data['description'] = $band['description'];
        $data['label'] = $band['label'];
        $data['parent_action'] = $band['parent_action'];

        $description = "Đã xuất sắc nhận được kết quả đánh giá trực tuyến\nbằng cách hoàn thành Bài kiểm tra IQ nâng cao của\nCHAMCON360.";
        $path = $this->createCertificate($childName, "IQ: {$wechslerIq}", $description, now());
        $data['badge_image'] = $path;
        $data['status'] = VerifiedStatus::Active;
        return $this->repository->update($ratingId, $data);
    }

    public function createCertificate($name, $score, $description, $date): string
    {
        $manager = new ImageManager(new Driver());

        $img = $manager->read(public_path('assets/images/certificate_template.png'));
        $width = $img->width();
        $height = $img->height();

        $fontLight = public_path('assets/fonts/Roboto-Light.ttf');
        $fontBold = public_path('assets/fonts/Roboto-Bold.ttf');

        $xCenter = $width / 2;
        $xScore = $width * 0.80;
        $yScore = $height * 0.31;
        $yName = $height * 0.42;
        $yDesc = $height * 0.59;
        $yDate = $height * 0.74;
        $xDate = $width / 3;

        $baseFontSize = min($width, $height) / 30;
        $largeFontSize = $baseFontSize * 1.5;
        $mediumFontSize = $baseFontSize * 1.2;
        $smallFontSize = $baseFontSize * 0.8;
        $footerFontSize = $baseFontSize * 0.5;

        $img->text($score, $xScore, $yScore, function ($font) use ($fontBold, $largeFontSize) {
            if (file_exists($fontBold)) {
                $font->file($fontBold);
            }
            $font->size($largeFontSize);
            $font->color('#FF0000');
            $font->align('center');
            $font->valign('middle');
        });

        $img->text($name, $xCenter, $yName, function ($font) use ($fontBold, $largeFontSize) {
            if (file_exists($fontBold)) {
                $font->file($fontBold);
            }
            $font->size($largeFontSize);
            $font->color('#000');
            $font->align('center');
            $font->valign('middle');
        });

        $img->text($description, $xCenter, $yDesc, function ($font) use ($fontLight, $mediumFontSize) {
            if (file_exists($fontLight)) {
                $font->file($fontLight);
            }
            $font->size($mediumFontSize);
            $font->color('#000');
            $font->align('center');
            $font->valign('middle');
            $font->lineHeight(1.6);
        });

        $img->text("Date: " . $date, $xDate, $yDate, function ($font) use ($fontLight, $baseFontSize) {
            if (file_exists($fontLight)) {
                $font->file($fontLight);
            }
            $font->size($baseFontSize);
            $font->color('#000');
            $font->align('center');
            $font->valign('middle');
        });

        $footerText = "Đây là phiếu ghi nhận kết quả mang tính tham khảo, không phải chứng chỉ hay văn bằng có giá trị pháp lý.";
        $yFooter = $height * 0.87;

        $xFooter = $width * 0.45;

        $img->text($footerText, $xFooter, $yFooter, function ($font) use ($fontLight, $footerFontSize) {
            if (file_exists($fontLight)) {
                $font->file($fontLight);
            }
            $font->size($footerFontSize);
            $font->color('#333333');
            $font->align('center');
            $font->valign('bottom');
        });

        $newFilename = uniqid() . '-certificate-' . time() . '.jpg';
        $certDir = public_path('uploads/images/certificates');
        if (!is_dir($certDir)) {
            mkdir($certDir, 0755, true);
        }
        $newImagePath = $certDir . DIRECTORY_SEPARATOR . $newFilename;
        $path = '/public/uploads/images/certificates/' . $newFilename;

        $img->save($newImagePath, 95, 'jpg');

        return $path;
    }


    /**
     * @throws Exception
     */
    public function storeEQAndAQ(Request $request): object
    {
        $data = $request->validated();
        $answers = $data['answers'] ?? [];
        $type = $data['type'] == QuestionType::AQ->value ? QuestionType::AQ->value : QuestionType::EQ->value;

        // Tính điểm chuẩn hoá từng nhóm năng lực (sửa lỗi lệch ánh xạ cột và ghi đè câu hỏi)
        $calcResult = \App\Services\Assessment\CategoryScoreCalculator::calculateEqAq(
            $answers,
            $type,
            $this->answerRepository
        );

        $data = array_merge($data, $calcResult['raw_columns']);
        $data['score'] = $calcResult['score'];
        $data['category_scores'] = $calcResult['category_scores'];

        // Xác định phân bậc, nhãn, đặc điểm và hành động cho bố mẹ
        $band = \App\Services\Assessment\AssessmentBandResolver::resolve($type, $data['score']);
        $data['label'] = $band['label'];
        $data['description'] = $band['description'];
        $data['parent_action'] = $band['parent_action'];

        return $this->repository->create($data);
    }


    /**
     * @throws Exception
     */
    protected function calculateScores(array $answers, int $totalCount): array
    {
        $totalScore = 0;
        $data = [];

        foreach ($answers as $answer) {
            $answer = $this->answerRepository->findOrFail($answer['answer_id']);
            $question = $answer->question;
            $groupType = $question->group->type;
            $score = $answer->score * 2;
            $totalScore += $score;

            switch ($groupType) {
                case GroupType::Empathy:
                    $data['self_regulation'] = $totalCount > 0 ? "{$score}" : "0";
                    break;
                case GroupType::Motivation:
                    $data['social_awareness'] = $totalCount > 0 ? "{$score}" : "0";
                    break;
                case GroupType::SocialSkills:
                    $data['relationship_management'] = $totalCount > 0 ? "{$score}" : "0";
                    break;
                case GroupType::EmotionalRegulation:
                    $data['decision_making'] = $totalCount > 0 ? "{$score}" : "0";
                    break;
                case GroupType::EmotionalAwareness:
                    $data['optimism'] = $totalCount > 0 ? "{$score}" : "0";
                    break;
                case GroupType::Tolerance:
                    $data['endurance'] = $totalCount > 0 ? "{$score}" : "0";
                    break;
                case GroupType::Flexibility:
                    $data['flexibility'] = $totalCount > 0 ? "{$score}" : "0";
                    break;
                case GroupType::Perseverance:
                    $data['perseverance'] = $totalCount > 0 ? "{$score}" : "0";
                    break;
                case GroupType::Positivity:
                    $data['positivity'] = $totalCount > 0 ? "{$score}" : "0";
                    break;
                case GroupType::SelfReflection:
                    $data['self_reflection'] = $totalCount > 0 ? "{$score}" : "0";
                    break;
                default:
                    break;
            }
        }

        $data['score'] = ($totalScore / 2.5) / 2;
        return $data;
    }

    protected function getLabelByTypeAndScore($type, $score)
    {
        $descriptions = [
            QuestionType::IQ->value => [
                0 => 'Kém',
                5 => 'Trung bình',
                7 => 'Khá cao',
                8 => 'Rất cao',
                9 => 'Xuất sắc'
            ],
            QuestionType::EQ->value => [
                0 => 'Tiêu cực',
                3 => 'Tiêu cực',
                5 => ' Tiêu cực ẩn',
                7 => 'Trung tính',
                9 => 'Tích cực',
                9.1 => 'Rất tích cực'
            ],
            QuestionType::AQ->value => [
                0 => 'Quiter',
                3 => 'Quiter',
                5 => 'Quiter',
                7 => 'Camper',
                9 => 'Climber',
                9.1 => 'Climber'
            ]
        ];

        $lastDesc = "Chưa đánh giá được";
        foreach ($descriptions[$type] as $threshold => $desc) {
            if ($score >= $threshold) {
                $lastDesc = $desc;
            }
        }

        return $lastDesc;
    }

    protected function getDescriptionByTypeAndScore($type, $score)
    {
        $descriptions = [
            QuestionType::AQ->value => [
                0 => 'Tiêu cực, dễ bỏ cuộc.',
                3 => 'Tiêu cực, dễ bỏ cuộc.',
                5 => 'Miễn cưỡng hoặc không sẵn lòng đối mặt với khó khăn.',
                7 => 'Tích cực nhưng có thể cần hỗ trợ.',
                9 => 'Tích cực, tự lực và có sự cố gắng.',
                9.1 => 'Rất tích cực, kiên trì, vượt khó tốt'
            ],
            QuestionType::IQ->value => [
                0 => 'Kém',
                5 => 'Trung bình',
                7 => 'Khá cao',
                8 => 'Rất cao',
                9 => 'Xuất sắc'
            ],
            QuestionType::EQ->value => [
                0 => 'Tiêu cực, khó kiểm soát cảm xúc.',
                3 => 'Tiêu cực, khó kiểm soát cảm xúc.',
                5 => 'Tiêu cực, nhưng không thể hiện ra ngoài',
                7 => 'Trung tính, có cố gắng kiểm soát nhưng chưa hoàn toàn tự tin.',
                9 => 'Tích cực, biết cách kiểm soát và xử lý tình huống.',
                9.1 => 'Rất tích cực, dễ dàng kiểm soát cảm xúc và giúp người khác'
            ]
        ];

        $lastDesc = "Chưa đánh giá được";
        foreach ($descriptions[$type] as $threshold => $desc) {
            if ($score >= $threshold) {
                $lastDesc = $desc;
            }
        }

        return $lastDesc;
    }


    /**
     * @throws Exception
     */
    public function delete($id): void
    {
        $response = $this->repository->findOrFail($id);
        $this->repository->delete($id);

    }


}
