<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX_NAME = 'uq_subject_grades_eval_subject';

    public function up(): void
    {
        if (!Schema::hasTable('subject_grades')) {
            return;
        }

        // 1. Khử trùng an toàn nếu Production có bản ghi trùng (child_evaluation_id, subject_id),
        //    bảo toàn toàn bộ dữ liệu điểm / mức đạt / nhận xét không null vào bản ghi mới nhất.
        $this->deduplicateSubjectGrades();

        // 2. Tạo UNIQUE INDEX theo cơ chế idempotent & online DDL (không khóa bảng trên MySQL InnoDB).
        if ($this->hasUniqueEvalSubjectIndex()) {
            return;
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            try {
                DB::statement(
                    'ALTER TABLE `subject_grades` ADD UNIQUE INDEX `' . self::INDEX_NAME . '` (`child_evaluation_id`, `subject_id`), ALGORITHM=INPLACE, LOCK=NONE'
                );
                return;
            } catch (\Throwable $e) {
                // Fallback chuẩn nếu phiên bản MySQL/MariaDB không hỗ trợ LOCK=NONE
            }
        }

        Schema::table('subject_grades', function (Blueprint $table) {
            $table->unique(['child_evaluation_id', 'subject_id'], self::INDEX_NAME);
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('subject_grades')) {
            return;
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $exists = DB::selectOne(
                'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                ['subject_grades', self::INDEX_NAME]
            );
            if (!$exists) {
                return;
            }
            DB::statement('ALTER TABLE `subject_grades` DROP INDEX `' . self::INDEX_NAME . '`');
            return;
        }

        Schema::table('subject_grades', function (Blueprint $table) {
            $table->dropUnique(self::INDEX_NAME);
        });
    }

    private function deduplicateSubjectGrades(): void
    {
        $duplicates = DB::table('subject_grades')
            ->select('child_evaluation_id', 'subject_id')
            ->groupBy('child_evaluation_id', 'subject_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($duplicates->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($duplicates) {
            foreach ($duplicates as $dup) {
                $rows = DB::table('subject_grades')
                    ->where('child_evaluation_id', $dup->child_evaluation_id)
                    ->where('subject_id', $dup->subject_id)
                    ->orderByDesc('id')
                    ->get();

                if ($rows->count() <= 1) {
                    continue;
                }

                $keeper = $rows->first();
                $merged = [
                    'grade' => $keeper->grade,
                    'remark' => $keeper->remark,
                    'achievement_level' => $keeper->achievement_level,
                    'full_year_grade' => $keeper->full_year_grade,
                    'full_year_grade_source' => $keeper->full_year_grade_source,
                ];

                $deleteIds = [];
                foreach ($rows->slice(1) as $older) {
                    $deleteIds[] = $older->id;
                    if ($merged['grade'] === null && $older->grade !== null) {
                        $merged['grade'] = $older->grade;
                    }
                    if (($merged['remark'] === null || trim((string) $merged['remark']) === '') && $older->remark !== null && trim((string) $older->remark) !== '') {
                        $merged['remark'] = $older->remark;
                    }
                    if ($merged['achievement_level'] === null && $older->achievement_level !== null) {
                        $merged['achievement_level'] = $older->achievement_level;
                    }
                    if ($merged['full_year_grade'] === null && $older->full_year_grade !== null) {
                        $merged['full_year_grade'] = $older->full_year_grade;
                        $merged['full_year_grade_source'] = $older->full_year_grade_source;
                    }
                }

                DB::table('subject_grades')
                    ->where('id', $keeper->id)
                    ->update($merged);

                if (!empty($deleteIds)) {
                    DB::table('subject_grades')
                        ->whereIn('id', $deleteIds)
                        ->delete();
                }
            }
        });
    }

    private function hasUniqueEvalSubjectIndex(): bool
    {
        $driver = DB::getDriverName();
        if (!in_array($driver, ['mysql', 'mariadb'], true)) {
            return false;
        }

        $rows = DB::select(
            'SELECT INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS cols
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND NON_UNIQUE = 0
             GROUP BY INDEX_NAME',
            ['subject_grades']
        );

        foreach ($rows as $row) {
            if ($row->INDEX_NAME === self::INDEX_NAME || $row->cols === 'child_evaluation_id,subject_id') {
                return true;
            }
        }

        return false;
    }
};
