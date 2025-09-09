<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'attendance_file' => [
                'required',
                'file',
                'mimes:csv,xls,xlsx',
                'max:2048', // 2MB Max
            ],
            'month' => [
                'required',
                'date_format:Y-m',
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attendance_file.required' => 'Please select a file to upload.',
            'attendance_file.mimes' => 'The file must be a file of type: csv, xls, xlsx.',
            'attendance_file.max' => 'The file may not be greater than 2MB.',
            'month.required' => 'Please select a month.',
            'month.date_format' => 'The month format is invalid. Use YYYY-MM format.',
        ];
    }
}
