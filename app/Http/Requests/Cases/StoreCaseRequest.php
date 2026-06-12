<?php

namespace App\Http\Requests\Cases;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreCaseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'patient_profile_id' => ['nullable', 'integer', 'exists:patient_profiles,id'],
            'symptoms' => ['required', 'array', 'min:1'],
            'symptoms.*' => ['string', 'max:255'],
            'patient_attributes' => ['nullable', 'array'],
            'metadata' => ['nullable', 'array'],
            'metadata.override_safety' => ['nullable', 'boolean'],
            'metadata.override_reason' => ['nullable', 'string', 'max:500'],
            'minimization_scope' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $overrideSafety = (bool) data_get($this->input('metadata', []), 'override_safety', false);

            if (! $overrideSafety) {
                return;
            }

            if ($this->user() === null || ! method_exists($this->user(), 'canOverrideSafety') || ! $this->user()->canOverrideSafety()) {
                $validator->errors()->add('metadata.override_safety', 'You are not authorized to override safety warnings.');
            }
        });
    }
}
