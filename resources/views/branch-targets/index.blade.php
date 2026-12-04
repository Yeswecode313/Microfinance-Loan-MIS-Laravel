@extends('layouts.app')
@section('title', 'Branch Targets')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Branch Targets</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('branch-targets.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Set Target</a></div>
</div>
<form method="GET" action="{{ route('branch-targets.index') }}" class="bg-white shadow rounded-lg border border-gray-200 px-4 py-4 mb-6 flex flex-wrap gap-3 items-end">
    <div><label class="block text-sm font-medium text-gray-700">Period (YYYY-MM)</label><input type="month" name="period" value="{{ request('period') }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <div><label class="block text-sm font-medium text-gray-700">Branch</label><select name="branch_id" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"><option value="">All branches</option>@foreach($branches ?? [] as $branch)<option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
    <button type="submit" class="px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Filter</button>
</form>
<div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Branch</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Period</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Target Disbursement</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Target Collection</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Target New Members</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Target Savings</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($branchTargets as $target)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $target->branch->name ?? '' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $target->period }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($target->target_disbursement, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($target->target_collection, 2) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($target->target_new_members) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($target->target_savings, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-4 text-sm text-gray-500 text-center">No targets found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $branchTargets->links() }}</div>
@endsection
