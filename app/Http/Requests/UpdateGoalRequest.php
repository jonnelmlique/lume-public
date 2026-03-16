<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Goal;

class UpdateGoalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization will be handled by middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'min:3',
            ],
            'target_amount' => [
                'sometimes',
                'required',
                'numeric',
                'min:0.01',
                'max:999999999.99',
            ],
            'current_amount' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
                'max:999999999.99',
            ],
            'goal_type' => [
                'sometimes',
                'required',
                'string',
                'in:' . implode(',', Goal::GOAL_TYPES),
            ],
            'target_date' => [
                'sometimes',
                'nullable',
                'date',
                'after:today',
            ],
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Goal name is required.',
            'name.min' => 'Goal name must be at least 3 characters long.',
            'name.max' => 'Goal name cannot exceed 255 characters.',
            'target_amount.required' => 'Target amount is required.',
            'target_amount.numeric' => 'Target amount must be a valid number.',
            'target_amount.min' => 'Target amount must be greater than zero.',
            'target_amount.max' => 'Target amount cannot exceed $999,999,999.99.',
            'current_amount.numeric' => 'Current amount must be a valid number.',
            'current_amount.min' => 'Current amount cannot be negative.',
            'current_amount.max' => 'Current amount cannot exceed $999,999,999.99.',
            'goal_type.required' => 'Goal type is required.',
            'goal_type.in' => 'Goal type must be one of: Emergency Fund, Retirement, or New House.',
            'target_date.date' => 'Target date must be a valid date.',
            'target_date.after' => 'Target date must be in the future.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'target_amount' => 'target amount',
            'current_amount' => 'current amount',
            'goal_type' => 'goal type',
            'target_date' => 'target date',
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param  \Illuminate\Validation\Validator  $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Ensure current amount doesn't exceed target amount
            if ($this->filled(['current_amount', 'target_amount'])) {
                if ($this->current_amount > $this->target_amount) {
                    $validator->errors()->add('current_amount', 'Current amount cannot exceed the target amount.');
                }
            }
        });
    }
}