<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreSavingsTransactionRequest;
use App\Models\Member;
use App\Models\SavingsAccount;
use App\Services\SavingsService;
use App\Support\BranchScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SavingsAccountController extends Controller
{
    public function __construct(
        protected SavingsService $savings,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', SavingsAccount::class);

        $query = SavingsAccount::query()->with(['member.centre.branch'])->latest();

        if ($request->user()->role === 'field_officer' && $request->user()->branch_id !== null) {
            $query->whereHas('member.centre', function ($centreQuery) use ($request): void {
                $centreQuery->where('branch_id', $request->user()->branch_id);
            });
        }

        if ($request->filled('member_id')) {
            $query->where('member_id', (int) $request->input('member_id'));
        }

        if ($request->filled('account_type')) {
            $query->where('account_type', (string) $request->input('account_type'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        return view('savings-accounts.index', ['accounts' => $query->paginate(20)]);
    }

    public function show(SavingsAccount $account): View
    {
        $this->authorize('view', $account);

        $account->load(['member.centre.branch', 'transactions']);

        return view('savings-accounts.show', ['account' => $account]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', SavingsAccount::class);

        $members = BranchScope::scopeMembers(
            Member::query()->where('status', 'active')->orderBy('full_name'),
            $request->user()
        )->get();

        return view('savings-accounts.create', ['members' => $members]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', SavingsAccount::class);

        $data = $request->validate([
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'account_type' => ['required', 'string', 'in:general,dps'],
        ]);

        $member = Member::query()->findOrFail((int) $data['member_id']);
        $this->authorize('view', $member);

        $account = $this->savings->openAccount($member, (string) $data['account_type'], $request->user());

        return redirect()->route('savings-accounts.show', $account)
            ->with('success', 'Savings account opened successfully.');
    }

    public function deposit(StoreSavingsTransactionRequest $request, SavingsAccount $account): RedirectResponse
    {
        $this->authorize('deposit', $account);

        $data = $request->validated();

        $this->savings->deposit($account, (string) $data['amount'], (string) $data['txn_date'], $request->user());

        return redirect()->route('savings-accounts.show', $account)
            ->with('success', 'Deposit recorded successfully.');
    }

    public function withdraw(StoreSavingsTransactionRequest $request, SavingsAccount $account): RedirectResponse
    {
        $this->authorize('withdraw', $account);

        $data = $request->validated();

        $this->savings->withdraw($account, (string) $data['amount'], (string) $data['txn_date'], $request->user());

        return redirect()->route('savings-accounts.show', $account)
            ->with('success', 'Withdrawal recorded successfully.');
    }
}
