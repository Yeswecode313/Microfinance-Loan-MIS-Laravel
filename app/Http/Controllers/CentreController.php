<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCentreRequest;
use App\Models\Centre;
use App\Support\BranchScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CentreController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Centre::class);

        $centres = BranchScope::scopeCentres(
            Centre::query()->with('branch')->orderBy('name'),
            $request->user()
        )->paginate(20);

        return view('centres.index', ['centres' => $centres]);
    }

    public function show(Centre $centre): View
    {
        $this->authorize('view', $centre);

        $centre->load(['branch', 'groups', 'members', 'collectionSheets']);

        return view('centres.show', ['centre' => $centre]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Centre::class);

        return view('centres.create', [
            'branches' => BranchScope::visibleBranches($request->user()),
        ]);
    }

    public function store(StoreCentreRequest $request): RedirectResponse
    {
        $centre = Centre::query()->create($request->validated());

        return redirect()->route('centres.show', $centre)
            ->with('success', 'Centre created successfully.');
    }

    public function edit(Centre $centre, Request $request): View
    {
        $this->authorize('update', $centre);

        return view('centres.edit', [
            'centre' => $centre,
            'branches' => BranchScope::visibleBranches($request->user()),
        ]);
    }

    public function update(StoreCentreRequest $request, Centre $centre): RedirectResponse
    {
        $this->authorize('update', $centre);

        $centre->update($request->validated());

        return redirect()->route('centres.show', $centre)
            ->with('success', 'Centre updated successfully.');
    }

    public function destroy(Centre $centre): RedirectResponse
    {
        $this->authorize('delete', $centre);

        $centre->delete();

        return redirect()->route('centres.index')
            ->with('success', 'Centre deleted successfully.');
    }
}
