<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Centre;
use App\Models\Group;
use App\Support\BranchScope;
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
            // A branch-restricted user may only admit members into
            // centres (and groups) of their own branch; the submitted
            // centre_id is never trusted on its own.
            'centre_id' => ['required', 'integer', 'exists:centres,id', function (string $attribute, mixed $value, \Closure $fail): void {
                $this->failWhenOutsideOwnBranch($value, 'centre', $fail);
            }],
            'group_id' => ['nullable', 'integer', 'exists:groups,id', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null) {
                    return;
                }
                $this->failWhenOutsideOwnBranch($value, 'group', $fail);
            }],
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

    /**
     * Fail validation when the given centre (or the centre owning the
     * given group) sits outside the requesting user's branch.
     */
    protected function failWhenOutsideOwnBranch(mixed $id, string $kind, \Closure $fail): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        $restrictedId = BranchScope::restrictedBranchId($user);

        if ($restrictedId === null) {
            return;
        }

        $branchId = match ($kind) {
            'centre' => Centre::query()->find($id)?->branch_id,
            'group' => Group::query()->find($id)?->centre?->branch_id,
            default => null,
        };

        if ($branchId === null || (int) $branchId !== $restrictedId) {
            $fail("The selected {$kind} is not in your branch.");
        }
    }
}
