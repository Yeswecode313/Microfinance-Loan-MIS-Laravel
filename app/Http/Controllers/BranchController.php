<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreBranchRequest;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Branch::class);

        // A field officer sees only their own branch (at most one row);
        // every other role sees all branches.
        $branches = Branch::query()
            ->when($request->user()->role === 'field_officer' && $request->user()->branch_id !== null, function ($query) use ($request): void {
                $query->where('id', $request->user()->branch_id);
            })
            ->orderBy('name')
            ->paginate(20);

        return view('branches.index', ['branches' => $branches]);
    }

    public function show(Branch $branch): View
    {
        $this->authorize('view', $branch);

        $branch->load(['centres', 'branchTargets']);

        return view('branches.show', ['branch' => $branch]);
    }

    public function create(): View
    {
        $this->authorize('create', Branch::class);

        return view('branches.create');
    }

    public function store(StoreBranchRequest $request): RedirectResponse
    {
        $branch = Branch::query()->create($request->validated());

        return redirect()->route('branches.show', $branch)
            ->with('success', 'Branch created successfully.');
    }

    public function edit(Branch $branch): View
    {
        $this->authorize('update', $branch);

        return view('branches.edit', ['branch' => $branch]);
    }

    public function update(StoreBranchRequest $request, Branch $branch): RedirectResponse
    {
        $this->authorize('update', $branch);

        $branch->update($request->validated());

        return redirect()->route('branches.show', $branch)
            ->with('success', 'Branch updated successfully.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $this->authorize('delete', $branch);

        $branch->delete();

        return redirect()->route('branches.index')
            ->with('success', 'Branch deleted successfully.');
    }
}
