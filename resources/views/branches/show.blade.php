@extends('layouts.app')
@section('title', 'Branch Details')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Branch Details</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('branches.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">{{ $branch->name }} ({{ $branch->code }})</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        <dl class="divide-y divide-gray-200">
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Branch Name</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $branch->name }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Code</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $branch->code }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Phone</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $branch->phone }}</dd></div>
            <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4"><dt class="text-sm font-medium text-gray-500">Address</dt><dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2">{{ $branch->address }}</dd></div>
        </dl>
        @can('update', $branch)
        <div class="mt-4"><a href="{{ route('branches.edit', $branch) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Edit Branch</a></div>
        @endcan
    </div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:px-6"><h2 class="text-lg font-medium">Centres</h2></div>
    <div class="border-t border-gray-200 px-4 py-5 sm:px-6">
        @forelse($branch->centres ?? [] as $centre)
            <div class="py-2 flex justify-between border-b border-gray-100 last:border-0">
                <a href="{{ route('centres.show', $centre) }}" class="text-sm hover:underline" style="color: #1e3a5f;">{{ $centre->name }} ({{ $centre->code }})</a>
                <span class="text-sm text-gray-500">{{ $centre->meeting_day }} {{ $centre->meeting_time }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">No centres in this branch yet.</p>
        @endforelse
    </div>
</div>
</div>
@endsection
