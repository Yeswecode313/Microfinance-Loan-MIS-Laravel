<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('create', \App\Models\Group::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $group = $this->route('group');

        return [
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', Rule::unique('groups', 'code')->ignore($group?->id)],
            'leader_member_id' => ['nullable', 'integer', 'exists:members,id'],
            'meeting_day' => ['nullable', 'string', 'in:Saturday,Sunday,Monday,Tuesday,Wednesday,Thursday,Friday'],
            'meeting_time' => ['nullable', 'date_format:H:i'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ];
    }
}
