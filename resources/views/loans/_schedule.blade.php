<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Instalment</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Due Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Principal Due</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Interest Due</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Due</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Paid</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($schedules ?? $loan->schedules ?? [] as $row)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $row->installment_no }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $row->due_date }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row->principal_due, 2) }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row->interest_due, 2) }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row->total_due, 2) }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">BDT {{ number_format($row->paid_amount, 2) }}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">@include('partials.status-badge', ['status' => $row->status])</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-6 py-4 text-sm text-gray-500 text-center">No schedule yet. The schedule is generated on disbursement.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
