@extends('layouts.guest')
@section('title', 'Login')
@section('content')
<h2 class="text-xl font-bold mb-6" style="color: #1e3a5f;">Sign in to your account</h2>
<form method="POST" action="{{ route('login') }}" class="space-y-6">
    @csrf
    <div>
        <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
        <input type="password" name="password" id="password" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">
        @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
    <div class="flex items-center">
        <input type="checkbox" name="remember" id="remember" class="h-4 w-4 rounded border-gray-300">
        <label for="remember" class="ml-2 block text-sm text-gray-700">Remember me</label>
    </div>
    <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white" style="background-color: #1e3a5f;">Sign In</button>
</form>
<div class="mt-6 bg-blue-50 border border-blue-200 rounded-md px-4 py-3">
    <p class="text-sm font-medium text-blue-800">Demonstration login</p>
    <p class="text-sm text-blue-700 mt-1">Email: admin@mis.demo<br>Password: password</p>
    <p class="text-xs text-blue-600 mt-1">Seed data for demonstration only.</p>
</div>
@endsection
