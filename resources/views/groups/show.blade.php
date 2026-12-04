@extends('layouts.app')
@section('title', 'Group Details')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Group Details</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('groups.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">{{ $group->name }} ({{ $group->code }})</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        <dl class="divide-y divide-gray-200">
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Centre</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $group->centre->name ?? "" }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Branch</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $group->centre->branch->name ?? "" }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Leader</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $group->leader->full_name ?? "Not assigned" }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Meeting</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ ($group->meeting_day ?? $group->centre->meeting_day ?? "") }} {{ $group->meeting_time ?? $group->centre->meeting_time ?? "" }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Status</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">@include('partials.status-badge', ['status' => $group->status])</dd></div>
        </dl>
        @can('update', $group)
        <div class="mt-4 flex gap-3"><a href="{{ route('groups.edit', $group) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Edit Group</a>
        <a href="{{ route('members.create', ['group_id' => $group->id, 'centre_id' => $group->centre_id]) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Add Member</a></div>
        @endcan
    </div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Members</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        @forelse($group->members ?? [] as $member)
            <div class="py-2 flex justify-between border-b border-gray-100 last:border-0">
                <a href="{{ route('members.show', $member) }}" class="text-sm hover:underline" style="color: #1e3a5f;">{{ $member->full_name }} ({{ $member->member_no }})</a>
                @include('partials.status-badge', ['status' => $member->status])
            </div>
        @empty
            <p class="text-sm text-gray-500">No members in this group yet.</p>
        @endforelse
    </div>
</div>
</div>
@endsection
