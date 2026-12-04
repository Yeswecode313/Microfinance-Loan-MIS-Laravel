<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
    <label for="name" class="block text-sm font-medium text-gray-700">Branch Name</label>
    <input type="text" name="name" id="name" value="{{ old('name', $branch->name ?? '') }}" required  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="code" class="block text-sm font-medium text-gray-700">Branch Code</label>
    <input type="text" name="code" id="code" value="{{ old('code', $branch->code ?? '') }}" required placeholder="e.g. DHA" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div>
    <label for="phone" class="block text-sm font-medium text-gray-700">Phone</label>
    <input type="text" name="phone" id="phone" value="{{ old('phone', $branch->phone ?? '') }}"  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm border px-3 py-2">
    @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
    <div class="sm:col-span-2"><div>
    <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
    <textarea name="address" id="address" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm border px-3 py-2">{{ old('address', $branch->address ?? '') }}</textarea>
    @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div></div>
</div>