<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateComplaintStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // بدون صلاحيات حالياً
    }

    public function rules(): array
    {
        return [
            'status_id' => 'required|integer|in:1,2,3,4', // 1=new, 2=in_progress, 3=completed, 4=rejected
        ];
    }
}
