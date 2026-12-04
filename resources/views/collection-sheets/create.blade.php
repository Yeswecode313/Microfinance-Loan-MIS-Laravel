@extends('layouts.app')
@section('title', 'New Collection Sheet')
@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">New Collection Sheet</h1>
    <div class="flex gap-3 items-center"><a href="{{ route('collection-sheets.index') }}" class="text-sm font-medium" style="color: #1e3a5f;">&larr; Back</a></div>
</div>
<div class="bg-white shadow rounded-lg border border-gray-200"><div class="px-4 py-5 sm:p-6">
<form method="POST" action="{{ route('collection-sheets.store') }}" class="space-y-6">
    @csrf
    
    @include('collection-sheets._form')
    <div class="flex gap-3">
        <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white" style="background-color: #1e3a5f;">Create Sheet</button>
        <a href="{{ url()->previous() }}" class="inline-flex justify-center py-2 px-4 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white">Cancel</a>
    </div>
</form>
</div>
</div>
@endsection
