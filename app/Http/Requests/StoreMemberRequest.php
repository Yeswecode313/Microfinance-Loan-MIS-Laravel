<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('create', \App\Models\Member::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $member = $this->route('member');

        return [
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'group_id' => ['nullable', 'integer', 'exists:groups,id'],
            'member_no' => ['nullable', 'string', 'max:20', Rule::unique('members', 'member_no')->ignore($member?->id)],
            'full_name' => ['required', 'string', 'max:255'],
            'nid_no' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:500'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:active,inactive,closed'],
            // Member admission: optionally open a general savings account in the same flow.
            'open_savings_account' => ['sometimes', 'boolean'],
        ];
    }
}
