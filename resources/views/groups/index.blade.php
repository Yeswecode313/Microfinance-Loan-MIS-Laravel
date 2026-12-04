@extends('layouts.app')
@section('title', 'Groups')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Groups (Samity)</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('groups.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Add Group</a></div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Centre</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Leader</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Members</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($groups as $group)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('groups.show', $group) }}" class="hover:underline" style="color: #1e3a5f;">{{ $group->name }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $group->code }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $group->centre->name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $group->leader->full_name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $group->members_count ?? $group->members->count() }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $group->status])</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm"><a href="{{ route('groups.show', $group) }}" class="hover:underline" style="color: #1e3a5f;">View</a> @can('update', $group)<span class="mx-1 text-gray-300">|</span><a href="{{ route('groups.edit', $group) }}" class="hover:underline" style="color: #1e3a5f;">Edit</a>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-4 text-sm text-gray-500 text-center">No groups found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $groups->links() }}</div>
@endsection
