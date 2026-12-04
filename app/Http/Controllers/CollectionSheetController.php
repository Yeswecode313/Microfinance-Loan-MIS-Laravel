<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Centre;
use App\Models\CollectionSheet;
use App\Support\BranchScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollectionSheetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', CollectionSheet::class);

        $query = BranchScope::scopeSheets(
            CollectionSheet::query()->with(['centre.branch'])->latest('collection_date'),
            $request->user()
        );

        if ($request->filled('centre_id')) {
            $query->where('centre_id', (int) $request->input('centre_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('collection_date')) {
            $query->whereDate('collection_date', (string) $request->input('collection_date'));
        }

        return view('collection-sheets.index', ['collectionSheets' => $query->paginate(20)]);
    }

    public function show(CollectionSheet $sheet): View
    {
        $this->authorize('view', $sheet);

        $sheet->load(['centre.branch', 'repayments.loan.member']);

        return view('collection-sheets.show', ['sheet' => $sheet]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', CollectionSheet::class);

        $centres = BranchScope::scopeCentres(
            Centre::query()->with('branch')->orderBy('name'),
            $request->user()
        )->get();

        return view('collection-sheets.create', ['centres' => $centres]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', CollectionSheet::class);

        // A branch-restricted user may only create sheets for centres
        // of their own branch; the submitted centre_id is never
        // trusted on its own.
        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id', function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                $restrictedId = BranchScope::restrictedBranchId($request->user());

                if ($restrictedId === null) {
                    return;
                }

                $branchId = Centre::query()->find($value)?->branch_id;

                if ($branchId === null || (int) $branchId !== $restrictedId) {
                    $fail('The selected centre is not in your branch.');
                }
            }],
            'collection_date' => ['required', 'date'],
            'prepared_by' => ['required', 'string', 'max:255'],
        ]);

        $sheet = CollectionSheet::query()->create([
            'centre_id' => $data['centre_id'],
            'collection_date' => $data['collection_date'],
            'prepared_by' => $data['prepared_by'],
            'status' => 'draft',
        ]);

        return redirect()->route('collection-sheets.show', $sheet)
            ->with('success', 'Collection sheet created successfully.');
    }

    public function finalize(Request $request, CollectionSheet $sheet): RedirectResponse
    {
        $this->authorize('finalize', $sheet);

        $sheet->update(['status' => 'final']);

        return redirect()->route('collection-sheets.show', $sheet)
            ->with('success', 'Collection sheet finalised successfully.');
    }

    public function post(Request $request, CollectionSheet $sheet): RedirectResponse
    {
        $this->authorize('post', $sheet);

        $sheet->update([
            'status' => 'posted',
            'posted_at' => now(),
            'posted_by' => $request->user()->id,
        ]);

        return redirect()->route('collection-sheets.show', $sheet)
            ->with('success', 'Collection sheet posted successfully.');
    }
}
