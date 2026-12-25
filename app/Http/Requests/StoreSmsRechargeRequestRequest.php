<?php

namespace App\Http\Requests;

use App\Models\SmsRechargeRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSmsRechargeRequestRequest extends FormRequest
{
    /**
     * The school is authenticated by its signature (VerifySchoolSignature) before this runs.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'school_id' => ['required', 'string'],
            'request_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'numeric', 'min:1', 'max:'.SmsRechargeRequest::MAX_AMOUNT],
            'rate_per_sms' => ['nullable', 'numeric', 'min:0'],
            'estimated_sms' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'requested_by' => ['nullable', 'array'],
            'requested_by.name' => ['nullable', 'string', 'max:255'],
            'requested_by.phone' => ['nullable', 'string', 'max:50'],
            'requested_by.email' => ['nullable', 'string', 'max:255'],
            'requested_at' => ['nullable', 'date'],
        ];
    }
}
