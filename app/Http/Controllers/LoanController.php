<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Models\Loan;
use App\Models\LoanProduct;
use App\Models\Member;
use App\Services\LoanService;
use App\Support\BranchScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function __construct(
        protected LoanService $loans,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Loan::class);

        $query = BranchScope::scopeLoans(
            Loan::query()->with(['member.centre.branch', 'product'])->latest(),
            $request->user()
        );

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('member_id')) {
            $query->where('member_id', (int) $request->input('member_id'));
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', (int) $request->input('product_id'));
        }

        return view('loans.index', ['loans' => $query->paginate(20)]);
    }

    public function show(Loan $loan): View
    {
        $this->authorize('view', $loan);

        $loan->load(['member.centre.branch', 'product', 'schedules', 'repayments']);

        return view('loans.show', ['loan' => $loan]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Loan::class);

        $members = BranchScope::scopeMembers(
            Member::query()->where('status', 'active')->orderBy('full_name'),
            $request->user()
        )->get();

        $products = LoanProduct::query()->where('active', true)->orderBy('name')->get();

        return view('loans.create', [
            'members' => $members,
            'products' => $products,
        ]);
    }

    public function store(StoreLoanRequest $request): RedirectResponse
    {
        $loan = $this->loans->apply($request->validated(), $request->user());

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Loan application submitted successfully.');
    }

    public function edit(Loan $loan, Request $request): View
    {
        $this->authorize('update', $loan);

        $members = BranchScope::scopeMembers(
            Member::query()->where('status', 'active')->orderBy('full_name'),
            $request->user()
        )->get();

        $products = LoanProduct::query()->where('active', true)->orderBy('name')->get();

        return view('loans.edit', [
            'loan' => $loan,
            'members' => $members,
            'products' => $products,
        ]);
    }

    public function update(StoreLoanRequest $request, Loan $loan): RedirectResponse
    {
        $this->authorize('update', $loan);

        $loan->update($request->validated());

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Loan application updated successfully.');
    }

    public function approve(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorize('approve', $loan);

        $this->loans->approve($loan, $request->user());

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Loan approved successfully.');
    }

    public function disburse(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorize('disburse', $loan);

        $this->loans->disburse($loan, $request->user());

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Loan disbursed successfully.');
    }

    public function writeOff(Request $request, Loan $loan): RedirectResponse
    {
        $this->authorize('writeOff', $loan);

        $data = $request->validate([
            'write_off_reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->loans->writeOff($loan, $request->user(), (string) $data['write_off_reason']);

        return redirect()->route('loans.show', $loan)
            ->with('success', 'Loan written off successfully.');
    }
}
