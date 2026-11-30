<?php

namespace Tests\Feature\ReportCard;

use App\Enums\ActiveStatus;
use App\Enums\ChildEvaluation\AcademicRating;
use App\Enums\ChildEvaluation\ConductRating;
use App\Enums\DeleteStatus;
use App\Enums\Semester\SemesterStatus;
use App\Models\Child;
use App\Models\ChildEvaluation;
use App\Models\ClassGrade;
use App\Models\SchoolClass;
use App\Models\SubjectGrade;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class SubjectGradeRemarkTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;
    private Child $child;
    private SchoolClass $class;
    private ClassGrade $classGrade;
    private ChildEvaluation $evaluation;
    private array $subjectIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->child = Child::query()->whereNotNull('user_id')->orderBy('id')->first();
        if (!$this->child) {
            $this->markTestSkipped('Không có dữ liệu child.');
        }
        $this->user = User::findOrFail($this->child->user_id);

        $this->class = SchoolClass::with('subjects')->find(1)
            ?? SchoolClass::with('subjects')->firstOrFail();

        $this->subjectIds = $this->class->subjects->take(2)->pluck('id')->values()->all();
        if (count($this->subjectIds) < 2) {
            $this->markTestSkipped('Cần ít nhất 2 môn học cho lớp kiểm thử.');
        }

        $this->classGrade = ClassGrade::firstOrCreate(
            [
                'child_id' => $this->child->id,
                'class_id' => $this->class->id,
            ],
            [
                'status' => ActiveStatus::Draft,
            ]
        );

        $this->evaluation = ChildEvaluation::firstOrCreate(
            [
                'class_grade_id' => $this->classGrade->id,
                'semester' => SemesterStatus::Semester1,
            ],
            [
                'status' => ActiveStatus::Draft,
                'conduct' => ConductRating::Good,
                'academic_performance' => AcademicRating::CompletedGood,
            ]
        );
    }

    private function authHeaders(): array
    {
        $this->app['auth']->forgetGuards();
        auth('api')->forgetUser();
        try {
            JWTAuth::unsetToken();
        } catch (\Throwable $e) {
        }

        $token = JWTAuth::fromUser($this->user);
        UserSession::create([
            'user_id' => $this->user->id,
            'access_token' => $token,
            'status' => DeleteStatus::NotDeleted,
        ]);

        return [
            'Authorization' => 'Bearer ' . $token,
            'X-TOKEN-ACCESS' => config('custom_api.X-TOKEN-ACCESS'),
            'Accept' => 'application/json',
        ];
    }

    public function test_saves_distinct_teacher_remarks_per_subject_and_preserves_or_clears_safely(): void
    {
        [$subjectA, $subjectB] = $this->subjectIds;
        $headers = $this->authHeaders();

        // 1. Lưu nhận xét riêng biệt cho từng môn học
        $resSave = $this->putJson('/api/v1/child-evaluations', [
            'child_evaluation_id' => $this->evaluation->id,
            'status' => ActiveStatus::Draft->value,
            'subjects' => [
                [
                    'id' => $subjectA,
                    'grade' => 9.5,
                    'remark' => '  Đọc to, rõ ràng, trình bày sạch đẹp.  ',
                ],
                [
                    'id' => $subjectB,
                    'grade' => 10,
                    'remark' => 'Thực hiện thành thạo các phép tính, tư duy tốt.',
                ],
            ],
        ], $headers);

        $resSave->assertStatus(200);

        $sgA = SubjectGrade::where('child_evaluation_id', $this->evaluation->id)
            ->where('subject_id', $subjectA)
            ->first();
        $sgB = SubjectGrade::where('child_evaluation_id', $this->evaluation->id)
            ->where('subject_id', $subjectB)
            ->first();

        $this->assertSame('Đọc to, rõ ràng, trình bày sạch đẹp.', $sgA?->remark);
        $this->assertSame('Thực hiện thành thạo các phép tính, tư duy tốt.', $sgB?->remark);

        // 2. Request partial KHÔNG gửi key remark cho môn A -> giữ nguyên remark cũ;
        //    môn B gửi remark: '' -> xóa sạch thành NULL.
        $resPartial = $this->putJson('/api/v1/child-evaluations', [
            'child_evaluation_id' => $this->evaluation->id,
            'status' => ActiveStatus::Draft->value,
            'subjects' => [
                [
                    'id' => $subjectA,
                    'grade' => 9.0,
                ],
                [
                    'id' => $subjectB,
                    'grade' => 9.5,
                    'remark' => '',
                ],
            ],
        ], $headers);

        $resPartial->assertStatus(200);

        $this->assertSame(
            'Đọc to, rõ ràng, trình bày sạch đẹp.',
            SubjectGrade::where('child_evaluation_id', $this->evaluation->id)
                ->where('subject_id', $subjectA)
                ->value('remark')
        );
        $this->assertNull(
            SubjectGrade::where('child_evaluation_id', $this->evaluation->id)
                ->where('subject_id', $subjectB)
                ->value('remark')
        );
    }

    public function test_rejects_subject_remark_exceeding_1000_characters(): void
    {
        [$subjectA] = $this->subjectIds;

        $res = $this->putJson('/api/v1/child-evaluations', [
            'child_evaluation_id' => $this->evaluation->id,
            'status' => ActiveStatus::Draft->value,
            'subjects' => [
                [
                    'id' => $subjectA,
                    'grade' => 9.0,
                    'remark' => str_repeat('a', 1001),
                ],
            ],
        ], $this->authHeaders());

        $res->assertStatus(400);
        $this->assertStringContainsString(
            '1000',
            (string) $res->getContent()
        );
    }
}
