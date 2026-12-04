@extends('layouts.app')
@section('title', 'Members')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Members</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('members.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Admit Member</a></div>
</div>
<form method="GET" action="{{ route('members.search') }}" class="bg-white shadow rounded-lg border border-gray-200 px-4 py-4 mb-6 flex flex-wrap gap-3 items-end">
    <div class="flex-1 min-w-[220px]"><label class="block text-sm font-medium text-gray-700">Search by member no, name, phone or NID</label>
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Member no, name, phone or NID" class="mt-1 block w-full rounded-md border-gray-300 border px-3 py-2 sm:text-sm"></div>
    <button type="submit" class="px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Search</button>
    <a href="{{ route('members.index') }}" class="px-4 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Clear</a>
</form>
<div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member No</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Full Name</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Centre</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Group</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($members as $member)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('members.show', $member) }}" class="hover:underline" style="color: #1e3a5f;">{{ $member->member_no }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $member->full_name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $member->centre->name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $member->group->name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $member->phone }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $member->status])</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm"><a href="{{ route('members.show', $member) }}" class="hover:underline" style="color: #1e3a5f;">View</a> <span class="mx-1 text-gray-300">|</span> <a href="{{ route('members.profile', $member) }}" class="hover:underline" style="color: #1e3a5f;">Profile</a> @can('update', $member)<span class="mx-1 text-gray-300">|</span><a href="{{ route('members.edit', $member) }}" class="hover:underline" style="color: #1e3a5f;">Edit</a>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-4 text-sm text-gray-500 text-center">No members found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $members->links() }}</div>
@endsection
