<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberRequest;
use App\Models\Centre;
use App\Models\Member;
use App\Services\MemberProfileService;
use App\Services\SavingsService;
use App\Support\BranchScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function __construct(
        protected MemberProfileService $profiles,
        protected SavingsService $savings,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Member::class);

        $query = BranchScope::scopeMembers(
            Member::query()->with(['centre.branch', 'group'])->orderBy('full_name'),
            $request->user()
        );

        if ($request->filled('q')) {
            $q = (string) $request->input('q');
            $query->where(function ($sub) use ($q): void {
                $sub->where('member_no', 'like', "%{$q}%")
                    ->orWhere('full_name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('nid_no', 'like', "%{$q}%");
            });
        }

        if ($request->filled('centre_id')) {
            $query->where('centre_id', (int) $request->input('centre_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        return view('members.index', ['members' => $query->paginate(20)]);
    }

    public function search(Request $request): View
    {
        $this->authorize('viewAny', Member::class);

        $request->validate(['q' => ['required', 'string', 'max:255']]);

        $members = $this->profiles->search((string) $request->input('q'), $request->user());

        return view('members.search', [
            'members' => $members,
            'q' => (string) $request->input('q'),
        ]);
    }

    public function profile(Member $member, Request $request): View
    {
        $this->authorize('view', $member);

        // Branch scoping is enforced by the policy; a field officer
        // reaching another branch's member is denied with a 403.
        $profile = $this->profiles->profile($member);

        return view('members.profile', [
            'member' => $member,
            'profile' => $profile,
        ]);
    }

    public function show(Member $member): View
    {
        $this->authorize('view', $member);

        $member->load(['centre.branch', 'group', 'kycDocuments', 'loans.product', 'savingsAccounts']);

        return view('members.show', ['member' => $member]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Member::class);

        $centres = BranchScope::scopeCentres(
            Centre::query()->with('branch')->orderBy('name'),
            $request->user()
        )->get();

        return view('members.create', ['centres' => $centres]);
    }

    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Defence in depth (the FormRequest already validates this):
        // never admit a member into another branch's centre, even if
        // validation is bypassed by a future caller.
        $centre = Centre::query()->findOrFail((int) $data['centre_id']);
        $restrictedId = BranchScope::restrictedBranchId($request->user());

        if ($restrictedId !== null && (int) $centre->branch_id !== $restrictedId) {
            abort(403, 'You may only admit members into your own branch.');
        }

        $member = Member::query()->create([
            'centre_id' => $data['centre_id'],
            'group_id' => $data['group_id'] ?? null,
            'member_no' => $data['member_no'] ?? $this->nextMemberNo(),
            'full_name' => $data['full_name'],
            'nid_no' => $data['nid_no'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'date_of_birth' => $data['date_of_birth'],
            'guardian_name' => $data['guardian_name'] ?? null,
            'status' => $data['status'],
        ]);

        // Member admission: optionally open a general savings account
        // in the same flow (contract §7).
        if ($request->boolean('open_savings_account')) {
            $this->savings->openAccount($member, 'general', $request->user());
        }

        return redirect()->route('members.profile', $member)
            ->with('success', 'Member admitted successfully.');
    }

    public function edit(Member $member, Request $request): View
    {
        $this->authorize('update', $member);

        $centres = BranchScope::scopeCentres(
            Centre::query()->with('branch')->orderBy('name'),
            $request->user()
        )->get();

        return view('members.edit', ['member' => $member, 'centres' => $centres]);
    }

    public function update(StoreMemberRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('update', $member);

        $data = $request->validated();
        unset($data['open_savings_account']);

        $member->update($data);

        return redirect()->route('members.show', $member)
            ->with('success', 'Member updated successfully.');
    }

    public function destroy(Member $member): RedirectResponse
    {
        $this->authorize('delete', $member);

        $member->delete();

        return redirect()->route('members.index')
            ->with('success', 'Member deleted successfully.');
    }

    /**
     * Next sequential member number (M-000001 format). The seeder and
     * the service layer use the same format; the controller only fills
     * the number when the admission form leaves it blank.
     */
    protected function nextMemberNo(): string
    {
        $last = Member::query()->orderByDesc('id')->first();

        return sprintf('M-%06d', ($last?->id ?? 0) + 1);
    }
}
