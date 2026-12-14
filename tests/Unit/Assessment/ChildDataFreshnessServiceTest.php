<?php

namespace Tests\Unit\Assessment;

use App\Enums\Child\BornStatus;
use App\Enums\Question\QuestionType;
use App\Enums\VerifiedStatus;
use App\Models\Child;
use App\Models\ChildEvaluation;
use App\Models\ClassGrade;
use App\Models\Rating;
use App\Models\RatingPQ;
use App\Services\Assessment\ChildDataFreshnessService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ChildDataFreshnessServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');

        Schema::connection('sqlite')->create('children', function (Blueprint $table) {
            $table->id();
            $table->string('fullname')->nullable();
            $table->date('birthday')->nullable();
            $table->float('age')->nullable();
            $table->string('is_born')->default(BornStatus::Born->value);
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('ratings_pqs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('child_id');
            $table->dateTime('assessment_date')->nullable();
            $table->float('height')->nullable();
            $table->float('weight')->nullable();
            $table->float('strength')->nullable();
            $table->float('endurance')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('child_id');
            $table->string('type');
            $table->integer('age')->nullable();
            $table->float('score')->nullable();
            $table->integer('status')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('class_grades', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('child_id');
            $table->unsignedBigInteger('class_id')->default(1);
            $table->float('semester1_grade')->nullable();
            $table->float('semester2_grade')->nullable();
            $table->float('full_year_grade')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('child_evaluations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('class_grade_id');
            $table->float('average_score')->nullable();
            $table->string('academic_performance')->nullable();
            $table->string('calculated_academic_performance')->nullable();
            $table->text('teacher_remark')->nullable();
            $table->dateTime('calculated_at')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('subject_grades', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('child_evaluation_id');
            $table->unsignedBigInteger('subject_id')->default(1);
            $table->float('grade')->nullable();
        });
    }

    public function test_under_or_equal_six_checks_only_height_weight_and_skips_gpa(): void
    {
        $now = Carbon::parse('2026-12-07 10:00:00');
        $child = new Child();
        $child->forceFill([
            'fullname' => 'Bé Mầm Non',
            'birthday' => '2021-05-10', // 5 tuổi (<= 6 tuổi)
            'is_born' => BornStatus::Born->value,
        ]);
        Child::withoutEvents(fn () => $child->save());

        // PQ chỉ có Chiều cao + Cân nặng cách đây 15 ngày (không có Sức mạnh, Sức bền) -> vẫn đạt chuẩn <= 6 tuổi
        $pq = new RatingPQ();
        $pq->forceFill([
            'child_id' => $child->id,
            'assessment_date' => $now->copy()->subDays(15),
            'height' => 110,
            'weight' => 19,
            'strength' => null,
            'endurance' => null,
            'created_at' => $now->copy()->subDays(15),
            'updated_at' => $now->copy()->subDays(15),
        ]);
        $pq->save();

        // IQ, EQ, AQ mới làm cách đây 6 tháng (trong hạn 12 tháng)
        foreach ([QuestionType::IQ, QuestionType::EQ, QuestionType::AQ] as $qType) {
            $r = new Rating();
            $r->forceFill([
                'child_id' => $child->id,
                'type' => $qType->value,
                'score' => 8.5,
                'status' => VerifiedStatus::Active->value,
                'created_at' => $now->copy()->subMonths(6),
                'updated_at' => $now->copy()->subMonths(6),
            ]);
            $r->save();
        }

        $service = new ChildDataFreshnessService();
        $result = $service->evaluateChild($child, $now);

        $this->assertSame(5, $result['age_years']);
        $this->assertFalse($result['is_over_six']);
        $this->assertFalse($result['has_warnings']);
        $this->assertSame(0, $result['warning_count']);
        $this->assertSame('up_to_date', $result['items']['PQ']['status']);
        $this->assertSame('not_applicable', $result['items']['GPA']['status']);
        $this->assertFalse($result['items']['GPA']['needs_warning']);

        // Khi Chiều cao & Cân nặng quá 1 tháng -> cảnh báo PQ chỉ nêu Chiều cao, Cân nặng
        $futureNow = $now->copy()->addMonths(2);
        $overdueResult = $service->evaluateChild($child, $futureNow);
        $this->assertTrue($overdueResult['has_warnings']);
        $this->assertSame('overdue', $overdueResult['items']['PQ']['status']);
        $this->assertSame(['Chiều cao', 'Cân nặng'], $overdueResult['items']['PQ']['missing_sub_items']);
    }

    public function test_over_six_requires_strength_endurance_and_8_month_gpa_cycle(): void
    {
        $now = Carbon::parse('2026-12-07 10:00:00');
        $child = new Child();
        $child->forceFill([
            'fullname' => 'Bé Tiểu Học',
            'birthday' => '2018-03-15', // 8 tuổi (> 6 tuổi)
            'is_born' => BornStatus::Born->value,
        ]);
        Child::withoutEvents(fn () => $child->save());

        // PQ mới cập nhật Chiều cao & Cân nặng hôm qua, nhưng thiếu Sức mạnh & Sức bền -> overdue
        $pq = new RatingPQ();
        $pq->forceFill([
            'child_id' => $child->id,
            'assessment_date' => $now->copy()->subDay(),
            'height' => 128,
            'weight' => 26,
            'strength' => null,
            'endurance' => 0,
            'created_at' => $now->copy()->subDay(),
            'updated_at' => $now->copy()->subDay(),
        ]);
        $pq->save();

        // Học bạ cập nhật cách đây 7 tháng -> vẫn TRONG hạn 8 tháng (có tính 3 tháng hè)
        $cg = new ClassGrade();
        $cg->forceFill([
            'child_id' => $child->id,
            'class_id' => 2,
            'semester1_grade' => 8.6,
            'created_at' => $now->copy()->subMonths(7),
            'updated_at' => $now->copy()->subMonths(7),
        ]);
        $cg->save();

        // IQ cập nhật cách đây 4 tháng -> còn hạn; EQ quá 13 tháng -> overdue; AQ chưa làm -> missing
        $iq = new Rating();
        $iq->forceFill([
            'child_id' => $child->id,
            'type' => QuestionType::IQ->value,
            'score' => 9.0,
            'status' => VerifiedStatus::Active->value,
            'created_at' => $now->copy()->subMonths(4),
            'updated_at' => $now->copy()->subMonths(4),
        ]);
        $iq->save();

        $eq = new Rating();
        $eq->forceFill([
            'child_id' => $child->id,
            'type' => QuestionType::EQ->value,
            'score' => 7.5,
            'created_at' => $now->copy()->subMonths(13),
            'updated_at' => $now->copy()->subMonths(13),
        ]);
        $eq->save();

        $service = new ChildDataFreshnessService();
        $result = $service->evaluateChild($child, $now);

        $this->assertSame(8, $result['age_years']);
        $this->assertTrue($result['is_over_six']);
        $this->assertSame(['Sức mạnh', 'Sức bền'], $result['items']['PQ']['missing_sub_items']);
        $this->assertTrue($result['items']['PQ']['needs_warning']);
        $this->assertSame('up_to_date', $result['items']['GPA']['status']);
        $this->assertFalse($result['items']['GPA']['needs_warning']);
        $this->assertSame('up_to_date', $result['items']['IQ']['status']);
        $this->assertSame('overdue', $result['items']['EQ']['status']);
        $this->assertSame('missing', $result['items']['AQ']['status']);
        $this->assertSame('Chu kỳ 12 tháng', $result['items']['AQ']['warning_text']);
        $this->assertSame(['PQ', 'EQ', 'AQ'], $result['warning_types']);

        // Thêm 2 tháng nữa -> Học bạ tròn 9 tháng (> 8 tháng) -> chuyển sang overdue
        $afterNineMonths = $now->copy()->addMonths(2);
        $laterResult = $service->evaluateChild($child, $afterNineMonths);
        $this->assertSame('overdue', $laterResult['items']['GPA']['status']);
        $this->assertTrue($laterResult['items']['GPA']['needs_warning']);
    }
}
