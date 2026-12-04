<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\LoanProduct;
use App\Models\Member;
use App\Support\BranchScope;
use Illuminate\Foundation\Http\FormRequest;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('create', \App\Models\Loan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // A branch-restricted user may only apply for loans for
            // members of their own branch; the submitted member_id
            // is never trusted on its own.
            'member_id' => ['required', 'integer', 'exists:members,id', function (string $attribute, mixed $value, \Closure $fail): void {
                $user = $this->user();

                if ($user === null) {
                    return;
                }

                $restrictedId = BranchScope::restrictedBranchId($user);

                if ($restrictedId === null) {
                    return;
                }

                $branchId = Member::query()->find($value)?->centre?->branch_id;

                if ($branchId === null || (int) $branchId !== $restrictedId) {
                    $fail('The selected member is not in your branch.');
                }
            }],
            'product_id' => ['required', 'integer', 'exists:loan_products,id'],
            'principal' => [
                'required', 'numeric', 'min:0.01',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $product = $this->product();
                    if ($product === null) {
                        return;
                    }
                    if (bccomp((string) $value, (string) $product->min_amount, 2) < 0) {
                        $fail("The principal must be at least {$product->min_amount}.");
                    }
                    if (bccomp((string) $value, (string) $product->max_amount, 2) > 0) {
                        $fail("The principal must not exceed {$product->max_amount}.");
                    }
                },
            ],
            'term_months' => [
                'required', 'integer', 'min:1',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $product = $this->product();
                    if ($product === null) {
                        return;
                    }
                    if ((int) $value < (int) $product->min_term_months) {
                        $fail("The term must be at least {$product->min_term_months} months.");
                    }
                    if ((int) $value > (int) $product->max_term_months) {
                        $fail("The term must not exceed {$product->max_term_months} months.");
                    }
                },
            ],
            'application_date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    protected function product(): ?LoanProduct
    {
        $productId = $this->input('product_id');

        if ($productId === null) {
            return null;
        }

        return LoanProduct::query()->find($productId);
    }
}
