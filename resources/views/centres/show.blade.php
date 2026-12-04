@extends('layouts.app')
@section('title', 'Centre Details')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Centre Details</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('centres.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">{{ $centre->name }} ({{ $centre->code }})</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        <dl class="divide-y divide-gray-200">
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Branch</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $centre->branch->name ?? "" }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Meeting Day</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $centre->meeting_day }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Meeting Time</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $centre->meeting_time }}</dd></div>
        </dl>
        @can('update', $centre)
        <div class="mt-4 flex gap-3"><a href="{{ route('centres.edit', $centre) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Edit Centre</a>
        <a href="{{ route('groups.create', ['centre_id' => $centre->id]) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white">Add Group</a></div>
        @endcan
    </div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Groups (Samity)</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        @forelse($centre->groups ?? [] as $group)
            <div class="py-2 flex justify-between border-b border-gray-100 last:border-0">
                <a href="{{ route('groups.show', $group) }}" class="text-sm hover:underline" style="color: #1e3a5f;">{{ $group->name }} ({{ $group->code }})</a>
                @include('partials.status-badge', ['status' => $group->status])
            </div>
        @empty
            <p class="text-sm text-gray-500">No groups in this centre yet.</p>
        @endforelse
    </div>
</div>
</div>
@endsection
