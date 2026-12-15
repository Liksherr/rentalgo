<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        if ($this->isMethod('post')) {
            return [
                'vehicle_id' => ['required', 'exists:vehicles,id'],
                'starts_on' => ['required', 'date', 'after_or_equal:today'],
                'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
                'identity_document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
                'license_document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            ];
        }

        return [
            'status' => ['required', Rule::in(['confirmed', 'ongoing', 'cancelled'])],
        ];
    }
}
