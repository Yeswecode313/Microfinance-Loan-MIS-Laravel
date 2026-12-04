@extends('layouts.app')
@section('title', 'Collection Sheets')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Collection Sheets</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('collection-sheets.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">New Collection Sheet</a></div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Centre</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Collection Date</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prepared By</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Repayments</th><th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th></tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($collectionSheets as $sheet)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><a href="{{ route('collection-sheets.show', $sheet) }}" class="hover:underline" style="color: #1e3a5f;">{{ $sheet->centre->name ?? '' }}</a></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $sheet->collection_date }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $sheet->prepared_by }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $sheet->status])</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $sheet->repayments_count ?? $sheet->repayments->count() }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm"><a href="{{ route('collection-sheets.show', $sheet) }}" class="hover:underline" style="color: #1e3a5f;">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-4 text-sm text-gray-500 text-center">No collection sheets found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $collectionSheets->links() }}</div>
@endsection
