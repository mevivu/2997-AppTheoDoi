<?php

namespace App\Api\V1\Http\Requests\AppFeedback;

use App\Api\V1\Http\Requests\BaseRequest;

class StoreQuickFeedbackRequest extends BaseRequest
{
    protected function methodPost(): array
    {
        return [
            'improvement_feedback' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'improvement_feedback.required' => 'Vui lòng nhập điều khiến bố mẹ chưa hài lòng.',
            'improvement_feedback.string' => 'Nội dung góp ý không hợp lệ.',
            'improvement_feedback.min' => 'Nội dung góp ý tối thiểu 3 ký tự.',
            'improvement_feedback.max' => 'Nội dung góp ý tối đa 500 ký tự.',
        ];
    }
}
