<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanProductRequest;
use App\Models\LoanProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoanProductController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', LoanProduct::class);

        $products = LoanProduct::query()->orderBy('name')->paginate(20);

        return view('loan-products.index', ['products' => $products]);
    }

    public function show(LoanProduct $loanProduct): View
    {
        $this->authorize('view', $loanProduct);

        return view('loan-products.show', ['product' => $loanProduct]);
    }

    public function create(): View
    {
        $this->authorize('create', LoanProduct::class);

        return view('loan-products.create');
    }

    public function store(StoreLoanProductRequest $request): RedirectResponse
    {
        $product = LoanProduct::query()->create($request->validated());

        return redirect()->route('loan-products.show', $product)
            ->with('success', 'Loan product created successfully.');
    }

    public function edit(LoanProduct $loanProduct): View
    {
        $this->authorize('update', $loanProduct);

        return view('loan-products.edit', ['product' => $loanProduct]);
    }

    public function update(StoreLoanProductRequest $request, LoanProduct $loanProduct): RedirectResponse
    {
        $this->authorize('update', $loanProduct);

        // Editing a product affects only new loans. The service layer
        // freezes rate/method/term on the loan at approval, so an edit
        // here never rewrites a disbursed loan's schedule.
        $loanProduct->update($request->validated());

        return redirect()->route('loan-products.show', $loanProduct)
            ->with('success', 'Loan product updated successfully.');
    }

    public function destroy(LoanProduct $loanProduct): RedirectResponse
    {
        $this->authorize('delete', $loanProduct);

        $loanProduct->delete();

        return redirect()->route('loan-products.index')
            ->with('success', 'Loan product deleted successfully.');
    }
}
