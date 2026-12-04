<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreBranchTargetRequest;
use App\Models\Branch;
use App\Models\BranchTarget;
use App\Support\BranchScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchTargetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', BranchTarget::class);

        $query = BranchTarget::query()->with('branch')->latest('period');

        if ($request->user()->role === 'branch_manager' && $request->user()->branch_id !== null) {
            $query->where('branch_id', $request->user()->branch_id);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->input('branch_id'));
        }

        if ($request->filled('period')) {
            $query->where('period', (string) $request->input('period'));
        }

        return view('branch-targets.index', ['targets' => $query->paginate(20)]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', BranchTarget::class);

        return view('branch-targets.create', [
            'branches' => BranchScope::visibleBranches($request->user()),
        ]);
    }

    public function store(StoreBranchTargetRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        $target = BranchTarget::query()->create($data);

        return redirect()->route('branch-targets.index')
            ->with('success', 'Branch target saved successfully.');
    }

    public function edit(BranchTarget $branchTarget, Request $request): View
    {
        $this->authorize('update', $branchTarget);

        return view('branch-targets.edit', [
            'target' => $branchTarget,
            'branches' => BranchScope::visibleBranches($request->user()),
        ]);
    }

    public function update(StoreBranchTargetRequest $request, BranchTarget $branchTarget): RedirectResponse
    {
        $this->authorize('update', $branchTarget);

        $branchTarget->update($request->validated());

        return redirect()->route('branch-targets.index')
            ->with('success', 'Branch target updated successfully.');
    }

    public function destroy(BranchTarget $branchTarget): RedirectResponse
    {
        $this->authorize('delete', $branchTarget);

        $branchTarget->delete();

        return redirect()->route('branch-targets.index')
            ->with('success', 'Branch target deleted successfully.');
    }
}
