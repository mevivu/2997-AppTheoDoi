<?php

namespace App\Api\V1\Http\Requests\AppFeedback;

use App\Api\V1\Http\Requests\BaseRequest;

class StoreAppFeedbackRequest extends BaseRequest
{
    /**
     * Validate kiểu dữ liệu cơ bản cho cả payload động (`answers`)
     * và payload legacy (`rating`, `favorite_feature`, `improvement_feedback`).
     * Validate chi tiết theo từng câu hỏi đang bật trên CMS được xử lý trong AppFeedbackSurveyService.
     */
    protected function methodPost(): array
    {
        return [
            'answers' => ['nullable', 'array'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'favorite_feature' => ['nullable', 'string', 'max:255'],
            'improvement_feedback' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'answers.array' => 'Dữ liệu câu trả lời khảo sát không hợp lệ.',
            'rating.integer' => 'Mức độ hài lòng không hợp lệ.',
            'rating.min' => 'Mức độ hài lòng tối thiểu là 1 sao.',
            'rating.max' => 'Mức độ hài lòng tối đa là 5 sao.',
            'favorite_feature.max' => 'Lựa chọn tính năng vượt quá độ dài cho phép.',
            'improvement_feedback.max' => 'Nội dung góp ý vượt quá độ dài cho phép.',
        ];
    }
}
