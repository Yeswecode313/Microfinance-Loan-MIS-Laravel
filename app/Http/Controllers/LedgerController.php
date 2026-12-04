<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LedgerEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerController extends Controller
{
    public function index(Request $request): View
    {
        $query = LedgerEntry::query()
            ->with(['debitAccount', 'creditAccount', 'loan', 'repayment'])
            ->latest('txn_date');

        if ($request->filled('from')) {
            $query->whereDate('txn_date', '>=', (string) $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('txn_date', '<=', (string) $request->input('to'));
        }

        if ($request->filled('account_id')) {
            $accountId = (int) $request->input('account_id');
            $query->where(function ($sub) use ($accountId): void {
                $sub->where('debit_account_id', $accountId)
                    ->orWhere('credit_account_id', $accountId);
            });
        }

        if ($request->filled('txn_ref')) {
            $query->where('txn_ref', 'like', '%'.(string) $request->input('txn_ref').'%');
        }

        if ($request->filled('loan_id')) {
            $query->where('loan_id', (int) $request->input('loan_id'));
        }

        return view('ledger.index', ['entries' => $query->paginate(20)]);
    }
}
