{{-- Stat card partial. Expects $title, $value, optional $subtitle. --}}
<div class="bg-white overflow-hidden shadow rounded-lg border border-gray-200">
    <div class="px-4 py-5 sm:p-6">
        <dt class="text-sm font-medium text-gray-500 truncate">{{ $title ?? '' }}</dt>
        <dd class="mt-1 text-3xl font-semibold" style="color: #1e3a5f;">{{ $value ?? '' }}</dd>
        @if(!empty($subtitle))
            <dd class="mt-1 text-sm text-gray-500">{{ $subtitle }}</dd>
        @endif
    </div>
</div>
