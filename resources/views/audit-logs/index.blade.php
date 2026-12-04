@extends('layouts.app')
@section('title', 'Audit Log')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Audit Log</h1>
    <div class="flex gap-3 items-center"></div>
</div>
<form method="GET" action="{{ route('audit-logs.index') }}" class="bg-white shadow rounded-lg border border-gray-200 px-4 py-4 mb-6 flex flex-wrap gap-3 items-end">
    <div><label class="block text-sm font-medium text-gray-700">Action</label><input type="text" name="action" value="{{ request('action') }}" placeholder="e.g. loan.approved" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 sm:text-sm"></div>
    <div><label class="block text-sm font-medium text-gray-700">Entity Type</label><input type="text" name="entity_type" value="{{ request('entity_type') }}" placeholder="e.g. Loan" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 sm:text-sm"></div>
    <div><label class="block text-sm font-medium text-gray-700">From</label><input type="date" name="from" value="{{ request('from') }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <div><label class="block text-sm font-medium text-gray-700">To</label><input type="date" name="to" value="{{ request('to') }}" class="mt-1 block rounded-md border-gray-300 border px-3 py-2 bg-white sm:text-sm"></div>
    <button type="submit" class="px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Filter</button>
</form>
<div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date / Time</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Entity</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Entity ID</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Changes</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($auditLogs ?? $logs ?? [] as $log)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $log->created_at }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $log->user->name ?? 'System' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $log->action }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $log->entity_type }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $log->entity_id }}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">
                            @if($log->old_values)<span class="text-gray-500">Before:</span> {{ json_encode($log->old_values) }}<br>@endif
                            @if($log->new_values)<span class="text-gray-500">After:</span> {{ json_encode($log->new_values) }}@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-4 text-sm text-gray-500 text-center">No audit log entries found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@isset($auditLogs)
<div class="mt-4">{{ $auditLogs->links() }}</div>
@endisset
@endsection
