<?php

namespace Tests\Feature\RatingPQ;

use App\Api\V1\Services\RatingPQ\RatingPQService;
use App\Models\Bmi;
use App\Models\Child;
use App\Models\RatingPQ;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

class RatingPQBmiComparisonTest extends TestCase
{
    use DatabaseTransactions;

    public function test_get_overall_stats_includes_who_bmi_comparison(): void
    {
        $rating = RatingPQ::query()
            ->whereNotNull('child_id')
            ->where('height', '>', 0)
            ->where('weight', '>', 0)
            ->where('bmi', '>', 0)
            ->orderByDesc('id')
            ->first();

        if (!$rating) {
            $this->markTestSkipped('Không có bản ghi RatingPQ để kiểm thử.');
        }

        $child = Child::find($rating->child_id);
        if (!$child || !$child->birthday) {
            $this->markTestSkipped('Không có hồ sơ trẻ có ngày sinh để kiểm thử.');
        }

        $service = app(RatingPQService::class);
        $stats = $service->getOverallStats(new Request(['child_id' => $child->id]), $child->id);

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('bmi_comparison', $stats);
        $this->assertArrayHasKey('bmi_who_standard', $stats['bmi_comparison']);
        $this->assertArrayHasKey('bmi_who_current', $stats['bmi_comparison']);
        $this->assertArrayHasKey('is_higher_than_who', $stats['bmi_comparison']);

        // Tính độc lập từ bản ghi mới nhất của trẻ để đối chiếu độ chính xác
        $latest = RatingPQ::where('child_id', $child->id)
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->first();
        $ageYears = max(1, min(19, (int) round($child->birthday->diffInDays($latest->assessment_date) / 365.3)));
        $genderVal = $child->gender instanceof \BackedEnum ? $child->gender->value : $child->gender;
        $bmiStandard = Bmi::where('age', $ageYears)->where('gender', $genderVal)->first();

        if ($bmiStandard && (float) $bmiStandard->z_score_0 > 0 && (float) $latest->bmi > 0) {
            $expectedStandard = round((float) $bmiStandard->z_score_0, 1);
            $expectedDelta = round((float) $latest->bmi - $expectedStandard, 1);

            $this->assertEquals($expectedStandard, $stats['bmi_comparison']['bmi_who_standard']);
            $this->assertEquals($expectedDelta, $stats['bmi_comparison']['bmi_who_current']);
            $this->assertSame($expectedDelta > 0, $stats['bmi_comparison']['is_higher_than_who']);
        }
    }
}
