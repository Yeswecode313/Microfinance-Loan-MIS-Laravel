@extends('layouts.app')
@section('title', 'Set Branch Target')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Set Branch Target</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('branch-targets.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200"><div class="px-4 py-5 sm:p-6">
<form method="POST" action="{{ route('branch-targets.store') }}" class="space-y-6">
    @csrf
    
    @include('branch-targets._form')
    <div class="flex gap-3">
        <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Save Target</button>
        <a href="{{ url()->previous() }}" class="inline-flex justify-center py-2 px-4 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white">Cancel</a>
    </div>
</form>
</div>
</div>
@endsection
