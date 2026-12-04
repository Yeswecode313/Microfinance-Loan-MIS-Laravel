<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreGroupRequest;
use App\Models\Group;
use App\Support\BranchScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Group::class);

        $groups = BranchScope::scopeGroups(
            Group::query()->with(['centre.branch', 'leader'])->orderBy('name'),
            $request->user()
        )->paginate(20);

        return view('groups.index', ['groups' => $groups]);
    }

    public function show(Group $group): View
    {
        $this->authorize('view', $group);

        $group->load(['centre.branch', 'leader', 'members']);

        return view('groups.show', ['group' => $group]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Group::class);

        $centres = BranchScope::scopeCentres(
            \App\Models\Centre::query()->with('branch')->orderBy('name'),
            $request->user()
        )->get();

        return view('groups.create', ['centres' => $centres]);
    }

    public function store(StoreGroupRequest $request): RedirectResponse
    {
        $group = Group::query()->create($request->validated());

        return redirect()->route('groups.show', $group)
            ->with('success', 'Group created successfully.');
    }

    public function edit(Group $group, Request $request): View
    {
        $this->authorize('update', $group);

        $centres = BranchScope::scopeCentres(
            \App\Models\Centre::query()->with('branch')->orderBy('name'),
            $request->user()
        )->get();

        return view('groups.edit', ['group' => $group, 'centres' => $centres]);
    }

    public function update(StoreGroupRequest $request, Group $group): RedirectResponse
    {
        $this->authorize('update', $group);

        $group->update($request->validated());

        return redirect()->route('groups.show', $group)
            ->with('success', 'Group updated successfully.');
    }

    public function destroy(Group $group): RedirectResponse
    {
        $this->authorize('delete', $group);

        $group->delete();

        return redirect()->route('groups.index')
            ->with('success', 'Group deleted successfully.');
    }
}
