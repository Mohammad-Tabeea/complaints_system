<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreComplaintAttachmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attachments' => 'required',
            'attachments.*' => 'file|max:5120', 
        ];
    }

    public function messages(): array
    {
        return [
            'attachments.required' => 'يجب رفع ملف واحد على الأقل.',
            'attachments.*.file' => 'الملف غير صالح.',
            'attachments.*.max' => 'أقصى حجم لكل ملف هو 5 ميغابايت.',
        ];
    }
}
