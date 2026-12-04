<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreRepaymentRequest;
use App\Models\CollectionSheet;
use App\Models\Loan;
use App\Models\Repayment;
use App\Services\RepaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RepaymentController extends Controller
{
    public function __construct(
        protected RepaymentService $repayments,
    ) {
    }

    public function store(StoreRepaymentRequest $request, CollectionSheet $sheet): RedirectResponse
    {
        $this->authorize('view', $sheet);

        $data = $request->validated();

        /** @var Loan $loan */
        $loan = Loan::query()->findOrFail((int) $data['loan_id']);

        $this->authorize('view', $loan);

        $this->repayments->record(
            $sheet,
            $loan,
            (string) $data['amount'],
            (string) $data['payment_date'],
            (string) $data['collected_by'],
            $request->user()
        );

        return redirect()->route('collection-sheets.show', $sheet)
            ->with('success', 'Repayment recorded successfully.');
    }

    public function reverse(Request $request, Repayment $repayment): RedirectResponse
    {
        $data = $request->validate([
            'reversal_reason' => ['required', 'string', 'max:1000'],
        ]);

        // Reversal is allowed even when the sheet is posted (contract §3);
        // only admin and branch managers may reverse a repayment.
        if (! in_array($request->user()->role, ['admin', 'branch_manager'], true)) {
            abort(403, 'You do not have permission to reverse a repayment.');
        }

        $sheet = $repayment->collectionSheet;

        $this->repayments->reverse($repayment, $request->user(), (string) $data['reversal_reason']);

        if ($sheet !== null) {
            return redirect()->route('collection-sheets.show', $sheet)
                ->with('success', 'Repayment reversed successfully.');
        }

        return redirect()->route('collection-sheets.index')
            ->with('success', 'Repayment reversed successfully.');
    }
}
