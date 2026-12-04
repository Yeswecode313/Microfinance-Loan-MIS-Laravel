<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBranchTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('create', \App\Models\BranchTarget::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('branch_target');

        return [
            'branch_id' => [
                'required', 'integer', 'exists:branches,id',
                Rule::unique('branch_targets')->where(function ($query) {
                    return $query->where('period', (string) $this->input('period'));
                })->ignore($target?->id),
            ],
            'period' => ['required', 'string', 'date_format:Y-m'],
            'target_disbursement' => ['required', 'numeric', 'min:0'],
            'target_collection' => ['required', 'numeric', 'min:0'],
            'target_new_members' => ['required', 'integer', 'min:0'],
            'target_savings' => ['required', 'numeric', 'min:0'],
        ];
    }
}
