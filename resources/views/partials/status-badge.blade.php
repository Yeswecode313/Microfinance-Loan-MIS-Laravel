{{-- Status badge. Expects $status. --}}
@php
    $badgeClasses = match($status ?? '') {
        'active', 'posted', 'paid', 'approved', 'disbursed' => 'bg-green-100 text-green-800',
        'arrears', 'overdue', 'written_off' => 'bg-red-100 text-red-800',
        'applied', 'draft', 'partial' => 'bg-amber-100 text-amber-800',
        'closed', 'inactive' => 'bg-gray-100 text-gray-800',
        'final' => 'bg-blue-100 text-blue-800',
        default => 'bg-gray-100 text-gray-800',
    };
@endphp
<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badgeClasses }}">{{ ucfirst(str_replace('_', ' ', $status ?? '')) }}</span>
