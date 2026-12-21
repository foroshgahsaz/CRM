<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'submission_key' => ['required', 'string'],
            'source' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->session()->get('submission.verified') !== true) {
                $validator->errors()->add('mobile', 'تأیید شماره موبایل لازم است.');
            }

            if ($this->input('submission_key') !== $this->session()->get('submission.key')) {
                $validator->errors()->add('submission_key', 'این فرم قبلاً ارسال شده یا نشست آن منقضی شده است.');
            }
        });
    }
}
