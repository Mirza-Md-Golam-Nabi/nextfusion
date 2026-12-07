<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSmsVendorAlertRequest extends FormRequest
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
            'vendor_central_id' => ['nullable', 'integer', 'min:1'],
            'vendor_name' => ['required', 'string', 'max:255'],
            'response_code' => ['nullable', 'string', 'max:20'],
            'message' => ['required', 'string', 'max:1000'],
            'occurred_at' => ['nullable', 'date'],
        ];
    }
}
