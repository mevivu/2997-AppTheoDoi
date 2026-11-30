<?php

namespace App\Api\V1\Http\Requests\ChildEvaluation;

use App\Api\V1\Http\Requests\BaseRequest;
use App\Enums\ActiveStatus;
use App\Enums\ChildEvaluation\AcademicRating;
use App\Enums\ChildEvaluation\ConductRating;
use App\Enums\ChildEvaluation\EvaluationStatus;
use App\Enums\SubjectGrade\AchievementLevel;
use Illuminate\Validation\Rules\Enum;

class ChildEvaluationRequest extends BaseRequest
{

    protected function methodGet(): array
    {
        return [
            'child_id' => ['required', 'exists:App\Models\Child,id'],
            'limit' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|min:1',
        ];
    }


    protected function methodPut(): array
    {
        $rules = [
            'child_evaluation_id' => ['required', 'exists:App\Models\ChildEvaluation,id'],
            'status' => ['nullable', new Enum(ActiveStatus::class)],
            'conduct' => ['nullable', new Enum(ConductRating::class)],
            'full_year_grade' => ['nullable'],
            'academic_performance' => ['nullable', new Enum(AcademicRating::class)],
            'teacher_remark' => ['nullable', 'string', 'max:2000'],
            'override_academic_performance' => ['nullable', 'boolean'],
        ];

        if (request()->input('status') == ActiveStatus::Active->value) {
            $additionalRules = [
                'subjects' => ['present', 'array'],
                'subjects.*.id' => ['required', 'exists:subjects,id'],
                'subjects.*.grade' => ['nullable', 'numeric', 'between:0,10'],
                'subjects.*.remark' => ['nullable', 'string', 'max:1000'],
                'subjects.*.full_year_grade' => ['nullable', 'numeric', 'between:0,10'],
                'subjects.*.achievement_level' => ['nullable', new Enum(AchievementLevel::class)],
                'subjects.*.override_full_year_grade' => ['nullable', 'boolean'],

                'qualities' => ['nullable', 'array'],
                'qualities.*.id' => ['nullable', 'exists:qualities,id'],
                'qualities.*.quality_status' => ['nullable', new Enum(EvaluationStatus::class)],
                'qualities.*.remark' => ['nullable', 'string', 'max:1000'],

                'capabilities' => ['nullable', 'array'],
                'capabilities.*.id' => ['nullable', 'exists:capabilities,id'],
                'capabilities.*.capability_status' => ['nullable', new Enum(EvaluationStatus::class)],
                'capabilities.*.remark' => ['nullable', 'string', 'max:1000'],
            ];
            $rules = array_merge($rules, $additionalRules);
        } else {
            $rules['subjects'] = ['nullable', 'array'];
            $rules['subjects.*.id'] = ['nullable', 'exists:subjects,id'];
            $rules['subjects.*.grade'] = ['nullable', 'numeric', 'between:0,10'];
            $rules['subjects.*.remark'] = ['nullable', 'string', 'max:1000'];
            $rules['subjects.*.full_year_grade'] = ['nullable', 'numeric', 'between:0,10'];
            $rules['subjects.*.achievement_level'] = ['nullable', new Enum(AchievementLevel::class)];
            $rules['subjects.*.override_full_year_grade'] = ['nullable', 'boolean'];
            $rules['qualities'] = ['nullable', 'array'];
            $rules['qualities.*.remark'] = ['nullable', 'string', 'max:1000'];
            $rules['capabilities'] = ['nullable', 'array'];
            $rules['capabilities.*.remark'] = ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'child_id.required' => 'Trường child_id là bắt buộc.',
            'child_id.exists' => 'ID của trẻ không tồn tại trong hệ thống.',

            'limit.integer' => 'Giới hạn phải là một số nguyên.',
            'limit.min' => 'Giới hạn phải lớn hơn hoặc bằng 1.',

            'page.integer' => 'Số trang phải là một số nguyên.',
            'page.min' => 'Số trang phải lớn hơn hoặc bằng 1.',

            'child_evaluation_id.required' => 'Trường child_evaluation_id là bắt buộc.',
            'child_evaluation_id.exists' => 'Đánh giá trẻ em không tồn tại.',

            'status.required' => 'Trạng thái là trường bắt buộc.',
            'conduct.required' => 'Hạnh kiểm là trường bắt buộc.',
            'academic_performance.required' => 'Hiệu suất học tập là trường bắt buộc.',

            'subjects.required' => 'Môn học là trường bắt buộc.',
            'subjects.*.id.required' => 'ID môn học là trường bắt buộc.',
            'subjects.*.id.exists' => 'ID môn học không tồn tại.',
            'subjects.*.grade.required' => 'Điểm số là trường bắt buộc.',
            'subjects.*.grade.numeric' => 'Điểm số phải là một số.',
            'subjects.*.grade.between' => 'Điểm số phải từ 0 đến 10.',
            'subjects.*.full_year_grade.numeric' => 'Điểm cả năm phải là một số.',
            'subjects.*.full_year_grade.between' => 'Điểm cả năm phải từ 0 đến 10.',
            'subjects.*.remark.string' => 'Nhận xét của GV bộ môn phải là chuỗi văn bản.',
            'subjects.*.remark.max' => 'Nhận xét của GV bộ môn không được vượt quá 1000 ký tự.',

            'qualities.required' => 'Các phẩm chất là trường bắt buộc.',
            'qualities.*.id.required' => 'ID phẩm chất là trường bắt buộc.',
            'qualities.*.id.exists' => 'ID phẩm chất không tồn tại.',
            'qualities.*.quality_status.required' => 'Trạng thái phẩm chất là trường bắt buộc.',

            'capabilities.required' => 'Năng lực là trường bắt buộc.',
            'capabilities.*.id.required' => 'ID năng lực là trường bắt buộc.',
            'capabilities.*.id.exists' => 'ID năng lực không tồn tại.',
            'capabilities.*.capability_status.required' => 'Trạng thái năng lực là trường bắt buộc.',
            'qualities.*.remark.string' => 'Ghi chú phẩm chất phải là chuỗi văn bản.',

            'capabilities.*.remark.string' => 'Ghi chú năng lực phải là chuỗi văn bản.',

        ];
    }


}
